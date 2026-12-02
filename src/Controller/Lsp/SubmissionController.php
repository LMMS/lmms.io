<?php

declare(strict_types=1);

namespace App\Controller\Lsp;

use App\Lsp\File\File;
use App\Lsp\File\DeleteFile;
use App\Lsp\File\FileDetails;
use App\Lsp\File\FileDetailsType;
use App\Lsp\File\FileVoter;
use App\Lsp\License\LicenseRepository;
use App\Lsp\Rating\RatingRepository;
use App\Lsp\Draft\Draft;
use App\Lsp\Draft\DraftStore;
use App\Lsp\Draft\PublishDraft;
use App\Lsp\Draft\UnsupportedFileTypeException;
use App\Lsp\Draft\UploadType;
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
        private readonly DraftStore $drafts,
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
        DeleteFile $deleteFile,
    ): Response {
        if (!$request->isMethod('POST')) {
            return $this->render('lsp/delete_file.twig', [
                'file' => $file,
            ]);
        }

        $deleteFile($file);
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
            'form' => $form,
            'file' => $file,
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

                return $this->redirectToRoute('lsp_add_details', ['draft' => $draft->token]);
            } catch (UnsupportedFileTypeException $e) {
                $form->get('file')->addError(new FormError($e->getMessage()));
            }
        }

        return $this->render('lsp/add_file.twig', [
            'form' => $form,
        ]);
    }

    #[IsGranted('ROLE_USER')]
    public function describeFile(Draft $draft, Request $request, #[CurrentUser] User $user, PublishDraft $publishDraft): Response
    {
        $details = new FileDetails();
        $details->license = $this->licenses->findDefault();
        $form = $this->createForm(FileDetailsType::class, $details, [
            'extension' => Filename::extension($draft->filename),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $publishDraft($draft, $details, $user);

            return $this->redirectToRoute('lsp_show', ['id' => $file->getId()]);
        }

        return $this->render('lsp/edit_file.twig', [
            'form'  => $form,
            'draft' => $draft,
        ]);
    }
}
