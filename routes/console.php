<?php

use App\Models\SupportConversation;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tokens de la API caducados (config/api.php): se borran a diario, 24 h
// después de caducar. Requiere el planificador: `php artisan schedule:run`
// cada minuto (en Windows, una tarea del Programador de tareas).
Schedule::command('sanctum:prune-expired --hours=24')->daily();

// Conversaciones del asistente que ya no se conservan
// (SupportConversation::prunable(), plazos en config/assistant.php).
// `php artisan model:prune --model="App\Models\SupportConversation" --pretend`
// cuenta las que borraría sin borrar nada.
Schedule::command('model:prune', ['--model' => [SupportConversation::class]])->daily();
