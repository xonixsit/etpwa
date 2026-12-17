<?php

namespace App\Http\Controllers;

use App\Models\WaContact;
use App\Models\WaMessage;
use App\Services\SuppressedContactException;
use App\Services\WhatsAppSender;
use CURLFile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InboxController extends Controller
{
    public function contacts(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $filter = $this->normalizeFilter($request->query('filter'));
        $since = $request->query('since');

        $contacts = $this->contactQuery($q, $filter, $since)
            ->paginate(30);

        return view('inbox.contacts', [
            'contacts' => $contacts,
            'q' => $q,
            'filter' => $filter,
            'since' => $since,
            'counts' => $this->filterCounts($q, $since),
        ]);
    }

    public function thread(WaContact $contact)
    {
        $contact = $this->contactQuery()->findOrFail($contact->getKey());
        $totalContactsCount = $this->contactQuery()->count();
        $recentContacts = $this->contactQuery()->limit(12)->get();

        if (! $recentContacts->contains('id', $contact->id)) {
            $recentContacts = $recentContacts->take(11)->prepend($contact)->values();
        }

        $messages = $contact->messages()->get();
        $templates = $this->fetchTemplates();
        $choices = array_keys($templates);

        return view('inbox.thread', [
            'contact' => $contact,
            'recentContacts' => $recentContacts,
            'totalContactsCount' => $totalContactsCount,
            'messages' => $messages,
            'choices' => $choices,
            'templateLanguages' => $templates,
        ]);
    }

    private function contactQuery(string $q = '', string $filter = 'all', string $since = null): Builder
    {
        $windowHours = (int) config('whatsapp.window_hours', 24);
        $windowCutoff = now()->subHours($windowHours);

        $query = WaContact::query()
            ->with(['latestMessage:id,wa_contact_id,direction,type,body,template_name,sent_at,status'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('phone', 'like', '%'.$q.'%')
                        ->orWhere('profile_name', 'like', '%'.$q.'%');
                });
            });

        // Date range filter
        if ($since) {
            $query->when($since === 'today', function ($q) {
                $q->whereDate('last_inbound_at', '>=', now()->startOfDay())
                    ->orWhereDate('created_at', '>=', now()->startOfDay());
            })
            ->when($since === 'yesterday', function ($q) {
                $q->whereDate('last_inbound_at', '>=', now()->subDay()->startOfDay())
                    ->whereDate('last_inbound_at', '<', now()->startOfDay())
                    ->orWhere(function ($q2) {
                        $q2->whereDate('created_at', '>=', now()->subDay()->startOfDay())
                            ->whereDate('created_at', '<', now()->startOfDay());
                    });
            })
            ->when($since === 'last_7_days', function ($q) {
                $q->whereDate('last_inbound_at', '>=', now()->subDays(7))
                    ->orWhereDate('created_at', '>=', now()->subDays(7));
            })
            ->when($since === 'last_30_days', function ($q) {
                $q->whereDate('last_inbound_at', '>=', now()->subDays(30))
                    ->orWhereDate('created_at', '>=', now()->subDays(30));
            });
        }

        return $query
            ->when($filter === 'needs_reply', function (Builder $query) use ($windowCutoff) {
                $query->whereNull('opted_out_at')
                    ->where('last_inbound_at', '>', $windowCutoff)
                    ->whereHas('latestMessage', fn (Builder $latest) => $latest->where('direction', WaMessage::IN));
            })
            ->when($filter === 'template_only', function (Builder $query) use ($windowCutoff) {
                $query->whereNull('opted_out_at')
                    ->where(function (Builder $inner) use ($windowCutoff) {
                        $inner->whereNull('last_inbound_at')
                            ->orWhere('last_inbound_at', '<=', $windowCutoff);
                    });
            })
            ->when($filter === 'opted_out', fn (Builder $query) => $query->whereNotNull('opted_out_at'))
            ->withCount(['messages as inbound_count' => fn ($q2) => $q2->where('direction', WaMessage::IN)])
            ->withCount(['messages as outbound_count' => fn ($q2) => $q2->where('direction', WaMessage::OUT)])
            ->orderByRaw('coalesce(last_inbound_at, created_at) desc')
            ->orderByDesc('id');
    }

    private function filterCounts(string $q, string $since = null): array
    {
        $baseQuery = $this->contactQuery($q, 'all', $since);
        
        return [
            'all' => $baseQuery->count(),
            'needs_reply' => $this->contactQuery($q, 'needs_reply', $since)->count(),
            'template_only' => $this->contactQuery($q, 'template_only', $since)->count(),
            'opted_out' => $this->contactQuery($q, 'opted_out', $since)->count(),
        ];
    }

    private function normalizeFilter(mixed $filter): string
    {
        return in_array($filter, ['all', 'needs_reply', 'template_only', 'opted_out'], true)
            ? $filter
            : 'all';
    }

    private function fetchTemplates(): array
    {
        // Fall back to config if no API credentials
        $token  = (string) config('whatsapp.token', '');
        $wabaId = (string) config('whatsapp.waba_id', '');

        if ($token === '' || $wabaId === '') {
            // Still populate params from config for templates that have no variables
            $configTemplates = config('whatsapp.template_choices', []);
            $paramsInfo = [];
            foreach ($configTemplates as $name) {
                $labels = (array) config('whatsapp.template_variable_labels.' . $name, []);
                if (empty($labels)) {
                    $labels = [];
                }
                $paramsInfo[$name] = [
                    'count' => count($labels),
                    'labels' => $labels
                ];
            }
            cache()->put('wa_template_params', $paramsInfo, 600);
            return $configTemplates;
        }

        // Cache for 10 minutes so every thread page load doesn't hit Meta
        return cache()->remember('wa_templates', 600, function () use ($token, $wabaId) {
            try {
                $res = \Illuminate\Support\Facades\Http::withToken($token)
                    ->timeout(8)
                    ->get("https://graph.facebook.com/v20.0/{$wabaId}/message_templates", [
                        'fields' => 'name,status,language,components',
                        'limit'  => 200,
                    ]);

                $data = $res->json('data', []);

                // Build templates array: name => language
                $templates = [];
                foreach ($data as $template) {
                    if ($template['status'] === 'APPROVED' && !empty($template['name'])) {
                        $templates[$template['name']] = $template['language'] ?? 'en';
                    }
                }

                // Also store params count and labels
                $paramsInfo = [];
                foreach ($data as $template) {
                    if ($template['status'] === 'APPROVED' && !empty($template['name'])) {
                        $paramCount = 0;
                        $paramLabels = [];
                        if (isset($template['components']) && is_array($template['components'])) {
                            foreach ($template['components'] as $component) {
                                if ($component['type'] === 'BODY' && isset($component['text'])) {
                                    preg_match_all('/\{\{(\d+)\}\}/', $component['text'], $matches);
                                    $paramCount = count($matches[1]);
                                    $paramLabels = array_map(function($n) { return "{{$n}}"; }, $matches[1]);
                                    break;
                                }
                            }
                        }
                        // Merge with configured labels if available
                        $configuredLabels = (array) config('whatsapp.template_variable_labels.' . $template['name'], []);
                        if (!empty($configuredLabels)) {
                            $paramLabels = [];
                            foreach ($configuredLabels as $i => $label) {
                                $paramLabels[] = '{{' . ($i+1) . '}}: ' . $label;
                            }
                        }
                        $paramsInfo[$template['name']] = [
                            'count' => $paramCount,
                            'labels' => $paramLabels
                        ];
                    }
                }
                cache()->put('wa_template_params', $paramsInfo, 600);

                return $templates;
            } catch (\Throwable $e) {
                // On error, use config fallback and populate empty params
                $configTemplates = config('whatsapp.template_choices', []);
                $paramsInfo = [];
                foreach ($configTemplates as $name) {
                    $labels = (array) config('whatsapp.template_variable_labels.' . $name, []);
                    $formattedLabels = [];
                    foreach ($labels as $i => $label) {
                        $formattedLabels[] = '{{' . ($i+1) . '}}: ' . $label;
                    }
                    $paramsInfo[$name] = [
                        'count' => count($labels),
                        'labels' => $formattedLabels
                    ];
                }
                cache()->put('wa_template_params', $paramsInfo, 600);
                return $configTemplates;
            }
        });
    }

    public function reply(Request $request, WaContact $contact, WhatsAppSender $sender)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:4096']]);

        if (! $contact->windowOpen()) {
            return back()->withInput()->withErrors(['window' => 'The 24-hour reply window is closed. Send an approved template instead.']);
        }

        try {
            $message = $sender->sendText($contact->phone, trim($data['body']));
        } catch (SuppressedContactException $e) {
            return back()->withInput()->withErrors(['window' => $e->getMessage()]);
        }

        return back()->with('result', $message->status === WaMessage::FAILED
            ? 'Meta refused: '.$message->error_title
            : 'Sent.');
    }

    public function template(Request $request, WaContact $contact, WhatsAppSender $sender)
    {
        $templates = $this->fetchTemplates();
        $choices = array_keys($templates);
        $paramsCount = cache()->get('wa_template_params', []);
        
        $data = $request->validate([
            'template' => ['required', 'string', Rule::in($choices)],
            'variables' => ['nullable', 'string', 'max:500'],
        ]);

        // Only parse variables if the template expects them
        $variables = [];
        $expectedParams = $paramsCount[$data['template']] ?? 0;
        if ($expectedParams > 0 && $data['variables']) {
            $variables = array_values(array_filter(array_map('trim',
                explode(',', (string) ($data['variables'] ?? '')))));
            // Limit to expected params count
            $variables = array_slice($variables, 0, $expectedParams);
        }

        // Get the correct language for this template from Meta
        $language = $templates[$data['template']] ?? 'en';

        try {
            $message = $sender->sendTemplate($contact->phone, $data['template'], $language, $variables);
        } catch (SuppressedContactException $e) {
            return back()->withInput()->withErrors(['template' => $e->getMessage()]);
        }

        return back()->with('result', $message->status === WaMessage::FAILED
            ? 'Meta refused ('.$message->error_code.'): '.$message->error_title
            : 'Template sent.');
    }

    public function sendDocument(Request $request, WaContact $contact, WhatsAppSender $sender)
    {
        $request->merge(['file' => $request->file('file')]);
        
        $validator = $request->validateWithBag('file', [
            'file' => [
                'required', 
                'file',
                'max:10240', // 10MB max for Meta
                'mimes:pdf,doc,docx,png,jpg,jpeg,gif,mp4,3gp,mpeg,mp3,ogg,wav,aac' // Meta allowed formats
            ],
            'caption' => ['nullable', 'string', 'max:1024'],
        ]);
        
        $data = $validator;

        try {
            $file = $data['file'];
            $filename = $file->getClientOriginalName();
            $mimeType = $file->getMimeType();
            
            // Upload to Meta's servers first using the Media Upload API
            $token = (string) config('whatsapp.token', '');
            $phoneId = (string) config('whatsapp.phone_id', '');
            
            if ($token === '' || $phoneId === '') {
                return back()->withInput()->withErrors(['file' => 'WhatsApp token or phone ID not configured']);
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
                return back()->withInput()->withErrors(['file' => 'Failed to upload to Meta: ' . ($error['error']['message'] ?? 'Unknown error')]);
            }
            
            $result = json_decode($response, true);
            $mediaId = $result['id'] ?? null;
            
            if (!$mediaId) {
                return back()->withInput()->withErrors(['file' => 'Failed to get media ID from Meta']);
            }
            
            // Send document using the media ID
            $payload = [
                'messaging_product' => 'whatsapp',
                'to' => $contact->phone,
                'type' => 'document',
                'document' => ['id' => $mediaId]
            ];
            
            if ($data['caption']) {
                $payload['document']['caption'] = $data['caption'];
            }
            
            // Store the media ID for future reference
            $message = WaMessage::record([
                'wa_contact_id' => $contact->id,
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
                return back()->withInput()->withErrors(['file' => 'Failed to send: ' . ($error['error']['message'] ?? 'Unknown error')]);
            }
            
            $sendResult = json_decode($sendResponse, true);
            $wamid = $sendResult['messages'][0]['id'] ?? null;
            
            $message->update([
                'meta_id' => $wamid,
                'status' => WaMessage::SENT,
            ]);
            
            return back()->with('result', 'Document sent successfully');
        } catch (SuppressedContactException $e) {
            return back()->withInput()->withErrors(['file' => $e->getMessage()]);
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['file' => 'Error: ' . $e->getMessage()]);
        }
    }

    public function optOut(WaContact $contact)
    {
        $contact->optOut('manual');

        return back()->with('result', 'Marked opted out. No further messages will be sent to this number.');
    }

    public function downloadMedia(WaMessage $message)
    {
        // Check if message exists and has media
        if ($message === null) {
            abort(404, 'Message not found');
        }

        // Check if media is stored locally
        if ($message->media_path && file_exists(storage_path('app/' . $message->media_path))) {
            $path = storage_path('app/' . $message->media_path);
            $contentType = $message->media_mime_type ?? 'application/octet-stream';
            $filename = $message->media_filename ?? ($message->media_id ?? 'media');
            
            return response()->file($path, [
                'Content-Type' => $contentType,
                'Content-Disposition' => 'attachment; filename="' . $filename . '"'
            ]);
        }
        
        // Handle files stored in storage/app/documents/ (old path)
        if ($message->media_url && str_contains($message->media_url, 'storage/documents/')) {
            $relativePath = str_replace('/storage/documents/', '', $message->media_url);
            $storagePath = storage_path('app/documents/' . $relativePath);
            
            if (file_exists($storagePath)) {
                $contentType = $message->media_mime_type ?? 'application/octet-stream';
                $filename = $message->media_filename ?? 'document';
                
                return response()->file($storagePath, [
                    'Content-Type' => $contentType,
                    'Content-Disposition' => 'attachment; filename="' . $filename . '"'
                ]);
            }
        }

        // Fallback to fetching from Facebook if local file not found
        if ($message->media_url === null) {
            abort(404, 'Media not available');
        }

        $token = (string) config('whatsapp.token', '');
        if ($token === '') {
            abort(500, 'WhatsApp token not configured');
        }

        $url = $message->media_url;
        
        if (str_contains($url, 'lookaside.fbsbx.com')) {
            // For Facebook media URLs, try multiple token approaches
            $token = (string) config('whatsapp.token', '');
            
            // Try with query param
            $finalUrl = $url;
            if (!str_contains($url, '?')) {
                $finalUrl .= '?access_token=' . $token;
            } else {
                $finalUrl .= '&access_token=' . $token;
            }
            
            try {
                $response = \Illuminate\Support\Facades\Http::timeout(30)->get($finalUrl);
                
                if ($response->successful() && $response->body() !== 'Media not available') {
                    goto store_and_return;
                }
                
                \Log::info('Facebook media with query param failed', [
                    'status' => $response->status(),
                    'body' => substr($response->body(), 0, 200)
                ]);
            } catch (\Throwable $e) {
                \Log::warning('Media download with query param error: ' . $e->getMessage());
            }
            
            // Try with Bearer token
            try {
                $response = \Illuminate\Support\Facades\Http::withToken($token)->timeout(30)->get($url);
                
                if ($response->successful() && $response->body() !== 'Media not available') {
                    goto store_and_return;
                }
                
                \Log::info('Facebook media with Bearer token failed', [
                    'status' => $response->status(),
                    'body' => substr($response->body(), 0, 200)
                ]);
            } catch (\Throwable $e) {
                \Log::warning('Media download with Bearer token error: ' . $e->getMessage());
            }
            
            \Log::error('Facebook media download failed - both token methods failed', [
                'message_id' => $message->id,
                'media_url' => $url
            ]);
            abort(404, 'Media not available');
            
            store_and_return:
        } else {
            try {
                $response = \Illuminate\Support\Facades\Http::withToken($token)->timeout(30)->get($url);
            } catch (\Throwable $e) {
                \Log::error('Media download error: ' . $e->getMessage(), [
                    'message_id' => $message->id,
                    'media_url' => $message->media_url,
                    'error' => $e->getMessage()
                ]);
                abort(500, 'Error downloading media: ' . $e->getMessage());
            }
        }

        if ($response->failed()) {
            \Log::warning('Media download failed', [
                'status' => $response->status(),
                'message_id' => $message->id,
                'media_url' => $message->media_url
            ]);
            
            // Check if media was received recently and might be downloadable
            if ($message->direction === 'in' && $message->sent_at && $message->sent_at->gt(now()->subDays(1))) {
                abort(500, 'Media temporarily unavailable. WhatsApp may require re-authentication to access this media. Please try again later or contact your administrator.');
            } else {
                abort(404, 'Media expired or not available. WhatsApp only stores media for ~48 hours and requires valid authentication to access.');
            }
        }

        $contentType = $response->header('Content-Type');
        if (!$contentType) {
            abort(404, 'Media not available');
        }

        $content = $response->body();
        if (!$content) {
            abort(404, 'Media not available');
        }

        $filename = $message->media_filename ?? ($message->media_id ?? 'media') . '.' . $this->getExtensionFromContentType($contentType);

        return response($content, 200)
            ->header('Content-Type', $contentType)
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    private function getExtensionFromContentType(string $contentType): string
    {
        $map = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'video/mp4' => 'mp4',
            'video/3gpp' => '3gp',
            'audio/mpeg' => 'mp3',
            'audio/ogg' => 'ogg',
            'audio/wav' => 'wav',
            'audio/aac' => 'aac',
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'text/plain' => 'txt',
            'application/zip' => 'zip',
        ];

        return $map[$contentType] ?? 'bin';
    }
}
