<?php

declare(strict_types=1);

namespace App\Controller\Lsp;

use App\Lsp\Account\UserDeletion;
use App\Lsp\Category\CategoryRepository;
use App\Security\UserRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class UserAdminController extends AbstractLspController
{
    public function __construct(
        CategoryRepository $categories,
        private readonly UserRepository $users,
        private readonly UserDeletion $userDeletion,
    ) {
        parent::__construct($categories);
    }

    #[IsGranted('ROLE_ADMIN')]
    public function deleteUser(string $login, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('delete-user', $request->request->getString('_token'))) {
            return $this->errorResponse('Your session expired. Please try again.', Response::HTTP_BAD_REQUEST);
        }

        $user = $this->users->loadUserByIdentifier($login);

        if ($user === null) {
            return $this->errorResponse('User not found.', Response::HTTP_NOT_FOUND);
        }

        if ($user->isAdmin()) {
            return $this->errorResponse('Admins cannot be deleted.', Response::HTTP_FORBIDDEN);
        }

        if ($request->request->getString('confirmation') !== $user->getUserIdentifier()) {
            return $this->errorResponse('The login you typed does not match. Nothing was deleted.', Response::HTTP_BAD_REQUEST);
        }

        $this->userDeletion->delete($user);

        return $this->render('lsp/message.twig', [
            ...$this->categoryNav(),
            'titles'   => ['Delete user'],
            'severity' => 'success',
            'icon'     => 'lucide:circle-check',
            'title'    => 'Success',
            'message'  => 'User deleted successfully.',
            'redirect' => '/lsp',
            'counter'  => 3,
        ]);
    }
}
