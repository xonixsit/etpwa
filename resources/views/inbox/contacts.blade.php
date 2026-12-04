@extends('layout')

@section('content')
<div class="flex flex-col bg-surface-dim" style="height:100vh;overflow:hidden;">
    <!-- Slim Full-Width Filter & Search Toolbar -->
    <div class="bg-surface border-b border-border px-lg py-sm flex items-center justify-between gap-md flex-wrap shrink-0">
        <div class="flex items-center gap-md">
            <div class="flex items-center gap-sm pr-md border-r border-border">
                <h1 class="font-headline text-title-lg text-text-primary whitespace-nowrap">Client inbox</h1>
                <span class="font-body text-label-sm text-text-secondary bg-surface-container px-sm py-xs rounded-full tabular-nums whitespace-nowrap">{{ $contacts->total() }} contacts</span>
            </div>

            <div class="relative w-64 flex items-center">
                <span class="material-symbols-outlined text-[18px] text-text-muted absolute left-3 pointer-events-none">search</span>
                <form method="GET" action="/inbox" role="search" class="w-full">
                    <input id="contact-search" type="text" name="q" placeholder="Name or number" value="{{ $q }}" class="w-full pl-9 pr-3 py-1.5 bg-surface-dim border border-border rounded-md font-body text-body-sm text-text-primary placeholder:text-text-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus:border-primary focus:bg-surface transition-colors duration-fast">
                    <input type="hidden" name="filter" value="{{ $filter }}">
                </form>
            </div>

            <div class="relative">
                <button type="button" class="inline-flex items-center gap-xs px-3 py-1.5 bg-surface border border-border hover:bg-surface-dim rounded-md font-body text-body-sm text-text-primary shrink-0 transition-colors duration-fast" id="date-range-btn">
                    <span class="material-symbols-outlined text-[16px] text-text-secondary">calendar_today</span>
                    <span>{{ $since === 'today' ? 'Today' : ($since === 'yesterday' ? 'Yesterday' : ($since === 'last_7_days' ? 'Last 7 days' : ($since === 'last_30_days' ? 'Last 30 days' : 'All time'))) }}</span>
                    <span class="material-symbols-outlined text-[16px] text-text-muted">expand_more</span>
                </button>
                <div class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-border py-1 z-50" id="date-range-dropdown">
                    <a href="{{ route('inbox', array_filter(['q' => $q, 'filter' => $filter, 'since' => 'today'])) }}" class="block px-4 py-2 text-sm text-text-primary hover:bg-surface-dim{{ $since === 'today' ? ' bg-primary/5 text-primary font-medium' : '' }}">Today</a>
                    <a href="{{ route('inbox', array_filter(['q' => $q, 'filter' => $filter, 'since' => 'yesterday'])) }}" class="block px-4 py-2 text-sm text-text-primary hover:bg-surface-dim{{ $since === 'yesterday' ? ' bg-primary/5 text-primary font-medium' : '' }}">Yesterday</a>
                    <a href="{{ route('inbox', array_filter(['q' => $q, 'filter' => $filter, 'since' => 'last_7_days'])) }}" class="block px-4 py-2 text-sm text-text-primary hover:bg-surface-dim{{ $since === 'last_7_days' ? ' bg-primary/5 text-primary font-medium' : '' }}">Last 7 days</a>
                    <a href="{{ route('inbox', array_filter(['q' => $q, 'filter' => $filter, 'since' => 'last_30_days'])) }}" class="block px-4 py-2 text-sm text-text-primary hover:bg-surface-dim{{ $since === 'last_30_days' ? ' bg-primary/5 text-primary font-medium' : '' }}">Last 30 days</a>
                    <div class="border-t border-border my-1"></div>
                    <a href="{{ route('inbox', array_filter(['q' => $q, 'filter' => $filter])) }}" class="block px-4 py-2 text-sm text-text-primary hover:bg-surface-dim{{ $since === null ? ' bg-primary/5 text-primary font-medium' : '' }}">All time</a>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-xs" role="tablist" aria-label="Conversation status filters">
            @php $tabs = ['all'=>'All','needs_reply'=>'Needs Reply','template_only'=>'Template Only','opted_out'=>'Opted Out']; @endphp
            @foreach ($tabs as $key => $label)
                <a role="tab" aria-selected="{{ $filter === $key ? 'true' : 'false' }}"
                   href="{{ route('inbox', array_filter(['q' => $q, 'filter' => $key === 'all' ? null : $key])) }}"
                   class="filter-tab inline-flex items-center gap-xs px-3 py-1.5 rounded-full font-body text-label-sm whitespace-nowrap transition-colors duration-fast {{ $filter === $key ? 'bg-primary text-on-primary' : 'bg-surface-container hover:bg-surface-dim text-text-secondary' }}">
                    <span>{{ $label }}</span>
                    <span class="tabular-nums opacity-90 {{ $filter === $key ? '' : 'text-text-secondary' }}">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <!-- Workspace Split -->
    <main style="flex:1;overflow:hidden;display:grid;grid-template-columns:repeat(12,minmax(0,1fr));">
        <!-- Left Pane: Contact Queue -->
        <section aria-label="Contact Queue" class="col-span-12 lg:col-span-5 xl:col-span-4 bg-surface border-r border-border" style="display:flex;flex-direction:column;min-height:0;overflow:hidden;">
            <!-- Contact List -->
            <div id="contact-list" class="divide-y divide-border-subtle" style="flex:1;overflow-y:auto;">
                @forelse ($contacts as $contact)
                    <a href="/inbox/{{ $contact->id }}"
                            class="contact-row w-full text-left p-md hover:bg-surface-dim flex items-start gap-md transition-colors duration-fast"
                            data-id="{{ $contact->id }}"
                            data-contact="+{{ $contact->phone }}"
                            data-preview="{{ $contact->latestMessage ? ($contact->latestMessage->type === 'text' ? $contact->latestMessage->body : 'Non-text message') : 'No messages yet' }}"
                            data-time="{{ $contact->last_inbound_at ? $contact->last_inbound_at->diffForHumans() : 'Never' }}"
                            data-counts="{{ $contact->messages_count['inbound_count'] ?? 0 }} in · {{ $contact->messages_count['outbound_count'] ?? 0 }} out"
                            data-window-open="{{ $contact->windowOpen() ? 'true' : 'false' }}">
                        <div class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[18px]">call</span>
                        </div>
                        <div class="flex-1 min-w-0 flex flex-col gap-xs">
                            <div class="flex items-baseline justify-between gap-sm">
                                <span class="font-headline text-body-md font-semibold text-text-primary tabular-nums truncate">{{ $contact->display_name() }}</span>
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
                    </a>
                @empty
                    <div class="p-lg text-center text-text-secondary">
                        <p>No contacts found</p>
                    </div>
                @endforelse
            </div>
            <footer class="queue-foot flex-none py-sm border-t border-border text-text-secondary text-label-sm">
                {{ $contacts->links('pagination::tailwind') }}
            </footer>
        </section>

        <!-- Right Pane: Message Ledger -->
        <section aria-label="Message Ledger" class="col-span-12 lg:col-span-7 xl:col-span-8 bg-surface-dim" style="display:flex;flex-direction:column;min-height:0;overflow:hidden;">
            <!-- Default Empty State -->
            <div id="ledger-empty" class="flex-1 flex flex-col items-center justify-center p-xl text-center">
                <div class="max-w-md flex flex-col items-center gap-md">
                    <div class="w-14 h-14 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
                        <span class="material-symbols-outlined text-[28px]">receipt_long</span>
                    </div>
                    <div class="flex flex-col gap-xs">
                        <span class="font-body text-label-sm uppercase tracking-wider text-primary font-semibold">Message Ledger</span>
                        <h2 class="font-headline text-headline-md text-text-primary">Select a conversation</h2>
                        <p class="font-body text-body-md text-text-secondary">Choose a contact to review the full message history, check reply eligibility, and send an approved response.</p>
                    </div>
                    <div class="mt-sm px-md py-sm rounded-lg bg-surface border border-border flex items-center gap-sm text-text-secondary">
                        <span class="material-symbols-outlined text-[16px] text-accent">info</span>
                        <span class="font-body text-body-sm">All contacts are currently outside the 24-hour freeform window.</span>
                    </div>
                </div>
            </div>

            <!-- Interactive Selected Conversation View (Hidden until clicked) -->
            <div id="ledger-thread" class="hidden flex-1 bg-surface" style="overflow-y:auto;">
                <div id="ledger-thread-content" class="h-full"></div>
            </div>
        </section>
    </main>
</div>

@push('scripts')
<script>
(() => {
    const rows = document.querySelectorAll('.contact-row');
    const emptyState = document.getElementById('ledger-empty');
    const threadView = document.getElementById('ledger-thread');
    const threadTitle = document.getElementById('thread-title');
    const threadMeta = document.getElementById('thread-meta');
    const threadMessage = document.getElementById('thread-message');
    const threadTime = document.getElementById('thread-time');
    const searchInput = document.getElementById('contact-search');

    rows.forEach(function(row) {
        row.addEventListener('click', function() {
            // Clear previous selection
            rows.forEach(function(r) {
                r.classList.remove('bg-primary/5', 'border-l-2', 'border-l-primary');
            });
            
            // Select this row
            row.classList.add('bg-primary/5', 'border-l-2', 'border-l-primary');
            
            // Update thread view
            threadTitle.textContent = row.dataset.contact || '';
            threadMeta.textContent = row.dataset.counts || '';
            threadMessage.textContent = row.dataset.preview || '';
            threadTime.textContent = row.dataset.time || '';
            
            // Show thread, hide empty state
            emptyState.classList.add('hidden');
            threadView.classList.remove('hidden');
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const q = searchInput.value.trim().toLowerCase();
            rows.forEach(function(row) {
                const text = (row.dataset.contact + ' ' + row.dataset.preview).toLowerCase();
                row.classList.toggle('hidden', q !== '' && text.indexOf(q) === -1);
            });
        });
    }

    // Date range dropdown
    const dateRangeBtn = document.getElementById('date-range-btn');
    const dateRangeDropdown = document.getElementById('date-range-dropdown');

    if (dateRangeBtn && dateRangeDropdown) {
        dateRangeBtn.addEventListener('click', function(e) {
            e.preventDefault();
            dateRangeDropdown.classList.toggle('hidden');
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!dateRangeBtn.contains(e.target) && !dateRangeDropdown.contains(e.target)) {
                dateRangeDropdown.classList.add('hidden');
            }
        });
    }
})();
</script>
@endpush
@endsection