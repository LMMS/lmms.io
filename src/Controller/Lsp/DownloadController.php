<?php

declare(strict_types=1);

namespace App\Controller\Lsp;

use App\Lsp\File\File;
use App\Lsp\File\FileRepository;
use App\Lsp\Upload\DownloadResponder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

final class DownloadController extends AbstractController
{
    public function __construct(
        private readonly FileRepository $files,
        private readonly DownloadResponder $downloads,
    ) {}

    public function download(File $file): Response
    {
        $response = $this->downloads->respond($file) ?? throw $this->createNotFoundException();
        $this->files->incrementDownloads($file);

        return $response;
    }
}
