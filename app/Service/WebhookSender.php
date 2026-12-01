<?php

namespace App\Service;

use App\Jobs\WebhookDeliver;
use App\Models\WebhookDelivery;
use App\Models\WebhookDeliveryAttempt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class WebhookSender
{
    public function send(int $deliveryId): void
    {
        $claimed = WebhookDelivery::whereKey($deliveryId)
            ->whereIn('status', ['pending', 'retrying'])
            ->where(fn ($query) => $query->whereNull('next_retry_at')
                ->orWhere('next_retry_at', '<=', now()))
            ->update(['status' => 'sending', 'processing_started_at' => now()]);

        if ($claimed === 0) {
            return;
        }

        $delivery = WebhookDelivery::with(['event', 'endpoint'])->findOrFail($deliveryId);
        $endpoint = $delivery->endpoint;

        if ($endpoint->trashed() || ! $endpoint->is_active) {
            $delivery->update(['status' => 'failed', 'next_retry_at' => null, 'processing_started_at' => null]);

            return;
        }

        $body = json_encode(
            $delivery->event->payload,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION,
        );

        $headers = [
            'X-Signature' => hash_hmac('sha256', $body, $endpoint->secret),
            'X-Event-Id' => $delivery->event->event_id,
            'X-Timestamp' => (string) now()->timestamp,
        ];

        $responseCode = null;
        $successful = false;
        $error = null;

        try {
            $response = Http::timeout(config('coldchain.webhooks.timeout'))
                ->withoutRedirecting()
                ->withHeaders($headers)
                ->withBody($body, 'application/json')
                ->post($endpoint->url);

            $responseCode = $response->status();
            $successful = $response->successful();
            $error = $successful ? null : 'Non-2xx response';
        } catch (Throwable) {
            $error = 'Connection failed or timed out';
        }

        $this->record($delivery, $successful, $responseCode, $error);
    }

    private function record(WebhookDelivery $delivery, bool $successful, ?int $responseCode, ?string $error): void
    {
        DB::transaction(function () use ($delivery, $successful, $responseCode, $error) {
            $attempt = $delivery->attempt_count + 1;
            $delays = config('coldchain.webhooks.retry_delays');
            $nextRetryAt = null;
            $delay = null;

            if (! $successful && $attempt < $delivery->max_attempts) {
                // resend হলে delay আবার শুরু থেকে গোনা হবে
                $cycleStart = $delivery->max_attempts - (count($delays) + 1);
                $delay = $delays[$attempt - $cycleStart - 1] ?? end($delays);
                $nextRetryAt = now()->addSeconds($delay);
            }

            WebhookDeliveryAttempt::create([
                'webhook_delivery_id' => $delivery->id,
                'webhook_event_id' => $delivery->webhook_event_id,
                'webhook_endpoint_id' => $delivery->webhook_endpoint_id,
                'attempt_number' => $attempt,
                'status' => $successful ? 'success' : 'failed',
                'response_code' => $responseCode,
                'error_message' => $error,
                'next_retry_at' => $nextRetryAt,
            ]);

            $delivery->update([
                'status' => $successful ? 'success' : ($nextRetryAt ? 'retrying' : 'failed'),
                'attempt_count' => $attempt,
                'last_response_code' => $responseCode,
                'next_retry_at' => $nextRetryAt,
                'processing_started_at' => null,
            ]);

            if ($nextRetryAt !== null) {
                WebhookDeliver::dispatch($delivery->tenant_id, $delivery->id)
                    ->onQueue('webhooks')
                    ->delay($delay)
                    ->afterCommit();
            }
        });
    }
}
