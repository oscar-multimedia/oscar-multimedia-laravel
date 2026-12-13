<?php

namespace App\Mail;

use App\Models\Kontak;
use App\Models\Order;
use App\Models\Profile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public string $mailType = 'created',
    ) {
        $this->order->loadMissing(['items', 'payments', 'creator']);
    }

    public function envelope(): Envelope
    {
        $subject = $this->mailType === 'payment_approved'
            ? "Pembayaran Disetujui, Nota {$this->order->order_number} (Oscar Multimedia)"
            : "Konfirmasi Pesanan {$this->order->order_number} (Oscar Multimedia)";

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
            view: 'emails.order-invoice',
            with: [
                'profile' => $profile,
                'kontak' => $kontak,
            ],
        );
    }

    public static function sendSafe(?Order $order, string $mailType = 'created'): void
    {
        if (!$order || empty($order->customer_email)) {
            return;
        }

        try {
            Mail::to($order->customer_email)->send(new self($order, $mailType));
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email invoice pesanan', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'mail_type' => $mailType,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
