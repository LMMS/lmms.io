<?php

declare(strict_types=1);

namespace App\Controller\Lsp;

use App\Lsp\File\File;
use App\Lsp\File\FileDeletion;
use App\Lsp\File\FileDetails;
use App\Lsp\File\FileDetailsType;
use App\Lsp\File\FileVoter;
use App\Lsp\License\LicenseRepository;
use App\Lsp\Rating\RatingRepository;
use App\Lsp\Submission\Drafts;
use App\Lsp\Submission\FileSubmission;
use App\Lsp\Submission\InvalidDraftSubmissionException;
use App\Lsp\Submission\UnsupportedFileTypeException;
use App\Lsp\Submission\UploadType;
use App\Lsp\Upload\Filename;
use App\Security\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class SubmissionController extends AbstractController
{
    public function __construct(
        private readonly RatingRepository $ratings,
        private readonly FileSubmission $submissions,
        private readonly FileDeletion $fileDeletion,
        private readonly Drafts $drafts,
        private readonly LicenseRepository $licenses,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    #[IsGranted('ROLE_USER')]
    #[IsGranted(FileVoter::RATE, 'file')]
    #[IsCsrfTokenValid('rate-file')]
    public function rate(
        #[MapEntity(expr: 'repository.findFile(id)')] File $file,
        int $stars,
        #[CurrentUser] User $user,
    ): Response {
        $this->ratings->set($file, $user, $stars);

        return $this->redirectToRoute('lsp_show', ['id' => $file->getId()]);
    }

    #[IsGranted('ROLE_USER')]
    #[IsGranted(FileVoter::EDIT, 'file')]
    #[IsCsrfTokenValid('delete-file', methods: ['POST'])]
    public function deleteFile(
        #[MapEntity(expr: 'repository.findFile(id)')] File $file,
        Request $request,
    ): Response {
        if (!$request->isMethod('POST')) {
            return $this->render('lsp/delete_file.twig', [
                'file_name' => $file->getFilename(),
                'file_id'   => $file->getId(),
            ]);
        }

        $this->fileDeletion->delete($file);
        $this->addFlash('success', sprintf('Deleted %s.', $file->getFilename()));

        return $this->redirectToRoute('lsp_index');
    }

    #[IsGranted('ROLE_USER')]
    #[IsGranted(FileVoter::EDIT, 'file')]
    public function editFile(
        #[MapEntity(expr: 'repository.findFile(id)')] File $file,
        Request $request,
    ): Response {
        $details = FileDetails::of($file);
        $form = $this->createForm(FileDetailsType::class, $details, [
            'extension' => $file->getExtension(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file->edit($details->subcategory, $details->license, $details->description);
            $this->entityManager->flush();

            return $this->redirectToRoute('lsp_show', ['id' => $file->getId()]);
        }

        return $this->render('lsp/edit_file.twig', [
            'form'        => $form,
            'category'    => $file->getCategory()?->getName(),
            'subcategory' => $file->getSubcategory()?->getName(),
            'file_id'     => $file->getId(),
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
                $draft = $this->drafts->open($upload);

                return $this->redirectToRoute('lsp_add_details', ['draft' => $draft]);
            } catch (UnsupportedFileTypeException $e) {
                $form->get('file')->addError(new FormError($e->getMessage()));
            }
        }

        return $this->render('lsp/add_file.twig', [
            'form' => $form,
        ]);
    }

    #[IsGranted('ROLE_USER')]
    public function describeFile(string $draft, Request $request, #[CurrentUser] User $user): Response
    {
        try {
            $filename = $this->drafts->resume($draft);
        } catch (InvalidDraftSubmissionException $e) {
            throw $this->createNotFoundException($e->getMessage(), $e);
        }

        $details = new FileDetails();
        $details->license = $this->licenses->findDefault();
        $form = $this->createForm(FileDetailsType::class, $details, [
            'extension' => Filename::extension($filename),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $fileId = $this->submissions->accept($draft, $filename, $details, $user);

            return $this->redirectToRoute('lsp_show', ['id' => $fileId]);
        }

        return $this->render('lsp/edit_file.twig', [
            'form'     => $form,
            'file_id'  => null,
            'filename' => $filename,
            'size'     => $this->drafts->size($draft),
        ]);
    }
}
