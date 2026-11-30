<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * La respuesta del asistente a un mensaje (lo que devuelve
 * SupportAssistant::reply()). conversation_id se reenvía en el siguiente
 * mensaje para seguir la misma conversación.
 *
 * @property array{conversation: \App\Models\SupportConversation, reply: string, remaining_messages: int} $resource
 */
class SupportReplyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'conversation_id' => $this->resource['conversation']->id,
            // 'escalated': pasó a una persona; la conversación ya no admite mensajes.
            'status' => $this->resource['conversation']->status,
            'reply' => $this->resource['reply'],
            'remaining_messages' => $this->resource['remaining_messages'],
        ];
    }
}
