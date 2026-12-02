<?php

declare(strict_types=1);

namespace App\Controller\Lsp;

use App\Lsp\Draft\Draft;
use App\Lsp\Draft\DraftStore;
use App\Lsp\Draft\PublishDraft;
use App\Lsp\Draft\UnsupportedFileTypeException;
use App\Lsp\Draft\UploadType;
use App\Lsp\License\LicenseRepository;
use App\Lsp\File\FileDetails;
use App\Lsp\File\FileDetailsType;
use App\Lsp\Upload\Filename;
use App\Security\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class DraftController extends AbstractController
{
    #[Route('/lsp/new', name: 'lsp_upload', methods: ['GET'])]
    #[Route('/lsp/drafts', name: 'lsp_draft_create', methods: ['POST'])]
    public function upload(Request $request, DraftStore $drafts): Response
    {
        $form = $this->createForm(UploadType::class, options: [
            'action' => $this->generateUrl('lsp_draft_create'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $upload */
            $upload = $form->get('file')->getData();

            try {
                $draft = $drafts->open($upload);

                return $this->redirectToRoute('lsp_draft', ['draft' => $draft->token]);
            } catch (UnsupportedFileTypeException $e) {
                $form->get('file')->addError(new FormError($e->getMessage()));
            }
        }

        return $this->render('lsp/draft/new.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/lsp/drafts/{draft}', name: 'lsp_draft', requirements: ['draft' => '[0-9a-f]{32}'], methods: ['GET', 'POST'])]
    public function publish(
        Draft $draft,
        Request $request,
        #[CurrentUser] User $user,
        LicenseRepository $licenses,
        PublishDraft $publishDraft,
    ): Response {
        $details = new FileDetails();
        $details->license = $licenses->findDefault();
        $form = $this->createForm(FileDetailsType::class, $details, [
            'extension' => Filename::extension($draft->filename),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $publishDraft($draft, $details, $user);

            return $this->redirectToRoute('lsp_file', ['id' => $file->getId()]);
        }

        return $this->render('lsp/draft/publish.twig', [
            'form'  => $form,
            'draft' => $draft,
        ]);
    }
}
