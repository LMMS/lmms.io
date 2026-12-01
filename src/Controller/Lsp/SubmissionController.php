<?php

declare(strict_types=1);

namespace App\Controller\Lsp;

use App\Lsp\Category\CategoryRepository;
use App\Lsp\File\FileDeletion;
use App\Lsp\File\FileDetails;
use App\Lsp\File\FileDetailsType;
use App\Lsp\File\FileEdit;
use App\Lsp\File\FileRepository;
use App\Lsp\Rating\RatingRepository;
use App\Lsp\Submission\DraftStorage;
use App\Lsp\Submission\FileSubmission;
use App\Lsp\Submission\FileTypeCatalog;
use App\Lsp\Submission\InvalidDraftSubmissionException;
use App\Lsp\Submission\InvalidSubmissionException;
use App\Lsp\Submission\UnsupportedFileTypeException;
use App\Lsp\Submission\UploadType;
use App\Security\User;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class SubmissionController extends AbstractLspController
{
    private const DRAFTS = 'lsp_drafts';

    public function __construct(
        CategoryRepository $categories,
        private readonly FileRepository $files,
        private readonly RatingRepository $ratings,
        private readonly FileSubmission $submissions,
        private readonly FileDeletion $fileDeletion,
        private readonly FileEdit $fileEdit,
        private readonly DraftStorage $drafts,
        private readonly FileTypeCatalog $fileTypes,
    ) {
        parent::__construct($categories);
    }

    #[IsGranted('ROLE_USER')]
    public function rate(int $id, int $stars): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $file = $this->files->findFile($id);

        if ($file === null || $stars < 1 || $stars > 5) {
            return $this->redirectToRoute('lsp_show', ['id' => $id]);
        }

        if ($file->canBeRatedBy($user)) {
            $this->ratings->set($file, $user, $stars);
        }

        return $this->redirectToRoute('lsp_show', ['id' => $id]);
    }

    #[IsGranted('ROLE_USER')]
    public function deleteFile(int $id, Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $file = $this->files->findFile($id);

        if ($file === null) {
            return $this->errorResponse('File not found.', Response::HTTP_NOT_FOUND);
        }

        if (!$file->canBeEditedBy($user)) {
            return $this->redirectToRoute('lsp_show', ['id' => $id]);
        }

        if ($request->request->get('confirmation') === 'true') {
            $this->fileDeletion->delete($file);

            return $this->render('lsp/message.twig', [
                ...$this->categoryNav(),
                'titles'   => ['Delete'],
                'severity' => 'success',
                'icon'     => 'lucide:circle-check',
                'title'    => 'Success',
                'message'  => 'File deleted successfully.',
                'redirect' => '/lsp',
                'counter'  => 3,
            ]);
        }

        return $this->render('lsp/delete_file.twig', [
            ...$this->categoryNav(),
            'file_name' => $file->getFilename(),
            'file_id'   => $id,
        ]);
    }

    #[IsGranted('ROLE_USER')]
    public function editFile(int $id, Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $file = $this->files->findFile($id);

        if ($file === null) {
            return $this->errorResponse('File not found.', Response::HTTP_NOT_FOUND);
        }

        if (!$file->canBeEditedBy($user)) {
            return $this->errorResponse('You cannot edit this file.', Response::HTTP_FORBIDDEN);
        }

        $details = FileDetails::of($file);
        $form = $this->createForm(FileDetailsType::class, $details, [
            'extension' => $this->fileTypes->extensionOf($file->getFilename()),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->fileEdit->apply($file, $details);
            } catch (InvalidSubmissionException $e) {
                return $this->errorResponse($e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            return $this->redirectToRoute('lsp_show', ['id' => $id]);
        }

        return $this->render('lsp/edit_file.twig', [
            ...$this->categoryNav($file->getCategory()?->getName() ?? '', $file->getSubcategory()?->getName() ?? ''),
            'titles'   => ['Edit', $file->getFilename()],
            'form'     => $form,
            'file_id'  => $id,
            'filename' => $file->getFilename(),
            'size'     => null,
        ]);
    }

    #[IsGranted('ROLE_USER')]
    public function addFile(Request $request): Response
    {
        $form = $this->createForm(UploadType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $upload */
            $upload = $form->get('file')->getData();

            try {
                $draftPath = $this->drafts->open($upload);

                $session = $request->getSession();
                $session->set(self::DRAFTS, [
                    ...$session->get(self::DRAFTS, []),
                    basename($draftPath) => ['path' => $draftPath, 'filename' => $upload->getClientOriginalName()],
                ]);

                return $this->redirectToRoute('lsp_add_details', ['draft' => basename($draftPath)]);
            } catch (UnsupportedFileTypeException $e) {
                $form->get('file')->addError(new FormError($e->getMessage()));
            }
        }

        return $this->render('lsp/add_file.twig', [
            ...$this->categoryNav(),
            'form' => $form,
        ]);
    }

    #[IsGranted('ROLE_USER')]
    public function describeFile(string $draft, Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $session = $request->getSession();
        $drafts = $session->get(self::DRAFTS, []);

        try {
            ['path' => $draftPath, 'filename' => $filename] = $drafts[$draft] ?? throw new InvalidDraftSubmissionException();
            $this->drafts->assertResumable($draftPath);
        } catch (InvalidDraftSubmissionException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_BAD_REQUEST);
        }

        $details = new FileDetails();
        $details->license = 'Creative Commons (by)';
        $form = $this->createForm(FileDetailsType::class, $details, [
            'extension' => $this->fileTypes->extensionOf($filename),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $fileId = $this->submissions->accept($draftPath, $filename, $details, $user);
            } catch (InvalidSubmissionException $e) {
                return $this->errorResponse($e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            unset($drafts[$draft]);
            $session->set(self::DRAFTS, $drafts);

            return $this->redirectToRoute('lsp_show', ['id' => $fileId]);
        }

        return $this->render('lsp/edit_file.twig', [
            ...$this->categoryNav(),
            'titles'   => ['<a href="/lsp/add">Add File</a>', htmlspecialchars($filename)],
            'form'     => $form,
            'file_id'  => null,
            'filename' => $filename,
            'size'     => filesize($draftPath),
        ]);
    }
}
