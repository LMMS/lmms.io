<?php

declare(strict_types=1);

namespace App\Lsp\Draft;

use App\Lsp\Category\AllowedExtensionRepository;
use App\Lsp\File\File;
use App\Lsp\Upload\Filename;
use App\Lsp\Upload\UploadStorage;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RequestStack;

final readonly class DraftStore
{
    private const SESSION_KEY = 'lsp_drafts';

    public function __construct(
        private AllowedExtensionRepository $allowedExtensions,
        private UploadStorage $uploads,
        private RequestStack $requestStack,
    ) {}

    /**
     * @throws UnsupportedFileTypeException
     */
    public function open(UploadedFile $upload): Draft
    {
        $extension = Filename::extension($upload->getClientOriginalName());

        if (!$this->allowedExtensions->permits($extension)) {
            throw new UnsupportedFileTypeException($extension, $this->allowedExtensions->all());
        }

        $token = bin2hex(random_bytes(16));
        $stream = fopen($upload->getPathname(), 'r');
        try {
            $this->uploads->writeDraft($token, $stream);
        } finally {
            fclose($stream);
        }

        $session = $this->requestStack->getSession();
        $session->set(self::SESSION_KEY, [
            ...$session->get(self::SESSION_KEY, []),
            $token => $upload->getClientOriginalName(),
        ]);

        return new Draft($token, $upload->getClientOriginalName(), $this->uploads->draftSize($token));
    }

    public function get(string $token): ?Draft
    {
        $filename = $this->requestStack->getSession()->get(self::SESSION_KEY, [])[$token] ?? null;

        if ($filename === null || !$this->uploads->hasDraft($token)) {
            return null;
        }

        return new Draft($token, $filename, $this->uploads->draftSize($token));
    }

    public function checksum(Draft $draft): string
    {
        return $this->uploads->draftChecksum($draft->token);
    }

    public function publish(Draft $draft, File $file): void
    {
        $this->uploads->publishDraft($draft->token, $file);

        $session = $this->requestStack->getSession();
        $drafts = $session->get(self::SESSION_KEY, []);
        unset($drafts[$draft->token]);
        $session->set(self::SESSION_KEY, $drafts);
    }
}
