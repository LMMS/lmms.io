<?php

declare(strict_types=1);

namespace App\Lsp\Plugin;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PluginRepository::class)]
#[ORM\Table(name: 'plugins')]
class Plugin
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 64)]
    private string $label;

    #[ORM\Column(options: ['default' => false])]
    private bool $stock = false;

    public function __construct(
        #[ORM\Column(length: 64, unique: true)]
        private string $name,
        #[ORM\Column(length: 10, enumType: PluginKind::class)]
        private PluginKind $kind,
    ) {
        $this->label = $name;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getKind(): PluginKind
    {
        return $this->kind;
    }

    public function isStock(): bool
    {
        return $this->stock;
    }
}
