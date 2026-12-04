<?php

/*
| Réglages propres à KIYèKOU.
*/
return [

    /*
    | SMS (lot 2). Le pilote « journal » prépare les SMS et les garde dans le journal des SMS
    | de la direction sans rien envoyer : aucun coût. Le pilote « http » les envoie par
    | l'API d'un agrégateur de SMS, décrite par les variables SMS_HTTP_* du fichier .env.
    */
    'sms' => [
        'pilote' => env('SMS_PILOTE', 'journal'),
        'expediteur' => env('SMS_EXPEDITEUR', 'KIYEKOU'),

        'http' => [
            'url' => env('SMS_HTTP_URL'),
            // json, form (formulaire) ou query (paramètres dans l'adresse, en GET)
            'format' => env('SMS_HTTP_FORMAT', 'json'),
            'jeton' => env('SMS_HTTP_JETON'),
            'entete_jeton' => env('SMS_HTTP_ENTETE_JETON', 'Authorization'),
            'prefixe_jeton' => env('SMS_HTTP_PREFIXE_JETON', 'Bearer '),
            'champ_numero' => env('SMS_HTTP_CHAMP_NUMERO', 'to'),
            'champ_message' => env('SMS_HTTP_CHAMP_MESSAGE', 'message'),
            'champ_expediteur' => env('SMS_HTTP_CHAMP_EXPEDITEUR', 'from'),
            // +228, 228, 00228 ou vide : forme du numéro attendue par l'agrégateur
            'format_numero' => env('SMS_HTTP_FORMAT_NUMERO', '+228'),
            // Champs fixes en plus, au format JSON : {"api_key":"…","compte":"…"}
            'champs_fixes' => env('SMS_HTTP_CHAMPS_FIXES'),
            'delai' => (int) env('SMS_HTTP_DELAI', 8),
        ],
    ],

    /*
    | Paiement Mixx by Yas et Flooz (lot 3). L'argent arrive sur le compte du marché chez un agrégateur,
    | puis la direction le reverse aux marchands. Le pilote « simulation » permet d'essayer tout le
    | parcours sans argent réel ; il est refusé quand APP_ENV=production. Un autre pilote se branche
    | en écrivant une classe qui suit App\Services\Paiement\Passerelle (voir le guide d'installation).
    */
    'paiement' => [
        'pilote' => env('PAIEMENT_PILOTE', 'simulation'),
        // Temps laissé au client pour valider le paiement sur son téléphone.
        'delai_minutes' => (int) env('PAIEMENT_DELAI_MINUTES', 15),
    ],

];
