@extends('layout')
@section('content')
<div class="flex flex-col bg-surface-dim" style="height:100vh;overflow:hidden;">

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

    <!-- Toolbar -->
    <div class="bg-surface border-b border-border px-lg py-sm flex items-center justify-between gap-md flex-wrap shrink-0">
        <div class="flex items-center gap-md">
            <div class="flex items-center gap-sm pr-md border-r border-border">
                <span class="font-body text-label-sm text-text-secondary bg-surface-container px-sm py-xs rounded-full tabular-nums whitespace-nowrap">{{ $totalContactsCount }} contacts</span>
            </div>
        </div>
        <div class="flex items-center gap-xs">
            <a href="/inbox" class="inline-flex items-center gap-xs px-3 py-1.5 rounded-full bg-surface-container hover:bg-surface-dim text-text-secondary font-body text-label-sm transition-colors duration-fast">
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                All contacts
            </a>
        </div>
    </div>

    <!-- Split -->
    <main style="flex:1;overflow:hidden;display:grid;grid-template-columns:380px minmax(0,1fr);">

        <!-- Left: Recent contacts list -->
        <section class="bg-surface border-r border-border" style="display:flex;flex-direction:column;min-height:0;overflow:hidden;">
            <div style="flex:1;overflow-y:auto;">
                @foreach ($recentContacts as $c)
                    <a href="/inbox/{{ $c->id }}"
                       class="flex items-start gap-md p-md hover:bg-surface-dim transition-colors duration-fast border-b border-border {{ $c->id === $contact->id ? 'bg-primary/5 border-l-4 border-l-primary' : '' }}"
                       style="text-decoration:none;">
                        <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 {{ $c->id === $contact->id ? 'bg-primary text-on-primary' : 'bg-primary/10 text-primary' }}">
                            <span class="material-symbols-outlined text-[18px]">person</span>
                        </div>
                        <div class="flex-1 min-w-0 flex flex-col gap-xs">
                            <div class="flex items-baseline justify-between gap-sm">
                                <span class="font-headline text-body-sm font-semibold text-text-primary truncate">{{ $c->display_name() }}</span>
                                <span class="font-body text-label-sm text-text-muted shrink-0">{{ $c->last_inbound_at ? $c->last_inbound_at->diffForHumans() : '' }}</span>
                            </div>
                            <p class="font-body text-label-sm text-text-secondary truncate" style="margin:0;">
                                {{ $c->latestMessage ? ($c->latestMessage->type === 'text' ? $c->latestMessage->body : ucfirst($c->latestMessage->type)) : 'No messages' }}
                            </p>
                            <div class="flex items-center gap-sm">
                                @if ($c->isOptedOut())
                                    <span class="font-body text-label-sm text-red-500">Opted out</span>
                                @elseif ($c->windowOpen())
                                    <span class="font-body text-label-sm text-green-600">● Window open</span>
                                @else
                                    <span class="font-body text-label-sm text-text-muted">Template only</span>
                                @endif
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>

        <!-- Right: Conversation -->
        <section style="display:flex;flex-direction:column;min-height:0;overflow:hidden;background:#fff;">

            <!-- Contact header -->
            <div class="bg-surface border-b border-border px-lg py-md flex items-center justify-between gap-md shrink-0">
                <div class="flex items-center gap-md">
                    <div class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]">person</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="font-headline font-semibold text-text-primary">{{ $contact->display_name() }}</span>
                        <span class="font-body text-label-sm text-text-secondary">+{{ $contact->phone }}</span>
                    </div>
                    @if ($contact->isOptedOut())
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-body text-label-sm uppercase tracking-wide">Opted Out</span>
                    @elseif ($contact->windowOpen())
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-green-100 text-green-700 font-body text-label-sm uppercase tracking-wide">● Window Open</span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-surface-container text-text-secondary font-body text-label-sm uppercase tracking-wide">Template Only</span>
                    @endif
                </div>
                <div class="flex items-center gap-sm font-body text-label-sm text-text-muted">
                    <span>{{ $contact->inbound_count }} in</span>
                    <span>·</span>
                    <span>{{ $contact->outbound_count }} out</span>
                </div>
            </div>

            @if (session('result'))
                <div class="px-lg py-sm bg-green-50 border-b border-green-200 font-body text-body-sm text-green-800 shrink-0" id="top-result-message">
                    <span class="material-symbols-outlined text-[16px] align-middle">check_circle</span>
                    {{ session('result') }}
                </div>
            @endif

            <!-- Messages -->
            <div id="message-list" style="flex:1;overflow-y:auto;padding:24px;display:flex;flex-direction:column;gap:12px;">
                @if ($messages->count() === 0)
                    <div style="flex:1;display:flex;align-items:center;justify-content:center;color:#64748b;font-size:14px;">
                        No messages yet for this contact.
                    </div>
                @else
                    @foreach ($messages as $m)
                        <div style="display:flex;{{ $m->direction === 'in' ? 'justify-content:flex-start' : 'justify-content:flex-end' }}">
                            <div style="max-width:65%;{{ $m->direction === 'in'
                                ? 'background:#f8fafc;border:1px solid #e2e8f0;'
                                : 'background:#f0faf7;border:1px solid #bbf0e0;' }} border-radius:12px;padding:10px 14px;display:flex;flex-direction:column;gap:4px;">

                                @if ($m->direction === 'out')
                                    <span style="font-size:11px;font-weight:600;color:#0c6b58;text-transform:uppercase;letter-spacing:0.05em;">
                                        {{ $m->type === 'template' ? 'Template: ' . $m->template_name : 'You' }}
                                    </span>
                                @endif

                                @if (in_array($m->type, ['text', 'unknown', 'button', 'interactive']))
                                    <p style="margin:0;font-size:14px;color:#0f172a;line-height:1.5;">{{ $m->body ?? '—' }}</p>
                                @elseif ($m->type === 'template')
                                    <p style="margin:0;font-size:14px;color:#0f172a;line-height:1.5;">{{ $m->body ?? '(template message)' }}</p>
                                @else
                                    <div style="display:flex;align-items:center;gap:8px;">
                                        <span class="material-symbols-outlined" style="font-size:20px;color:#475569;">
                                            @if (in_array($m->type, ['image', 'sticker'])) image
                                            @elseif ($m->type === 'video') videocam
                                            @elseif ($m->type === 'audio') mic
                                            @elseif ($m->type === 'document') description
                                            @else attach_file @endif
                                        </span>
                                        <div style="flex:1;min-width:0;">
                                            <div style="font-size:13px;color:#0f172a;">{{ ucfirst($m->type) }}{{ $m->media_filename ? ': ' . $m->media_filename : '' }}</div>
                                            @if ($m->media_caption)<div style="font-size:12px;color:#475569;">{{ $m->media_caption }}</div>@endif
                                            @if ($m->media_url)
                                                <a href="{{ route('inbox.media.download', $m->id) }}" style="font-size:12px;color:#0c6b58;text-decoration:underline;margin-top:2px;display:inline-block;">
                                                    Download file
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                @if ($m->status === 'failed')
                                    <div style="font-size:11px;color:#dc2626;">✕ Failed{{ $m->error_title ? ': ' . $m->error_title : '' }}</div>
                                @endif

                                @if ($m->auto_reply)
                                    <div style="font-size:11px;color:#b7791f;text-transform:uppercase;letter-spacing:0.05em;">Auto reply</div>
                                @endif

                                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                                    <span style="font-size:11px;color:#94a3b8;">{{ $m->sent_at->format('M j, g:i a') }}</span>
                                    @if ($m->direction === 'out' && $m->status)
                                        <span style="font-size:11px;color:#94a3b8;">
                                            @if ($m->status === 'read') ✓✓
                                            @elseif ($m->status === 'delivered') ✓✓
                                            @elseif ($m->status === 'sent') ✓
                                            @else {{ $m->status }} @endif
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            <!-- Compose -->
            <div class="bg-surface border-t border-border shrink-0" style="padding:16px;">

                @if ($contact->isOptedOut())
                    <div style="padding:12px 16px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;font-size:14px;color:#dc2626;">
                        This contact has opted out. No messages can be sent.
                    </div>

                @else

                    @if ($contact->windowOpen())
                        <div style="padding:8px 12px;background:#ecfdf5;border:1px solid #10b981;border-radius:6px;font-size:13px;color:#065f46;margin-bottom:12px;">
                            <span class="material-symbols-outlined" style="font-size:14px;vertical-align:middle;">check_circle</span>
                            24-hour reply window is open. You can send free-form messages or documents.
                        </div>
                        {{-- Free-form reply --}}
                        <form method="POST" action="/inbox/{{ $contact->id }}/reply" style="margin-bottom:12px;">
                            @csrf
                            <div style="display:flex;gap:8px;align-items:flex-end;">
                                <textarea name="body" rows="2" placeholder="Type a reply… (24-hour window is open)"
                                    style="flex:1;border:1px solid #e2e8f0;border-radius:8px;padding:10px 14px;font-size:14px;font-family:inherit;resize:none;min-height:56px;outline:none;background:#f8fafc;">{{ old('body') }}</textarea>
                                <button type="submit"
                                    style="display:inline-flex;align-items:center;gap:6px;padding:10px 20px;background:#0c6b58;color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;white-space:nowrap;height:56px;">
                                    <span class="material-symbols-outlined" style="font-size:18px;">send</span>
                                    Send
                                </button>
                            </div>
                            @error('body')<div style="font-size:12px;color:#dc2626;margin-top:4px;">{{ $message }}</div>@enderror
                            @foreach ($errors->get('window') as $e)<div style="font-size:12px;color:#dc2626;margin-top:4px;">{{ $e }}</div>@endforeach
                        </form>
                    @else
                        <div style="padding:8px 12px;background:#fefce8;border:1px solid #fde68a;border-radius:6px;font-size:13px;color:#92400e;margin-bottom:12px;">
                            <span class="material-symbols-outlined" style="font-size:14px;vertical-align:middle;">schedule</span>
                            24-hour window closed — use an approved template below.
                        </div>
                    @endif

                    {{-- Send Document Helper Text --}}                    
                    <div style="padding:8px 12px;background:#f0f9ff;border:1px solid #0ea5e9;border-radius:6px;font-size:13px;color:#075985;margin-bottom:12px;">
                        <span class="material-symbols-outlined" style="font-size:14px;vertical-align:middle;">info</span>
                        <strong>Send Document:</strong> PDF, DOC, DOCX, images, and videos up to 10MB. Documents are uploaded directly to WhatsApp.
                    </div>
                    
                    {{-- Send Document Form --}}                    
                    <form method="POST" action="/inbox/{{ $contact->id }}/send-document" enctype="multipart/form-data" id="send-document-form" style="margin-bottom:12px;">
                        @csrf
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            <div style="position:relative;">
                                <input type="file" name="file" accept=".pdf,.doc,.docx,.png,.jpg,.jpg,.jpeg,.gif,.mp4,.3gp,.mpeg,.mp3,.ogg,.wav,.aac" id="document-file-input" 
                                    style="border:1px solid #e2e8f0;border-radius:8px;padding:8px 12px;font-size:14px;font-family:inherit;outline:none;width:100%;box-sizing:border-box;">
                                <span id="file-size-display" style="display:block;font-size:11px;color:#64748b;margin-top:4px;">Allowed formats: PDF, DOC, DOCX, PNG, JPG, GIF, MP4, MP3, WAV, AAC • Max size: 10MB</span>
                                <span id="file-validation-message" style="display:block;font-size:12px;color:#dc2626;margin-top:2px;"></span>
                            </div>
                            <input type="text" name="caption" placeholder="Caption (optional)" style="border:1px solid #e2e8f0;border-radius:8px;padding:8px 12px;font-size:14px;font-family:inherit;outline:none;width:100%;box-sizing:border-box;">
                            <button type="submit" id="send-document-btn"
                                style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;background:#0c6b58;color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;white-space:nowrap;">
                                <span class="material-symbols-outlined" style="font-size:16px;" id="send-document-icon">attach_file</span>
                                <span id="send-document-text">Send Document</span>
                                <span id="send-document-loading" style="display:none;">
                                    <span class="material-symbols-outlined" style="font-size:16px;animation:spin 1s linear infinite;">hourglass_empty</span>
                                </span>
                            </button>
                        </div>
                        <style>
                            @keyframes spin { 100% { transform: rotate(360deg); } }
                        </style>
                        @error('file')
                            <script>
                                document.getElementById('file-validation-message').textContent = '{{ $message }}';
                                document.getElementById('file-validation-message').style.display = 'block';
                                document.getElementById('send-document-btn').style.backgroundColor = '#dc2626';
                                document.getElementById('send-document-btn').style.borderColor = '#dc2626';
                            </script>
                        @enderror
                    </form>

                    @if (session('result'))
                        <div id="send-document-result-message" style="padding:12px 16px;background:#dcfce7;border:1px solid #22c55e;border-radius:8px;font-size:14px;color:#166534;margin:12px 0 16px 0;">
                            <span class="material-symbols-outlined" style="font-size:16px;vertical-align:middle;margin-right:6px;">check_circle</span>
                            {{ session('result') }}
                        </div>
                    @endif

                    {{-- Template --}}
                    <form method="POST" action="/inbox/{{ $contact->id }}/template">
                        @csrf
                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                            <select name="template" id="template-select" style="border:1px solid #e2e8f0;border-radius:8px;padding:8px 12px;font-size:14px;font-family:inherit;background:#fff;outline:none;flex:1;min-width:160px;">
                                @foreach ($choices as $choice)<option value="{{ $choice }}">{{ $choice }}</option>@endforeach
                            </select>
                            <input name="variables" value="{{ $contact->profile_name }}" placeholder="Variables, comma separated" style="border:1px solid #e2e8f0;border-radius:8px;padding:8px 12px;font-size:14px;font-family:inherit;flex:2;min-width:140px;outline:none;">
                            <button type="submit"
                                style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;background:#fff;color:#0c6b58;border:1px solid #0c6b58;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;white-space:nowrap;">
                                <span class="material-symbols-outlined" style="font-size:16px;">description</span>
                                Send Template
                            </button>
                        </div>
                        @foreach ($errors->get('template') as $e)<div style="font-size:12px;color:#dc2626;margin-top:4px;">{{ $e }}</div>@endforeach
                    </form>

                @endif

                {{-- Opt out --}}
                @if (!$contact->isOptedOut())
                    <form method="POST" action="/inbox/{{ $contact->id }}/opt-out" style="margin-top:12px;">
                        @csrf
                        <button type="submit" style="background:none;border:none;font-size:12px;color:#94a3b8;cursor:pointer;padding:0;">
                            Mark opted out — stops all automatic messages to this number
                        </button>
                    </form>
                @endif

            </div>
        </section>
    </main>
</div>

<script>
    const list = document.getElementById('message-list');
    if (list) list.scrollTop = list.scrollHeight;
    
    // File upload visual feedback
    const fileInput = document.getElementById('document-file-input');
    const fileSizeDisplay = document.getElementById('file-size-display');
    const fileValidationMessage = document.getElementById('file-validation-message');
    const sendBtn = document.getElementById('send-document-btn');
    const sendBtnText = document.getElementById('send-document-text');
    const sendBtnIcon = document.getElementById('send-document-icon');
    const sendLoading = document.getElementById('send-document-loading');
    
    // File size validation
    fileInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const maxSize = 10 * 1024 * 1024; // 10MB
            if (file.size > maxSize) {
                fileValidationMessage.textContent = 'File size exceeds 10MB limit. Please choose a smaller file.';
                fileValidationMessage.style.display = 'block';
                fileInput.value = ''; // Clear the file
                sendBtn.disabled = true;
                sendBtn.style.opacity = '0.5';
            } else {
                fileValidationMessage.textContent = '';
                fileValidationMessage.style.display = 'none';
                sendBtn.disabled = false;
                sendBtn.style.opacity = '1';
            }
        }
    });
    
    // Form submission visual feedback
    document.getElementById('send-document-form').addEventListener('submit', function(e) {
        if (sendBtn.disabled) {
            e.preventDefault();
            return;
        }
        
        // Show loading state
        sendBtnText.style.display = 'none';
        sendBtnIcon.style.display = 'none';
        sendLoading.style.display = 'inline-flex';
        sendBtn.disabled = true;
        
        // Hide validation messages
        fileValidationMessage.style.display = 'none';
    });
    
    // Clear validation messages when user interacts
    const captionInput = document.querySelector('input[name="caption"]');
    if (captionInput) {
        captionInput.addEventListener('input', function() {
            fileValidationMessage.style.display = 'none';
        });
    }
</script>
@endsection