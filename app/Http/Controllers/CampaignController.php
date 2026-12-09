<?php

namespace App\Http\Controllers;

use App\Models\WaContact;
use App\Models\WaMessage;
use App\Services\SuppressedContactException;
use App\Services\WhatsAppSender;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CampaignController extends Controller
{
    public function index(Request $request)
    {
        $templates = $this->fetchTemplates();
        
        return view('inbox.campaigns', [
            'templates' => $templates,
            'q' => $request->query('q', ''),
        ]);
    }

    public function send(Request $request, WhatsAppSender $sender)
    {
        $data = $request->validate([
            'template' => ['required', 'string'],
            'variables' => ['nullable', 'string', 'max:500'],
            'recipients' => ['required', 'string'],
            'name_field' => ['nullable', 'string'],
        ]);

        $templates = $this->fetchTemplates();
        if (!array_key_exists($data['template'], $templates)) {
            return back()->withErrors(['template' => 'Invalid template selected']);
        }

        $variables = [];
        $expectedParams = $this->getTemplateParamCount($data['template']);
        if ($expectedParams > 0 && $data['variables']) {
            $variables = array_values(array_filter(array_map('trim',
                explode(',', (string) $data['variables']))));
            $variables = array_slice($variables, 0, $expectedParams);
        }

        $language = $templates[$data['template']] ?? 'en';

        $recipients = array_filter(array_map('trim', explode("\n", $data['recipients'])));
        
        // Limit recipients to prevent abuse (250 per day as per your tier)
        if (count($recipients) > 250) {
            return back()->withErrors(['recipients' => 'Maximum 250 recipients per campaign (daily limit)']);
        }

        $successCount = 0;
        $failCount = 0;
        $blockedCount = 0;

        foreach ($recipients as $recipient) {
            $phone = WaContact::digitsOnly($recipient);
            
            if (!WaContact::isDialable($phone)) {
                $failCount++;
                continue;
            }

            try {
                $message = $sender->sendTemplate($phone, $data['template'], $language, $variables);
                
                if ($message->status === WaMessage::FAILED) {
                    $failCount++;
                } else {
                    $successCount++;
                }
            } catch (SuppressedContactException $e) {
                $blockedCount++;
            }
        }

        return back()->with('result', "Sent: {$successCount} | Blocked: {$blockedCount} | Failed: {$failCount}");
    }

    private function fetchTemplates(): array
    {
        $token = (string) config('whatsapp.token', '');
        $wabaId = (string) config('whatsapp.waba_id', '');

        if ($token === '' || $wabaId === '') {
            return config('whatsapp.template_choices', []);
        }

        return cache()->remember('wa_campaign_templates', 600, function () use ($token, $wabaId) {
            try {
                $res = \Illuminate\Support\Facades\Http::withToken($token)
                    ->timeout(8)
                    ->get("https://graph.facebook.com/v20.0/{$wabaId}/message_templates", [
                        'fields' => 'name,status,language,components',
                        'limit' => 200,
                    ]);

                $data = $res->json('data', []);

                $templates = [];
                foreach ($data as $template) {
                    if ($template['status'] === 'APPROVED' && !empty($template['name'])) {
                        $templates[$template['name']] = $template['language'] ?? 'en';
                    }
                }

                return $templates;
            } catch (\Throwable) {
                return config('whatsapp.template_choices', []);
            }
        });
    }

    private function getTemplateParamCount(string $template): int
    {
        $paramsCount = cache()->get('wa_template_params', []);
        return $paramsCount[$template] ?? 0;
    }
}
