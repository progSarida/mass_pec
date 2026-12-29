<?php

namespace App\Filament\Support;

use App\Services\RecordLocks;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Renderless;

/**
 * Blocco del record per le pagine di modifica (EditRecord) [Ticket 333]
 *
 * - all'apertura blocca il record; se lo tiene un altro utente, o se la pagina non ammette la modifica
 *   (editBlockReason), riporta in visualizzazione spiegando il motivo;
 * - la pagina manda un segnale ogni 30 secondi, con l'indicazione se nel frattempo c'è stata attività di
 *   tastiera o mouse: dopo 5 minuti di inattività, o se il blocco è passato a un altro utente, si torna
 *   in visualizzazione;
 * - chiudendo o lasciando la pagina il blocco viene rilasciato;
 * - il salvataggio viene rifiutato se nel frattempo il record è stato bloccato da un altro utente.
 */
trait LocksRecordWhileEditing
{
    public function mount(int|string $record): void
    {
        parent::mount($record);

        $reason = static::editBlockReason($this->getRecord());

        if (! $reason && ! RecordLocks::acquire($this->getRecord())) {
            // $reason = RecordLocks::reason(RecordLocks::lockedByOther($this->getRecord()));
            $reason = RecordLocks::reason(RecordLocks::lockedByOther($this->getRecord()), $this->getRecord());    // indica se il blocco è del record collegato
        }

        if ($reason) {
            $this->leaveEditing('Modifica non disponibile', $reason);
        }
    }

    public function save(bool $shouldRedirect = true, bool $shouldSendSavedNotification = true): void
    {
        if ($reason = $this->currentEditBlockReason()) {                                     // nel frattempo il record non è più modificabile (es. spesa collegata a una fattura)
            $this->leaveEditing('Modifiche non salvate', $reason);

            return;
        }

        if (! RecordLocks::acquire($this->getRecord())) {
            $this->leaveEditing(
                'Modifiche non salvate',
                // RecordLocks::reason(RecordLocks::lockedByOther($this->getRecord())),
                RecordLocks::reason(RecordLocks::lockedByOther($this->getRecord()), $this->getRecord()),
            );

            return;
        }

        parent::save($shouldRedirect, $shouldSendSavedNotification);
    }

    /**
     * Segnale della pagina (ogni 30 secondi); $active indica se dall'ultimo segnale c'è stata attività
     */
    #[Renderless]
    public function recordLockHeartbeat(bool $active = false): void
    {
        $status = RecordLocks::heartbeat($this->getRecord(), auth()->id(), $active);

        if ($status === RecordLocks::IDLE) {
            session()->flash('record-lock.idle', RecordLocks::key($this->getRecord()));         // la visualizzazione non deve riprendere il blocco
            $this->leaveEditing(
                'Modifica chiusa per inattività',
                'Nessuna attività per ' . intdiv(RecordLocks::IDLE_SECONDS, 60) . ' minuti: le modifiche non salvate sono andate perse.',
            );
        } elseif ($status === RecordLocks::LOST) {
            $this->leaveEditing(
                'Modifica chiusa',
                // RecordLocks::reason(RecordLocks::lockedByOther($this->getRecord())) . '. Le modifiche non salvate sono andate perse.',
                RecordLocks::reason(RecordLocks::lockedByOther($this->getRecord()), $this->getRecord()) . '. Le modifiche non salvate sono andate perse.',
            );
        } elseif ($reason = $this->currentEditBlockReason()) {                               // il record è diventato non modificabile mentre era aperto (es. spesa collegata dalla fattura)
            RecordLocks::release($this->getRecord());
            $this->leaveEditing('Modifica chiusa', $reason . ' Le modifiche non salvate sono andate perse.');
        }
    }

    /**
     * Motivo per cui il record, come è ora a database, non si può modificare (editBlockReason sul record riletto)
     */
    protected function currentEditBlockReason(): ?string
    {
        $fresh = $this->getRecord()->fresh();

        return $fresh ? static::editBlockReason($fresh) : 'Il record non esiste più.';
    }

    /**
     * Motivo per cui il record non si può aprire in modifica: lo stato (editBlockReason) o il blocco di un altro
     * utente. Null se si può. Per disabilitare il pulsante che porta alla modifica, es.
     * ->disabledWhenRecordLocked(fn (Model $record) => EditPagina::editDeniedReason($record))
     */
    public static function editDeniedReason(Model $record): ?string
    {
        if ($reason = static::editBlockReason($record)) {
            return $reason;
        }

        return ($lock = RecordLocks::lockedByOther($record)) ? RecordLocks::reason($lock, $record) : null;
    }

    /**
     * Script del segnale, dell'attività e del rilascio alla chiusura (in fondo alla pagina)
     */
    public function getFooter(): ?View
    {
        return view('filament.support.record-lock', [
            'type' => $this->getRecord()->getMorphClass(),
            'id' => $this->getRecord()->getKey(),
            'interval' => RecordLocks::HEARTBEAT_SECONDS * 1000,
        ]);
    }

    /**
     * Motivo per cui il record non si può aprire in modifica a prescindere dai blocchi (es. lo stato),
     * null se si può. Da ridefinire nella pagina
     */
    protected static function editBlockReason(Model $record): ?string
    {
        return null;
    }

    /**
     * Indirizzo per aprire il record: la modifica se è possibile, altrimenti la visualizzazione
     * (per i pulsanti di scorrimento e simili)
     */
    public static function editOrViewUrl(Model $record): string
    {
        $resource = static::getResource();

        if (static::editBlockReason($record) || RecordLocks::lockedByOther($record)) {
            return $resource::hasPage('view')
                ? $resource::getUrl('view', ['record' => $record])
                : $resource::getUrl('index');
        }

        return $resource::getUrl('edit', ['record' => $record]);
    }

    protected function leaveEditing(string $title, string $body): void
    {
        Notification::make()
            ->title($title)
            ->body($body)
            ->warning()
            ->persistent()
            ->send();

        $resource = static::getResource();

        $this->redirect($resource::hasPage('view') && $resource::canView($this->getRecord())
            ? $resource::getUrl('view', ['record' => $this->getRecord()])
            : $resource::getUrl('index'));
    }
}
