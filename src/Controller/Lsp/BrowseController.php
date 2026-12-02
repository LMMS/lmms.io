<?php

declare(strict_types=1);

namespace App\Controller\Lsp;

use App\Lsp\Comment\CommentInput;
use App\Lsp\Comment\CommentRepository;
use App\Lsp\Comment\CommentType;
use App\Lsp\File\File;
use App\Lsp\File\FileRepository;
use App\Lsp\File\FileVoter;
use App\Lsp\Rating\RatingRepository;
use App\Lsp\Upload\ProjectMetadata;
use App\Lsp\Legacy\LegacyRedirectResolver;
use App\Security\User;
use App\Security\UserVoter;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class BrowseController extends AbstractController
{
    public function __construct(
        private readonly FileRepository $files,
        private readonly LegacyRedirectResolver $legacyRedirects,
        private readonly CommentRepository $comments,
    ) {}

    public function index(Request $request): Response
    {
        if (($redirect = $this->legacyRedirects->resolve($request)) !== null) {
            [$route, $params] = $redirect;
            return $this->redirectToRoute($route, $params, 301);
        }

        $action        = $request->query->get('action', '');
        $search        = $request->query->get('search', $request->query->get('q', ''));
        $category      = $request->query->get('category', '');
        $subcategory   = $request->query->get('subcategory', '');
        $user          = $request->query->get('user', '');
        $sort          = $request->query->get('sort', 'date');
        $order         = $request->query->get('order', 'DESC');
        $pageNumber    = max(0, (int) $request->query->get('page', 0));
        $commentSearch = (bool) $request->query->get('commentsearch', false);

        $page = $this->files->search(
            category: $category,
            subcategory: $subcategory,
            search: $search,
            userName: $action === 'browse' ? $user : '',
            sort: $sort,
            order: $order,
            page: $pageNumber,
            commentSearch: $commentSearch,
        );

        return $this->render('lsp/results_list.twig', [
            'category'      => $category,
            'subcategory'   => $subcategory,
            'page'          => $page,
            'sort'          => $sort,
            'search'        => $search,
            'commentsearch' => $commentSearch,
            'browse_user'   => $search === '' && $action === 'browse' ? $user : '',
        ]);
    }

    public function show(
        #[MapEntity(expr: 'repository.findFile(id)')] File $file,
        Request $request,
        RatingRepository $ratings,
        ProjectMetadata $projectMetadata,
    ): Response {
        $user = $this->getUser();
        $commentForm = null;

        if ($user instanceof User) {
            $comment = new CommentInput();
            $commentForm = $this->createForm(CommentType::class, $comment, [
                'action' => $this->generateUrl('lsp_show', ['id' => $file->getId(), '_fragment' => 'comments']),
            ]);
            $commentForm->handleRequest($request);

            if ($commentForm->isSubmitted() && $commentForm->isValid()) {
                $this->comments->add($file, $user, $comment->text);

                return $this->redirectToRoute('lsp_show', ['id' => $file->getId(), '_fragment' => 'comments']);
            }
        }

        return $this->render('lsp/show_file.twig', [
            'file'              => $this->files->findSummary($file->getId()),
            'comments'          => $this->comments->findForFile($file),
            'my_rating'         => $user instanceof User ? $ratings->starsBy($file, $user) : 0,
            'lmms_version'      => $projectMetadata->creatorVersion($file),
            'can_edit'          => $this->isGranted(FileVoter::EDIT, $file),
            'can_rate'          => $this->isGranted(FileVoter::RATE, $file),
            'can_delete_author' => $file->getUser() !== null && $this->isGranted(UserVoter::DELETE, $file->getUser()),
            'comment_form'      => $commentForm,
        ]);
    }
}
