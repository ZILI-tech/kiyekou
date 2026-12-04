<?php

namespace App\Http\Controllers;

use App\Models\Marchand;
use App\Support\QrCode;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Carte imprimable du marchand, avec un QR code vers sa vitrine, à afficher sur le point de vente (INS-09). */
class CarteMarchandController extends Controller
{
    public function mienne(Request $request): View
    {
        return $this->carte($request->user()->marchand, route('marchand.tableau'));
    }

    public function show(Request $request, Marchand $marchand): View
    {
        $retour = $request->user()->estDirection() ? route('direction.marchands.show', $marchand) : route('agent.index');

        return $this->carte($marchand, $retour);
    }

    private function carte(Marchand $marchand, string $retour): View
    {
        $marchand->load(['zone', 'categories', 'user', 'marche']);
        $lien = route('vitrine', $marchand);

        return view('carte-marchand', [
            'marchand' => $marchand,
            'lien' => $lien,
            'qr' => QrCode::svg($lien, 360),
            'retour' => $retour,
        ]);
    }
}
