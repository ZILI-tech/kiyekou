<?php

use Illuminate\Support\Facades\Schedule;

// Prévient le marchand et le client avant l'expiration d'une commande (lot 2).
Schedule::command('kiyekou:alerter-expirations')->everyTenMinutes()->withoutOverlapping();

// Expire les commandes non retirées dans le délai fixé par la direction (RG-13).
Schedule::command('kiyekou:expirer-commandes')->everyTenMinutes()->withoutOverlapping();

// Relevé quotidien des prix des produits de première nécessité (DIR-12, lot 3).
Schedule::command('kiyekou:relever-prix')->dailyAt('18:00')->withoutOverlapping();

// Annonces programmées : les marchands sont prévenus le jour où elles commencent (DIR-13, lot 3).
Schedule::command('kiyekou:diffuser-annonces')->hourly()->withoutOverlapping();

// Paiements en attente : état demandé à l'agrégateur, abandon après le délai (lot 3).
Schedule::command('kiyekou:verifier-paiements')->everyFiveMinutes()->withoutOverlapping();
