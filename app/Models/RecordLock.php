<?php

namespace App\Models;

use App\Services\RecordLocks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Record aperto in modifica da un utente [Ticket 333]. Si gestisce da App\Services\RecordLocks.
 */
class RecordLock extends Model
{
    protected $fillable = [
        'lockable_type',
        'lockable_id',
        'user_id',
        'locked_at',
        'last_heartbeat_at',
        'last_activity_at',
    ];

    protected $casts = [
        'locked_at' => 'datetime',
        'last_heartbeat_at' => 'datetime',
        'last_activity_at' => 'datetime',
    ];

    public function lockable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Nessun segnale dalla pagina da più di 2 minuti (scheda chiusa, connessione persa, computer sospeso)
     */
    public function isStale(): bool
    {
        return $this->last_heartbeat_at->lt(now()->subSeconds(RecordLocks::STALE_SECONDS));
    }

    /**
     * Nessuna attività di tastiera o mouse da più di 5 minuti
     */
    public function isIdle(): bool
    {
        return $this->last_activity_at->lt(now()->subSeconds(RecordLocks::IDLE_SECONDS));
    }

    public function isExpired(): bool
    {
        return $this->isStale() || $this->isIdle();
    }
}
