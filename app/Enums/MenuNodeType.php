<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Tipo di nodo del menù ad albero [Ticket 301]
 */
enum MenuNodeType: string implements HasLabel
{
    case FOLDER = 'folder';
    case ITEM = 'item';

    public function getLabel(): string
    {
        return match($this) {
            self::FOLDER => 'Cartella',
            self::ITEM => 'Pagina',
        };
    }
}
