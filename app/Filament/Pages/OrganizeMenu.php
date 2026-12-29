<?php

namespace App\Filament\Pages;

use App\Enums\MenuNodeType;
use App\Models\MenuNode;
use App\Services\MenuTree;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Url;
use SolutionForest\FilamentTree\Actions\EditAction;
use SolutionForest\FilamentTree\Pages\TreePage;

/**
 * Organizza menù [Ticket 301]: l'amministratore decide la struttura ad albero della barra laterale
 * dei pannelli (cartelle annidate, posizione e ordine delle pagine) trascinando le righe.
 * Modifica il menù standard di ogni pannello (company_id NULL); i menù per azienda sono predisposti
 * in menu_nodes e in MenuTree ma non ancora gestiti da qui.
 */
class OrganizeMenu extends TreePage
{
    use HasPageShield;                                                                                      // accesso con il permesso page_OrganizeMenu (ruoli di Shield)

    protected static string $model = MenuNode::class;

    protected static string $view = 'filament.pages.organize-menu';

    protected static ?string $navigationIcon = 'heroicon-o-bars-3-bottom-left';

    protected static ?string $navigationGroup = 'Parametri';

    protected static ?string $navigationLabel = 'Organizza menù';

    protected static ?string $title = 'Organizza menù';

    protected static ?string $slug = 'organizza-menu';

    protected static int $maxDepth = 10;

    /**
     * Pannelli di cui si organizza il menù: id => etichetta
     */
    public const PANELS = [
        'user' => 'Pannello utente',
        'admin' => 'Pannello admin',
    ];

    #[Url]
    public string $menu = 'user';

    public function mount(): void
    {
        if (! array_key_exists($this->menu, self::PANELS)) {
            $this->menu = 'user';
        }
    }

    protected function getTreeQuery(): Builder
    {
        return MenuNode::query()->ofMenu($this->menu);
    }

    public function getTreeRecordTitle(?Model $record = null): string
    {
        return $record?->getDisplayTitle() ?? '';
    }

    public function getTreeRecordIcon(?Model $record = null): ?string
    {
        return $record?->getDisplayIcon();
    }

    public function getNodeCollapsedState(?Model $record = null): bool
    {
        return true;                                                                                        // l'albero si apre chiuso: si espande cartella per cartella o con 'Espandi tutto'
    }

    /**
     * Una pagina non può contenere altre voci: solo le cartelle si annidano
     */
    public function updateTree(?array $list = null): array
    {
        if ($list && $this->hasItemWithChildren($list, $this->getTreeQuery()->pluck('type', 'id')->all())) {
            Notification::make()
                ->danger()
                ->title('Spostamento non salvato')
                ->body('Una pagina non può contenere altre voci: spostala dentro una cartella.')
                ->send();

            $this->dispatch('refreshTree');

            return ['reload' => true];
        }

        return parent::updateTree($list);
    }

    protected function getActions(): array
    {
        $panelActions = collect(self::PANELS)
            ->map(fn (string $label, string $panel) => Action::make('menu_' . $panel)
                ->label($label)
                ->color($this->menu === $panel ? 'primary' : 'gray')
                ->outlined($this->menu !== $panel)
                ->url(static::getUrl(['menu' => $panel])))
            ->values()
            ->all();

        return [...$panelActions, ...parent::getActions()];
    }

    protected function hasDeleteAction(): bool
    {
        return true;
    }

    protected function afterConfiguredCreateAction(CreateAction $action): CreateAction
    {
        return $action
            ->label('Aggiungi')
            ->modalHeading('Aggiungi al menù')
            ->createAnother(false)
            ->mutateFormDataUsing(function (array $data): array {
                $isFolder = $data['type'] === MenuNodeType::FOLDER->value;

                return [
                    ...$data,
                    'panel' => $this->menu,
                    'company_id' => null,
                    'title' => $isFolder ? $data['title'] : null,
                    'item' => $isFolder ? null : $data['item'],
                    'label' => $isFolder ? null : ($data['label'] ?? null),
                    'icon' => $isFolder ? null : $this->customIcon($data['icon'] ?? null, $data['item']),
                ];
            });
    }

    protected function afterConfiguredEditAction(EditAction $action): EditAction
    {
        return $action
            ->label('Modifica')
            ->icon('heroicon-m-pencil')
            ->modalHeading(fn (MenuNode $record): string => $record->isFolder() ? 'Modifica la cartella' : 'Modifica la voce di menù')
            ->mutateRecordDataUsing(fn (array $data, MenuNode $record): array => $record->isFolder()     // la tendina mostra già scelta l'icona attuale, anche quella della pagina
                ? $data
                : [...$data, 'icon' => $data['icon'] ?: MenuTree::itemIcon($data['item'])])
            ->using(function (MenuNode $record, array $data): MenuNode {
                if (! $record->isFolder()) {
                    $data['icon'] = $this->customIcon($data['icon'] ?? null, $data['item'] ?? $record->item);
                }

                $record->fill($data);

                if ($record->isDirty('parent_id')) {
                    $record->order = 0;                                                                     // in un'altra cartella va in fondo (lo calcola ModelTree al salvataggio)
                }

                $record->save();

                return $record;
            });
    }

    protected function getCreateFormSchema(): array
    {
        return [
            ToggleButtons::make('type')
                ->label('Cosa aggiungere')
                ->options(MenuNodeType::class)
                ->default(MenuNodeType::FOLDER->value)
                ->inline()
                ->live()
                ->required(),
            $this->folderTitleField()
                ->visible(fn (Get $get): bool => $get('type') === MenuNodeType::FOLDER->value),
            ...array_map(
                fn ($field) => $field->visible(fn (Get $get): bool => $get('type') === MenuNodeType::ITEM->value),
                $this->itemFields(),
            ),
            $this->parentField(),
        ];
    }

    protected function getEditFormSchema(): array
    {
        $isFolder = fn (?MenuNode $record): bool => (bool) $record?->isFolder();

        return [
            $this->folderTitleField()
                ->visible($isFolder),
            ...array_map(
                fn ($field) => $field->hidden($isFolder),
                $this->itemFields(),
            ),
            $this->parentField(),
        ];
    }

    private function folderTitleField(): TextInput
    {
        return TextInput::make('title')
            ->label('Nome della cartella')
            ->maxLength(255)
            ->required();
    }

    /**
     * Campi di una pagina: quale pagina, e nome e icona solo per il menù
     */
    private function itemFields(): array
    {
        return [
            Select::make('item')
                ->label('Pagina')
                ->options(fn (Get $get): array => collect(array_filter([
                    ...$this->getUnplacedItems(),
                    $get('item') => MenuTree::itemLabel($get('item')),                                     // in modifica, la pagina attuale
                ]))
                    ->map(fn (string $label, string $class): string => $this->itemOptionHtml($class, $label))  // icona, nome e tra parentesi la resource o la pagina di Filament
                    ->all())
                ->allowHtml()
                ->getSearchResultsUsing(fn (string $search, Get $get): array => collect(array_filter([       // si cerca sul testo, non sull'svg dell'icona
                    ...$this->getUnplacedItems(),
                    $get('item') => MenuTree::itemLabel($get('item')),
                ]))
                    ->filter(fn (string $label, string $class): bool => str_contains(
                        mb_strtolower($label . ' (' . class_basename($class) . ')'),
                        mb_strtolower(trim($search))
                    ))
                    ->map(fn (string $label, string $class): string => $this->itemOptionHtml($class, $label))
                    ->all())
                ->getOptionLabelUsing(fn (?string $value): ?string => filled($value) && filled(MenuTree::itemLabel($value))
                    ? $this->itemOptionHtml($value, MenuTree::itemLabel($value))
                    : null)
                ->searchable()
                ->live()
                ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state): void {     // l'icona non personalizzata segue la pagina scelta
                    if (blank($get('icon')) || $get('icon') === MenuTree::itemIcon($old)) {
                        $set('icon', MenuTree::itemIcon($state));
                    }
                })
                ->required()
                ->helperText('La pagina del gestionale a cui porta la voce. Sono elencate quelle non ancora presenti nel menù.'),
            TextInput::make('label')
                ->label('Nome nel menù')
                ->maxLength(255)
                ->placeholder(fn (Get $get): ?string => MenuTree::itemLabel($get('item')))
                ->helperText('Vuoto: il nome della pagina, con il contatore se la pagina ne ha uno (es. Protocollo). Con un nome scelto qui il contatore non compare.'),
            Select::make('icon')
                ->label('Icona nel menù')
                ->options(collect($this->getIconChoices())                                                  // tutte subito: aprendo la select si vedono e si scorrono
                    ->map(fn (string $label, string $icon): string => $this->iconOptionHtml($icon, $label))
                    ->all())                                                                               // un elenco fisso, non una closure: con una closure Filament ricarica le opzioni dal server a ogni apertura
                ->searchable()
                ->allowHtml()
                ->getSearchResultsUsing(fn (string $search): array => collect($this->getIconChoices())
                    ->filter(fn (string $label): bool => str_contains($label, mb_strtolower(trim($search))))
                    ->take(50)
                    ->map(fn (string $label, string $icon): string => $this->iconOptionHtml($icon, $label))
                    ->all())
                ->getOptionLabelUsing(fn (?string $value): ?string => filled($value)
                    ? $this->iconOptionHtml($value, $this->iconName($value))
                    : null)
                ->placeholder(fn (Get $get): string => filled($pageIcon = MenuTree::itemIcon($get('item')))    // come 'Nome nel menù': l'icona della pagina scelta
                    ? 'Icona della pagina: ' . $this->iconName($pageIcon)
                    : 'Icona della pagina')
                ->helperText('Proposta quella della pagina: lasciandola, la voce segue l\'icona della pagina. Si cerca per nome inglese (es. folder, user, banknotes).'),
        ];
    }

    private function parentField(): Select
    {
        return Select::make('parent_id')
            ->label('Dentro la cartella')
            ->options(fn (?MenuNode $record): array => $this->getFolderOptions($record?->isFolder() ? $record->id : null))
            ->placeholder('Primo livello')
            ->searchable();
    }

    private function iconOptionHtml(string $icon, string $label): string
    {
        try {
            $svg = svg($icon, 'h-5 w-5')->toHtml();
        } catch (\Throwable) {
            $svg = '';
        }

        return '<span style="display: inline-flex; align-items: center; gap: 0.5rem">' . $svg . e($label) . '</span>';
    }

    /**
     * Icone della select 'Icona nel menù': le Heroicons più quelle (anche di altri set) delle pagine del pannello,
     * così l'icona di ogni pagina si può mostrare già scelta. icona => nome per la ricerca
     *
     * @return array<string, string>
     */
    private function getIconChoices(): array
    {
        $pageIcons = collect(array_keys(MenuTree::candidates($this->menu)))
            ->map(fn (string $class): ?string => MenuTree::itemIcon($class))
            ->filter()
            ->unique()
            ->mapWithKeys(fn (string $icon): array => [$icon => $this->iconName($icon)])
            ->all();

        return collect([...MenuTree::iconOptions(), ...$pageIcons])->sort()->all();
    }

    /**
     * Nome leggibile di un'icona: quello delle Heroicons, oppure senza il nome del set (phosphor-house-light → house light)
     */
    private function iconName(string $icon): string
    {
        return MenuTree::iconOptions()[$icon]
            ?? str($icon)->after('-')->replaceMatches('/^[a-z]-/', '')->replace('-', ' ')->toString();
    }

    /**
     * L'icona uguale a quella della pagina non si salva: la voce continua a seguire la pagina
     */
    private function customIcon(?string $icon, ?string $item): ?string
    {
        return filled($icon) && $icon !== MenuTree::itemIcon($item) ? $icon : null;
    }

    /**
     * Opzione della select 'Pagina': icona della pagina, nome e tra parentesi la classe (resource o pagina)
     */
    private function itemOptionHtml(string $class, string $label): string
    {
        return $this->iconOptionHtml(MenuTree::itemIcon($class) ?? 'heroicon-o-document', $label . ' (' . class_basename($class) . ')');
    }

    /**
     * Pagine del pannello che non sono nel menù: classe => etichetta
     *
     * @return array<string, string>
     */
    public function getUnplacedItems(): array
    {
        $placed = $this->getTreeQuery()->where('type', MenuNodeType::ITEM->value)->pluck('item')->all();

        return collect(MenuTree::candidates($this->menu))
            ->except($placed)
            ->all();
    }

    /**
     * Cartelle del menù con il loro percorso (es. 'Tabelle › Polizze'): id => percorso.
     * $excludeId toglie una cartella e tutto il suo contenuto (una cartella non può finire dentro sé stessa)
     *
     * @return array<int, string>
     */
    protected function getFolderOptions(?int $excludeId = null): array
    {
        $folders = $this->getTreeQuery()
            ->where('type', MenuNodeType::FOLDER->value)
            ->orderBy('order')
            ->get(['id', 'parent_id', 'title']);

        $options = [];

        $walk = function (?int $parentId, string $prefix) use (&$walk, &$options, $folders, $excludeId): void {
            foreach ($folders->where('parent_id', $parentId) as $folder) {
                if ($folder->id === $excludeId) {
                    continue;
                }

                $path = $prefix . $folder->title;
                $options[$folder->id] = $path;
                $walk($folder->id, $path . ' › ');
            }
        };

        $walk(null, '');

        return $options;
    }

    /**
     * @param  array<int, array<string, mixed>>  $list  albero inviato dal trascinamento (id, children)
     * @param  array<int, MenuNodeType>  $types  tipo dei nodi per id
     */
    private function hasItemWithChildren(array $list, array $types): bool
    {
        foreach ($list as $node) {
            $children = $node['children'] ?? [];

            if (empty($children)) {
                continue;
            }

            if (($types[$node['id']] ?? null) !== MenuNodeType::FOLDER) {
                return true;
            }

            if ($this->hasItemWithChildren($children, $types)) {
                return true;
            }
        }

        return false;
    }
}
