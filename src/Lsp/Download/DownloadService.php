<?php

declare(strict_types=1);

namespace App\Lsp\Download;

use App\Lsp\File\File;
use App\Lsp\File\FileRepository;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

final class DownloadService
{
    public function __construct(
        private readonly FileRepository $files,
        private readonly string $lspDataDir,
    ) {}

    /**
     * Browser download: looks up the file by id, optionally bumps the
     * popularity counter, and streams the blob as an attachment. Returns
     * null when either the row or the on-disk blob is missing.
     */
    public function serveById(int $id, bool $countDownload): ?BinaryFileResponse
    {
        $file = $this->files->find($id);

        return $file !== null ? $this->build($file, $countDownload) : null;
    }

    /**
     * LMMS desktop client download: looks up by content hash. Counting is
     * exposed as a parameter so the asymmetry vs serveById is explicit
     * rather than hidden in two different controller paths.
     */
    public function serveByHash(string $hash, bool $countDownload): ?BinaryFileResponse
    {
        $file = $this->files->findOneByHash($hash);

        return $file !== null ? $this->build($file, $countDownload) : null;
    }

    private function build(File $file, bool $countDownload): ?BinaryFileResponse
    {
        $path = $this->lspDataDir . '/' . $file->getId();

        if (!file_exists($path)) {
            return null;
        }

        if ($countDownload) {
            $this->files->incrementDownloads($file);
        }

        $response = new BinaryFileResponse($path);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $file->getFilename());

        return $response;
    }
}
