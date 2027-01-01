<?php

namespace App\Notifications;

use App\Models\Certificate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CertificateIssued extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private Certificate $certificate)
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
            ->subject('Tu constancia está lista')
            ->greeting("Felicitaciones, {$this->certificate->holder_name}")
            ->line("Terminaste el curso {$this->certificate->course_title}.")
            ->line("Folio: {$this->certificate->folio}.")
            ->action('Descargar constancia', route('certificates.download', $this->certificate));
    }
}
