<?php

namespace App\Http\Controllers;

use App\Models\WaContact;
use App\Models\WaMessage;
use App\Services\SuppressedContactException;
use App\Services\WhatsAppSender;
use CURLFile;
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

    /**
     * Send a document via WhatsApp to a VTiger contact.
     */
    public function sendDocument(Request $request, WhatsAppSender $sender)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'min:10'],
            'file' => ['required', 'file', 'max:10240'],
            'caption' => ['nullable', 'string', 'max:1024'],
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
            $file = $data['file'];
            $filename = $file->getClientOriginalName();
            $mimeType = $file->getMimeType();
            
            // Upload to Meta's servers first using the Media Upload API
            $token = (string) config('whatsapp.token', '');
            $phoneId = (string) config('whatsapp.phone_id', '');
            
            if ($token === '' || $phoneId === '') {
                return response()->json([
                    'success' => false,
                    'error' => 'WhatsApp token or phone ID not configured'
                ], 500);
            }
            
            // Upload file to Meta's servers
            $url = "https://graph.facebook.com/v20.0/{$phoneId}/media";
            $ch = curl_init($url);
            
            $cfile = new CURLFile($file->getRealPath(), $mimeType, $filename);
            
            $postFields = [
                'messaging_product' => 'whatsapp',
                'file' => $cfile,
            ];
            
            if ($data['caption']) {
                $postFields['caption'] = $data['caption'];
            }
            
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $token,
            ]);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode !== 200) {
                $error = json_decode($response, true);
                return response()->json([
                    'success' => false,
                    'error' => 'Failed to upload to Meta: ' . ($error['error']['message'] ?? 'Unknown error'),
                    'error_code' => $httpCode
                ], 400);
            }
            
            $result = json_decode($response, true);
            $mediaId = $result['id'] ?? null;
            
            if (!$mediaId) {
                return response()->json([
                    'success' => false,
                    'error' => 'Failed to get media ID from Meta'
                ], 400);
            }
            
            // Send document using the media ID
            $payload = [
                'messaging_product' => 'whatsapp',
                'to' => $phone,
                'type' => 'document',
                'document' => ['id' => $mediaId]
            ];
            
            if ($data['caption']) {
                $payload['document']['caption'] = $data['caption'];
            }
            
            // Store the media ID for future reference
            $message = WaMessage::record([
                'wa_contact_id' => null,
                'meta_id' => null,
                'direction' => WaMessage::OUT,
                'type' => 'document',
                'body' => $data['caption'] ?? null,
                'media_id' => $mediaId,
                'media_filename' => $filename,
                'media_mime_type' => $mimeType,
                'sent_at' => now(),
                'raw' => $payload,
            ]);
            
            // Create contact if not exists
            $contact = WaContact::firstOrCreate(['phone' => $phone], [
                'profile_name' => $data['contact_name'] ?? $phone
            ]);
            $message->wa_contact_id = $contact->id;
            $message->save();
            
            // Now send to Meta
            $sendUrl = "https://graph.facebook.com/v20.0/{$phoneId}/messages";
            $ch = curl_init($sendUrl);
            
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ]);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            $sendResponse = curl_exec($ch);
            $sendHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($sendHttpCode !== 200) {
                $error = json_decode($sendResponse, true);
                $message->update([
                    'status' => WaMessage::FAILED,
                    'error_code' => $error['error']['code'] ?? $sendHttpCode,
                    'error_title' => $error['error']['message'] ?? 'Send failed',
                ]);
                return response()->json([
                    'success' => false,
                    'error' => 'Failed to send: ' . ($error['error']['message'] ?? 'Unknown error'),
                    'error_code' => $error['error']['code'] ?? $sendHttpCode
                ], 400);
            }
            
            $sendResult = json_decode($sendResponse, true);
            $wamid = $sendResult['messages'][0]['id'] ?? null;
            
            $message->update([
                'meta_id' => $wamid,
                'status' => WaMessage::SENT,
            ]);
            
            return response()->json([
                'success' => true,
                'message_id' => $wamid,
                'phone' => $phone,
                'contact_name' => $data['contact_name'] ?? null
            ], 200);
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
     * Send a welcome template to a new contact.
     */
    public function sendWelcomeTemplate(Request $request, WhatsAppSender $sender)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'min:10'],
            'contact_name' => ['nullable', 'string'],
        ]);

        $phone = WaContact::digitsOnly($data['phone']);
        
        if (!WaContact::isDialable($phone)) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid phone number format'
            ], 400);
        }

        // Use welcome template from config
        $template = config('whatsapp.welcome_template');
        $language = config('whatsapp.welcome_language', 'en_US');

        try {
            // Send welcome template without variables (simple welcome brand message)
            $message = $sender->sendTemplate(
                $phone,
                $template,
                $language
            );
            
            if ($message->status === WaMessage::SENT) {
                return response()->json([
                    'success' => true,
                    'message_id' => $message->meta_id,
                    'phone' => $phone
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
}
