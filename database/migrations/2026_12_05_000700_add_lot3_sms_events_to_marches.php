<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Un marché qui a déjà choisi ses SMS reçoit aussi ceux du lot 3 ; il peut ensuite les décocher. */
    public function up(): void
    {
        $nouveaux = ['annonce', 'paiement', 'remboursement', 'reversement', 'livraison'];
        DB::table('marches')->whereNotNull('sms_evenements')->get(['id', 'sms_evenements'])->each(function ($marche) use ($nouveaux) {
            $choix = json_decode($marche->sms_evenements, true) ?: [];
            DB::table('marches')->where('id', $marche->id)->update([
                'sms_evenements' => json_encode(array_values(array_unique([...$choix, ...$nouveaux]))),
            ]);
        });
    }

    public function down(): void
    {
        // Rien à défaire : les événements cochés restent un choix de la direction.
    }
};
