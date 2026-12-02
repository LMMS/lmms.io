<?php

declare(strict_types=1);

namespace App\Tests\Lsp;

use App\Lsp\Project\ProjectAnalyzer;
use App\Lsp\Project\Renderability;
use App\Lsp\Project\RenderIssue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProjectAnalyzerTest extends TestCase
{
    private ProjectAnalyzer $analyzer;

    protected function setUp(): void
    {
        $this->analyzer = new ProjectAnalyzer();
    }

    public static function qCompress(string $xml): string
    {
        return pack('N', strlen($xml)) . gzcompress($xml);
    }

    private static function song(string $body = '', string $version = '1.2.2'): string
    {
        return '<?xml version="1.0"?><!DOCTYPE lmms-project>'
            . sprintf('<lmms-project creator="LMMS" creatorversion="%s" type="song" version="1.0">', $version)
            . '<head bpm="140"/><song><trackcontainer type="song">' . $body . '</trackcontainer></song></lmms-project>';
    }

    private static function instrument(string $name, string $settings = ''): string
    {
        return sprintf('<track type="0" name="t"><instrumenttrack><instrument name="%s">%s</instrument><fxchain>', $name, $settings)
            . '</fxchain></instrumenttrack></track>';
    }

    public function testSupportsProjectExtensionsOnly(): void
    {
        self::assertTrue($this->analyzer->supports('song.mmp'));
        self::assertTrue($this->analyzer->supports('Song.MMPZ'));
        self::assertTrue($this->analyzer->supports('preset.xpf'));
        self::assertFalse($this->analyzer->supports('beat.wav'));
    }

    public function testReadsCompressedProject(): void
    {
        $findings = $this->analyzer->analyze('song.mmpz', self::qCompress(self::song(version: '1.3.0-alpha.1.518+g1a2b3c')));

        self::assertSame('1.3.0-alpha.1.518+g1a2b3c', $findings->lmmsVersion);
        self::assertSame([], $findings->renderIssues);
        self::assertSame(Renderability::Complete, Renderability::of($findings->renderIssues));
    }

    public function testReadsPlainProject(): void
    {
        $findings = $this->analyzer->analyze('song.mmp', self::song(self::instrument('tripleoscillator')));

        self::assertSame('1.2.2', $findings->lmmsVersion);
        self::assertSame([], $findings->renderIssues);
    }

    public function testReadsLegacyLatin1Project(): void
    {
        $xml = '<?xml version="1.0"?><!DOCTYPE multimedia-project>'
            . '<multimediaproject creator="Linux MultiMedia Studio (LMMS)" creatorversion="0.1.1-cvs20050929" type="song" version="1.0">'
            . '<head><bpm value="207"/></head><song><trackcontainer type="songeditor"><track type="0"><channeltrack name="Piste ' . "\xe9" . 'chantillon">'
            . '<tripleoscillator userwavefile1=""/></channeltrack></track></trackcontainer></song></multimediaproject>';

        $findings = $this->analyzer->analyze('test1.mmp', $xml);

        self::assertSame('0.1.1-cvs20050929', $findings->lmmsVersion);
        self::assertSame([], $findings->renderIssues);
        self::assertSame(['tripleoscillator'], $findings->instruments);
    }

    public function testListsPluginsOnce(): void
    {
        $body = self::instrument('tripleoscillator') . self::instrument('zynaddsubfx') . self::instrument('tripleoscillator')
            . '<track type="0"><instrumenttrack><instrument name="kicker"/><fxchain>'
            . '<effect name="reverbsc"/><effect name="eq"/><effect name="reverbsc"/></fxchain></instrumenttrack></track>';

        $findings = $this->analyzer->analyze('song.mmp', self::song($body));

        self::assertSame(['tripleoscillator', 'zynaddsubfx', 'kicker'], $findings->instruments);
        self::assertSame(['reverbsc', 'eq'], $findings->effects);
    }

    public function testUsesCurrentNamesOfRenamedPlugins(): void
    {
        $body = self::instrument('papu') . self::instrument('OPL2')
            . '<track type="0"><instrumenttrack><instrument name="kicker"/><fxchain><effect name="spectrumanalyzer"/></fxchain></instrumenttrack></track>'
            . '<track type="0"><channeltrack><pluckedstringsynth/><lb303/><fxchain/></channeltrack></track>';

        $findings = $this->analyzer->analyze('song.mmp', self::song($body));

        self::assertSame(['freeboy', 'opulenz', 'kicker', 'vibedstrings', 'lb302'], $findings->instruments);
        self::assertSame(['analyzer'], $findings->effects);
    }

    public function testReadsPreset(): void
    {
        $xml = '<?xml version="1.0"?><!DOCTYPE lmms-project><lmms-project creatorversion="1.2.2" type="instrumenttracksettings">'
            . '<head/><instrumenttracksettings name="Bass"><instrumenttrack><instrument name="lb302"/>'
            . '<fxchain><effect name="bitcrush"/></fxchain></instrumenttrack></instrumenttracksettings></lmms-project>';

        $findings = $this->analyzer->analyze('bass.xpf', $xml);

        self::assertSame(['lb302'], $findings->instruments);
        self::assertSame(['bitcrush'], $findings->effects);
        self::assertSame([RenderIssue::NotASong], $findings->renderIssues);
    }

    public function testMissingVersionIsNull(): void
    {
        $findings = $this->analyzer->analyze('song.mmp', '<?xml version="1.0"?><lmms-project type="song"/>');

        self::assertNull($findings->lmmsVersion);
        self::assertSame([], $findings->renderIssues);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function unreadable(): iterable
    {
        yield 'gzip instead of qCompress' => ['song.mmpz', gzencode(self::song())];
        yield 'truncated' => ['song.mmpz', substr(self::qCompress(self::song()), 0, 20)];
        yield 'empty' => ['song.mmpz', ''];
        yield 'not xml' => ['song.mmp', 'not xml at all'];
    }

    #[DataProvider('unreadable')]
    public function testUnreadableProjectIsImpossible(string $filename, string $data): void
    {
        $findings = $this->analyzer->analyze($filename, $data);

        self::assertNull($findings->lmmsVersion);
        self::assertSame([RenderIssue::Unreadable], $findings->renderIssues);
        self::assertSame(Renderability::Impossible, Renderability::of($findings->renderIssues));
    }

    public function testNonSongIsImpossible(): void
    {
        $findings = $this->analyzer->analyze('x.mmp', '<?xml version="1.0"?><lmms-project creatorversion="1.2.2" type="instrumenttracksettings"/>');

        self::assertSame([RenderIssue::NotASong], $findings->renderIssues);
        self::assertSame(Renderability::Impossible, Renderability::of($findings->renderIssues));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function externalPlugins(): iterable
    {
        yield 'VST instrument' => [self::instrument('vestige', '<vestige plugin="C:/VST/Synth1.dll"/>')];
        yield 'LV2 instrument' => [self::instrument('lv2instrument')];
        yield 'Carla' => [self::instrument('carlarack')];
        yield 'VST effect' => ['<track type="0"><instrumenttrack><instrument name="kicker"/><fxchain><effect name="vsteffect"/></fxchain></instrumenttrack></track>'];
    }

    #[DataProvider('externalPlugins')]
    public function testExternalPluginsAreIncomplete(string $body): void
    {
        $findings = $this->analyzer->analyze('song.mmp', self::song($body));

        self::assertSame([RenderIssue::ExternalPlugins], $findings->renderIssues);
        self::assertSame(Renderability::Incomplete, Renderability::of($findings->renderIssues));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function externalFiles(): iterable
    {
        yield 'absolute unix sample' => [self::instrument('audiofileprocessor', '<audiofileprocessor src="/home/me/kick.wav"/>')];
        yield 'absolute windows sample' => [self::instrument('audiofileprocessor', '<audiofileprocessor src="C:/Users/me/kick.wav"/>')];
        yield 'user sample' => ['<track type="2"><sampletrack/><sampleclip pos="0" src="usersample:loop.ogg"/></track>'];
        yield 'soundfont' => [self::instrument('sf2player', '<sf2player src="usersoundfont:piano.sf2"/>')];
        yield 'old sample clip' => ['<track type="2"><sampletrack/><sampletco pos="0" src="D:\\loops\\a.wav"/></track>'];
    }

    #[DataProvider('externalFiles')]
    public function testExternalFilesAreIncomplete(string $body): void
    {
        $findings = $this->analyzer->analyze('song.mmp', self::song($body));

        self::assertSame([RenderIssue::ExternalFiles], $findings->renderIssues);
        self::assertSame(Renderability::Incomplete, Renderability::of($findings->renderIssues));
    }

    public function testBundledAndEmbeddedFilesAreFine(): void
    {
        $body = self::instrument('audiofileprocessor', '<audiofileprocessor src="drums/kick01.ogg"/>')
            . self::instrument('audiofileprocessor', '<audiofileprocessor src="factorysample:bassloops/briff01.ogg"/>')
            . self::instrument('audiofileprocessor', '<audiofileprocessor src="" sampledata="UklGRg=="/>')
            . '<track type="2"><sampletrack/><sampleclip pos="0" src="" data="UklGRg=="/></track>';

        self::assertSame([], $this->analyzer->analyze('song.mmp', self::song($body))->renderIssues);
    }

    public function testReportsEveryIssueOnce(): void
    {
        $body = self::instrument('vestige') . self::instrument('vestige')
            . self::instrument('audiofileprocessor', '<audiofileprocessor src="/a.wav"/>')
            . self::instrument('audiofileprocessor', '<audiofileprocessor src="/b.wav"/>');

        self::assertSame(
            [RenderIssue::ExternalPlugins, RenderIssue::ExternalFiles],
            $this->analyzer->analyze('song.mmp', self::song($body))->renderIssues,
        );
    }

    public function testRejectsDecompressionBomb(): void
    {
        $deflate = deflate_init(ZLIB_ENCODING_DEFLATE);
        $data = pack('N', 17 * 1024 * 1024) . deflate_add($deflate, '<?xml version="1.0"?><lmms-project type="song"><!--');
        for ($i = 0; $i < 17; $i++) {
            $data .= deflate_add($deflate, str_repeat('a', 1024 * 1024));
        }
        $data .= deflate_add($deflate, '--></lmms-project>', ZLIB_FINISH);

        self::assertSame([RenderIssue::Unreadable], $this->analyzer->analyze('song.mmpz', $data)->renderIssues);
    }
}
