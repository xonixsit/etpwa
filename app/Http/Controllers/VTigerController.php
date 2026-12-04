<?php

namespace App\Http\Controllers;

use App\Models\WaContact;
use App\Models\WaMessage;
use App\Services\SuppressedContactException;
use App\Services\WhatsAppSender;
use Illuminate\Http\Request;

class VTigerController extends Controller
{
    /**
     * Send a WhatsApp message to a VTiger contact.
     */
    public function send(Request $request, WhatsAppSender $sender)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'min:10'],
            'message' => ['required', 'string', 'max:4096'],
            'contact_id' => ['nullable', 'string'],
            'contact_name' => ['nullable', 'string'],
        ]);

        $phone = WaContact::digitsOnly($data['phone']);
        
        if (!WaContact::isDialable($phone)) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid phone number format'
            ], 400);
        }

        try {
            $message = $sender->sendText($phone, trim($data['message']));
            
            if ($message->status === WaMessage::SENT) {
                return response()->json([
                    'success' => true,
                    'message_id' => $message->meta_id,
                    'phone' => $phone,
                    'contact_name' => $data['contact_name'] ?? null
                ], 200);
            } else {
                return response()->json([
                    'success' => false,
                    'error' => $message->error_title ?: 'Message failed to send',
                    'error_code' => $message->error_code
                ], 400);
            }
        } catch (SuppressedContactException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Contact has opted out of messages'
            ], 403);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => 'Internal server error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Send a WhatsApp template message.
     */
    public function sendTemplate(Request $request, WhatsAppSender $sender)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'min:10'],
            'template' => ['required', 'string'],
            'language' => ['required', 'string', 'max:10'],
            'variables' => ['nullable', 'array'],
            'contact_id' => ['nullable', 'string'],
            'contact_name' => ['nullable', 'string'],
        ]);

        $phone = WaContact::digitsOnly($data['phone']);
        
        if (!WaContact::isDialable($phone)) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid phone number format'
            ], 400);
        }

        try {
            $message = $sender->sendTemplate(
                $phone,
                $data['template'],
                $data['language'],
                $data['variables'] ?? []
            );
            
            if ($message->status === WaMessage::SENT) {
                return response()->json([
                    'success' => true,
                    'message_id' => $message->meta_id,
                    'phone' => $phone,
                    'contact_name' => $data['contact_name'] ?? null
                ], 200);
            } else {
                return response()->json([
                    'success' => false,
                    'error' => $message->error_title ?: 'Template failed to send',
                    'error_code' => $message->error_code
                ], 400);
            }
        } catch (SuppressedContactException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Contact has opted out of messages'
            ], 403);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => 'Internal server error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if a phone number is opted out/suppressed.
     */
    public function checkSuppression(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'min:10'],
        ]);

        $phone = WaContact::digitsOnly($data['phone']);
        $contact = WaContact::where('phone', $phone)->first();

        if (!$contact) {
            return response()->json([
                'is_suppressed' => false,
                'exists' => false
            ], 200);
        }

        return response()->json([
            'is_suppressed' => $contact->isOptedOut(),
            'exists' => true,
            'opted_out_at' => $contact->opted_out_at ? $contact->opted_out_at->toIso8601String() : null
        ], 200);
    }

    /**
     * Get message history for a phone number.
     */
    public function messageHistory(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'min:10'],
            'limit' => ['nullable', 'integer', 'max:100'],
        ]);

        $phone = WaContact::digitsOnly($data['phone']);
        $contact = WaContact::where('phone', $phone)->first();

        if (!$contact) {
            return response()->json([
                'messages' => [],
                'contact_found' => false
            ], 200);
        }

        $limit = $data['limit'] ?? 20;
        $messages = $contact->messages()
            ->orderBy('sent_at', 'desc')
            ->limit($limit)
            ->get(['id', 'direction', 'type', 'body', 'template_name', 'status', 'sent_at']);

        return response()->json([
            'contact_id' => $contact->id,
            'phone' => $contact->phone,
            'name' => $contact->profile_name,
            'messages' => $messages,
            'opted_out' => $contact->isOptedOut()
        ], 200);
    }
}
