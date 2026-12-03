<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SupportMessageRequest;
use App\Http\Resources\V1\SupportReplyResource;
use App\Models\SupportConversation;
use App\Services\Assistant\SupportAssistant;

/**
 * Asistente de atención al cliente para la app. Mismo servicio que el widget
 * web (Shop\SupportController). Errores: 404 conversación ajena, 422
 * business_rule al pasar el tope de mensajes, 503 http_error sin clave o si
 * la API de Anthropic falla.
 */
class SupportController extends Controller
{
    // ── POST /api/v1/support/messages ────────────────────────────
    public function store(SupportMessageRequest $request, SupportAssistant $assistant): SupportReplyResource
    {
        return new SupportReplyResource($assistant->reply(
            $request->user(),
            $request->validated('message'),
            $request->filled('conversation_id') ? (int) $request->validated('conversation_id') : null,
            SupportConversation::CHANNEL_API,
            $request->filled('product_id') ? (int) $request->validated('product_id') : null,
        ));
    }
}
