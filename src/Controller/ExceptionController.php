<?php
namespace App\Controller;

use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Log\DebugLoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ExceptionController extends AbstractController
{
    public function showError(Request $request, FlattenException $exception, ?DebugLoggerInterface $logger = null)
    {
        $code = $exception->getStatusCode();
        $template = $code < 500 && str_starts_with($request->getPathInfo(), '/lsp') ? 'lsp/error.twig' : 'errorpage.twig';

        return new Response($this->renderView($template, [
            'code' => $code
        ]), $code);
    }
}
