<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportConversation;
use App\Notifications\SupportEscalatedNotification;
use App\Services\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Conversaciones del asistente que pasaron a una persona (/admin/support),
 * solo lectura y solo las escaladas: las demás no se muestran a nadie.
 * Exige support.view (super-admin y soporte). Abrir una conversación queda
 * en la auditoría (support.conversation_viewed): tiene lo que escribió el
 * cliente.
 */
class SupportController extends Controller
{
    public function __construct(private AuditLog $audit)
    {
        // Las rutas ya llevan 'auth:admin' + 'admin'; defensa en profundidad.
        $this->middleware(['auth:admin', 'admin']);
    }

    // ── GET /admin/support ───────────────────────────────────────
    public function index(Request $request)
    {
        $filters = $request->validate([
            'reason' => ['nullable', Rule::in(SupportConversation::REASONS)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $conversations = SupportConversation::query()
            ->where('status', SupportConversation::ESCALATED)
            ->with('user')
            ->when($filters['reason'] ?? null, fn ($q, $v) => $q->where('escalation_reason', $v))
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('escalated_at', '>=', $v))
            ->when($filters['date_to'] ?? null, fn ($q, $v) => $q->whereDate('escalated_at', '<=', $v))
            ->orderByDesc('escalated_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        // Los avisos de esta cuenta alimentan el contador de la barra.
        $request->user('admin')->unreadNotifications()
            ->where('type', SupportEscalatedNotification::class)
            ->update(['read_at' => now()]);

        return view('admin.support.index', compact('conversations'));
    }

    // ── GET /admin/support/{id} ──────────────────────────────────
    public function show(Request $request, int $id)
    {
        $conversation = SupportConversation::query()
            ->where('status', SupportConversation::ESCALATED)
            ->with(['user', 'messages'])
            ->findOrFail($id);

        $this->audit->record('support.conversation_viewed', $conversation, [
            'reason' => $conversation->escalation_reason,
        ], $request->user('admin'));

        return view('admin.support.show', compact('conversation'));
    }
}
