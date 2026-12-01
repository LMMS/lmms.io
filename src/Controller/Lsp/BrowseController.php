<?php

declare(strict_types=1);

namespace App\Controller\Lsp;

use App\Lsp\Category\CategoryRepository;
use App\Lsp\Comment\CommentInput;
use App\Lsp\Comment\CommentRepository;
use App\Lsp\Comment\CommentType;
use App\Lsp\File\FileRepository;
use App\Lsp\Legacy\LegacyRedirectResolver;
use App\Security\User;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class BrowseController extends AbstractLspController
{
    public function __construct(
        CategoryRepository $categories,
        private readonly FileRepository $files,
        private readonly LegacyRedirectResolver $legacyRedirects,
        private readonly CommentRepository $comments,
    ) {
        parent::__construct($categories);
    }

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
        $page          = max(0, (int) $request->query->get('page', 0));
        $commentSearch = (bool) $request->query->get('commentsearch', false);

        [$count, $rows] = $this->files->search(
            category: $category,
            subcategory: $subcategory,
            search: $search,
            userName: $action === 'browse' ? $user : '',
            sort: $sort,
            order: $order,
            page: $page,
            commentSearch: $commentSearch,
        );

        return $this->render('lsp/results_list.twig', [
            ...$this->categoryNav($category, $subcategory),
            'rows'          => $rows,
            'count'         => $count,
            'page'          => $page,
            'page_size'     => FileRepository::PAGE_SIZE,
            'sort'          => $sort,
            'search'        => $search,
            'commentsearch' => $commentSearch,
            'browse_user'   => $search === '' && $action === 'browse' ? $user : '',
        ]);
    }

    public function show(int $id, Request $request): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();

        $row = $this->files->findById($id, $user?->getId());

        if ($row === null) {
            return $this->render('lsp/show_file.twig', [
                ...$this->categoryNav(),
                'rows'         => [],
                'comment_form' => null,
            ], new Response('', Response::HTTP_NOT_FOUND));
        }

        $commentForm = null;

        if ($user !== null) {
            $comment = new CommentInput();
            $commentForm = $this->createForm(CommentType::class, $comment, [
                'action' => $this->generateUrl('lsp_show', ['id' => $id, '_fragment' => 'comments']),
            ]);
            $commentForm->handleRequest($request);

            if ($commentForm->isSubmitted() && $commentForm->isValid()) {
                $file = $this->files->findFile($id) ?? throw $this->createNotFoundException();
                $this->comments->add($file, $user, $comment->text);

                return $this->redirectToRoute('lsp_show', ['id' => $id, '_fragment' => 'comments']);
            }
        }

        return $this->render('lsp/show_file.twig', [
            ...$this->categoryNav($row['category'], $row['subcategory']),
            'rows'         => [$row],
            'comment_form' => $commentForm,
        ]);
    }
}
