<?php

use App\Services\Assistant\Tools\EscalateToHumanTool;
use App\Services\Assistant\Tools\GetMyOrderStatusTool;
use App\Services\Assistant\Tools\GetMyOrdersTool;
use App\Services\Assistant\Tools\GetProductDetailsTool;
use App\Services\Assistant\Tools\GetStorePolicyTool;
use App\Services\Assistant\Tools\ListCategoriesTool;
use App\Services\Assistant\Tools\SearchProductsTool;

/*
|--------------------------------------------------------------------------
| Asistente de atención al cliente
|--------------------------------------------------------------------------
| Llama a la API de Anthropic desde el servidor (App\Services\Assistant).
| Sin ANTHROPIC_API_KEY el asistente queda apagado: el widget no se muestra
| y los endpoints responden 503. La clave nunca llega al navegador ni a la
| app, ni se registra en logs.
*/

return [
    'api_key' => env('ANTHROPIC_API_KEY'),

    'api_url' => env('ANTHROPIC_API_URL', 'https://api.anthropic.com/v1/messages'),

    // https://platform.claude.com/docs/en/api/versioning — 2026-10-21 rechaza
    // temperature/top_p/top_k, que el asistente no envía.
    'api_version' => env('ANTHROPIC_API_VERSION', '2026-10-21'),

    'model' => env('ASSISTANT_MODEL', 'claude-haiku-5-5'),

    // low: chat corto con una herramienta de consulta. El pensamiento queda
    // en adaptativo (lo que Haiku 5.5 hace por defecto) y cuenta dentro de
    // max_output_tokens.
    'effort' => env('ASSISTANT_EFFORT', 'low'),

    'max_output_tokens' => (int) env('ASSISTANT_MAX_OUTPUT_TOKENS', 1024),

    // Mensajes del cliente por conversación; al llegar, hay que empezar otra.
    'max_messages' => (int) env('ASSISTANT_MAX_MESSAGES', 30),

    'max_message_length' => 2000,

    // Vueltas de herramientas dentro de una misma respuesta (categorías →
    // búsqueda → ficha necesita tres; una más de margen).
    'max_tool_rounds' => 4,

    // Conservación (SupportConversation::prunable(), `model:prune` a diario):
    // días desde el último mensaje para las abiertas y desde el escalamiento
    // para las escaladas (pueden hacer falta en un reclamo). 0 = no borrar.
    'retention_days' => (int) env('ASSISTANT_RETENTION_DAYS', 90),
    'escalated_retention_days' => (int) env('ASSISTANT_ESCALATED_RETENTION_DAYS', 365),

    // Conversaciones que un usuario puede escalar a una persona por día.
    'max_escalations_per_day' => (int) env('ASSISTANT_MAX_ESCALATIONS_PER_DAY', 3),

    'timeout' => (int) env('ASSISTANT_TIMEOUT', 30),

    // Pausa antes del único reintento (429, 5xx o conexión caída).
    'retry_sleep_ms' => 500,

    'system_prompt' => resource_path('ai/support-system-prompt.md'),

    // Texto público de políticas por idioma; 'es' es el de respaldo.
    'policies' => [
        'es' => resource_path('ai/store-policies.es.md'),
        'en' => resource_path('ai/store-policies.en.md'),
    ],

    // Herramientas que el modelo puede pedir, en orden fijo (el orden forma
    // parte del prefijo cacheado).
    'tools' => [
        GetStorePolicyTool::class,
        ListCategoriesTool::class,
        SearchProductsTool::class,
        GetProductDetailsTool::class,
        GetMyOrdersTool::class,
        GetMyOrderStatusTool::class,
        EscalateToHumanTool::class,
    ],
];
