<?php

declare(strict_types=1);

namespace App\Lsp\Download;

use App\Lsp\File\File;
use App\Lsp\File\FileRepository;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\UnableToRetrieveMetadata;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DownloadService
{
    public function __construct(
        private readonly FileRepository $files,
        private readonly FilesystemOperator $lspUploadsStorage,
    ) {}

    /**
     * Browser download: looks up the file by id, optionally bumps the
     * popularity counter, and streams the blob as an attachment. Returns
     * null when either the row or the on-disk blob is missing.
     */
    public function serveById(int $id, bool $countDownload): ?StreamedResponse
    {
        $file = $this->files->find($id);

        return $file !== null ? $this->build($file, $countDownload) : null;
    }

    /**
     * LMMS desktop client download: looks up by content hash. Counting is
     * exposed as a parameter so the asymmetry vs serveById is explicit
     * rather than hidden in two different controller paths.
     */
    public function serveByHash(string $hash, bool $countDownload): ?StreamedResponse
    {
        $file = $this->files->findOneByHash($hash);

        return $file !== null ? $this->build($file, $countDownload) : null;
    }

    private function build(File $file, bool $countDownload): ?StreamedResponse
    {
        $location = (string) $file->getId();

        if (!$this->lspUploadsStorage->fileExists($location)) {
            return null;
        }

        if ($countDownload) {
            $this->files->incrementDownloads($file);
        }

        $stream = $this->lspUploadsStorage->readStream($location);
        $response = new StreamedResponse(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        });

        try {
            $mimeType = $this->lspUploadsStorage->mimeType($location);
        } catch (UnableToRetrieveMetadata) {
            $mimeType = 'application/octet-stream';
        }

        $filename = $file->getFilename();
        $response->headers->add([
            'Content-Type'        => $mimeType,
            'Content-Length'      => (string) $this->lspUploadsStorage->fileSize($location),
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                $filename,
                preg_replace('/[^\x20-\x7e]|%/u', '_', $filename) ?? 'download',
            ),
        ]);
        $response->setLastModified(new \DateTimeImmutable('@' . $this->lspUploadsStorage->lastModified($location)));

        return $response;
    }
}
