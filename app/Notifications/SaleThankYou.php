<?php

namespace App\Notifications;

use App\Models\Sale;
use App\Notifications\Channels\SmsChannel;
use App\Services\DocumentPdf;
use App\Services\InvoicePdf;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

class SaleThankYou extends Notification
{
    /**
     * @param  array<int, string>|null  $only  Restrict delivery to these channels.
     */
    public function __construct(public Sale $sale, public ?array $only = null) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = [];

        if (filled($notifiable->email ?? null)) {
            $channels[] = 'mail';
        }

        if (filled($notifiable->phone ?? null) && config('services.sms.driver', 'log') !== 'none') {
            $channels[] = SmsChannel::class;
        }

        if ($this->only !== null) {
            return array_values(array_intersect($channels, $this->only));
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $customerName = (string) ($notifiable->full_name ?? $notifiable->name ?? '');
        $brandName = showroom_name();
        $brandTagline = showroom_tagline('he');

        $mail = (new MailMessage)
            ->subject('תודה על הרכישה — '.$brandName)
            ->view('emails.sale-thank-you', [
                'sale' => $this->sale,
                'customerName' => $customerName,
                'brandName' => $brandName,
                'brandTagline' => $brandTagline,
            ])
            ->text('emails.sale-thank-you-text', [
                'sale' => $this->sale,
                'customerName' => $customerName,
                'brandName' => $brandName,
                'brandTagline' => $brandTagline,
            ]);

        $replyTo = showroom_contact('email');

        if (filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $mail->replyTo($replyTo);
        }

        // Attach the legal document as PDF documentation (the primary tax
        // document when available, otherwise the legacy invoice). A PDF
        // failure must never stop the thank-you email itself from being sent.
        try {
            $sale = $this->sale->loadMissing(['documents', 'car.brand', 'customer', 'user', 'payments']);
            $primary = $sale->primaryDocument();

            if ($primary) {
                $documents = app(DocumentPdf::class);
                $mail->attachData(
                    $documents->render($primary),
                    $documents->filename($primary),
                    ['mime' => 'application/pdf'],
                );
            } else {
                $invoices = app(InvoicePdf::class);
                $mail->attachData(
                    $invoices->render($this->sale),
                    $invoices->filename($this->sale),
                    ['mime' => 'application/pdf'],
                );
            }
        } catch (Throwable $e) {
            Log::warning('Sale invoice attachment failed', [
                'sale_id' => $this->sale->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $mail;
    }

    public function toSms(object $notifiable): string
    {
        $name = trim((string) ($notifiable->full_name ?? $notifiable->name ?? ''));
        $car = trim((string) ($this->sale->car?->title ?? ''));

        return trim(sprintf(
            '%s תודה שרכשת את %s אצל %s. אנו מודים לך על האמון בנו.',
            $name !== '' ? 'שלום '.$name.',' : 'שלום,',
            $car !== '' ? $car : 'הרכב שלך',
            showroom_name(),
        ));
    }
}
