<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\SupportConversation;
use App\Notifications\SupportEscalatedNotification;
use App\Services\Assistant\SupportCaseService;
use App\Services\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Casos que el asistente pasó a una persona (/admin/support): escalados
 * (pendientes) y resueltos. Las conversaciones que nunca se escalaron no se
 * muestran a nadie. Ver exige support.view y marcar como resuelto
 * support.resolve (super-admin y soporte). Abrir un caso queda en la
 * auditoría (support.conversation_viewed): tiene lo que escribió el cliente.
 */
class SupportController extends Controller
{
    /** Filtro de la lista => estados. 'pending' es el de por defecto. */
    public const STATUS_FILTERS = [
        'pending' => [SupportConversation::ESCALATED],
        'resolved' => [SupportConversation::RESOLVED],
        'all' => [SupportConversation::ESCALATED, SupportConversation::RESOLVED],
    ];

    public function __construct(private AuditLog $audit)
    {
        // Las rutas ya llevan 'auth:admin' + 'admin'; defensa en profundidad.
        $this->middleware(['auth:admin', 'admin']);
    }

    // ── GET /admin/support ───────────────────────────────────────
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(self::STATUS_FILTERS))],
            'reason' => ['nullable', Rule::in(SupportConversation::REASONS)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $status = $filters['status'] ?? 'pending';

        $conversations = SupportConversation::query()
            ->whereIn('status', self::STATUS_FILTERS[$status])
            ->with(['user', 'resolver'])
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

        return view('admin.support.index', compact('conversations', 'status'));
    }

    // ── GET /admin/support/{id} ──────────────────────────────────
    public function show(Request $request, int $id)
    {
        $conversation = SupportConversation::query()
            ->whereIn('status', self::STATUS_FILTERS['all'])
            ->with(['user', 'messages', 'resolver'])
            ->findOrFail($id);

        $this->audit->record('support.conversation_viewed', $conversation, [
            'reason' => $conversation->escalation_reason,
        ], $request->user('admin'));

        return view('admin.support.show', compact('conversation'));
    }

    // ── POST /admin/support/{id}/resolve ─────────────────────────
    public function resolve(Request $request, int $id, SupportCaseService $cases)
    {
        try {
            $cases->resolve($id, $request->user('admin'));
        } catch (BusinessRuleException $e) {
            return redirect()->route('admin.support.show', $id)->with('warning', $e->getMessage());
        }

        return redirect()->route('admin.support.show', $id)->with('success', __('Caso marcado como resuelto.'));
    }
}
