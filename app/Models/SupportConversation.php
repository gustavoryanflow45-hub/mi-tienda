<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportConversation extends Model
{
    public const OPEN = 'open';

    /** Pasó a una persona del equipo de soporte; el asistente ya no responde en ella. */
    public const ESCALATED = 'escalated';

    public const CHANNEL_WEB = 'web';

    public const CHANNEL_API = 'api';

    /** Motivos de escalamiento (los elige el modelo de esta lista). */
    public const REASONS = ['payment_issue', 'order_problem', 'return_dispute', 'account_access', 'other'];

    protected $fillable = [
        'user_id',
        'channel',
        'status',
        'messages_count',
        'last_message_at',
        'escalated_at',
        'escalation_reason',
        'escalation_summary',
    ];

    protected $casts = [
        'messages_count' => 'integer',
        'last_message_at' => 'datetime',
        'escalated_at' => 'datetime',
    ];

    public function isEscalated(): bool
    {
        return $this->status === self::ESCALATED;
    }

    public static function reasonLabel(?string $reason): string
    {
        return match ($reason) {
            'payment_issue' => __('Problema con un pago'),
            'order_problem' => __('Problema con un pedido'),
            'return_dispute' => __('Devolución o reclamo'),
            'account_access' => __('Acceso a la cuenta'),
            default => __('Otro'),
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class)->orderBy('id');
    }
}
