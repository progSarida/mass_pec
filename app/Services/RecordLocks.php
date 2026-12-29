<?php

namespace App\Services;

use App\Models\RecordLock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Blocco dei record in modifica [Ticket 333]
 *
 * Chi apre un record in modifica lo blocca: gli altri utenti possono solo visualizzarlo, con i pulsanti
 * che portano alla modifica o che cambiano il record disabilitati. Lo stesso utente può aprirlo in più schede.
 * La pagina di modifica manda un segnale ogni 30 secondi; il blocco scade dopo 2 minuti senza segnale
 * o dopo 5 minuti senza attività di tastiera o mouse (e chi bloccava torna in visualizzazione).
 * I blocchi scaduti non vengono ripuliti da un processo a parte: si cancellano quando qualcuno li incontra.
 */
class RecordLocks
{
    public const HEARTBEAT_SECONDS = 30;                                                    // intervallo del segnale della pagina di modifica
    public const STALE_SECONDS = 120;                                                       // scadenza per mancato segnale
    public const IDLE_SECONDS = 300;                                                        // scadenza per inattività

    public const OK = 'ok';                                                                 // esiti di heartbeat()
    public const IDLE = 'idle';
    public const LOST = 'lost';

    /**
     * Record "padre" che bloccano anche i loro elementi collegati: se il padre è in modifica da un altro utente,
     * l'elemento non si può aprire in modifica (e non si può salvare). Modello => [relazione => descrizione]
     */
    private const PARENTS = [
        \App\Models\RegistryReceiver::class => ['registry' => 'Il protocollo del destinatario'],    // destinatari: il protocollo (tabella Destinatari della sua scheda)
        \App\Models\RegistryManage::class => ['registry' => 'Il protocollo collegato'],             // stati di gestione: il protocollo
        \App\Models\ShipmentError::class => ['shipment' => 'La spedizione dell\'errore'],           // errori: la spedizione (tabella Errori della sua scheda)
        \App\Models\ArchivedReceiver::class => ['archivedEmail' => 'L\'email archiviata'],          // destinatari: l'email archiviata
    ];

    /** @var array<string, RecordLock|null> blocchi già letti nella richiesta (i pulsanti li chiedono più volte) */
    private static array $cache = [];

    /** @var array<string, RecordLock>|null tutti i blocchi, letti con una query sola (gli elenchi chiedono il blocco di ogni riga) */
    private static ?array $all = null;

    /**
     * Blocco valido del record, di chiunque sia. Un blocco scaduto viene cancellato
     */
    public static function find(Model $record): ?RecordLock
    {
        $key = static::key($record);

        if (array_key_exists($key, static::$cache)) {
            return static::$cache[$key];
        }

        // $lock = static::query($record)->with('user')->first();
        static::$all ??= RecordLock::query()->with('user')->get()
            ->keyBy(fn (RecordLock $lock) => $lock->lockable_type . '#' . $lock->lockable_id)
            ->all();
        $lock = static::$all[$key] ?? null;

        if ($lock?->isExpired()) {
            $lock->delete();
            $lock = null;
        }

        return static::$cache[$key] = $lock;
    }

    /**
     * Blocco del record tenuto da un altro utente (null se il record è libero o è bloccato dall'utente stesso).
     * Se il record è libero si guarda anche il suo padre (PARENTS): in quel caso il blocco restituito è del padre
     */
    public static function lockedByOther(Model $record, ?int $userId = null): ?RecordLock
    {
        $userId ??= auth()->id();
        $lock = static::find($record);

        if ($lock && (int) $lock->user_id !== (int) $userId) {
            return $lock;
        }

        foreach (array_keys(static::PARENTS[get_class($record)] ?? []) as $relation) {
            if (($parent = $record->{$relation}) instanceof Model && ($parentLock = static::lockedByOther($parent, $userId))) {
                return $parentLock;
            }
        }

        return null;
    }

    /**
     * Blocca il record per l'utente, o rinnova il suo blocco. False se lo tiene un altro utente
     */
    public static function acquire(Model $record, ?int $userId = null): bool
    {
        $userId ??= auth()->id();

        if (static::lockedByOther($record, $userId)) {
            return false;
        }

        $now = now();

        try {
            $lock = static::query($record)->first();

            if ($lock) {
                $lock->update(['last_heartbeat_at' => $now, 'last_activity_at' => $now]);
            } else {
                RecordLock::create([
                    'lockable_type' => $record->getMorphClass(),
                    'lockable_id' => $record->getKey(),
                    'user_id' => $userId,
                    'locked_at' => $now,
                    'last_heartbeat_at' => $now,
                    'last_activity_at' => $now,
                ]);
            }
        } catch (UniqueConstraintViolationException) {                                    // un altro utente l'ha bloccato nello stesso istante
            static::forget($record);

            return ! static::lockedByOther($record, $userId);
        }

        static::forget($record);

        return true;
    }

    /**
     * Segnale della pagina di modifica: rinnova il blocco e, se nell'ultimo intervallo c'è stata attività,
     * anche l'ora dell'ultima attività. Restituisce OK, IDLE (blocco rilasciato per inattività)
     * o LOST (il record è ora bloccato da un altro utente)
     */
    public static function heartbeat(Model $record, ?int $userId = null, bool $active = false): string
    {
        $userId ??= auth()->id();
        $lock = static::query($record)->first();

        if (! $lock || (int) $lock->user_id !== (int) $userId) {                           // blocco rilasciato (es. da un'altra scheda) o scaduto e preso da altri
            return static::acquire($record, $userId) ? static::OK : static::LOST;
        }

        $now = now();
        $lock->last_heartbeat_at = $now;

        if ($active) {
            $lock->last_activity_at = $now;
        }

        if ($lock->isIdle()) {
            $lock->delete();
            static::forget($record);

            return static::IDLE;
        }

        $lock->save();
        static::forget($record);

        return static::OK;
    }

    /**
     * Rilascia il blocco dell'utente sul record (quello di un altro utente non viene toccato)
     */
    public static function release(Model $record, ?int $userId = null): void
    {
        static::releaseByKey($record->getMorphClass(), $record->getKey(), $userId ?? auth()->id());
        static::forget($record);
    }

    public static function releaseByKey(string $type, int|string $id, ?int $userId): void
    {
        RecordLock::query()
            ->where('lockable_type', $type)
            ->where('lockable_id', $id)
            ->where('user_id', $userId)
            ->delete();
    }

    /**
     * Motivo da mostrare all'utente, es. "In modifica da Mario Rossi dalle 10:32". Se si passa il record e il blocco
     * è di un suo padre, es. "La fattura collegata è in modifica da Mario Rossi dalle 10:32"
     */
    public static function reason(?RecordLock $lock, ?Model $record = null): string
    {
        if (! $lock) {
            return 'Il record è in modifica da un altro utente';
        }

        $since = $lock->locked_at->isToday()
            ? 'dalle ' . $lock->locked_at->format('H:i')
            : 'dal ' . $lock->locked_at->format('d/m/Y H:i');

        $who = ($lock->user?->name ?? 'un altro utente') . ' ' . $since;

        if ($record && ($lock->lockable_type !== $record->getMorphClass() || (string) $lock->lockable_id !== (string) $record->getKey())) {
            foreach (static::PARENTS[get_class($record)] ?? [] as $relation => $label) {
                $parent = $record->{$relation};

                if ($parent instanceof Model && $parent->getMorphClass() === $lock->lockable_type && (string) $parent->getKey() === (string) $lock->lockable_id) {
                    return $label . ' è in modifica da ' . $who;
                }
            }
        }

        return 'In modifica da ' . $who;
    }

    /**
     * Configura un pulsante (azione di pagina o di tabella) perché sia disabilitato, con il motivo
     * nel tooltip, quando il suo record è in modifica da un altro utente. Disponibile sui pulsanti
     * come ->disabledWhenRecordLocked() (macro registrata in AppServiceProvider).
     * $extraReason (facoltativo) riceve il record e restituisce un altro motivo di blocco, es. editDeniedReason della pagina di modifica
     */
    // public static function guardAction(object $action): object
    public static function guardAction(object $action, ?\Closure $extraReason = null): object
    {
        $reason = fn ($livewire, $record) => static::actionBlockReason($record instanceof Model ? $record : null, $livewire)
            ?? ($extraReason && $record instanceof Model ? $extraReason($record) : null);

        return $action
            // ->disabled(fn (?Model $record): bool => $record && static::lockedByOther($record))
            // ->tooltip(fn (?Model $record): ?string => $record && ($lock = static::lockedByOther($record)) ? static::reason($lock) : null)
            // ->disabled(fn (?Model $record, $livewire): bool => static::actionBlockReason($record, $livewire) !== null)
            // ->tooltip(fn (?Model $record, $livewire): ?string => static::actionBlockReason($record, $livewire))
            // $record senza tipo e con default: le azioni massive non hanno un record singolo (Filament, con il tipo Model, proverebbe a crearne uno)
            // ->disabled(fn ($livewire, $record = null): bool => static::actionBlockReason($record instanceof Model ? $record : null, $livewire) !== null)
            // ->tooltip(fn ($livewire, $record = null): ?string => static::actionBlockReason($record instanceof Model ? $record : null, $livewire))
            ->disabled(fn ($livewire, $record = null): bool => $reason($livewire, $record) !== null)
            ->tooltip(fn ($livewire, $record = null): ?string => $reason($livewire, $record))
            // ->extraAttributes(fn (?Model $record): array => $record && static::lockedByOther($record)
            //     ? ['style' => 'pointer-events: auto; cursor: not-allowed;']                 // Filament toglie gli eventi del mouse ai pulsanti disabilitati: senza, il tooltip non compare
            //     : [], merge: true);
            // Il browser non manda gli eventi del mouse a un <button disabled>, quindi il tooltip non compare:
            // si toglie l'attributo nativo e l'aspetto disabilitato si ottiene con lo stile. Il clic resta
            // senza effetto perché Filament rifiuta comunque le azioni disabilitate lato server
            // ->extraAttributes(fn (?Model $record, $livewire): array => static::actionBlockReason($record, $livewire) !== null
            // ->extraAttributes(fn ($livewire, $record = null): array => static::actionBlockReason($record instanceof Model ? $record : null, $livewire) !== null
            ->extraAttributes(fn ($livewire, $record = null): array => $reason($livewire, $record) !== null
                ? ['disabled' => false, 'style' => 'pointer-events: auto; cursor: not-allowed; opacity: 0.7;']
                : [], merge: true);
    }

    /**
     * Motivo per cui un pulsante che modifica il record va disabilitato: il record è bloccato da un altro
     * utente, oppure la pagina (visualizzazione) non ha il blocco, per esempio perché rilasciato per inattività
     */
    public static function actionBlockReason(?Model $record, mixed $livewire = null): ?string
    {
        if ($livewire instanceof \Filament\Resources\RelationManagers\RelationManager) {           // tabelle collegate (es. pagamenti): conta il blocco del record della pagina
            // return static::ownerBlockReason($livewire->getOwnerRecord());
            return static::ownerBlockReason($livewire->getOwnerRecord())
                ?? ($record && ($lock = static::lockedByOther($record)) ? static::reason($lock, $record) : null);   // e quello della riga (es. riscossione aperta in modifica dalla sua risorsa)
        }

        if (! $record) {
            return null;
        }

        if ($lock = static::lockedByOther($record)) {
            // return static::reason($lock);
            return static::reason($lock, $record);                                                // indica se il blocco è del record collegato (es. la fattura della spesa)
        }

        if (is_object($livewire) && method_exists($livewire, 'recordLockMissingReason')) {
            return $livewire->recordLockMissingReason();
        }

        return null;
    }

    /**
     * Motivo per cui i comandi di una tabella collegata vanno disabilitati: il record della pagina è in modifica
     * da un altro utente, oppure la pagina non ha più il blocco (rilasciato per inattività o scaduto).
     * Il relation manager è un componente a parte e non vede lo stato della pagina: guarda il blocco a database,
     * preso dalla pagina (modifica o visualizzazione) all'apertura
     */
    public static function ownerBlockReason(Model $owner): ?string
    {
        if ($lock = static::lockedByOther($owner)) {
            return static::reason($lock, $owner);
        }

        $own = static::find($owner);

        if (! $own || (int) $own->user_id !== (int) auth()->id()) {
            return 'Blocco del record rilasciato: ricarica la pagina per riattivare i pulsanti.';
        }

        return null;
    }

    /**
     * Per le azioni massive (es. "Elimina selezionati"), da chiamare in ->before(): se tra i record scelti ce ne sono
     * di bloccati (o con un altro motivo, $extraReason) avvisa elencandoli e annulla l'azione.
     * Al posto di checkIfRecordIsSelectableUsing, che fa controllare a Filament tutti i record filtrati a ogni caricamento
     */
    public static function cancelBulkIfLocked(\Illuminate\Support\Collection $records, object $action, ?\Closure $extraReason = null): void
    {
        $blocked = $records
            ->map(fn (Model $record) => [
                'id' => $record->getKey(),
                'reason' => ($lock = static::lockedByOther($record)) ? static::reason($lock, $record) : ($extraReason ? $extraReason($record) : null),
            ])
            ->filter(fn (array $row) => $row['reason'] !== null);

        if ($blocked->isEmpty()) {
            return;
        }

        \Filament\Notifications\Notification::make()
            ->title('Operazione non eseguita')
            ->body('Questi record non si possono modificare: '
                . $blocked->map(fn (array $row) => "#{$row['id']} ({$row['reason']})")->implode('; ')
                . '. Deselezionali per procedere con gli altri.')
            ->danger()
            ->persistent()
            ->send();

        $action->cancel();
    }

    /**
     * Regola di validazione per un campo che sceglie il record padre (es. la fattura di una riscossione):
     * non si può collegare un nuovo elemento a un record in modifica da un altro utente.
     * Da passare come ->rule(fn () => RecordLocks::parentRule(...)): Filament valuta le closure date a rule()
     *
     * @param  class-string<Model>  $modelClass
     * @param  string  $parentLabel  es. 'La fattura'
     * @param  string  $what  es. 'riscossioni'
     */
    public static function parentRule(string $modelClass, string $parentLabel, string $what): \Closure
    {
        return function (string $attribute, $value, \Closure $fail) use ($modelClass, $parentLabel, $what): void {
            if ($value && ($parent = $modelClass::find($value)) && ($lock = static::lockedByOther($parent))) {
                // "La fattura è in modifica da Mario Rossi dalle 10:32: non si possono aggiungere riscossioni."
                $fail($parentLabel . ' è ' . lcfirst(static::reason($lock)) . ": non si possono aggiungere {$what}.");
            }
        };
    }

    private static function query(Model $record)
    {
        return RecordLock::query()
            ->where('lockable_type', $record->getMorphClass())
            ->where('lockable_id', $record->getKey());
    }

    public static function key(Model $record): string
    {
        return $record->getMorphClass() . '#' . $record->getKey();
    }

    private static function forget(Model $record): void
    {
        unset(static::$cache[static::key($record)]);
        static::$all = null;                                                                    // un blocco è cambiato: alla prossima richiesta si rileggono tutti
    }
}
