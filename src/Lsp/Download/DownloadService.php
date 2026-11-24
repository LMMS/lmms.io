<?php

declare(strict_types=1);

namespace App\Lsp\Download;

use App\Lsp\Project\Project;
use App\Lsp\Project\ProjectRepository;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

final class DownloadService
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly string $lspDataDir,
    ) {}

    /**
     * Browser download: looks up the project by id, optionally bumps the
     * popularity counter, and streams the blob as an attachment. Returns
     * null when either the row or the on-disk blob is missing.
     */
    public function serveById(int $id, bool $countDownload): ?BinaryFileResponse
    {
        $project = $this->projects->find($id);

        return $project !== null ? $this->build($project, $countDownload) : null;
    }

    /**
     * LMMS desktop client download: looks up by content hash. Counting is
     * exposed as a parameter so the asymmetry vs serveById is explicit
     * rather than hidden in two different controller paths.
     */
    public function serveByHash(string $hash, bool $countDownload): ?BinaryFileResponse
    {
        $project = $this->projects->findOneByHash($hash);

        return $project !== null ? $this->build($project, $countDownload) : null;
    }

    private function build(Project $project, bool $countDownload): ?BinaryFileResponse
    {
        $path = $this->lspDataDir . '/' . $project->getId();

        if (!file_exists($path)) {
            return null;
        }

        if ($countDownload) {
            $this->projects->incrementDownloads($project);
        }

        $response = new BinaryFileResponse($path);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $project->getFilename());

        return $response;
    }
}
