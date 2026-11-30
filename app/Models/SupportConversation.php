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

    /** Caso escalado que el equipo de soporte dio por atendido (Admin\SupportController@resolve). */
    public const RESOLVED = 'resolved';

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
        'resolved_at',
        'resolved_by',
    ];

    protected $casts = [
        'messages_count' => 'integer',
        'last_message_at' => 'datetime',
        'escalated_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    /** Cuenta del panel que marcó el caso como resuelto. */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'resolved_by');
    }

    public function isResolved(): bool
    {
        return $this->status === self::RESOLVED;
    }

    /** El asistente ya no responde: escalada o resuelta. */
    public function isClosed(): bool
    {
        return $this->status !== self::OPEN;
    }

    /**
     * Conversaciones que ya no se conservan (`php artisan model:prune`, a
     * diario en routes/console.php): abiertas sin mensajes desde hace
     * assistant.retention_days y escaladas o resueltas desde hace
     * assistant.escalated_retention_days (contados desde escalated_at). 0 desactiva cada caso. Se borran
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

            // Resueltas o no, el plazo cuenta desde el escalamiento.
            if ($escalatedDays > 0) {
                $query->orWhere(fn (Builder $q) => $q
                    ->whereIn('status', [self::ESCALATED, self::RESOLVED])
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
