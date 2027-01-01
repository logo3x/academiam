<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

class AccountInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(#[SensitiveParameter] private string $token, private array $courseTitles = [])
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
        $hasCourses = $this->courseTitles !== [];

        return (new MailMessage)
            ->subject($hasCourses ? 'Te inscribieron en un curso' : 'Activa tu cuenta')
            ->greeting("Hola, {$notifiable->name}")
            ->line($hasCourses ? 'Ya tienes acceso a: '.implode(', ', $this->courseTitles).'.' : 'Te crearon una cuenta en la academia.')
            ->line('Crea tu clave para ingresar.')
            ->action('Crear mi clave', route('invitation.show', ['token' => $this->token, 'email' => $notifiable->email]))
            ->line('El enlace vence en 7 días. Después puedes usar la opción "Olvidé mi clave" con este correo.');
    }
}
