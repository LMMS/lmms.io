<?php

declare(strict_types=1);

namespace App\Controller\Lsp;

use App\Lsp\CategoryRepository;
use App\Lsp\Comment\CommentRepository;
use App\Lsp\File\EditMetadata;
use App\Lsp\File\FileDeletion;
use App\Lsp\File\FileEdit;
use App\Lsp\File\FileRepository;
use App\Lsp\Rating\RatingRepository;
use App\Lsp\Submission\DraftStorage;
use App\Lsp\Submission\FileTypeCatalog;
use App\Lsp\Submission\InvalidDraftSubmissionException;
use App\Lsp\Submission\InvalidSubmissionException;
use App\Lsp\Submission\FileSubmission;
use App\Lsp\Submission\SubmissionMetadata;
use App\Lsp\Submission\UnsupportedFileTypeException;
use App\Security\User;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class SubmissionController extends AbstractLspController
{
    public function __construct(
        CategoryRepository $categories,
        private readonly FileRepository $files,
        private readonly CommentRepository $comments,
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
    public function addComment(int $id, Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $file = $this->files->findFile($id);

        if ($file === null) {
            return $this->errorResponse('File not found.', Response::HTTP_NOT_FOUND);
        }

        if ($request->request->get('addcomment') === 'Comment') {
            $text = html_entity_decode(trim($request->request->getString('text')));

            if ($text === '') {
                return $this->render('lsp/add_comment.twig', [
                    ...$this->categoryNav(),
                    'file_id'   => $id,
                    'file_name' => $file->getFilename(),
                    'titles'    => ['Comment', $file->getFilename()],
                    'error'     => 'Please type a message.',
                ]);
            }

            $this->comments->add($file, $user, $text);

            return $this->redirectToRoute('lsp_show', ['id' => $id]);
        }

        return $this->render('lsp/add_comment.twig', [
            ...$this->categoryNav(),
            'file_id'   => $id,
            'file_name' => $file->getFilename(),
            'titles'    => ['Comment', $file->getFilename()],
            'error'     => null,
        ]);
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

        if ($request->request->get('updateok') === 'OK') {
            try {
                $this->fileEdit->apply($file, EditMetadata::fromRequest($request));
            } catch (InvalidSubmissionException $e) {
                return $this->errorResponse($e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            return $this->redirectToRoute('lsp_show', ['id' => $id]);
        }

        $ext         = $this->fileTypes->extensionOf($file->getFilename());
        $category    = $file->getCategory()?->getName() ?? '';
        $subcategory = $file->getSubcategory()?->getName() ?? '';

        return $this->render('lsp/edit_file.twig', [
            ...$this->categoryNav($category, $subcategory),
            'titles'            => ['Edit', $file->getFilename()],
            'form_action'       => '/lsp/edit/' . $id,
            'categories'        => $this->fileTypes->categoriesFor($ext),
            'selected_category' => $category . ' - ' . $subcategory,
            'licenses'          => $this->fileTypes->licenses(),
            'selected_license'  => $file->getLicense()?->getName() ?? '',
            'file_id'           => $id,
            'fn'                => $file->getFilename(),
            'tmpname'           => null,
            'fsize'             => null,
            'nocopyright'       => null,
            'description'       => $file->getDescription() ?? '',
        ]);
    }

    #[IsGranted('ROLE_USER')]
    public function addFile(Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($request->request->get('addfinalok') === 'Add File') {
            $draftPath = $request->request->getString('tmpname');

            try {
                $this->drafts->assertResumable($draftPath);
            } catch (InvalidDraftSubmissionException $e) {
                return $this->errorResponse($e->getMessage(), Response::HTTP_BAD_REQUEST);
            }

            try {
                $fileId = $this->submissions->accept(
                    $draftPath,
                    SubmissionMetadata::fromRequest($request),
                    $user,
                );
            } catch (InvalidSubmissionException $e) {
                return $this->errorResponse($e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            return $this->redirectToRoute('lsp_show', ['id' => $fileId]);
        }

        // Step 2: upload received — validate type, move to tmp, show metadata form
        if ($request->request->get('ok') === 'OK') {
            if (!$request->request->get('nocopyright')) {
                return $this->errorResponse('Copyrighted content is forbidden.', Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            /** @var UploadedFile|null $uploaded */
            $uploaded = $request->files->get('filename');

            if ($uploaded === null) {
                return $this->errorResponse('No file specified.', Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $originalName = $uploaded->getClientOriginalName();
            $fileSize = $uploaded->getSize();

            try {
                $draftPath = $this->drafts->open($uploaded);
            } catch (UnsupportedFileTypeException $e) {
                return $this->errorResponse($e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            return $this->render('lsp/edit_file.twig', [
                ...$this->categoryNav(),
                'titles'      => ['<a href="/lsp/add">Add File</a>', htmlspecialchars($originalName)],
                'form_action' => '/lsp/add',
                'categories'       => $this->fileTypes->categoriesFor($this->fileTypes->extensionOf($originalName)),
                'selected_category' => '',
                'licenses'         => $this->fileTypes->licenses(),
                'selected_license' => 'Creative Commons (by)',
                'file_id'          => null,
                'fn'               => $originalName,
                'tmpname'          => $draftPath,
                'fsize'            => $fileSize,
                'nocopyright'      => $request->request->get('nocopyright'),
                'description'      => '',
            ]);
        }

        // Step 1: show upload form
        return $this->render('lsp/add_file.twig', [
            ...$this->categoryNav(),
        ]);
    }
}
