<?php

declare(strict_types=1);

namespace App\Lsp\Upload;

use App\Lsp\File\File;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class DownloadResponder
{
    public function __construct(
        private UploadStorage $uploads,
    ) {}

    public function respond(File $file): ?StreamedResponse
    {
        if (!$this->uploads->exists($file)) {
            return null;
        }

        $stream = $this->uploads->readStream($file);
        $response = new StreamedResponse(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        });

        $filename = $file->getFilename();
        $response->headers->add([
            'Content-Type'        => $this->uploads->mimeType($file),
            'Content-Length'      => (string) $this->uploads->size($file),
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                $filename,
                preg_replace('/[^\x20-\x7e]|%/u', '_', $filename) ?? 'download',
            ),
        ]);
        $response->setLastModified($this->uploads->lastModified($file));

        return $response;
    }
}
