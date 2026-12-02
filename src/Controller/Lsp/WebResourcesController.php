<?php

declare(strict_types=1);

namespace App\Controller\Lsp;

use App\Lsp\File\FileRepository;
use App\Lsp\Upload\DownloadResponder;
use App\Lsp\WebResources\WebResourcesFeed;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class WebResourcesController extends AbstractController
{
    public function __construct(
        private readonly WebResourcesFeed $feed,
        private readonly FileRepository $files,
        private readonly DownloadResponder $downloads,
    ) {}

    #[Route('/lsp/web_resources.php', name: 'lsp_web_resources', methods: ['GET'])]
    public function webResources(Request $request): Response
    {
        $mode = $request->query->get('download', '');

        if ($mode === 'resource' && $request->query->get('id') !== null) {
            $file = $this->files->findOneByHash($request->query->getString('id'))
                ?? throw $this->createNotFoundException();

            return $this->downloads->respond($file) ?? throw $this->createNotFoundException();
        }

        $xml = $mode === 'index'
            ? $this->feed->buildIndex()
            : $this->feed->buildAccessDeniedNotice();

        return new Response($xml, Response::HTTP_OK, [
            'Content-Type'        => 'text/xml',
            'Content-Description' => 'LMMS WebResources Index',
        ]);
    }
}
