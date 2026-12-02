<?php

declare(strict_types=1);

namespace App\Controller\Lsp;

use App\Lsp\Account\DeleteUser;
use App\Security\User;
use App\Security\UserVoter;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class UserController extends AbstractController
{
    #[Route('/lsp/users/{login}', name: 'lsp_user_delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    #[IsCsrfTokenValid('delete-user')]
    #[IsGranted(UserVoter::DELETE, 'user')]
    public function delete(
        #[MapEntity(mapping: ['login' => 'login'])] User $user,
        Request $request,
        DeleteUser $deleteUser,
    ): Response {
        if ($request->getPayload()->getString('confirmation') !== $user->getUserIdentifier()) {
            $this->addFlash('danger', 'The login you typed does not match. Nothing was deleted.');

            return $this->redirectToRoute('lsp_user', ['login' => $user->getUserIdentifier()]);
        }

        $deleteUser($user);
        $this->addFlash('success', sprintf('Deleted @%s.', $user->getUserIdentifier()));

        return $this->redirectToRoute('lsp_index');
    }
}
