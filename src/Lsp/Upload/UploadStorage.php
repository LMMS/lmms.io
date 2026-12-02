<?php

declare(strict_types=1);

namespace App\Lsp\Upload;

use App\Lsp\File\File;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\UnableToRetrieveMetadata;

final readonly class UploadStorage
{
    public function __construct(
        private FilesystemOperator $lspUploadsStorage,
    ) {}

    /**
     * @param resource $contents
     */
    public function writeDraft(string $token, $contents): void
    {
        $this->lspUploadsStorage->writeStream($this->draftLocation($token), $contents);
    }

    public function hasDraft(string $token): bool
    {
        return $this->lspUploadsStorage->fileExists($this->draftLocation($token));
    }

    public function draftSize(string $token): int
    {
        return $this->lspUploadsStorage->fileSize($this->draftLocation($token));
    }

    public function draftChecksum(string $token): string
    {
        return $this->lspUploadsStorage->checksum($this->draftLocation($token), ['checksum_algo' => 'sha1']);
    }

    public function publishDraft(string $token, File $file): void
    {
        $this->lspUploadsStorage->move($this->draftLocation($token), $this->location($file->getId()));
    }

    public function exists(File $file): bool
    {
        return $this->lspUploadsStorage->fileExists($this->location($file->getId()));
    }

    public function read(File $file): string
    {
        return $this->lspUploadsStorage->read($this->location($file->getId()));
    }

    /**
     * @return resource
     */
    public function readStream(File $file)
    {
        return $this->lspUploadsStorage->readStream($this->location($file->getId()));
    }

    public function size(File $file): int
    {
        return $this->lspUploadsStorage->fileSize($this->location($file->getId()));
    }

    public function mimeType(File $file): string
    {
        try {
            return $this->lspUploadsStorage->mimeType($this->location($file->getId()));
        } catch (UnableToRetrieveMetadata) {
            return 'application/octet-stream';
        }
    }

    public function lastModified(File $file): \DateTimeImmutable
    {
        return new \DateTimeImmutable('@' . $this->lspUploadsStorage->lastModified($this->location($file->getId())));
    }

    public function delete(int $fileId): void
    {
        $this->lspUploadsStorage->delete($this->location($fileId));
    }

    private function location(?int $fileId): string
    {
        return (string) $fileId;
    }

    private function draftLocation(string $token): string
    {
        return 'drafts/' . $token;
    }
}
