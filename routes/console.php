<?php

use Illuminate\Support\Facades\Schedule;

// Prévient le marchand et le client avant l'expiration d'une commande (lot 2).
Schedule::command('kiyekou:alerter-expirations')->everyTenMinutes()->withoutOverlapping();

// Expire les commandes non retirées dans le délai fixé par la direction (RG-13).
Schedule::command('kiyekou:expirer-commandes')->everyTenMinutes()->withoutOverlapping();
