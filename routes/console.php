<?php

use Illuminate\Support\Facades\Schedule;

// Expire les commandes non retirées dans le délai fixé par la direction (RG-13).
Schedule::command('kiyekou:expirer-commandes')->everyTenMinutes()->withoutOverlapping();
