<?php

namespace App\Notifications;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderReceived extends Notification implements ShouldQueue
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
        $message = (new MailMessage)
            ->subject("Recibimos tu orden {$this->order->number}")
            ->greeting("Hola, {$this->order->buyer_name}")
            ->line("Orden {$this->order->number}: {$this->order->description}.")
            ->line('Total: '.Money::format($this->order->total).'.');

        return $message
            ->line($this->order->payment_method === PaymentMethod::Transfer
                ? 'Haz la transferencia y adjunta el soporte en la página de la orden. Activaremos el acceso al verificar el abono.'
                : 'El acceso se activa cuando la pasarela confirme el pago.')
            ->action('Ver la orden', route('orders.show', $this->order));
    }
}
