<?php

namespace App\Http\Controllers;

use App\Services\RecordLocks;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Rilascio del blocco quando si chiude o si lascia una pagina di modifica [Ticket 333].
 * Chiamato dal browser con navigator.sendBeacon; cancella solo i blocchi dell'utente stesso.
 */
class RecordLockController extends Controller
{
    public function release(Request $request): Response
    {
        $data = $request->validate([
            'type' => ['required', 'string', 'max:255'],
            'id' => ['required', 'string', 'max:64'],
        ]);

        RecordLocks::releaseByKey($data['type'], $data['id'], $request->user()->getKey());

        return response()->noContent();
    }
}
