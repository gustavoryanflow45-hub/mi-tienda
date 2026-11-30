<?php

namespace App\Services\Assistant;

use App\Exceptions\BusinessRuleException;
use App\Models\Admin;
use App\Models\SupportConversation;
use App\Services\AuditLog;
use Illuminate\Support\Facades\DB;

/**
 * Lo que el panel hace con un caso escalado por el asistente. Por ahora,
 * marcarlo como resuelto: solo si está escalado, una sola vez (la fila se
 * relee con lockForUpdate, así dos admins a la vez no lo resuelven ni lo
 * auditan dos veces). No avisa al cliente.
 */
class SupportCaseService
{
    public function __construct(private AuditLog $audit) {}

    public function resolve(int $conversationId, Admin $admin): SupportConversation
    {
        $conversation = DB::transaction(function () use ($conversationId, $admin) {
            $conversation = SupportConversation::query()
                ->whereIn('status', [SupportConversation::ESCALATED, SupportConversation::RESOLVED])
                ->whereKey($conversationId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($conversation->status !== SupportConversation::ESCALATED) {
                throw new BusinessRuleException(__('Este caso ya estaba marcado como resuelto.'));
            }

            $conversation->forceFill([
                'status' => SupportConversation::RESOLVED,
                'resolved_at' => now(),
                'resolved_by' => $admin->id,
            ])->save();

            return $conversation;
        });

        $this->audit->record('support.resolved', $conversation, [
            'reason' => $conversation->escalation_reason,
        ], $admin);

        return $conversation;
    }
}
