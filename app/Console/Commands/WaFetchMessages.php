<?php

namespace App\Console\Commands;

use App\Models\WaContact;
use App\Models\WaMessage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class WaFetchMessages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:wa-fetch-messages
                            {--limit=50 : Maximum messages to fetch per contact}
                            {--days=30 : How many days back to fetch}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch messages from WhatsApp Business API';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $limit = (int) $this->option('limit');
        $days = (int) $this->option('days');

        $token = (string) config('whatsapp.token', '');
        $phoneId = (string) config('whatsapp.phone_id', '');

        if ($token === '' || $phoneId === '') {
            $this->error('WhatsApp token or phone ID not configured');
            return 1;
        }

        $since = now()->subDays($days)->timestamp;
        $this->info("Fetching messages since " . date('Y-m-d H:i:s', $since));

        // Get all contacts
        $contacts = WaContact::whereHas('messages', function ($q) use ($since) {
            $q->where('sent_at', '>=', date('Y-m-d H:i:s', $since));
        })->orWhereDoesntHave('messages')->get();

        $totalMessages = 0;

        foreach ($contacts as $contact) {
            $this->line("Fetching for +{$contact->phone}...");
            $messages = $this->fetchContactMessages($contact, $token, $phoneId, $limit);
            $totalMessages += $messages;
        }

        $this->info("Fetched {$totalMessages} messages total");
        return 0;
    }

    private function fetchContactMessages($contact, $token, $phoneId, $limit)
    {
        $messages = 0;
        // Use the contact's wa_id if available, otherwise construct from phone
        $waId = $this->getContactWaId($contact, $token, $phoneId);
        if ($waId === null) {
            $this->warn("Could not find wa_id for +{$contact->phone}");
            return 0;
        }

        // Clean the wa_id (remove @s.whatsapp.net suffix if present)
        $waIdNumber = explode('@', $waId)[0];

        // The correct endpoint is /phone-id/messages?filter=interactive&to=wa-id
        // But for fetching all messages, we use /messages on the phone-id and filter locally
        $url = "https://graph.facebook.com/v20.0/{$phoneId}/messages?limit={$limit}&access_token={$token}";

        try {
            $response = Http::get($url);
            
            if ($response->failed()) {
                $this->warn("Failed to fetch messages for +{$contact->phone} ({$url}): " . $response->status() . " - " . $response->body());
                return 0;
            }

            $data = $response->json();
            $items = $data['data'] ?? [];

            foreach ($items as $item) {
                // Check if this message is from this contact
                if ($item['from'] ?? '' !== $waIdNumber) {
                    continue;
                }
                
                // Skip if this message already exists
                $metaId = $item['id'] ?? '';
                if (WaMessage::where('meta_id', $metaId)->exists()) {
                    continue;
                }

                $msgType = $item['type'] ?? 'text';
                $textBody = $item['text']['body'] ?? null;
                $timestamp = $item['timestamp'] ?? now()->timestamp;

                WaMessage::record([
                    'wa_contact_id' => $contact->id,
                    'meta_id' => $metaId,
                    'direction' => WaMessage::IN,
                    'type' => $msgType,
                    'body' => $textBody,
                    'sent_at' => now()->setTimestamp($timestamp),
                    'raw' => $item,
                ]);
                $messages++;
            }

        } catch (\Exception $e) {
            $this->warn("Error fetching for +{$contact->phone}: " . $e->getMessage());
        }

        return $messages;
    }

    private function getContactWaId($contact, $token, $phoneId)
    {
        // Use the stored wa_id if available
        if ($contact->wa_id) {
            return $contact->wa_id;
        }
        
        // Otherwise try to fetch via phone number lookup
        $phone = WaContact::digitsOnly($contact->phone);
        
        $url = "https://graph.facebook.com/v20.0/{$phoneId}/phone-numbers?phone-number=1{$phone}&access_token={$token}";
        
        try {
            $response = Http::get($url);
            $data = $response->json();
            
            if ($response->successful() && isset($data['wa_id'])) {
                // Store it for future use
                $contact->update(['wa_id' => $data['wa_id']]);
                return $data['wa_id'];
            }
        } catch (\Exception $e) {
            // Silently fail
        }
        
        return null;
    }
}