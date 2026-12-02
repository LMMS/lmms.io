<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

final class BrowseControllerTest extends AbstractLspWebTestCase
{
    public function testIndexReturns200(): void
    {
        $this->client->request('GET', '/lsp');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.lsp-title', 'All uploads');
    }

    public function testIndexShowsLoginLinkWhenUnauthenticated(): void
    {
        $this->client->request('GET', '/lsp');

        self::assertSelectorExists('.lsp-bar a[href="/lsp/login"]');
    }

    public function testTrailingSlashRedirectsToIndex(): void
    {
        $this->client->request('GET', '/lsp/');

        self::assertResponseRedirects('http://localhost/lsp', 301);
    }

    public function testBrowseByCategory(): void
    {
        $this->client->request('GET', '/lsp/categories/Projects');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.lsp-title', 'Projects');
        self::assertSelectorExists('form.lsp-search[action="/lsp/categories/Projects"]');
    }

    public function testCategoryRailMarksTheCurrentSubcategory(): void
    {
        $fileId = $this->createTestFile();
        [$category, $subcategory] = $this->fileCategory($fileId);

        $this->client->request('GET', '/lsp/categories/' . rawurlencode($category) . '/' . $subcategory);

        self::assertSelectorTextContains('.lsp-rail-link.active', $category);
        self::assertSelectorTextContains('.lsp-rail-sub.active[aria-current="page"]', $subcategory);
        self::assertSelectorTextContains('.lsp-chip-link.active', $subcategory);
        self::assertSelectorExists(sprintf('a[href="/lsp/%d"]', $fileId));

        $this->deleteTestFile($fileId);
    }

    public function testSubcategoryNamesMayContainSlashes(): void
    {
        $this->client->request('GET', '/lsp/categories/Projects/Blues/Jazz');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.lsp-title', 'Blues/Jazz');
    }

    public function testSearch(): void
    {
        $this->client->request('GET', '/lsp', ['search' => 'test']);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.lsp-title', '"test"');
    }

    public function testSearchWithinCategoryKeepsTheCategory(): void
    {
        $fileId = $this->createTestFile();
        [$category] = $this->fileCategory($fileId);
        $filename = (string) $this->connection->fetchOne('SELECT filename FROM files WHERE id = :id', ['id' => $fileId]);

        $this->client->request('GET', '/lsp/categories/' . rawurlencode($category), ['search' => $filename]);

        self::assertSelectorTextContains('.lsp-feed-tally', '1 result');
        self::assertSelectorExists(sprintf('form.lsp-filter[action="/lsp/categories/%s"]', rawurlencode($category)));

        $this->deleteTestFile($fileId);
    }

    public function testBrowseByUser(): void
    {
        $fileId = $this->createTestFile();

        $this->client->request('GET', '/lsp/users/lsptest');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.lsp-title', 'LSP Test');
        self::assertSelectorTextContains('.lsp-feed-tally', '@lsptest');
        self::assertSelectorExists(sprintf('a[href="/lsp/%d"]', $fileId));

        $this->deleteTestFile($fileId);
    }

    public function testUnknownUserNotFound(): void
    {
        $this->client->request('GET', '/lsp/users/nobody-' . bin2hex(random_bytes(4)));

        self::assertResponseStatusCodeSame(404);
    }

    public function testShowFileNotFound(): void
    {
        $this->client->request('GET', '/lsp/999999999');

        self::assertResponseStatusCodeSame(404);
        self::assertSelectorTextContains('.lsp-title', 'Not found');
    }

    public function testShowFileReturns200(): void
    {
        $fileId = $this->createTestFile();

        $this->client->request('GET', '/lsp/' . $fileId);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.lsp-entry .lsp-title');

        $this->deleteTestFile($fileId);
    }

    /**
     * @return array{string, string} {category, subcategory}
     */
    private function fileCategory(int $fileId): array
    {
        return $this->connection->fetchNumeric(
            'SELECT c.name, s.name FROM files f JOIN categories c ON c.id = f.category_id JOIN subcategories s ON s.id = f.subcategory_id WHERE f.id = :id',
            ['id' => $fileId],
        );
    }
}
