<?php

declare(strict_types=1);

namespace App\Controller\Lsp;

use App\Lsp\Account\AccountService;
use App\Lsp\Account\Registration;
use App\Lsp\Account\RegistrationType;
use App\Lsp\Account\SettingsUpdate;
use App\Lsp\Category\CategoryRepository;
use App\Security\User;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class AccountController extends AbstractLspController
{
    public function __construct(
        CategoryRepository $categories,
        private readonly AccountService $accounts,
    ) {
        parent::__construct($categories);
    }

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
                    ...$this->categoryNav(),
                    'realname' => $update->realname,
                    'error'    => $error,
                ]);
            }

            return $this->render('lsp/message.twig', [
                ...$this->categoryNav(),
                'titles'   => ['User Settings'],
                'severity' => 'success',
                'icon'     => 'lucide:circle-check',
                'title'    => 'Success',
                'message'  => 'Account settings have been updated.',
                'redirect' => '/lsp/settings',
                'counter'  => 3,
            ]);
        }

        return $this->render('lsp/user_settings.twig', [
            ...$this->categoryNav(),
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

            return $this->render('lsp/message.twig', [
                ...$this->categoryNav(),
                'titles'   => ['Register'],
                'severity' => 'success',
                'icon'     => 'lucide:circle-check',
                'title'    => 'Success',
                'message'  => '<strong>' . htmlspecialchars($registration->login, ENT_QUOTES) . '</strong> has been successfully created. <a href=\'/lsp/login\'>Login here</a>.',
                'redirect' => '',
                'counter'  => 0,
            ]);
        }

        return $this->render('lsp/register.twig', [
            ...$this->categoryNav(),
            'form' => $form,
        ]);
    }
}
