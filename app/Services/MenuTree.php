<?php

namespace App\Services;

use App\Enums\MenuNodeType;
use App\Models\MenuNode;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Menù ad albero della barra laterale [Ticket 301].
 *
 * La struttura (cartelle annidate, posizione e ordine delle pagine) è in menu_nodes e si modifica da 'Organizza menù';
 * tutto il resto di una pagina (etichetta, icona, indirizzo, badge, permessi) viene dalla sua classe Filament,
 * con le stesse regole con cui Filament costruisce il menù standard.
 *
 * Le pagine visibili all'utente ma non collocate nell'albero non spariscono: vanno in fondo alla cartella
 * di primo livello che ha il nome del loro navigationGroup (creata se manca). Come fa Filament, una pagina con
 * navigationParentItem compare solo se collocata, perché altrimenti starebbe sotto la sua pagina padre.
 */
class MenuTree
{
    /**
     * Albero della barra laterale per il pannello e l'azienda correnti, già filtrato per l'utente
     *
     * @return array<int, array<string, mixed>>
     */
    public static function build(): array
    {
        $panel = Filament::getCurrentPanel();
        $available = static::availableItems($panel);
        $placed = [];

        $tree = static::branch(static::nodes($panel->getId(), Filament::getTenant()?->getKey()), null, $available, $placed);

        foreach ($available as $class => $navigationItem) {                                                // pagine non collocate
            if (isset($placed[$class]) || filled($class::getNavigationParentItem())) {
                continue;
            }

            $leaf = ['type' => MenuNodeType::ITEM->value, 'navigationItem' => $navigationItem];
            $group = $class::getNavigationGroup();

            if (blank($group)) {
                $tree[] = $leaf;
                continue;
            }

            $folderIndex = collect($tree)->search(fn (array $node) => $node['type'] === MenuNodeType::FOLDER->value && $node['label'] === $group);

            if ($folderIndex === false) {
                $tree[] = ['type' => MenuNodeType::FOLDER->value, 'key' => 'menu-group-' . $group, 'label' => $group, 'children' => []];
                $folderIndex = array_key_last($tree);
            }

            $tree[$folderIndex]['children'][] = $leaf;
        }

        return static::prune($tree);
    }

    /**
     * Nodi del menù di un pannello: quello dell'azienda se ne ha uno suo, altrimenti quello standard
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function nodes(string $panel, ?int $companyId = null): Collection
    {
        if ($companyId) {
            $own = static::cachedNodes($panel, $companyId);

            if ($own->isNotEmpty()) {
                return $own;
            }
        }

        return static::cachedNodes($panel, null);
    }

    /**
     * Indica se la pagina o resource compare nel menù del pannello e dell'azienda correnti, con le stesse
     * regole di build(): collocata nell'albero, oppure non collocata ma senza navigationParentItem.
     * I permessi dell'utente non sono controllati qui [Ticket 333]
     */
    public static function contains(string $class): bool
    {
        $panel = Filament::getCurrentPanel();

        if (! $panel || ! $class::shouldRegisterNavigation()) {
            return false;
        }

        $placed = static::nodes($panel->getId(), Filament::getTenant()?->getKey())
            ->contains(fn (array $node) => $node['item'] === $class);

        return $placed || blank($class::getNavigationParentItem());
    }

    /**
     * Da chiamare a ogni modifica di un nodo (lo fa MenuNode)
     */
    public static function forget(string $panel, ?int $companyId = null): void
    {
        Cache::forget(static::cacheKey($panel, $companyId));
    }

    /**
     * Pagine che possono stare nel menù di un pannello (quelle che Filament mostrerebbe), per 'Organizza menù'
     *
     * @return array<class-string, string> classe => etichetta
     */
    public static function candidates(string $panelId): array
    {
        return collect(static::panelComponents(Filament::getPanel($panelId)))
            ->filter(fn (string $class) => blank($class::getCluster()) && $class::shouldRegisterNavigation())
            ->mapWithKeys(fn (string $class) => [$class => static::itemLabel($class)])
            ->sort()
            ->all();
    }

    public static function itemLabel(?string $class): ?string
    {
        if (blank($class) || ! class_exists($class) || ! method_exists($class, 'getNavigationLabel')) {
            return null;
        }

        return (string) $class::getNavigationLabel();
    }

    /**
     * Icone che si possono scegliere per una pagina del menù: le Heroicons a contorno, come quelle dei menù di Filament
     *
     * @return array<string, string> nome dell'icona => nome leggibile
     */
    public static function iconOptions(): array
    {
        $path = base_path('vendor/blade-ui-kit/blade-heroicons/resources/svg');

        return collect(glob($path . '/o-*.svg') ?: [])
            ->mapWithKeys(function (string $file): array {
                $name = substr(basename($file, '.svg'), 2);

                return ['heroicon-o-' . $name => str_replace('-', ' ', $name)];
            })
            ->all();
    }

    public static function itemIcon(?string $class): ?string
    {
        if (blank($class) || ! class_exists($class) || ! method_exists($class, 'getNavigationIcon')) {
            return null;
        }

        $icon = $class::getNavigationIcon();

        return is_string($icon) ? $icon : null;
    }

    /**
     * Pagine e risorse del pannello visibili all'utente, con la loro voce di menù
     * (stesse condizioni di Resource/Page::registerNavigationItems() e di NavigationManager)
     *
     * @return array<class-string, NavigationItem>
     */
    private static function availableItems(Panel $panel): array
    {
        $items = [];

        foreach (static::panelComponents($panel) as $class) {
            if (filled($class::getCluster()) || ! $class::shouldRegisterNavigation() || ! $class::canAccess()) {
                continue;
            }

            $navigationItem = collect($class::getNavigationItems())
                ->first(fn (NavigationItem $item) => $item->isVisible() && filled($item->getUrl()));

            if ($navigationItem) {
                $items[$class] = $navigationItem;
            }
        }

        return $items;
    }

    /**
     * @return array<int, class-string>
     */
    private static function panelComponents(Panel $panel): array
    {
        return array_values(array_unique([...$panel->getPages(), ...$panel->getResources()]));
    }

    /**
     * Nodi figli di una cartella (NULL = primo livello), con le pagine trasformate nella loro voce di menù
     */
    private static function branch(Collection $nodes, ?int $parentId, array $available, array &$placed): array
    {
        return $nodes
            ->where('parent_id', $parentId)
            ->sortBy('order')
            ->map(function (array $node) use ($nodes, $available, &$placed) {
                if ($node['type'] === MenuNodeType::FOLDER->value) {
                    return [
                        'type' => MenuNodeType::FOLDER->value,
                        'key' => 'menu-' . $node['id'],
                        'label' => $node['title'],
                        'children' => static::branch($nodes, $node['id'], $available, $placed),
                    ];
                }

                $placed[$node['item']] = true;

                if (! isset($available[$node['item']])) {                                                  // pagina non visibile all'utente o non più esistente
                    return null;
                }

                $navigationItem = $available[$node['item']];

                if (filled($node['label']) || filled($node['icon'])) {                                     // nome o icona scelti per il menù
                    $navigationItem = (clone $navigationItem)
                        ->label($node['label'] ?: $navigationItem->getLabel());

                    if (filled($node['icon'])) {
                        $navigationItem->icon($node['icon'])->activeIcon(null);
                    }
                }

                return ['type' => MenuNodeType::ITEM->value, 'navigationItem' => $navigationItem];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Toglie le cartelle rimaste vuote e segna quelle che contengono la pagina aperta
     */
    private static function prune(array $nodes): array
    {
        $result = [];

        foreach ($nodes as $node) {
            if ($node['type'] === MenuNodeType::ITEM->value) {
                $result[] = $node;
                continue;
            }

            $node['children'] = static::prune($node['children']);

            if (empty($node['children'])) {
                continue;
            }

            $node['active'] = collect($node['children'])->contains(
                fn (array $child) => $child['type'] === MenuNodeType::ITEM->value
                    ? $child['navigationItem']->isActive()
                    : $child['active']
            );

            $result[] = $node;
        }

        return $result;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private static function cachedNodes(string $panel, ?int $companyId): Collection
    {
        return collect(Cache::rememberForever(
            static::cacheKey($panel, $companyId),
            fn () => MenuNode::query()
                ->ofMenu($panel, $companyId)
                ->get(['id', 'parent_id', 'type', 'title', 'item', 'label', 'icon', 'order'])
                ->map(fn (MenuNode $node) => [
                    'id' => $node->id,
                    'parent_id' => $node->parent_id,
                    'type' => $node->type->value,
                    'title' => $node->title,
                    'item' => $node->item,
                    'label' => $node->label,
                    'icon' => $node->icon,
                    'order' => $node->order,
                ])
                ->all()
        ));
    }

    private static function cacheKey(string $panel, ?int $companyId): string
    {
        return 'menu_tree.' . $panel . '.' . ($companyId ?? 'default');
    }
}
