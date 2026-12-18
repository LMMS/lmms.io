<?php

declare(strict_types=1);

namespace App\Controller\Lsp;

use App\Lsp\File\FileRepository;
use App\Lsp\File\FileSearch;
use App\Security\User;
use App\Security\UserVoter;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class BrowseController extends AbstractController
{
    public function __construct(
        private readonly FileRepository $files,
    ) {}

    #[Route('/lsp', name: 'lsp_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        return $this->feed($request);
    }

    #[Route('/lsp/categories/{category}/{subcategory}', name: 'lsp_category', requirements: ['subcategory' => '.+'], defaults: ['subcategory' => ''], methods: ['GET'])]
    public function category(Request $request, string $category, string $subcategory): Response
    {
        return $this->feed($request, $category, $subcategory);
    }

    #[Route('/lsp/users/{login}', name: 'lsp_user', methods: ['GET'])]
    public function user(Request $request, #[MapEntity(mapping: ['login' => 'login'])] User $user): Response
    {
        return $this->feed($request, author: $user);
    }

    private function feed(Request $request, string $category = '', string $subcategory = '', ?User $author = null): Response
    {
        $search = FileSearch::fromQuery($request->query);

        return $this->render('lsp/browse.twig', [
            'search'            => $search,
            'category'          => $category,
            'subcategory'       => $subcategory,
            'author'            => $author,
            'can_delete_author' => $author !== null && $this->isGranted(UserVoter::DELETE, $author),
            'page'              => $this->files->search($search, $category, $subcategory, $author),
            'plugin_counts'     => $this->files->countPlugins($search, $category, $subcategory, $author),
            'license_counts'    => $this->files->countLicenses($search, $category, $subcategory, $author),
        ]);
    }
}
