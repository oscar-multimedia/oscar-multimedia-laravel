<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AdminTelegramNotifier
{
    /**
     * Resolve up to 5 Telegram chat IDs (supports personal ID or group ID like -100...).
     *
     * @return array<int, string>
     */
    public static function resolveChatIds(): array
    {
        $raw = trim((string) config('services.telegram.chat_id', ''));
        if ($raw === '') {
            return [];
        }

        $ids = [];
        foreach (explode(',', $raw) as $part) {
            $id = trim($part);
            if ($id !== '' && preg_match('/^-?\d+$/', $id)) {
                $ids[$id] = $id;
            }
            if (count($ids) >= 5) {
                break;
            }
        }

        return array_values($ids);
    }

    public static function buildMessage(Order $order, string $event = 'new_order'): string
    {
        $order->loadMissing(['items', 'paymentProofs']);
        $latestProof = $order->paymentProofs->sortByDesc('id')->first();

        $heading = $event === 'proof_reuploaded'
            ? '<b>BUKTI BAYAR BARU DIUNGGAH</b>'
            : '<b>PESANAN BARU WEBSITE</b>';

        $lines = [
            $heading,
            'No. Order <code>' . e($order->order_number) . '</code>',
            'Pelanggan <b>' . e($order->customer_name) . '</b> (' . e($order->customer_phone ?: '-') . ')',
            'Layanan ' . ($order->isPickup() ? 'Di Toko' : 'Diantar'),
            '',
            '<b>Rincian Item</b>',
        ];

        foreach ($order->items as $item) {
            $itemLine = '- ' . e($item->product_name) . ' x' . (int) $item->quantity;
            $optionSummary = OrderItem::formatOptionsList($item->selected_options);
            if ($optionSummary !== '') {
                $itemLine .= ' (' . e($optionSummary) . ')';
            }
            $lines[] = $itemLine;
        }

        $lines[] = '';
        $lines[] = 'Total Tagihan <b>Rp ' . number_format($order->total, 0, ',', '.') . '</b>';
        if ($latestProof) {
            $lines[] = 'Metode ' . e(strtoupper($latestProof->method));
        }

        $adminUrl = route('admin.orders.show', $order);
        $lines[] = '';
        $lines[] = 'Verifikasi di Admin ' . e($adminUrl);

        return implode("\n", $lines);
    }

    public static function sendSafe(?Order $order, string $event = 'new_order'): void
    {
        if (!$order) {
            return;
        }

        $token = trim((string) config('services.telegram.bot_token', ''));
        $chatIds = self::resolveChatIds();

        if ($token === '' || empty($chatIds)) {
            return;
        }

        $endpoint = "https://api.telegram.org/bot{$token}/sendMessage";
        $message = self::buildMessage($order, $event);
        $adminUrl = route('admin.orders.show', $order);

        foreach ($chatIds as $chatId) {
            $payload = [
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ];

            // Telegram only accepts HTTPS public URLs inside inline keyboard buttons
            if (str_starts_with($adminUrl, 'https://')) {
                $payload['reply_markup'] = [
                    'inline_keyboard' => [[
                        ['text' => 'Buka & Verifikasi di Admin', 'url' => $adminUrl],
                    ]],
                ];
            }

            try {
                $client = Http::timeout(4);
                if (PHP_OS_FAMILY === 'Windows' && file_exists(base_path('cacert.pem'))) {
                    $client = $client->withOptions(['verify' => base_path('cacert.pem')]);
                }

                $response = $client->post($endpoint, $payload);

                if (!$response->successful()) {
                    Log::warning('Telegram Bot mengembalikan status gagal saat kirim notifikasi admin', [
                        'order_id' => $order->id,
                        'order_number' => $order->order_number,
                        'chat_id' => $chatId,
                        'status' => $response->status(),
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim notifikasi Telegram ke admin', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'chat_id' => $chatId,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
