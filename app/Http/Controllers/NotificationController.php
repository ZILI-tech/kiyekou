<?php

namespace App\Http\Controllers;

use App\Support\TexteNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $notifications = $user->notifications()->latest()->paginate(30);
        $user->unreadNotifications()->update(['read_at' => now()]);

        return view('notifications', compact('notifications'));
    }

    /** Interrogé toutes les 20 secondes par l'espace marchand pour l'alerte sonore (MAR-05). */
    public function compte(Request $request): JsonResponse
    {
        $user = $request->user();
        $derniere = $user->unreadNotifications()->latest()->first();

        return response()->json([
            'non_lues' => $user->unreadNotifications()->count(),
            'derniere' => $derniere ? [
                'id' => $derniere->id,
                'message' => TexteNotification::affiche($derniere->data),
                'lien' => $derniere->data['lien'] ?? null,
            ] : null,
        ]);
    }

    public function toutLire(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
