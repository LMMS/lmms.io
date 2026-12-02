<?php

declare(strict_types=1);

namespace App\Lsp\Plugin;

enum PluginKind: string
{
    case Instrument = 'instrument';
    case Effect = 'effect';
}
