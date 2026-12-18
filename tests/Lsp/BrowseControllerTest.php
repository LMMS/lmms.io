<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

use App\Lsp\Project\AnalyzeProject;
use League\Flysystem\FilesystemOperator;
use Symfony\Component\Messenger\MessageBusInterface;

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

    public function testFiltersByPlugins(): void
    {
        $zynAndKicker = $this->analyzedProject('zynaddsubfx', 'kicker');
        $zynOnly = $this->analyzedProject('zynaddsubfx');

        $crawler = $this->client->request('GET', '/lsp/users/lsptest');
        self::assertSelectorExists('#filters[hidden]');
        self::assertSelectorExists('.lsp-filter-toggle[aria-expanded="false"]');
        self::assertSame('2', $crawler->filter('input[value=zynaddsubfx]')->closest('label')->filter('.lsp-count')->text());
        self::assertSame('1', $crawler->filter('input[value=kicker]')->closest('label')->filter('.lsp-count')->text());

        $this->client->request('GET', '/lsp/users/lsptest?plugins[]=zynaddsubfx&plugins[]=kicker');
        self::assertSelectorExists(sprintf('a[href="/lsp/%d"]', $zynAndKicker));
        self::assertSelectorNotExists(sprintf('a[href="/lsp/%d"]', $zynOnly));
        self::assertSelectorExists('#filters:not([hidden]) input[value=kicker][checked]');
        self::assertSelectorTextContains('.lsp-filter-toggle .lsp-count', '2');

        $crawler = $this->client->request('GET', '/lsp/users/lsptest?plugins=kicker');
        self::assertSame('1', $crawler->filter('input[value=zynaddsubfx]')->closest('label')->filter('.lsp-count')->text());

        $this->client->request('GET', '/lsp/users/lsptest?plugins=zynaddsubfx');
        self::assertSelectorExists(sprintf('a[href="/lsp/%d"]', $zynAndKicker));
        self::assertSelectorExists(sprintf('a[href="/lsp/%d"]', $zynOnly));

        $this->client->request('GET', '/lsp/users/lsptest?plugins[]=organic');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.lsp-empty', 'Nothing uses all of these plugins.');
        self::assertSelectorExists('input[value=organic][checked]');

        $this->uploads()->delete((string) $zynAndKicker);
        $this->uploads()->delete((string) $zynOnly);
    }

    public function testFilePageListsPlugins(): void
    {
        $id = $this->analyzedProject('zynaddsubfx', 'kicker');
        [$category] = $this->fileCategory($id);

        $crawler = $this->client->request('GET', '/lsp/' . $id);

        self::assertSelectorTextContains('.lsp-project-version', '1.2.2');
        self::assertSelectorTextContains('.lsp-project section:nth-child(2) .lsp-panel-title', 'Instruments');
        self::assertCount(2, $crawler->filter('.lsp-project li'));
        self::assertSelectorExists(sprintf('.lsp-project a[href="/lsp/categories/%s?plugins=kicker"]', rawurlencode($category)));

        $this->uploads()->delete((string) $id);
    }

    public function testFilePageHidesPluginsWithoutAnalysis(): void
    {
        $id = $this->createTestFile();

        $this->client->request('GET', '/lsp/' . $id);

        self::assertSelectorNotExists('.lsp-project');

        $this->deleteTestFile($id);
    }

    public function testHidesPluginFilterWithoutAnalyzedFiles(): void
    {
        $this->client->request('GET', '/lsp/users/lsptest');

        self::assertSelectorExists('#filters select[name=license]');
        self::assertSelectorNotExists('#filters input[name="plugins[]"]');
    }

    public function testFiltersByLicense(): void
    {
        $bsd = $this->createTestFile();
        $cc0 = $this->createTestFile();
        $this->setLicense($bsd, 'BSD');
        $this->setLicense($cc0, 'No Rights Reserved (CC0)');

        $crawler = $this->client->request('GET', '/lsp/users/lsptest');
        self::assertSelectorExists('#filters[hidden]');
        self::assertSame('BSD (1)', $crawler->filter('#filters option[value=BSD]')->text());

        $crawler = $this->client->request('GET', '/lsp/users/lsptest?license=BSD');
        self::assertSelectorExists(sprintf('a[href="/lsp/%d"]', $bsd));
        self::assertSelectorNotExists(sprintf('a[href="/lsp/%d"]', $cc0));
        self::assertSelectorExists('#filters:not([hidden]) option[value=BSD][selected]');
        self::assertSelectorTextContains('.lsp-filter-toggle .lsp-count', '1');
        self::assertSame('No Rights Reserved (CC0) (1)', $crawler->filter('#filters option[value="No Rights Reserved (CC0)"]')->text());

        $this->client->request('GET', '/lsp/users/lsptest?license=Artistic+License+2.0');
        self::assertSelectorTextContains('.lsp-empty', 'Nothing here under this license.');
        self::assertSelectorExists('#filters option[value="Artistic License 2.0"][selected]');

        $this->deleteTestFile($bsd);
        $this->deleteTestFile($cc0);
    }

    public function testSortsByTotalDownloadsInEitherOrder(): void
    {
        $few = $this->createTestFile();
        $many = $this->createTestFile();
        $this->connection->executeStatement('UPDATE files SET downloads = 3 WHERE id = :id', ['id' => $few]);
        $this->connection->executeStatement('UPDATE files SET downloads = 30 WHERE id = :id', ['id' => $many]);

        $this->assertListedInOrder('/lsp/users/lsptest?sort=total_downloads', $many, $few);
        self::assertSelectorExists('.lsp-sort-link.active[href="/lsp/users/lsptest?sort=total_downloads&order=asc"]');

        $this->assertListedInOrder('/lsp/users/lsptest?sort=total_downloads&order=asc', $few, $many);
        self::assertSelectorExists('.lsp-sort-link.active[href="/lsp/users/lsptest?sort=total_downloads"]');
        self::assertSelectorExists('.lsp-sort-link[href="/lsp/users/lsptest?sort=date"]');

        $this->deleteTestFile($few);
        $this->deleteTestFile($many);
    }

    private function assertListedInOrder(string $url, int $first, int $second): void
    {
        $ids = $this->client->request('GET', $url)
            ->filter('.lsp-feed a.stretched-link')
            ->each(static fn ($link) => (int) basename($link->attr('href')));

        self::assertLessThan(array_search($second, $ids, true), array_search($first, $ids, true));
    }

    private function setLicense(int $fileId, string $license): void
    {
        $this->connection->executeStatement(
            'UPDATE files SET license_id = (SELECT id FROM licenses WHERE name = :license) WHERE id = :id',
            ['license' => $license, 'id' => $fileId],
        );
    }

    private function analyzedProject(string ...$instruments): int
    {
        $id = $this->createTestFile();
        $tracks = implode('', array_map(
            static fn (string $name) => sprintf('<track type="0"><instrumenttrack><instrument name="%s"/></instrumenttrack></track>', $name),
            $instruments,
        ));
        $this->uploads()->write((string) $id, ProjectAnalyzerTest::qCompress(
            '<?xml version="1.0"?><lmms-project creatorversion="1.2.2" type="song"><song><trackcontainer>' . $tracks . '</trackcontainer></song></lmms-project>',
        ));
        self::getContainer()->get(MessageBusInterface::class)->dispatch(new AnalyzeProject($id));

        return $id;
    }

    private function uploads(): FilesystemOperator
    {
        return self::getContainer()->get('lsp.uploads.storage');
    }
}
