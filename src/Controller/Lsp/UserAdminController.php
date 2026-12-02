<?php

declare(strict_types=1);

namespace App\Controller\Lsp;

use App\Lsp\Account\UserDeletion;
use App\Security\User;
use App\Security\UserVoter;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class UserAdminController extends AbstractController
{
    public function __construct(
        private readonly UserDeletion $userDeletion,
    ) {}

    #[IsGranted('ROLE_ADMIN')]
    #[IsCsrfTokenValid('delete-user')]
    #[IsGranted(UserVoter::DELETE, 'user')]
    public function deleteUser(
        #[MapEntity(mapping: ['login' => 'login'])] User $user,
        Request $request,
    ): Response {
        if ($request->request->getString('confirmation') !== $user->getUserIdentifier()) {
            $this->addFlash('danger', 'The login you typed does not match. Nothing was deleted.');

            return $this->redirectToRoute('lsp_index', ['action' => 'browse', 'user' => $user->getUserIdentifier()]);
        }

        $this->userDeletion->delete($user);
        $this->addFlash('success', sprintf('Deleted @%s.', $user->getUserIdentifier()));

        return $this->redirectToRoute('lsp_index');
    }
}
