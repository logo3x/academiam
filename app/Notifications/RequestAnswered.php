<?php

namespace App\Notifications;

use App\Models\CustomerRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RequestAnswered extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private CustomerRequest $request)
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
            ->subject("Respuesta a tu solicitud {$this->request->number}")
            ->greeting("Hola, {$this->request->name}")
            ->line("Asunto: {$this->request->subject}")
            ->line($this->request->response);
    }
}
