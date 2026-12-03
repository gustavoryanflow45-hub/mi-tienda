<?php

namespace App\Http\Controllers\Shop;

use App\Exceptions\AssistantUnavailableException;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SupportMessageRequest;
use App\Models\SupportConversation;
use App\Services\Assistant\SupportAssistant;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Widget de atención al cliente del storefront (partials/support-widget).
 * Mismo servicio y mismas reglas que la API (Api\V1\SupportController); aquí
 * con la sesión web, porque /api solo acepta tokens. Responde JSON con
 * 'status' como el resto del AJAX de la tienda.
 */
class SupportController extends Controller
{
    // ── POST /support/messages ───────────────────────────────────
    public function store(Request $request, SupportAssistant $assistant): JsonResponse
    {
        $data = $request->validate(SupportMessageRequest::fieldRules());

        try {
            $result = $assistant->reply(
                $request->user(),
                trim($data['message']),
                isset($data['conversation_id']) ? (int) $data['conversation_id'] : null,
                SupportConversation::CHANNEL_WEB,
                isset($data['product_id']) ? (int) $data['product_id'] : null,
            );
        } catch (ModelNotFoundException) {
            return $this->error(__('Esta conversación ya no está disponible. Empieza una nueva.'), 404);
        } catch (BusinessRuleException $e) {
            return $this->error($e->getMessage(), 422);
        } catch (AssistantUnavailableException $e) {
            return $this->error($e->getMessage(), 503);
        }

        return response()->json([
            'status' => 'success',
            'conversation_id' => $result['conversation']->id,
            'conversation_status' => $result['conversation']->status,
            'reply' => $result['reply'],
            'remaining_messages' => $result['remaining_messages'],
        ]);
    }

    protected function error(string $message, int $status): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => $message], $status);
    }
}
