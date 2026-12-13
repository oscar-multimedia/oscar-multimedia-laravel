<?php

namespace App\Mail;

use App\Models\Kontak;
use App\Models\Order;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AdminOrderNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public string $event = 'new_order',
    ) {
        $this->order->loadMissing(['items', 'paymentProofs']);
    }

    public function envelope(): Envelope
    {
        $subject = $this->event === 'proof_reuploaded'
            ? "Bukti Bayar Baru Diunggah {$this->order->order_number} (Oscar Multimedia)"
            : "Pesanan Baru Masuk {$this->order->order_number} (Oscar Multimedia)";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        try {
            $profile = Profile::first();
            $kontak = Kontak::first();
        } catch (\Throwable) {
            $profile = null;
            $kontak = null;
        }

        return new Content(
            view: 'emails.admin-order-notification',
            with: [
                'profile' => $profile,
                'kontak' => $kontak,
            ],
        );
    }

    /**
     * Collect normalized, deduplicated valid email addresses for admin & store contact.
     *
     * @return array<int, string>
     */
    public static function resolveRecipients(): array
    {
        $candidates = [];

        try {
            $candidates = User::where('role', 'admin')->pluck('email')->all();
            $kontakEmail = Kontak::first()?->email;
            if ($kontakEmail) {
                $candidates[] = $kontakEmail;
            }
        } catch (\Throwable) {
            return [];
        }

        $recipients = [];
        foreach ($candidates as $raw) {
            $email = strtolower(trim((string) $raw));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $recipients[$email] = $email;
            }
        }

        return array_values($recipients);
    }

    public static function sendSafe(?Order $order, string $event = 'new_order'): void
    {
        if (!$order) {
            return;
        }

        $recipients = self::resolveRecipients();
        if (empty($recipients)) {
            return;
        }

        try {
            Mail::to($recipients)->send(new self($order, $event));
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email notifikasi pesanan ke admin', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'event' => $event,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
