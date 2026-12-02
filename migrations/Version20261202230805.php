<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202230805 extends AbstractMigration
{
    private const STOCK_PLUGINS = [
        'instrument' => [
            'audiofileprocessor' => 'AudioFileProcessor',
            'bitinvader'         => 'BitInvader',
            'carlapatchbay'      => 'Carla Patchbay',
            'carlarack'          => 'Carla Rack',
            'freeboy'            => 'FreeBoy',
            'gigplayer'          => 'GIG Player',
            'kicker'             => 'Kicker',
            'lb302'              => 'LB302',
            'lv2instrument'      => 'LV2 instrument',
            'malletsstk'         => 'Mallets',
            'monstro'            => 'Monstro',
            'nes'                => 'Nescaline',
            'opulenz'            => 'OpulenZ',
            'organic'            => 'Organic',
            'patman'             => 'PatMan',
            'sf2player'          => 'Sf2 Player',
            'sfxr'               => 'sfxr',
            'sid'                => 'SID',
            'slicert'            => 'SlicerT',
            'tripleoscillator'   => 'TripleOscillator',
            'vestige'            => 'VeSTige',
            'vibedstrings'       => 'Vibed',
            'watsyn'             => 'Watsyn',
            'xpressive'          => 'Xpressive',
            'zynaddsubfx'        => 'ZynAddSubFX',
        ],
        'effect' => [
            'amplifier'            => 'Amplifier',
            'analyzer'             => 'Spectrum Analyzer',
            'bassbooster'          => 'BassBooster',
            'bitcrush'             => 'Bitcrush',
            'compressor'           => 'Compressor',
            'crossovereq'          => 'Crossover Equalizer',
            'delay'                => 'Delay',
            'dispersion'           => 'Dispersion',
            'dualfilter'           => 'Dual Filter',
            'dynamicsprocessor'    => 'Dynamics Processor',
            'eq'                   => 'Equalizer',
            'flanger'              => 'Flanger',
            'frequencyshifter'     => 'Frequency Shifter',
            'granularpitchshifter' => 'Granular Pitch Shifter',
            'ladspaeffect'         => 'LADSPA',
            'lomm'                 => 'LOMM',
            'lv2effect'            => 'LV2 effect',
            'multitapecho'         => 'Multitap Echo',
            'oscilloscope'         => 'Oscilloscope',
            'peakcontrollereffect' => 'Peak Controller',
            'reverbsc'             => 'ReverbSC',
            'slewdistortion'       => 'Slew Distortion',
            'stereoenhancer'       => 'Stereo Enhancer',
            'stereomatrix'         => 'Stereo Matrix',
            'vectorscope'          => 'Vectorscope',
            'vsteffect'            => 'VST effect',
            'waveshaper'           => 'Waveshaper',
        ],
    ];

    public function getDescription(): string
    {
        return 'Add analyses of LSP project files and the plugins they use';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE project_analyses (id INT AUTO_INCREMENT NOT NULL, lmms_version VARCHAR(64) DEFAULT NULL, renderability VARCHAR(10) NOT NULL, render_issues JSON NOT NULL, analyzer_version INT NOT NULL, analyzed_at DATETIME NOT NULL, file_id INT NOT NULL, UNIQUE INDEX UNIQ_91C803E793CB796C (file_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE project_analyses ADD CONSTRAINT FK_91C803E793CB796C FOREIGN KEY (file_id) REFERENCES files (id) ON DELETE CASCADE');
        $this->addSql('CREATE TABLE plugins (id INT AUTO_INCREMENT NOT NULL, label VARCHAR(64) NOT NULL, stock TINYINT DEFAULT 0 NOT NULL, name VARCHAR(64) NOT NULL, kind VARCHAR(10) NOT NULL, UNIQUE INDEX UNIQ_EC85F6715E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE project_analysis_plugins (project_analysis_id INT NOT NULL, plugin_id INT NOT NULL, INDEX IDX_2BD1531EB18EF7C4 (project_analysis_id), INDEX IDX_2BD1531EEC942BCF (plugin_id), PRIMARY KEY (project_analysis_id, plugin_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE project_analysis_plugins ADD CONSTRAINT FK_2BD1531EB18EF7C4 FOREIGN KEY (project_analysis_id) REFERENCES project_analyses (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE project_analysis_plugins ADD CONSTRAINT FK_2BD1531EEC942BCF FOREIGN KEY (plugin_id) REFERENCES plugins (id) ON DELETE CASCADE');

        foreach (self::STOCK_PLUGINS as $kind => $plugins) {
            foreach ($plugins as $name => $label) {
                $this->addSql(
                    'INSERT INTO plugins (name, label, kind, stock) VALUES (:name, :label, :kind, 1)',
                    ['name' => $name, 'label' => $label, 'kind' => $kind],
                );
            }
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE project_analysis_plugins');
        $this->addSql('DROP TABLE plugins');
        $this->addSql('DROP TABLE project_analyses');
    }
}
