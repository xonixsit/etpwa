@extends('layout')

@section('content')
<div class="flex-1 flex flex-col min-w-0" style="height:100vh;overflow:hidden;">

    <!-- Top Header -->
    <header class="h-16 bg-surface border-b border-border px-lg flex items-center justify-between shrink-0">
        <div class="flex items-center gap-md">
            <div class="flex flex-col">
                <span class="font-headline text-title-lg text-text-primary leading-tight">E Tax Planner</span>
                <span class="font-body text-label-sm text-text-secondary">Client messaging desk</span>
            </div>
        </div>
        <div class="flex items-center gap-md">
            <div class="flex items-center gap-sm pr-md border-r border-border">
                <div class="w-8 h-8 rounded-full bg-primary/10 text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">person</span>
                </div>
                <div class="flex flex-col text-right">
                    <span class="font-body text-body-sm text-text-primary leading-tight">E Tax Planner staff</span>
                    <span class="font-body text-label-sm text-text-secondary leading-tight">Staff workspace</span>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                @csrf
                <button type="submit" class="inline-flex items-center gap-xs px-md py-sm rounded-md border border-border bg-surface hover:bg-surface-dim text-text-primary font-body text-body-sm transition-colors duration-fast">
                    <span class="material-symbols-outlined text-[16px] text-text-secondary">logout</span>
                    Sign out
                </button>
            </form>
        </div>
    </header>

    <!-- Filter & Search Toolbar -->
    <div class="bg-surface border-b border-border px-lg py-sm flex items-center justify-between gap-md flex-wrap shrink-0">
        <div class="flex items-center gap-md">
            <div class="flex items-center gap-sm pr-md border-r border-border">
                <span class="font-body text-label-sm text-text-secondary bg-surface-container px-sm py-xs rounded-full tabular-nums whitespace-nowrap">{{ $contacts->total() }} contacts</span>
            </div>

            <div class="relative w-64 flex items-center">
                <span class="material-symbols-outlined text-[18px] text-text-secondary absolute left-3 pointer-events-none">search</span>
                <form method="GET" action="/inbox" role="search" class="w-full">
                    <input id="contact-search" type="text" name="q" placeholder="Name or number" value="{{ $q }}"
                        class="w-full pl-9 pr-3 py-1.5 bg-surface-dim border border-border rounded-md font-body text-body-sm text-text-primary placeholder:text-text-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus:border-primary focus:bg-surface transition-colors duration-fast">
                    <input type="hidden" name="filter" value="{{ $filter }}">
                </form>
            </div>

            <div class="relative">
                <button type="button" id="date-range-btn" class="inline-flex items-center gap-xs px-3 py-1.5 bg-surface border border-border hover:bg-surface-dim rounded-md font-body text-body-sm text-text-primary shrink-0 transition-colors duration-fast">
                    <span class="material-symbols-outlined text-[16px] text-text-secondary">calendar_today</span>
                    <span id="date-range-text">{{ $since === 'today' ? 'Today' : ($since === 'yesterday' ? 'Yesterday' : ($since === 'last_7_days' ? 'Last 7 days' : ($since === 'last_30_days' ? 'Last 30 days' : 'All time'))) }}</span>
                    <span class="material-symbols-outlined text-[16px] text-text-secondary">expand_more</span>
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
            @php $tabs = ['all' => 'All', 'needs_reply' => 'Needs Reply', 'template_only' => 'Template Only', 'opted_out' => 'Opted Out']; @endphp
            @foreach ($tabs as $key => $label)
                <a role="tab" aria-selected="{{ $filter === $key ? 'true' : 'false' }}"
                   href="{{ route('inbox', array_filter(['q' => $q, 'filter' => $key === 'all' ? null : $key])) }}"
                   class="filter-tab inline-flex items-center gap-xs px-3 py-1.5 rounded-full font-body text-label-sm whitespace-nowrap transition-colors duration-fast {{ $filter === $key ? 'bg-primary text-on-primary' : 'bg-surface-container hover:bg-surface-dim text-text-secondary' }}">
                    <span>{{ $label }}</span>
                    <span class="tabular-nums {{ $filter === $key ? 'opacity-90' : 'text-text-secondary' }}">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <!-- Workspace Split -->
    <main style="flex:1;overflow:hidden;display:grid;grid-template-columns:380px minmax(0,1fr);">

        <!-- Left Pane: Contact Queue -->
        <section aria-label="Contact Queue" class="bg-surface border-r border-border flex flex-col" style="min-height:0;overflow:hidden;">

            <!-- Contact List -->
            <div id="contact-list" class="flex-1 divide-y divide-border-subtle overflow-y-auto">
                @forelse ($contacts as $contact)
                    <a href="/inbox/{{ $contact->id }}"
                       class="contact-row group w-full text-left px-md py-3.5 hover:bg-surface-dim flex items-center gap-md transition-colors duration-fast"
                       style="text-decoration:none;"
                       data-contact="{{ $contact->display_name() }}">
                        <div class="w-10 h-10 rounded-full bg-primary/10 text-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">person</span>
                        </div>
                        <div class="flex-1 min-w-0 flex flex-col gap-0.5">
                            <div class="flex items-baseline justify-between gap-sm">
                                <span class="font-headline text-body-md text-text-primary truncate">{{ $contact->display_name() }}</span>
                                <span class="font-body text-label-sm text-text-secondary tabular-nums shrink-0">{{ $contact->last_inbound_at ? $contact->last_inbound_at->diffForHumans() : 'Never' }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-sm">
                                @if ($contact->isOptedOut())
                                    <span class="font-body text-label-sm text-red-500">● Opted out</span>
                                @elseif ($contact->windowOpen())
                                    <span class="font-body text-label-sm text-primary">● Window open</span>
                                @else
                                    <span class="font-body text-label-sm text-text-muted">Template only</span>
                                @endif
                                <span class="material-symbols-outlined text-[16px] text-text-secondary opacity-0 group-hover:opacity-100 transition-opacity duration-fast">chevron_right</span>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="p-lg text-center text-text-secondary">
                        <p>No contacts found</p>
                    </div>
                @endforelse
            </div>

            <!-- Pagination Footer -->
            <footer class="px-md py-3 bg-surface border-t border-border flex items-center justify-between gap-sm shrink-0">
                <span class="font-body text-label-sm text-text-secondary tabular-nums">
                    Showing {{ $contacts->firstItem() }}–{{ $contacts->lastItem() }} of {{ $contacts->total() }}
                </span>
                <nav aria-label="Contact list pagination" class="flex items-center gap-xs">
                    @if ($contacts->onFirstPage())
                        <button type="button" disabled aria-label="Previous page" class="w-8 h-8 rounded-md border border-border bg-surface-dim text-text-secondary flex items-center justify-center opacity-50 cursor-not-allowed">
                            <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                        </button>
                    @else
                        <a href="{{ $contacts->previousPageUrl() }}" aria-label="Previous page" class="w-8 h-8 rounded-md border border-border bg-surface hover:bg-surface-dim text-text-primary flex items-center justify-center transition-colors duration-fast">
                            <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                        </a>
                    @endif

                    @foreach ($contacts->getUrlRange(1, $contacts->lastPage()) as $page => $url)
                        @if ($page == $contacts->currentPage())
                            <button type="button" aria-current="page" class="w-8 h-8 rounded-md bg-primary text-on-primary font-body text-label-sm tabular-nums flex items-center justify-center shadow-sm">{{ $page }}</button>
                        @else
                            <a href="{{ $url }}" class="w-8 h-8 rounded-md border border-border bg-surface hover:bg-surface-dim text-text-primary font-body text-label-sm tabular-nums flex items-center justify-center transition-colors duration-fast">{{ $page }}</a>
                        @endif
                    @endforeach

                    @if ($contacts->hasMorePages())
                        <a href="{{ $contacts->nextPageUrl() }}" aria-label="Next page" class="w-8 h-8 rounded-md border border-border bg-surface hover:bg-surface-dim text-text-primary flex items-center justify-center transition-colors duration-fast">
                            <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                        </a>
                    @else
                        <button type="button" disabled aria-label="Next page" class="w-8 h-8 rounded-md border border-border bg-surface-dim text-text-secondary flex items-center justify-center opacity-50 cursor-not-allowed">
                            <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                        </button>
                    @endif
                </nav>
            </footer>
        </section>

        <!-- Right Pane: Message Ledger -->
        <section aria-label="Message Ledger" class="bg-surface-dim flex flex-col" style="min-height:0;overflow:hidden;">
            <div id="ledger-empty" class="flex-1 flex flex-col items-center justify-center p-xl text-center">
                <div class="max-w-md flex flex-col items-center gap-md">
                    <div class="w-14 h-14 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
                        <span class="material-symbols-outlined text-[28px]">receipt_long</span>
                    </div>
                    <div class="flex flex-col gap-xs">
                        <span class="font-body text-label-sm uppercase tracking-wider text-primary">Message Ledger</span>
                        <h2 class="font-headline text-headline-md text-text-primary">Select a conversation</h2>
                        <p class="font-body text-body-md text-text-secondary">Choose a contact to review the full message history, check reply eligibility, and send an approved response.</p>
                    </div>
                    <div class="mt-sm px-md py-sm rounded-lg bg-surface border border-border flex items-center gap-sm text-text-secondary">
                        <span class="material-symbols-outlined text-[16px] text-primary">info</span>
                        <span class="font-body text-body-sm">{{ $contacts->total() }} contacts loaded across {{ $contacts->lastPage() }} {{ Str::plural('page', $contacts->lastPage()) }}. Select any contact to inspect or start a template thread.</span>
                    </div>
                </div>
            </div>
        </section>

    </main>
</div>

@push('scripts')
<script>
(() => {
    const searchInput = document.getElementById('contact-search');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = searchInput.value.trim().toLowerCase();
            const rows = document.querySelectorAll('.contact-row');
            rows.forEach(function (row) {
                const text = (row.dataset.contact || '').toLowerCase();
                row.classList.toggle('hidden', q !== '' && text.indexOf(q) === -1);
            });
        });
    }

    // Date range dropdown
    const dateRangeBtn = document.getElementById('date-range-btn');
    const dateRangeDropdown = document.getElementById('date-range-dropdown');
    const dateRangeText = document.getElementById('date-range-text');

    if (dateRangeBtn && dateRangeDropdown) {
        dateRangeBtn.addEventListener('click', function(e) {
            e.preventDefault();
            dateRangeDropdown.classList.toggle('hidden');
        });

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
