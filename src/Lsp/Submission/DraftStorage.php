<?php

declare(strict_types=1);

namespace App\Lsp\Submission;

use League\Flysystem\FilesystemOperator;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final readonly class DraftStorage
{
    public function __construct(
        private FileTypeCatalog $fileTypes,
        private FilesystemOperator $lspUploadsStorage,
    ) {}

    public function open(UploadedFile $upload): string
    {
        $extension = $this->fileTypes->extensionOf($upload->getClientOriginalName());

        if (!$this->fileTypes->permits($extension)) {
            throw new UnsupportedFileTypeException($extension, $this->fileTypes->allowedExtensions());
        }

        $token = bin2hex(random_bytes(16));
        $stream = fopen($upload->getPathname(), 'r');
        try {
            $this->lspUploadsStorage->writeStream($this->path($token), $stream);
        } finally {
            fclose($stream);
        }

        return $token;
    }

    public function assertResumable(string $token): void
    {
        if (preg_match('/^[a-f0-9]{32}$/D', $token) !== 1
            || !$this->lspUploadsStorage->fileExists($this->path($token))
        ) {
            throw new InvalidDraftSubmissionException();
        }
    }

    public function hash(string $token): string
    {
        return $this->lspUploadsStorage->checksum($this->path($token), ['checksum_algo' => 'sha1']);
    }

    public function size(string $token): int
    {
        return $this->lspUploadsStorage->fileSize($this->path($token));
    }

    public function promoteTo(string $token, string $location): void
    {
        $this->lspUploadsStorage->move($this->path($token), $location);
    }

    private function path(string $token): string
    {
        return 'drafts/' . $token;
    }
}
