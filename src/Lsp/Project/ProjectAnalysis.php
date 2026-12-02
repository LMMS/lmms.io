<?php

declare(strict_types=1);

namespace App\Lsp\Project;

use App\Lsp\File\File;
use App\Lsp\Plugin\Plugin;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProjectAnalysisRepository::class)]
#[ORM\Table(name: 'project_analyses')]
class ProjectAnalysis
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $lmmsVersion;

    #[ORM\Column(length: 10, enumType: Renderability::class)]
    private Renderability $renderability;

    /** @var list<RenderIssue> */
    #[ORM\Column(type: 'json', enumType: RenderIssue::class)]
    private array $renderIssues;

    /** @var Collection<int, Plugin> */
    #[ORM\ManyToMany(targetEntity: Plugin::class)]
    #[ORM\JoinTable(name: 'project_analysis_plugins')]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(onDelete: 'CASCADE')]
    private Collection $plugins;

    #[ORM\Column]
    private int $analyzerVersion;

    #[ORM\Column]
    private \DateTimeImmutable $analyzedAt;

    /**
     * @param list<Plugin> $plugins
     */
    public function __construct(
        #[ORM\OneToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private File $file,
        ProjectFindings $findings,
        array $plugins,
    ) {
        $this->plugins = new ArrayCollection();
        $this->record($findings, $plugins);
    }

    /**
     * @param list<Plugin> $plugins
     */
    public function record(ProjectFindings $findings, array $plugins): void
    {
        $this->lmmsVersion     = $findings->lmmsVersion;
        $this->renderIssues    = $findings->renderIssues;
        $this->renderability   = Renderability::of($findings->renderIssues);
        $this->analyzerVersion = ProjectAnalyzer::VERSION;
        $this->analyzedAt      = new \DateTimeImmutable();

        $this->plugins->clear();
        foreach ($plugins as $plugin) {
            $this->plugins->add($plugin);
        }
    }

    public function isCurrent(): bool
    {
        return $this->analyzerVersion >= ProjectAnalyzer::VERSION;
    }

    public function getFile(): File
    {
        return $this->file;
    }

    public function getLmmsVersion(): ?string
    {
        return $this->lmmsVersion;
    }

    public function getRenderability(): Renderability
    {
        return $this->renderability;
    }

    /**
     * @return list<RenderIssue>
     */
    public function getRenderIssues(): array
    {
        return $this->renderIssues;
    }

    /**
     * @return list<Plugin>
     */
    public function getPlugins(): array
    {
        return array_values($this->plugins->toArray());
    }

    public function getAnalyzedAt(): \DateTimeImmutable
    {
        return $this->analyzedAt;
    }
}
