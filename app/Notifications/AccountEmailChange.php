<?php

namespace App\Notifications;

use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountEmailChange extends Notification implements ShouldBeEncrypted, ShouldQueueAfterCommit
{
    public function __construct(private ?string $confirmationUrl = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)->subject('Cambio de correo en ZAZA STORE');

        if ($this->confirmationUrl === null) {
            return $message->line('Se solicitó un cambio de correo para tu cuenta.')
                ->line('Si no lo solicitaste, cambia tu contraseña y contacta a la tienda.');
        }

        return $message->line('Confirma este correo para usarlo al iniciar sesión.')
            ->action('Confirmar nuevo correo', $this->confirmationUrl);
    }
}
