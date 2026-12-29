<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menù ad albero [Ticket 301]: popola il menù standard dei due pannelli con la struttura di oggi
 * (stessi gruppi, stesse pagine, stesso ordine), così al rilascio la barra laterale non cambia.
 * Le pagine oggi nascoste (shouldRegisterNavigation() a false: Gestore, Mittenti, destinatari del protocollo,
 * errori di spedizione) non vengono inserite e non compaiono nemmeno in 'Organizza menù'.
 */
return new class extends Migration
{
    /**
     * Struttura iniziale: chiave stringa = cartella, valore stringa = classe della pagina
     */
    private const MENUS = [
        'user' => [
            'App\Filament\User\Pages\CustomDashboard',
            'Protocollo' => [
                'App\Filament\User\Resources\RegistryResource',
                'App\Filament\User\Resources\DownloadEmailResource',
                'App\Filament\User\Resources\SendEmailResource',
                'App\Filament\User\Resources\ManualInsertResource',
                'App\Filament\User\Resources\DailySummaryResource',
                'App\Filament\User\Resources\ArchivedEmailResource',
            ],
            'Pec Massiva' => [
                'App\Filament\User\Resources\ShipmentResource',
                'App\Filament\User\Resources\InMailResource',
                'App\Filament\User\Resources\AttachmentResource',
            ],
            'Email' => [
                'App\Filament\User\Resources\EmailReceiveResource',
                'App\Filament\User\Resources\EmailSendResource',
            ],
            'Tabelle' => [
                'App\Filament\User\Resources\RecipientResource',
                'App\Filament\User\Resources\PecInteractionResource',
                'App\Filament\User\Resources\SignatureResource',
            ],
        ],
        'admin' => [
            'Filament\Pages\Dashboard',
            'Filament Shield' => [
                'BezhanSalleh\FilamentShield\Resources\RoleResource',
            ],
            'Parametri' => [
                'App\Filament\Resources\AccountResource',
                'App\Filament\Pages\SenderSettings',
                'App\Filament\Pages\ManageCompany',
                'App\Filament\Pages\OrganizeMenu',
            ],
            'Tabelle' => [
                'App\Filament\Resources\UserResource',
                'App\Filament\Resources\AdminTypeResource',
                'App\Filament\Resources\IstatTypeResource',
                'App\Filament\Resources\OfficeTypeResource',
                'App\Filament\Resources\ScopeTypeResource',
                'App\Filament\Resources\CityResource',
                'App\Filament\Resources\ProvinceResource',
                'App\Filament\Resources\RegionResource',
                'App\Filament\Resources\StateResource',
            ],
        ],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::MENUS as $panel => $nodes) {
            $this->insertNodes($panel, $nodes, null);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('menu_nodes')->whereNull('company_id')->delete();                                         // i nodi interni seguono le cartelle (cascade)
    }

    private function insertNodes(string $panel, array $nodes, ?int $parentId): void
    {
        $order = 0;
        $now = now();

        foreach ($nodes as $key => $value) {
            $order++;

            if (is_array($value)) {                                                                         // cartella con i suoi nodi
                $folderId = DB::table('menu_nodes')->insertGetId([
                    'panel' => $panel,
                    'company_id' => null,
                    'parent_id' => $parentId,
                    'type' => 'folder',
                    'title' => $key,
                    'item' => null,
                    'order' => $order,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $this->insertNodes($panel, $value, $folderId);

                continue;
            }

            DB::table('menu_nodes')->insert([                                                               // pagina
                'panel' => $panel,
                'company_id' => null,
                'parent_id' => $parentId,
                'type' => 'item',
                'title' => null,
                'item' => $value,
                'order' => $order,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
