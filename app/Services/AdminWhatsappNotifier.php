<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AdminWhatsappNotifier
{
    public static function resolvePhone(): ?string
    {
        $raw = trim((string) config('services.callmebot.phone', ''));
        if ($raw === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw);
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return strlen($digits) >= 8 ? $digits : null;
    }

    public static function buildMessage(Order $order, string $event = 'new_order'): string
    {
        $order->loadMissing(['items', 'paymentProofs']);
        $latestProof = $order->paymentProofs->sortByDesc('id')->first();

        $heading = $event === 'proof_reuploaded'
            ? '*BUKTI BAYAR BARU DIUNGGAH*'
            : '*PESANAN BARU WEBSITE*';

        $lines = [
            $heading,
            "No. Order *{$order->order_number}*",
            "Pelanggan {$order->customer_name} (" . ($order->customer_phone ?: '-') . ')',
            'Layanan ' . ($order->isPickup() ? 'Di Toko' : 'Diantar'),
            '',
            '*Rincian Item*',
        ];

        foreach ($order->items as $item) {
            $itemLine = "- {$item->product_name} x{$item->quantity}";
            $optionSummary = OrderItem::formatOptionsList($item->selected_options);
            if ($optionSummary !== '') {
                $itemLine .= " ({$optionSummary})";
            }
            $lines[] = $itemLine;
        }

        $lines[] = '';
        $lines[] = 'Total Tagihan *Rp ' . number_format($order->total, 0, ',', '.') . '*';
        if ($latestProof) {
            $lines[] = 'Metode ' . strtoupper($latestProof->method);
        }
        $lines[] = '';
        $lines[] = 'Verifikasi di Admin ' . route('admin.orders.show', $order);

        return implode("\n", $lines);
    }

    public static function sendSafe(?Order $order, string $event = 'new_order'): void
    {
        if (!$order) {
            return;
        }

        $phone = self::resolvePhone();
        $apiKey = trim((string) config('services.callmebot.apikey', ''));
        $endpoint = trim((string) config('services.callmebot.endpoint', 'https://api.callmebot.com/whatsapp.php'));

        if ($phone === null || $apiKey === '' || $endpoint === '') {
            return;
        }

        try {
            $response = Http::timeout(4)->get($endpoint, [
                'phone' => $phone,
                'text' => self::buildMessage($order, $event),
                'apikey' => $apiKey,
            ]);

            if (!$response->successful()) {
                Log::warning('CallMeBot mengembalikan status gagal saat kirim notifikasi WA admin', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'status' => $response->status(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim notifikasi WhatsApp CallMeBot ke admin', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
