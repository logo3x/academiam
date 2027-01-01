<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPaid extends Notification implements ShouldQueue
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
            ->subject("Compra confirmada: orden {$this->order->number}")
            ->greeting("Hola, {$this->order->buyer_name}")
            ->line("Confirmamos tu compra de {$this->order->description}.")
            ->line("Cantidad: {$this->order->quantity}. Total pagado: ".Money::format($this->order->total).'.');

        if ($this->order->isCompanyPurchase()) {
            $message->line('Responde este correo con la lista de participantes para cargar los cupos, o escríbenos desde la página de contacto.');
        }

        if ($this->order->total > 0) {
            $message->line('Puedes ejercer el derecho de retracto hasta el '.$this->order->withdrawalDeadline()->translatedFormat('j \d\e F \d\e Y').', desde la página de la orden.');
        }

        return $message->action('Ver la orden', route('orders.show', $this->order));
    }
}
