<?php

namespace App\Notifications;

use App\Models\CustomerRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RequestReceived extends Notification implements ShouldQueue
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
        $message = (new MailMessage)
            ->subject("Solicitud radicada: {$this->request->number}")
            ->greeting("Hola, {$this->request->name}")
            ->line("Recibimos tu solicitud: {$this->request->subject}.")
            ->line("Número de radicado: {$this->request->number}.");

        return $this->request->due_on
            ? $message->line('Fecha máxima de respuesta: '.$this->request->due_on->translatedFormat('j \d\e F \d\e Y').'.')
            : $message->line('Te responderemos a este correo.');
    }
}
