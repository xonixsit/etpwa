<div class="inbox-queue-scroll">
    @forelse ($contacts as $contact)
        <button type="button"
                class="contact-row w-full text-left p-md hover:bg-surface-dim flex items-start gap-md transition-colors duration-fast"
                data-contact="+{{ $contact->phone }}"
                data-preview="{{ $contact->latestMessage ? ($contact->latestMessage->type === 'text' ? $contact->latestMessage->body : 'Non-text message') : 'No messages yet' }}"
                data-time="{{ $contact->last_inbound_at ? $contact->last_inbound_at->diffForHumans() : 'Never' }}"
                data-counts="{{ $contact->messages_count['inbound_count'] ?? 0 }} in · {{ $contact->messages_count['outbound_count'] ?? 0 }} out"
                data-status="{{ $filter === 'template_only' ? 'template_only' : ($filter === 'needs_reply' ? 'needs_reply' : ($filter === 'opted_out' ? 'opted_out' : 'all')) }}"
                data-window-open="{{ $contact->windowOpen() ? 'true' : 'false' }}"
                wire:click="selectContact({{ $contact->id }})">
            <div class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[18px]">call</span>
            </div>
            <div class="flex-1 min-w-0 flex flex-col gap-xs">
                <div class="flex items-baseline justify-between gap-sm">
                    <span class="font-headline text-body-md font-semibold text-text-primary tabular-nums truncate">{{ '+' . $contact->phone }}</span>
                    <span class="font-body text-label-sm text-text-secondary tabular-nums shrink-0">{{ $contact->last_inbound_at ? $contact->last_inbound_at->diffForHumans() : 'Never' }}</span>
                </div>
                <p class="font-body text-body-sm text-text-secondary truncate text-pretty">
                    {{ $contact->latestMessage ? ($contact->latestMessage->type === 'text' ? $contact->latestMessage->body : 'Non-text message') : 'No messages yet' }}
                </p>
                <div class="flex items-center justify-between gap-sm pt-xs">
                    <span class="font-body text-label-sm text-text-secondary tabular-nums">
                        {{ $contact->messages_count['inbound_count'] ?? 0 }} in / {{ $contact->messages_count['outbound_count'] ?? 0 }} out
                    </span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-surface-container text-secondary border border-border font-body text-label-sm uppercase tracking-wide">
                        {{ $filter === 'template_only' ? 'Template Only' : ($filter === 'needs_reply' ? 'Needs Reply' : ($filter === 'opted_out' ? 'Opted Out' : 'All')) }}
                    </span>
                </div>
            </div>
        </button>
    @empty
        <div class="p-lg text-center text-text-secondary">
            <p>No contacts found</p>
        </div>
    @endforelse
</div>