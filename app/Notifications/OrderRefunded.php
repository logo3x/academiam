<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderRefunded extends Notification implements ShouldQueue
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
            ->subject("Devolución registrada: orden {$this->order->number}")
            ->greeting("Hola, {$this->order->buyer_name}")
            ->line('Registramos la devolución de '.Money::format($this->order->total)." por {$this->order->description}.")
            ->line('El acceso al contenido de esta compra quedó cancelado.');
    }
}
