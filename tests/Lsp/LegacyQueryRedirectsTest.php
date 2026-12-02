<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

use PHPUnit\Framework\Attributes\DataProvider;

final class LegacyQueryRedirectsTest extends AbstractLspWebTestCase
{
    #[DataProvider('legacyRedirectProvider')]
    public function testLegacyQueryRedirects(array $query, string $expectedTarget): void
    {
        $this->client->request('GET', '/lsp', $query);

        self::assertResponseRedirects($expectedTarget, 301);
    }

    public static function legacyRedirectProvider(): array
    {
        return [
            'action=show'        => [['action' => 'show', 'file' => '42'], '/lsp/42'],
            'action=register'    => [['action' => 'register'], '/lsp/register'],
            'browse category'    => [['action' => 'browse', 'category' => 'UI themes', 'sort' => 'rating'], '/lsp/categories/UI%20themes?sort=rating'],
            'browse subcategory' => [['action' => 'browse', 'category' => 'Projects', 'subcategory' => 'Blues/Jazz'], '/lsp/categories/Projects/Blues/Jazz'],
            'search category'    => [['search' => 'beat', 'category' => 'Samples'], '/lsp/categories/Samples?search=beat'],
            'browse user'        => [['action' => 'browse', 'user' => 'someone', 'page' => '2'], '/lsp/users/someone?page=2'],
            'browse'             => [['action' => 'browse', 'sort' => 'downloads'], '/lsp?sort=downloads'],
        ];
    }

    public function testIndexPhpRedirectsInOneHop(): void
    {
        $this->client->request('GET', '/lsp/index.php', ['action' => 'show', 'file' => '1170']);

        self::assertResponseRedirects('/lsp/1170', 301);
    }

    public function testIndexPhpWithoutShorthandGoesToTheFeed(): void
    {
        $this->client->request('GET', '/lsp/index.php', ['search' => 'beat']);

        self::assertResponseRedirects('http://localhost/lsp?search=beat', 301);
    }

    public function testOldDownloadPathRedirects(): void
    {
        $this->client->request('GET', '/lsp/download/5');

        self::assertResponseRedirects('http://localhost/lsp/5/download', 301);
    }

    public function testDownloadFilePhpRedirectsToTheDownload(): void
    {
        $this->client->request('GET', '/lsp/download_file.php', ['file' => '1170', 'name' => 'anything.mmpz']);

        self::assertResponseRedirects('/lsp/1170/download', 301);
    }

    public function testDownloadFilePhpWithoutFileGoesToTheFeed(): void
    {
        $this->client->request('GET', '/lsp/download_file.php');

        self::assertResponseRedirects('http://localhost/lsp', 301);
    }
}
