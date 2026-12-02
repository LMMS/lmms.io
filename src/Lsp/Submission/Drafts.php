<?php

declare(strict_types=1);

namespace App\Lsp\Submission;

use App\Lsp\Category\AllowedExtensionRepository;
use App\Lsp\Upload\Filename;
use League\Flysystem\FilesystemOperator;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RequestStack;

final readonly class Drafts
{
    private const SESSION_KEY = 'lsp_drafts';

    public function __construct(
        private AllowedExtensionRepository $allowedExtensions,
        private FilesystemOperator $lspUploadsStorage,
        private RequestStack $requestStack,
    ) {}

    public function open(UploadedFile $upload): string
    {
        $extension = Filename::extension($upload->getClientOriginalName());

        if (!$this->allowedExtensions->permits($extension)) {
            throw new UnsupportedFileTypeException($extension, $this->allowedExtensions->all());
        }

        $token = bin2hex(random_bytes(16));
        $stream = fopen($upload->getPathname(), 'r');
        try {
            $this->lspUploadsStorage->writeStream($this->path($token), $stream);
        } finally {
            fclose($stream);
        }

        $session = $this->requestStack->getSession();
        $session->set(self::SESSION_KEY, [
            ...$session->get(self::SESSION_KEY, []),
            $token => $upload->getClientOriginalName(),
        ]);

        return $token;
    }

    /**
     * @return string the draft's original filename
     *
     * @throws InvalidDraftSubmissionException when this session didn't open the draft or it's gone
     */
    public function resume(string $token): string
    {
        $filename = $this->requestStack->getSession()->get(self::SESSION_KEY, [])[$token] ?? null;

        if ($filename === null || !$this->lspUploadsStorage->fileExists($this->path($token))) {
            throw new InvalidDraftSubmissionException();
        }

        return $filename;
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

        $session = $this->requestStack->getSession();
        $drafts = $session->get(self::SESSION_KEY, []);
        unset($drafts[$token]);
        $session->set(self::SESSION_KEY, $drafts);
    }

    private function path(string $token): string
    {
        return 'drafts/' . $token;
    }
}
