<?php

declare(strict_types=1);

namespace App\Controller\Lsp;

use App\Lsp\Account\AccountService;
use App\Lsp\Account\Registration;
use App\Lsp\Account\RegistrationType;
use App\Lsp\Account\SettingsUpdate;
use App\Security\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class AccountController extends AbstractController
{
    public function __construct(
        private readonly AccountService $accounts,
    ) {}

    #[IsGranted('ROLE_USER')]
    public function settings(Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($request->request->get('settings') === 'apply') {
            $update = SettingsUpdate::fromRequest($request);
            $error  = $this->accounts->updateSettings($user, $update);

            if ($error !== null) {
                return $this->render('lsp/user_settings.twig', [
                    'realname' => $update->realname,
                    'error'    => $error,
                ]);
            }

            $this->addFlash('success', 'Your settings have been saved.');

            return $this->redirectToRoute('lsp_settings');
        }

        return $this->render('lsp/user_settings.twig', [
            'realname' => $user->getRealname() ?? '',
            'error'    => null,
        ]);
    }

    public function register(Request $request): Response
    {
        $registration = new Registration();
        $form = $this->createForm(RegistrationType::class, $registration, [
            'captcha' => $request->isMethod('POST') ? (string) $request->getSession()->remove('captcha') : '',
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->accounts->register($registration);

            $this->addFlash('success', sprintf('Welcome, %s! Your account is ready, log in below.', $registration->login));

            return $this->redirectToRoute('lsp_login');
        }

        return $this->render('lsp/register.twig', [
            'form' => $form,
        ]);
    }
}
