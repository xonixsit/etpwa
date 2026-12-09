<?php

namespace App\Jobs;

use App\Models\WaContact;
use App\Models\WaMessage;
use App\Services\AutoResponder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessInboundEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public array $item) {}

    public function handle(): void
    {
        match ($this->item['kind'] ?? '') {
            'profile' => $this->profile(),
            'message' => $this->message(),
            'status' => $this->status(),
            default => null,
        };
    }

    private function profile(): void
    {
        $contact = WaContact::fromPhone($this->item['phone']);
        $contact->update([
            'profile_name' => $this->item['name'],
            'wa_id' => $this->item['wa_id'] ?? null,
        ]);
    }

    private function message(): void
    {
        $item = $this->item;
        $at = $item['sent_at'] ?? now();
        $inbound = $item['direction'] === WaMessage::IN;

        $contact = WaContact::fromPhone($item['phone']);
        
        $attrs = [
            'wa_contact_id' => $contact->id,
            'meta_id' => $item['meta_id'],
            'direction' => $item['direction'],
            'type' => $item['type'],
            'body' => $item['text'],
            'template_name' => $item['template_name'],
            'template_lang' => $item['template_lang'],
            'sent_at' => $at,
            'raw' => $item['raw'],
            'media_id' => $item['media_id'] ?? null,
            'media_type' => $item['media_type'] ?? null,
            'media_caption' => $item['media_caption'] ?? null,
            'media_mime_type' => $item['media_mime_type'] ?? null,
            'media_sha256' => $item['media_sha256'] ?? null,
            'media_url' => $item['media_url'] ?? null,
            'media_filename' => $item['media_filename'] ?? null,
        ];

        // R27: status is only ever *claimed* for an inbound message. For an outbound echo the
        // key is absent, so updateOrCreate leaves whatever the sender wrote (sent/delivered/
        // read/failed) alone instead of blanking it.
        if ($inbound) {
            $attrs['status'] = WaMessage::INCOMING;
        }

        $row = WaMessage::record($attrs);

        // Download and store media if this is an inbound message with media_url
        if ($inbound && !empty($item['media_url'])) {
            $this->downloadAndStoreMedia($row, $item['media_url']);
        }

        if ($inbound) {
            // R31: an unusable timestamp is not evidence of a reply time, and last_inbound_at is
            // what opens the service window, so the contact is left alone. The row above still
            // gets now(), because wa_messages.sent_at is NOT NULL.
            if ($item['sent_at'] !== null) {
                $contact->touchInbound($item['sent_at']);
            }
            app(AutoResponder::class)->handle($row, $item['button_id']);
        }
    }

    private function status(): void
    {
        $item = $this->item;
        $row = WaMessage::findByMetaId($item['meta_id']);
        if ($row === null) {
            return;
        }

        $contactId = WaContact::where('phone', $item['phone'])->value('id');
        if ($contactId === null || (int) $row->wa_contact_id !== (int) $contactId) {
            return;
        }

        $row->applyStatus($item['status'], $item['status_at'] ?? now(),
            $item['error_code'], $item['error_title']);
    }

    private function downloadAndStoreMedia(WaMessage $message, string $mediaUrl): void
    {
        $token = (string) config('whatsapp.token', '');
        if ($token === '') {
            return;
        }

        try {
            // Check if media is already downloaded
            $mediaPath = storage_path('app/media/' . $message->id);
            if (file_exists($mediaPath)) {
                return;
            }

            // Handle Facebook media URLs
            $url = $mediaUrl;
            if (str_contains($mediaUrl, 'lookaside.fbsbx.com')) {
                if (!str_contains($mediaUrl, '?')) {
                    $url .= '?access_token=' . $token;
                } else {
                    $url .= '&access_token=' . $token;
                }
            } else {
                $url = \Illuminate\Support\Facades\Http::withToken($token)->get($mediaUrl);
            }

            $response = \Illuminate\Support\Facades\Http::timeout(30)->get($url);

            if ($response->failed()) {
                \Log::warning('Failed to download media', [
                    'message_id' => $message->id,
                    'media_url' => $mediaUrl,
                    'status' => $response->status()
                ]);
                return;
            }

            // Create media directory if it doesn't exist
            $mediaDir = storage_path('app/media');
            if (!is_dir($mediaDir)) {
                mkdir($mediaDir, 0755, true);
            }

            // Save media file
            file_put_contents($mediaPath, $response->body());

            // Store local path in message
            $message->update(['media_path' => 'media/' . $message->id]);

        } catch (\Throwable $e) {
            \Log::error('Error downloading media', [
                'message_id' => $message->id,
                'error' => $e->getMessage()
            ]);
        }
    }
}
