<?php

namespace App\Models;

use App\Enums\MenuNodeType;
use App\Services\MenuTree;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SolutionForest\FilamentTree\Concern\ModelTree;

/**
 * Nodo del menù ad albero della barra laterale [Ticket 301]: una cartella o una pagina del gestionale.
 * Il primo livello ha parent_id NULL (il plugin filament-tree di suo userebbe -1, incompatibile con la chiave esterna).
 */
class MenuNode extends Model
{
    use ModelTree;

    protected $fillable = [
        'panel',
        'company_id',
        'parent_id',
        'type',
        'title',
        'item',
        'label',
        'icon',
        'order',
    ];

    protected $casts = [
        'type' => MenuNodeType::class,
    ];

    protected static function booted(): void
    {
        static::saved(fn (MenuNode $node) => MenuTree::forget($node->panel, $node->company_id));      // la barra laterale rilegge l'albero
        static::deleted(fn (MenuNode $node) => MenuTree::forget($node->panel, $node->company_id));
    }

    public static function defaultParentKey()
    {
        return null;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(MenuNode::class, 'parent_id');
    }

    public function isFolder(): bool
    {
        return $this->type === MenuNodeType::FOLDER;
    }

    /**
     * Nodi di un menù: quello standard del pannello ($companyId NULL) o quello di un'azienda
     */
    public function scopeOfMenu(Builder $query, string $panel, ?int $companyId = null): Builder
    {
        return $query->where('panel', $panel)
            ->when(
                $companyId,
                fn (Builder $q) => $q->where('company_id', $companyId),
                fn (Builder $q) => $q->whereNull('company_id'),
            );
    }

    /**
     * Titolo mostrato nell'albero: quello della cartella o l'etichetta di menù della pagina
     */
    public function getDisplayTitle(): string
    {
        if ($this->isFolder()) {
            return (string) $this->title;
        }

        if (filled($this->label)) {
            return $this->label;
        }

        return MenuTree::itemLabel($this->item) ?? ($this->item . ' (pagina non trovata)');
    }

    /**
     * Icona mostrata nell'albero: quella scelta per il menù o quella della pagina
     */
    public function getDisplayIcon(): string
    {
        if ($this->isFolder()) {
            return 'heroicon-o-folder';
        }

        return $this->icon ?: (MenuTree::itemIcon($this->item) ?? 'heroicon-o-document');
    }
}
