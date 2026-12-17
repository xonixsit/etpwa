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
        <section style="display:flex;flex-direction:column;min-height:0;overflow:hidden;background:#fff;position:relative;">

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

            <!-- Messages -->
            <div id="message-list" style="flex:1;overflow-y:auto;padding:24px;display:flex;flex-direction:column;gap:12px;">
                @if (session('result'))
                    <div id="top-result-message" style="position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:9999;display:flex;align-items:center;gap:8px;padding:8px 18px;background:#dcfce7;border:1px solid #22c55e;border-radius:999px;font-size:13px;color:#166534;white-space:nowrap;box-shadow:0 4px 12px rgba(0,0,0,0.12);">
                        <span class="material-symbols-outlined" style="font-size:15px;">check_circle</span>
                        {{ session('result') }}
                    </div>
                @endif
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
            <div class="bg-surface border-t border-border shrink-0" style="padding:12px 16px;">

                @if ($contact->isOptedOut())
                    <div style="padding:10px 14px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;font-size:13px;color:#dc2626;">
                        This contact has opted out. No messages can be sent.
                    </div>

                @else

                    {{-- Compact compose row --}}
                    <div style="display:flex;gap:8px;align-items:center;">

                        {{-- Window open: text input + send button --}}
                        @if ($contact->windowOpen())
                        <form method="POST" action="/inbox/{{ $contact->id }}/reply" style="flex:1;display:flex;gap:8px;align-items:center;" id="reply-form">
                            @csrf
                            <textarea name="body" rows="1" id="reply-body" placeholder="Type a reply…"
                                style="flex:1;border:1px solid #e2e8f0;border-radius:8px;padding:9px 12px;font-size:14px;font-family:inherit;resize:none;min-height:40px;max-height:120px;outline:none;background:#f8fafc;overflow-y:hidden;">{{ old('body') }}</textarea>
                            <button type="submit" title="Send message"
                                style="display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;background:#0c6b58;color:#fff;border:none;border-radius:8px;cursor:pointer;flex-shrink:0;">
                                <span class="material-symbols-outlined" style="font-size:18px;">send</span>
                            </button>
                        </form>
                        @endif

                        {{-- Window closed: status + template button --}}
                        @if (!$contact->windowOpen() && !$contact->isOptedOut())
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span style="font-size:13px;color:#f97316;">
                                <span class="material-symbols-outlined" style="font-size:18px;">schedule</span>
                                <span style="margin-left:4px;">Window closed</span>
                            </span>
                            <button type="button" id="send-template-btn" style="padding:8px 14px;background:#0c6b58;color:#fff;border:none;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;">
                                <span class="material-symbols-outlined" style="font-size:16px;vertical-align:middle;">description</span>
                                <span style="margin-left:6px;">Send Template</span>
                            </button>
                        </div>
                        @endif

                        {{-- Template modal --}}
                        <div id="template-modal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.3);z-index:9998;align-items:center;justify-content:center;">
                            <div style="background:#fff;border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,0.15);width:90%;max-width:400px;overflow:hidden;">
                                <div style="padding:16px 20px;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;">
                                    <h3 style="margin:0;font-size:16px;font-weight:600;color:#0f172a;">Send Template</h3>
                                    <button type="button" id="close-template-modal" style="background:none;border:none;cursor:pointer;color:#64748b;">
                                        <span class="material-symbols-outlined" style="font-size:20px;">close</span>
                                    </button>
                                </div>
                                <form method="POST" action="/inbox/{{ $contact->id }}/template" id="template-form-modal">
                                    @csrf
                                    <div style="padding:20px;">
                                        <div style="margin-bottom:16px;">
                                            <label style="font-size:13px;font-weight:600;color:#475569;display:block;margin-bottom:6px;">Template *</label>
                                            <select name="template" id="modal-template-select" style="border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px;font-size:14px;font-family:inherit;outline:none;width:100%;background:#fff;">
                                                @php
                                                    $params = cache()->get('wa_template_params', []);
                                                @endphp
                                                @foreach ($choices as $choice)
                                                    @php
                                                        $paramInfo = $params[$choice] ?? [];
                                                        $count = is_array($paramInfo) ? ($paramInfo['count'] ?? 0) : 0;
                                                        $label = $count > 0 ? "$choice ($count)" : $choice;
                                                    @endphp
                                                    <option value="{{ $choice }}"{{ $choice === 'etp_opener_brand' ? ' selected' : '' }}>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            <p style="font-size:12px;color:#94a3b8;margin:6px 0 0 0;">
                                                Variables are marked as <code>{{1}}</code>, <code>{{2}}</code>, etc. in the template.
                                                <br>Enter values in order, separated by commas.
                                            </p>
                                        </div>
                                        <div id="modal-variables-container" style="display:none;margin-bottom:16px;">
                                            <label style="font-size:13px;font-weight:600;color:#475569;display:block;margin-bottom:6px;">Variables (comma separated)</label>
                                            <textarea name="variables" id="modal-template-vars" rows="3" placeholder="Enter values for each placeholder in order" style="border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px;font-size:14px;font-family:inherit;outline:none;width:100%;resize:vertical;"></textarea>
                                            <p id="modal-template-hint" style="font-size:12px;color:#94a3b8;margin:4px 0 0 0;"></p>
                                        </div>
                                        <div id="modal-no-vars" style="padding:10px 14px;background:#ecfdf5;border:1px solid #10b981;border-radius:8px;font-size:13px;color:#065f46;display:none;">
                                            This template requires no variables.
                                        </div>
                                    </div>
                                    <div style="padding:14px 20px;background:#f8fafc;border-top:1px solid #e2e8f0;display:flex;gap:10px;justify-content:flex-end;">
                                        <button type="button" id="cancel-template-btn" style="padding:10px 16px;background:#fff;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;font-family:inherit;color:#475569;cursor:pointer;">Cancel</button>
                                        <button type="submit" style="padding:10px 16px;background:#0c6b58;border:none;border-radius:8px;font-size:14px;font-weight:600;color:#fff;cursor:pointer;">Send Template</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    @error('body')<div style="font-size:12px;color:#dc2626;margin-top:4px;">{{ $message }}</div>@enderror
                    @foreach ($errors->get('window') as $e)<div style="font-size:12px;color:#dc2626;margin-top:4px;">{{ $e }}</div>@endforeach
                    @foreach ($errors->get('template') as $e)<div style="font-size:12px;color:#dc2626;margin-top:4px;">{{ $e }}</div>@endforeach

                @endif

                {{-- Opt out --}}
                @if (!$contact->isOptedOut())
                    <form method="POST" action="/inbox/{{ $contact->id }}/opt-out" style="margin-top:8px;">
                        @csrf
                        <button type="submit" style="background:none;border:none;font-size:11px;color:#cbd5e1;cursor:pointer;padding:0;">
                            Mark opted out
                        </button>
                    </form>
                @endif

            </div>

            {{-- Slide-in document panel --}}
            <div id="doc-panel" style="position:absolute;right:0;bottom:0;top:0;width:320px;background:#fff;border-left:1px solid #e2e8f0;display:flex;flex-direction:column;transform:translateX(100%);transition:transform 0.2s ease;z-index:40;box-shadow:-4px 0 16px rgba(0,0,0,0.08);">
                <div style="padding:14px 16px;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;">
                    <span style="font-size:14px;font-weight:600;color:#0f172a;">Send Document</span>
                    <button type="button" id="close-doc-panel" style="background:none;border:none;cursor:pointer;color:#64748b;display:flex;align-items:center;">
                        <span class="material-symbols-outlined" style="font-size:20px;">close</span>
                    </button>
                </div>
                <div style="flex:1;overflow-y:auto;padding:16px;">
                    <form method="POST" action="/inbox/{{ $contact->id }}/send-document" enctype="multipart/form-data" id="send-document-form">
                        @csrf
                        <div style="display:flex;flex-direction:column;gap:12px;">
                            <div>
                                <label style="font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:6px;">File</label>
                                <input type="file" name="file" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg,.gif,.mp4,.3gp,.mp3,.ogg,.wav,.aac" id="document-file-input"
                                    style="border:1px solid #e2e8f0;border-radius:8px;padding:8px 10px;font-size:13px;font-family:inherit;outline:none;width:100%;box-sizing:border-box;">
                                <span style="display:block;font-size:11px;color:#94a3b8;margin-top:4px;">PDF, DOC, DOCX, images, video, audio • Max 10MB</span>
                                <span id="file-validation-message" style="display:none;font-size:12px;color:#dc2626;margin-top:4px;"></span>
                            </div>
                            <div>
                                <label style="font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:6px;">Caption (optional)</label>
                                <input type="text" name="caption" placeholder="Add a caption…" style="border:1px solid #e2e8f0;border-radius:8px;padding:8px 10px;font-size:13px;font-family:inherit;outline:none;width:100%;box-sizing:border-box;">
                            </div>
                            <button type="submit" id="send-document-btn"
                                style="display:flex;align-items:center;justify-content:center;gap:6px;padding:10px 16px;background:#0c6b58;color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;width:100%;">
                                <span class="material-symbols-outlined" style="font-size:16px;" id="send-document-icon">upload</span>
                                <span id="send-document-text">Upload & Send</span>
                                <span id="send-document-loading" style="display:none;font-size:13px;">Uploading…</span>
                            </button>
                            @error('file')<div style="font-size:12px;color:#dc2626;margin-top:4px;">{{ $message }}</div>@enderror
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </main>
</div>

<script>
    // Scroll to bottom
    const list = document.getElementById('message-list');
    if (list) list.scrollTop = list.scrollHeight;

    // Auto-dismiss toast after 3s
    const toast = document.getElementById('top-result-message');
    if (toast) setTimeout(() => { toast.style.opacity = '0'; toast.style.transition = 'opacity 0.4s'; setTimeout(() => toast.remove(), 400); }, 3000);

    // Auto-grow textarea
    const replyBody = document.getElementById('reply-body');
    if (replyBody) {
        replyBody.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });
    }

    // Document panel open/close
    const panel = document.getElementById('doc-panel');
    const attachBtn = document.getElementById('attach-btn');
    const closeBtn = document.getElementById('close-doc-panel');
    if (attachBtn) attachBtn.addEventListener('click', () => panel.style.transform = 'translateX(0)');
    if (closeBtn)  closeBtn.addEventListener('click',  () => panel.style.transform = 'translateX(100%)');

    // File size validation
    const fileInput = document.getElementById('document-file-input');
    const fileMsg   = document.getElementById('file-validation-message');
    const sendBtn   = document.getElementById('send-document-btn');
    const sendText  = document.getElementById('send-document-text');
    const sendIcon  = document.getElementById('send-document-icon');
    const sendLoad  = document.getElementById('send-document-loading');

    if (fileInput) {
        fileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (!file) return;
            if (file.size > 10 * 1024 * 1024) {
                fileMsg.textContent = 'File exceeds 10MB limit.';
                fileMsg.style.display = 'block';
                this.value = '';
                sendBtn.disabled = true;
                sendBtn.style.opacity = '0.5';
            } else {
                fileMsg.style.display = 'none';
                sendBtn.disabled = false;
                sendBtn.style.opacity = '1';
            }
        });
    }

    // Show loading state on submit
    const docForm = document.getElementById('send-document-form');
    if (docForm) {
        docForm.addEventListener('submit', function() {
            if (sendBtn.disabled) { event.preventDefault(); return; }
            sendText.style.display = 'none';
            sendIcon.style.display = 'none';
            sendLoad.style.display = 'inline';
            sendBtn.disabled = true;
        });
    }

    // Template modal
    const sendTemplateBtn = document.getElementById('send-template-btn');
    const templateModal   = document.getElementById('template-modal');
    const closeTemplateModal = document.getElementById('close-template-modal');
    const cancelTemplateBtn = document.getElementById('cancel-template-btn');
    const modalTemplateSelect = document.getElementById('modal-template-select');
    const modalVariablesContainer = document.getElementById('modal-variables-container');
    const modalNoVars = document.getElementById('modal-no-vars');
    const modalTemplateVars = document.getElementById('modal-template-vars');
    const modalHint = document.getElementById('modal-template-hint');

    // Close modal handlers
    function closeTemplateModalFunc() {
        templateModal.style.display = 'none';
    }
    if (closeTemplateModal) closeTemplateModal.addEventListener('click', closeTemplateModalFunc);
    if (cancelTemplateBtn) cancelTemplateBtn.addEventListener('click', closeTemplateModalFunc);
    if (templateModal) templateModal.addEventListener('click', function(e) {
        if (e.target === templateModal) closeTemplateModalFunc();
    });

    // Open modal
    if (sendTemplateBtn) sendTemplateBtn.addEventListener('click', function() {
        // Reset modal state
        if (modalTemplateSelect) modalTemplateSelect.value = '';
        if (modalVariablesContainer) modalVariablesContainer.style.display = 'none';
        if (modalNoVars) modalNoVars.style.display = 'none';
        if (modalTemplateVars) modalTemplateVars.value = '{{ $contact->profile_name }}';
        if (templateModal) templateModal.style.display = 'flex';
        updateModalTemplateHint();
    });

        // Template variable hint (modal)
        const templateParams = @json(cache()->get('wa_template_params', []));
        const contactName = '{{ $contact->profile_name }}';
        
        function updateModalTemplateHint() {
            if (!modalTemplateSelect || !modalHint || !modalTemplateVars) return;
            const name  = modalTemplateSelect.value;
            const info  = templateParams[name] ?? { count: 0, labels: [] };
            const count = info.count ?? 0;
            const labels = info.labels ?? [];
            if (count === 0) {
                modalVariablesContainer.style.display = 'none';
                modalNoVars.style.display = 'block';
            } else {
                modalVariablesContainer.style.display = 'block';
                modalNoVars.style.display = 'none';
                const labelsHtml = labels.map(l => `<code>${l}</code>`).join(' ');
                modalHint.innerHTML = `Template uses: ${labelsHtml} <br> Enter ${count} comma-separated values`;
                modalHint.style.color = '#94a3b8';
                // Create helpful placeholder with contact name as first example
                const placeholders = [];
                for (let i = 0; i < count; i++) {
                    if (i === 0) {
                        placeholders.push(`e.g., ${contactName}`);
                    } else {
                        placeholders.push(`Value ${i+1}`);
                    }
                }
                modalTemplateVars.placeholder = placeholders.join(', ');
            }
        }
    if (modalTemplateSelect) {
        modalTemplateSelect.addEventListener('change', updateModalTemplateHint);
        modalTemplateSelect.addEventListener('focus', updateModalTemplateHint);
    }
</script>
@endsection