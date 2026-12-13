<?php

namespace App\Services;

use App\Models\Kontak;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AdminWhatsappNotifier
{
    /**
     * Resolve and normalize up to 5 admin WhatsApp phone numbers (62...).
     *
     * @return array<int, string>
     */
    public static function resolveTargets(): array
    {
        $rawList = trim((string) config('services.wablas.admin_target', ''));
        $candidates = $rawList !== '' ? explode(',', $rawList) : [];

        if (empty($candidates)) {
            try {
                $waLink = (string) (Kontak::first()?->whatsapp_link ?? '');
                if ($waLink !== '') {
                    $candidates[] = $waLink;
                }
            } catch (\Throwable) {
                return [];
            }
        }

        $targets = [];
        foreach ($candidates as $raw) {
            $digits = preg_replace('/\D+/', '', trim((string) $raw));
            if ($digits === '') {
                continue;
            }
            if (str_starts_with($digits, '0')) {
                $digits = '62' . substr($digits, 1);
            }
            if (strlen($digits) >= 8) {
                $targets[$digits] = $digits;
            }
            if (count($targets) >= 5) {
                break;
            }
        }

        return array_values($targets);
    }

    public static function buildAuthorizationHeader(): ?string
    {
        $token = trim((string) config('services.wablas.token', ''));
        if ($token === '') {
            return null;
        }

        $secret = trim((string) config('services.wablas.secret_key', ''));

        return $secret !== '' ? "{$token}.{$secret}" : $token;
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

        $baseUrl = rtrim(trim((string) config('services.wablas.base_url', '')), '/');
        $auth = self::buildAuthorizationHeader();
        $targets = self::resolveTargets();

        if ($baseUrl === '' || $auth === null || empty($targets)) {
            return;
        }

        $endpoint = "{$baseUrl}/api/send-message";
        $message = self::buildMessage($order, $event);

        foreach ($targets as $phone) {
            try {
                $response = Http::withHeaders(['Authorization' => $auth])
                    ->asForm()
                    ->timeout(4)
                    ->post($endpoint, [
                        'phone' => $phone,
                        'message' => $message,
                    ]);

                if (!$response->successful()) {
                    Log::warning('Wablas mengembalikan status gagal saat kirim notifikasi admin', [
                        'order_id' => $order->id,
                        'order_number' => $order->order_number,
                        'phone' => $phone,
                        'status' => $response->status(),
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim notifikasi WhatsApp Wablas ke admin', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'phone' => $phone,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
