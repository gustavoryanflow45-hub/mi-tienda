<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportConversation extends Model
{
    use MassPrunable;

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

    /**
     * Conversaciones que ya no se conservan (`php artisan model:prune`, a
     * diario en routes/console.php): abiertas sin mensajes desde hace
     * assistant.retention_days y escaladas desde hace
     * assistant.escalated_retention_days. 0 desactiva cada caso. Se borran
     * en bloque (sin eventos); sus support_messages caen por la clave
     * foránea en cascada. La auditoría (insert-only) conserva su registro.
     */
    public function prunable(): Builder
    {
        $openDays = (int) config('assistant.retention_days');
        $escalatedDays = (int) config('assistant.escalated_retention_days');

        if ($openDays <= 0 && $escalatedDays <= 0) {
            return static::query()->whereRaw('1 = 0');
        }

        return static::query()->where(function (Builder $query) use ($openDays, $escalatedDays) {
            if ($openDays > 0) {
                $cutoff = now()->subDays($openDays);

                $query->orWhere(fn (Builder $q) => $q
                    ->where('status', self::OPEN)
                    ->where(fn (Builder $q) => $q
                        ->where('last_message_at', '<', $cutoff)
                        ->orWhere(fn (Builder $q) => $q->whereNull('last_message_at')->where('created_at', '<', $cutoff))));
            }

            if ($escalatedDays > 0) {
                $query->orWhere(fn (Builder $q) => $q
                    ->where('status', self::ESCALATED)
                    ->where('escalated_at', '<', now()->subDays($escalatedDays)));
            }
        });
    }

    public function isEscalated(): bool
    {
        return $this->status === self::ESCALATED;
    }

    /** $locale fija el idioma (los correos salen en el de la tienda, no en el de la petición). */
    public static function reasonLabel(?string $reason, ?string $locale = null): string
    {
        return match ($reason) {
            'payment_issue' => __('Problema con un pago', [], $locale),
            'order_problem' => __('Problema con un pedido', [], $locale),
            'return_dispute' => __('Devolución o reclamo', [], $locale),
            'account_access' => __('Acceso a la cuenta', [], $locale),
            default => __('Otro', [], $locale),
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
