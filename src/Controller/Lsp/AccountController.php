<?php

declare(strict_types=1);

namespace App\Controller\Lsp;

use App\Lsp\Account\AccountSettings;
use App\Lsp\Account\AccountSettingsType;
use App\Lsp\Account\CreateUser;
use App\Lsp\Account\LoginType;
use App\Lsp\Account\Registration;
use App\Lsp\Account\RegistrationType;
use App\Security\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class AccountController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {}

    #[Route('/lsp/login', name: 'lsp_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        $form = $this->createForm(LoginType::class, ['_username' => $authenticationUtils->getLastUsername()], [
            'action' => $this->generateUrl('lsp_login'),
        ]);

        return $this->render('lsp/account/login.twig', [
            'form'  => $form,
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/lsp/register', name: 'lsp_register', methods: ['GET', 'POST'])]
    public function register(Request $request, CreateUser $createUser): Response
    {
        $registration = new Registration();
        $form = $this->createForm(RegistrationType::class, $registration, [
            'captcha' => $request->isMethod('POST') ? (string) $request->getSession()->remove('captcha') : '',
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $createUser($registration);

            $this->addFlash('success', sprintf('Welcome, %s! Your account is ready, log in below.', $registration->login));

            return $this->redirectToRoute('lsp_login');
        }

        return $this->render('lsp/account/register.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/lsp/captcha', name: 'lsp_captcha', methods: ['GET'])]
    public function captcha(Request $request): Response
    {
        $code = substr(str_shuffle('abcdefghjkmnpqrstuvwxyz23456789'), 0, 5);
        $request->getSession()->set('captcha', $code);

        $font   = 5;
        $width  = imagefontwidth($font) * strlen($code) + 8;
        $height = imagefontheight($font) + 8;
        $image  = imagecreatetruecolor($width, $height);

        $bg   = imagecolorallocate($image, 255, 255, 255);
        $fg   = imagecolorallocate($image, 30, 30, 30);
        imagefill($image, 0, 0, $bg);
        imagestring($image, $font, 4, 4, $code, $fg);

        ob_start();
        imagepng($image);
        $png = ob_get_clean();

        return new Response($png, 200, ['Content-Type' => 'image/png']);
    }

    #[Route('/lsp/settings', name: 'lsp_settings', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function settings(Request $request, #[CurrentUser] User $user): Response
    {
        $settings = AccountSettings::of($user);
        $form = $this->createForm(AccountSettingsType::class, $settings);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setRealname($settings->realname);
            if ($settings->password !== null) {
                $user->setPassword($this->passwordHasher->hashPassword($user, $settings->password));
            }
            $this->entityManager->flush();
            $this->addFlash('success', 'Your settings have been saved.');

            return $this->redirectToRoute('lsp_settings');
        }

        return $this->render('lsp/account/settings.twig', [
            'form' => $form,
        ]);
    }
}
