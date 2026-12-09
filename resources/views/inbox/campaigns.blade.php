@extends('layout')
@section('content')
<div class="flex-1 flex flex-col min-w-0" style="height:100vh;overflow:hidden;">

    <!-- Top Header -->
    <header class="h-16 bg-surface border-b border-border px-lg flex items-center justify-between shrink-0">
        <div class="flex items-center gap-md">
            <div class="flex flex-col">
                <span class="font-headline text-title-lg text-text-primary leading-tight">E Tax Planner</span>
                <span class="font-body text-label-sm text-text-secondary">Campaign Manager</span>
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

    <!-- Toolbar -->
    <div class="bg-surface border-b border-border px-lg py-sm flex items-center justify-between gap-md flex-wrap shrink-0">
        <div class="flex items-center gap-md">
            <div class="flex items-center gap-sm pr-md border-r border-border">
                <a href="/inbox" class="inline-flex items-center gap-xs px-3 py-1.5 rounded-full bg-surface-container hover:bg-surface-dim text-text-secondary font-body text-label-sm transition-colors duration-fast">
                    <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                    All contacts
                </a>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <main style="flex:1;overflow-y:auto;padding:24px;">
        <div class="max-w-4xl mx-auto">
            <div class="bg-white border border-border rounded-lg shadow-sm">
                <div class="p-6 border-b border-border">
                    <h1 class="font-headline text-title-lg text-text-primary">Send WhatsApp Campaign</h1>
                    <p class="font-body text-body-md text-text-secondary mt-2">Send approved WhatsApp templates to multiple recipients</p>
                </div>

                @if (session('result'))
                    <div class="px-6 py-4 bg-green-50 border-b border-green-200 font-body text-body-sm text-green-800">
                        <span class="material-symbols-outlined text-[16px] align-middle">check_circle</span>
                        {{ session('result') }}
                    </div>
                @endif

                <div class="p-6">
                    <form method="POST" action="/campaigns/send">
                        @csrf

                        <!-- Template Selection -->
                        <div class="mb-6">
                            <label class="block font-body text-body-sm font-semibold text-text-primary mb-2">Select Template *</label>
                            <select name="template" id="template-select" class="w-full border border-border rounded-md px-4 py-2.5 bg-white text-text-primary font-body text-body-md focus:outline-none focus:ring-2 focus:ring-primary">
                                <option value="">Choose a template...</option>
                                @foreach ($templates as $name => $lang)
                                    <option value="{{ $name }}">{{ $name }}</option>
                                @endforeach
                            </select>
                            @error('template')<div class="text-red-500 text-sm mt-1">{{ $message }}</div>@enderror
                        </div>

                        <!-- Variables Input -->
                        <div class="mb-6" id="variables-section" style="display:none;">
                            <label class="block font-body text-body-sm font-semibold text-text-primary mb-2">Variables (comma separated)</label>
                            <input type="text" name="variables" placeholder="Enter variables, e.g., John, Form 1040" class="w-full border border-border rounded-md px-4 py-2.5 bg-white text-text-primary font-body text-body-md focus:outline-none focus:ring-2 focus:ring-primary">
                            <p class="font-body text-body-xs text-text-secondary mt-1">Enter values in the order they appear in the template</p>
                        </div>

                        <!-- Recipients -->
                        <div class="mb-6">
                            <label class="block font-body text-body-sm font-semibold text-text-primary mb-2">Recipients (one phone number per line) *</label>
                            <textarea name="recipients" rows="8" placeholder="Enter phone numbers in E.164 format (e.g., +91XXXXXXXXXX)" class="w-full border border-border rounded-md px-4 py-2.5 bg-white text-text-primary font-body text-body-md focus:outline-none focus:ring-2 focus:ring-primary">{{ old('recipients') }}</textarea>
                            <p class="font-body text-body-xs text-text-secondary mt-1">Each line will be treated as a separate recipient</p>
                            @error('recipients')<div class="text-red-500 text-sm mt-1">{{ $message }}</div>@enderror
                        </div>

                        <!-- Send Button -->
                        <div class="flex items-center gap-3">
                            <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 bg-primary hover:bg-primary-dark text-on-primary font-body text-body-md font-semibold rounded-md transition-colors duration-fast">
                                <span class="material-symbols-outlined text-[18px]">send</span>
                                Send Campaign
                            </button>
                            <span class="font-body text-body-sm text-text-muted">Will send to all valid recipients</span>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const templateSelect = document.getElementById('template-select');
    const variablesSection = document.getElementById('variables-section');
    
    templateSelect.addEventListener('change', function() {
        if (this.value) {
            variablesSection.style.display = 'block';
        } else {
            variablesSection.style.display = 'none';
        }
    });
});
</script>
@endsection
