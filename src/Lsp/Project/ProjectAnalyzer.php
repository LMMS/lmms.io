<?php

declare(strict_types=1);

namespace App\Lsp\Project;

use App\Lsp\Upload\Filename;

final class ProjectAnalyzer
{
    public const VERSION = 1;

    private const EXTENSIONS = ['mmp', 'mmpz', 'xpf'];
    private const MAX_XML_BYTES = 16 * 1024 * 1024;
    private const INFLATE_CHUNK_BYTES = 8192;
    private const MAX_VERSION_LENGTH = 64;
    private const EXTERNAL_INSTRUMENTS = ['vestige', 'lv2instrument', 'carlarack', 'carlapatchbay'];
    private const EXTERNAL_EFFECTS = ['vsteffect', 'lv2effect'];
    private const FILE_REFERENCES = '//audiofileprocessor/@src | //slicert/@src | //patman/@src | //sf2player/@src'
        . ' | //gigplayer/@src | //sampletco/@src | //sampleclip/@src';
    private const BUNDLED_PREFIXES = ['factorysample:', 'factoryprojects:', 'factorypreset:'];
    private const LEGACY_INSTRUMENTS = [
        'audiofileprocessor', 'bitinvader', 'kicker', 'lb302', 'lb303', 'organic', 'patman',
        'pluckedstringsynth', 'sf2player', 'tripleoscillator', 'vestige', 'vibedstrings',
    ];
    private const RENAMED = [
        'papu'               => 'freeboy',
        'opl2'               => 'opulenz',
        'pluckedstringsynth' => 'vibedstrings',
        'lb303'              => 'lb302',
        'spectrumanalyzer'   => 'analyzer',
    ];
    private const PLUGIN_NAME = '/^[a-z0-9_-]{1,64}$/';

    public function supports(string $filename): bool
    {
        return in_array(Filename::extension($filename), self::EXTENSIONS, true);
    }

    public function analyze(string $filename, string $data): ProjectFindings
    {
        $project = $this->parse(Filename::extension($filename) === 'mmpz' ? $this->uncompress($data) : $data);
        if ($project === null) {
            return new ProjectFindings(null, [RenderIssue::Unreadable], [], []);
        }

        $instruments = $this->instruments($project);
        $effects     = $this->pluginNames($this->values($project, '//effect/@name'));

        $issues = [];
        if ((string) $project['type'] !== 'song') {
            $issues[] = RenderIssue::NotASong;
        }
        if (array_intersect($instruments, self::EXTERNAL_INSTRUMENTS) !== [] || array_intersect($effects, self::EXTERNAL_EFFECTS) !== []) {
            $issues[] = RenderIssue::ExternalPlugins;
        }
        if ($this->referencesExternalFiles($project)) {
            $issues[] = RenderIssue::ExternalFiles;
        }

        $version = mb_substr(trim((string) $project['creatorversion']), 0, self::MAX_VERSION_LENGTH);

        return new ProjectFindings($version !== '' ? $version : null, $issues, $instruments, $effects);
    }

    private function uncompress(string $data): ?string
    {
        $inflate = inflate_init(ZLIB_ENCODING_DEFLATE);
        $xml = '';
        foreach (str_split(substr($data, 4), self::INFLATE_CHUNK_BYTES) as $chunk) {
            $output = @inflate_add($inflate, $chunk);
            if ($output === false || strlen($xml .= $output) > self::MAX_XML_BYTES) {
                return null;
            }
        }

        return inflate_get_status($inflate) === ZLIB_STREAM_END ? $xml : null;
    }

    private function parse(?string $xml): ?\SimpleXMLElement
    {
        if ($xml === null || $xml === '' || strlen($xml) > self::MAX_XML_BYTES) {
            return null;
        }

        if (!mb_check_encoding($xml, 'UTF-8')) {
            $xml = mb_scrub($xml, 'UTF-8');
        }

        $previous = libxml_use_internal_errors(true);
        $project = simplexml_load_string($xml, options: LIBXML_NONET | LIBXML_PARSEHUGE);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $project === false ? null : $project;
    }

    /**
     * @return list<string>
     */
    private function instruments(\SimpleXMLElement $project): array
    {
        $names = $this->values($project, '//instrument/@name');
        foreach ($project->xpath('//instrumenttrack[not(instrument)] | //channeltrack[not(instrument)]') ?: [] as $track) {
            foreach ($track->children() as $child) {
                $name = strtolower($child->getName());
                if (in_array($name, self::LEGACY_INSTRUMENTS, true)) {
                    $names[] = $name;
                }
            }
        }

        return $this->pluginNames($names);
    }

    /**
     * @param array<string> $names
     *
     * @return list<string>
     */
    private function pluginNames(array $names): array
    {
        $names = array_map(static fn (string $name) => self::RENAMED[$name] ?? $name, $names);

        return array_values(array_unique(array_filter(
            $names,
            static fn (string $name) => preg_match(self::PLUGIN_NAME, $name) === 1,
        )));
    }

    private function referencesExternalFiles(\SimpleXMLElement $project): bool
    {
        foreach ($this->values($project, self::FILE_REFERENCES) as $path) {
            if ($this->isExternal($path)) {
                return true;
            }
        }

        return false;
    }

    private function isExternal(string $path): bool
    {
        foreach (self::BUNDLED_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return false;
            }
        }

        return preg_match('#^(?:[a-z]{2,}:|[a-z]:[/\\\\]|[/\\\\])#i', $path) === 1;
    }

    /**
     * @return list<string>
     */
    private function values(\SimpleXMLElement $project, string $xpath): array
    {
        return array_map(
            static fn (\SimpleXMLElement $node) => strtolower(trim((string) $node)),
            $project->xpath($xpath) ?: [],
        );
    }
}
