<?php

namespace App\Http\Controllers;

use App\Models\WaContact;
use App\Models\WaMessage;
use App\Services\SuppressedContactException;
use App\Services\WhatsAppSender;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InboxController extends Controller
{
    public function contacts(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $filter = $this->normalizeFilter($request->query('filter'));

        $contacts = $this->contactQuery($q, $filter)
            ->paginate(30)
            ->withQueryString();

        return view('inbox.contacts', [
            'contacts' => $contacts,
            'q' => $q,
            'filter' => $filter,
            'counts' => $this->filterCounts($q),
        ]);
    }

    public function thread(WaContact $contact)
    {
        $contact = $this->contactQuery()->findOrFail($contact->getKey());
        $recentContacts = $this->contactQuery()->limit(12)->get();

        if (! $recentContacts->contains('id', $contact->id)) {
            $recentContacts = $recentContacts->take(11)->prepend($contact)->values();
        }

        $messages = $contact->messages()->get();
        \Log::info('Thread messages', ['contact_id' => $contact->id, 'count' => $messages->count()]);
        foreach ($messages as $m) {
            \Log::info('Message details', [
                'id' => $m->id,
                'direction' => $m->direction,
                'type' => $m->type,
                'body' => $m->body,
                'media_filename' => $m->media_filename,
                'media_url' => $m->media_url,
            ]);
        }

        return view('inbox.thread', [
            'contact' => $contact,
            'recentContacts' => $recentContacts,
            'messages' => $messages,
            'choices' => $this->fetchTemplates(),
        ]);
    }

    private function contactQuery(string $q = '', string $filter = 'all'): Builder
    {
        $windowHours = (int) config('whatsapp.window_hours', 24);
        $windowCutoff = now()->subHours($windowHours);

        return WaContact::query()
            ->with(['latestMessage:id,wa_contact_id,direction,type,body,template_name,sent_at,status'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('phone', 'like', '%'.$q.'%')
                        ->orWhere('profile_name', 'like', '%'.$q.'%');
                });
            })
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

    private function filterCounts(string $q): array
    {
        return [
            'all' => $this->contactQuery($q)->count(),
            'needs_reply' => $this->contactQuery($q, 'needs_reply')->count(),
            'template_only' => $this->contactQuery($q, 'template_only')->count(),
            'opted_out' => $this->contactQuery($q, 'opted_out')->count(),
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
            return config('whatsapp.template_choices', []);
        }

        // Cache for 10 minutes so every thread page load doesn't hit Meta
        return cache()->remember('wa_templates', 600, function () use ($token, $wabaId) {
            try {
                $res = \Illuminate\Support\Facades\Http::withToken($token)
                    ->timeout(8)
                    ->get("https://graph.facebook.com/v20.0/{$wabaId}/message_templates", [
                        'fields' => 'name,status,language',
                        'limit'  => 200,
                    ]);

                if ($res->failed()) {
                    return config('whatsapp.template_choices', []);
                }

                // Only return APPROVED templates, keyed by name
                return collect($res->json('data', []))
                    ->where('status', 'APPROVED')
                    ->pluck('name')
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();
            } catch (\Throwable) {
                return config('whatsapp.template_choices', []);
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
        $data = $request->validate([
            'template' => ['required', 'string', Rule::in(config('whatsapp.template_choices'))],
            'language' => ['required', 'string', 'max:10'],
            'variables' => ['nullable', 'string', 'max:500'],
        ]);

        $variables = array_values(array_filter(array_map('trim',
            explode(',', (string) ($data['variables'] ?? '')))));

        try {
            $message = $sender->sendTemplate($contact->phone, $data['template'], $data['language'], $variables);
        } catch (SuppressedContactException $e) {
            return back()->withInput()->withErrors(['template' => $e->getMessage()]);
        }

        return back()->with('result', $message->status === WaMessage::FAILED
            ? 'Meta refused ('.$message->error_code.'): '.$message->error_title
            : 'Template sent.');
    }

    public function optOut(WaContact $contact)
    {
        $contact->optOut('manual');

        return back()->with('result', 'Marked opted out. No further messages will be sent to this number.');
    }
}
