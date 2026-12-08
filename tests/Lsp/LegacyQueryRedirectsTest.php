<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

use PHPUnit\Framework\Attributes\DataProvider;

final class LegacyQueryRedirectsTest extends AbstractLspWebTestCase
{
    #[DataProvider('legacyRedirectProvider')]
    public function testLegacyQueryRedirects(array $query, string $expectedTarget, string $path = '/lsp'): void
    {
        $this->client->request('GET', $path, $query);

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
            'file only'          => [['file' => '5057'], '/lsp/5057'],
            'content=update'     => [['content' => 'update', 'file' => '7', 'page' => '1'], '/lsp/7'],
            'content=delete'     => [['content' => 'delete', 'file' => '9', 'sort' => 'rating'], '/lsp/9'],
            'mangled amp;file'   => [['action' => 'show', 'amp;file' => '9603', 'page' => '652'], '/lsp?page=652'],
            'stray parameter'    => [['sort' => 'rating', 'foo' => 'bar'], '/lsp?sort=rating'],
            'stray on category'  => [['page' => '3', 'file' => 'x'], '/lsp/categories/Projects?page=3', '/lsp/categories/Projects'],
            'stray on user'      => [['sort' => 'rating', 'content' => 'update'], '/lsp/users/someone?sort=rating', '/lsp/users/someone'],
        ];
    }

    public function testCleanFeedIsNotRedirected(): void
    {
        $this->client->request('GET', '/lsp', ['sort' => 'rating', 'page' => '1']);

        self::assertResponseIsSuccessful();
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
