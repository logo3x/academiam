<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderRejected extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private Order $order)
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
            ->subject("No pudimos verificar el pago de la orden {$this->order->number}")
            ->greeting("Hola, {$this->order->buyer_name}")
            ->line("Motivo: {$this->order->review_notes}")
            ->line('Puedes adjuntar otro soporte desde la página de la orden.')
            ->action('Revisar la orden', route('orders.show', $this->order));
    }
}
