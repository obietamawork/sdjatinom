<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PublicAgendaController extends Controller
{
    /**
     * Display a listing of publicly visible agendas.
     */
    public function index(Request $request)
    {
        $tab = $request->input('status', 'upcoming');

        if ($tab === 'past') {
            // Past archive: finished agendas, newest first
            $agendas = Agenda::with('author')
                ->published()
                ->past()
                ->pastOrdered()
                ->paginate(12);
        } else {
            $now = now();

            // Upcoming tab: ongoing (top) then upcoming, nearest first
            $agendas = Agenda::with('author')
                ->published()
                ->where(function ($q) {
                    $q->where('starts_at', '>', now())
                        ->orWhere(function ($q2) {
                            $q2->where('starts_at', '<=', now())
                                ->where(function ($q3) {
                                    $q3->whereNull('ends_at')
                                        ->orWhere('ends_at', '>=', now());
                                });
                        });
                })
                ->orderByRaw('CASE WHEN starts_at <= ? THEN 0 ELSE 1 END', [$now])
                ->orderBy('starts_at', 'asc')
                ->orderBy('id', 'asc')
                ->paginate(12);
        }

        return view('agendas.index', compact('agendas', 'tab'));
    }

    /**
     * Display the specified agenda.
     */
    public function show(Agenda $agenda)
    {
        if (! $agenda->isPubliclyVisible()) {
            throw new NotFoundHttpException;
        }

        $agenda->load('author');

        return view('agendas.show', compact('agenda'));
    }
}
