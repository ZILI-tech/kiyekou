<?php

namespace App\Http\Controllers\Direction;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalController extends Controller
{
    public function index(Request $request): View
    {
        $entrees = Journal::with('user')
            ->when($request->filled('action'), fn ($q) => $q->where('action', (string) $request->input('action')))
            ->latest('created_at')
            ->paginate(40)
            ->withQueryString();

        return view('direction.journal', [
            'entrees' => $entrees,
            'actions' => Journal::query()->distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
