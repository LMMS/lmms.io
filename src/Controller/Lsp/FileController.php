<?php

declare(strict_types=1);

namespace App\Controller\Lsp;

use App\Lsp\Comment\CommentInput;
use App\Lsp\Comment\CommentRepository;
use App\Lsp\Comment\CommentType;
use App\Lsp\File\DeleteFile;
use App\Lsp\File\File;
use App\Lsp\File\FileDetails;
use App\Lsp\File\FileDetailsType;
use App\Lsp\File\FileRepository;
use App\Lsp\File\FileVoter;
use App\Lsp\Rating\RatingRepository;
use App\Lsp\Project\ProjectAnalysisRepository;
use App\Lsp\Upload\DownloadResponder;
use App\Security\User;
use App\Security\UserVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/lsp/{id}', requirements: ['id' => '\d+'])]
final class FileController extends AbstractController
{
    public function __construct(
        private readonly FileRepository $files,
        private readonly CommentRepository $comments,
        private readonly RatingRepository $ratings,
        private readonly ProjectAnalysisRepository $projectAnalyses,
    ) {}

    #[Route('', name: 'lsp_file', methods: ['GET'])]
    public function show(#[MapEntity(expr: 'repository.findFile(id)')] File $file): Response
    {
        $commentForm = $this->getUser() !== null ? $this->commentForm($file, new CommentInput()) : null;

        return $this->renderFile($file, $commentForm);
    }

    #[Route('/comments', name: 'lsp_file_comment', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function comment(
        #[MapEntity(expr: 'repository.findFile(id)')] File $file,
        Request $request,
        #[CurrentUser] User $user,
    ): Response {
        $comment = new CommentInput();
        $form = $this->commentForm($file, $comment)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->comments->add($file, $user, $comment->text);

            return $this->redirectToRoute('lsp_file', ['id' => $file->getId(), '_fragment' => 'comments']);
        }

        return $this->renderFile($file, $form);
    }

    #[Route('/rating', name: 'lsp_file_rate', methods: ['PUT'])]
    #[IsGranted(FileVoter::RATE, 'file')]
    #[IsCsrfTokenValid('rate-file')]
    public function rate(
        #[MapEntity(expr: 'repository.findFile(id)')] File $file,
        Request $request,
        #[CurrentUser] User $user,
    ): Response {
        $stars = $request->getPayload()->getInt('stars');

        if ($stars < 1 || $stars > 5) {
            throw new BadRequestHttpException('Ratings go from 1 to 5 stars.');
        }

        $this->ratings->set($file, $user, $stars);

        return $this->redirectToRoute('lsp_file', ['id' => $file->getId()]);
    }

    #[Route('/edit', name: 'lsp_file_edit', methods: ['GET'])]
    #[Route('', name: 'lsp_file_update', methods: ['PUT'])]
    #[IsGranted(FileVoter::EDIT, 'file')]
    public function edit(
        #[MapEntity(expr: 'repository.findFile(id)')] File $file,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $details = FileDetails::of($file);
        $form = $this->createForm(FileDetailsType::class, $details, [
            'extension' => $file->getExtension(),
            'method'    => 'PUT',
            'action'    => $this->generateUrl('lsp_file_update', ['id' => $file->getId()]),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file->edit($details->subcategory, $details->license, $details->description);
            $entityManager->flush();

            return $this->redirectToRoute('lsp_file', ['id' => $file->getId()]);
        }

        return $this->render('lsp/file/edit.twig', [
            'form' => $form,
            'file' => $file,
        ]);
    }

    #[Route('/delete', name: 'lsp_file_delete', methods: ['GET'])]
    #[IsGranted(FileVoter::EDIT, 'file')]
    public function confirmDelete(#[MapEntity(expr: 'repository.findFile(id)')] File $file): Response
    {
        return $this->render('lsp/file/delete.twig', [
            'file' => $file,
        ]);
    }

    #[Route('', name: 'lsp_file_destroy', methods: ['DELETE'])]
    #[IsGranted(FileVoter::EDIT, 'file')]
    #[IsCsrfTokenValid('delete-file')]
    public function delete(#[MapEntity(expr: 'repository.findFile(id)')] File $file, DeleteFile $deleteFile): Response
    {
        $deleteFile($file);
        $this->addFlash('success', sprintf('Deleted %s.', $file->getFilename()));

        return $this->redirectToRoute('lsp_index');
    }

    #[Route('/download', name: 'lsp_file_download', methods: ['GET'])]
    public function download(File $file, DownloadResponder $downloads): Response
    {
        $response = $downloads->respond($file) ?? throw $this->createNotFoundException();
        $this->files->incrementDownloads($file);

        return $response;
    }

    private function commentForm(File $file, CommentInput $comment): FormInterface
    {
        return $this->createForm(CommentType::class, $comment, [
            'action' => $this->generateUrl('lsp_file_comment', ['id' => $file->getId(), '_fragment' => 'comments']),
        ]);
    }

    private function renderFile(File $file, ?FormInterface $commentForm): Response
    {
        $user = $this->getUser();
        $author = $file->getUser();

        return $this->render('lsp/file/show.twig', [
            'file'              => $this->files->findSummary($file->getId()),
            'comments'          => $this->comments->findForFile($file),
            'my_rating'         => $user instanceof User ? $this->ratings->starsBy($file, $user) : 0,
            'lmms_version'      => $this->projectAnalyses->findForFile($file)?->getLmmsVersion(),
            'can_edit'          => $this->isGranted(FileVoter::EDIT, $file),
            'can_rate'          => $this->isGranted(FileVoter::RATE, $file),
            'can_delete_author' => $author !== null && $this->isGranted(UserVoter::DELETE, $author),
            'comment_form'      => $commentForm,
        ]);
    }
}
