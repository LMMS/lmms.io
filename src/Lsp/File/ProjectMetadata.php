<?php

declare(strict_types=1);

namespace App\Lsp\File;

use App\Lsp\Upload\Filename;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;

final class ProjectMetadata
{
    public function __construct(private readonly FilesystemOperator $lspUploadsStorage) {}

    public function creatorVersion(int $fileId, string $filename): ?string
    {
        $ext = Filename::extension($filename);
        if (!in_array($ext, ['mmp', 'mmpz'], true)) {
            return null;
        }

        try {
            $data = $this->lspUploadsStorage->read((string) $fileId);
        } catch (FilesystemException) {
            return null;
        }

        $xml = $ext === 'mmpz' ? @gzdecode($data) : $data;

        if ($xml === false || $xml === '') {
            return null;
        }

        $previous = libxml_use_internal_errors(true);
        $project = simplexml_load_string($xml);
        libxml_use_internal_errors($previous);

        if ($project === false) {
            return null;
        }

        $version = (string) ($project['creatorversion'] ?? '');
        return $version !== '' ? $version : null;
    }
}
