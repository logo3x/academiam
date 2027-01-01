<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CourseActivated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private array $courseTitles)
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
            ->subject('Tu curso está activo')
            ->greeting("Hola, {$notifiable->name}")
            ->line('Ya puedes estudiar: '.implode(', ', $this->courseTitles).'.')
            ->action('Ir a mis cursos', route('classroom.index'));
    }
}
