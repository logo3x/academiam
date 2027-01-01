<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

class PasswordResetRequested extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(#[SensitiveParameter] private string $token)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Recupera tu clave')
            ->greeting("Hola, {$notifiable->name}")
            ->line('Recibimos una solicitud para cambiar tu clave.')
            ->action('Crear una clave nueva', route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]))
            ->line('El enlace vence en '.config('auth.passwords.users.expire').' minutos. Si no lo pediste, ignora este mensaje.');
    }
}
