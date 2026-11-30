<?php

namespace App\Notifications;

use App\Models\SupportConversation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A los admins con support.view cuando el asistente escala una conversación.
 * Alimenta el contador de "Soporte" en la barra del panel (se marca leída al
 * abrir /admin/support).
 *
 * Ni el aviso ni el correo llevan el texto de la conversación, el resumen
 * del modelo ni datos del cliente: solo el número y el motivo, y el enlace
 * al panel, que exige 2FA y el permiso.
 */
class SupportEscalatedNotification extends Notification
{
    public function __construct(public readonly SupportConversation $conversation) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'conversation_id' => $this->conversation->id,
            'reason' => $this->conversation->escalation_reason,
            'channel' => $this->conversation->channel,
            'message' => "La conversación de soporte #{$this->conversation->id} pasó a una persona.",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Conversación de soporte #{$this->conversation->id} escalada")
            ->greeting("Hola, {$notifiable->name}")
            ->line('Un cliente necesita que una persona del equipo de soporte revise su caso.')
            ->line('Motivo: '.SupportConversation::reasonLabel($this->conversation->escalation_reason, config('app.fallback_locale')).'.')
            ->action('Ver la conversación', route('admin.support.show', $this->conversation->id))
            ->line('Responde al cliente desde soporte@gustore.com, al correo de su cuenta.');
    }
}
