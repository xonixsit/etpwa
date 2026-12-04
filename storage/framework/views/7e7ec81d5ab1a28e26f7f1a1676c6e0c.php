<?php $__env->startSection('content'); ?>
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
            <form method="POST" action="<?php echo e(route('logout')); ?>" style="display:inline;">
                <?php echo csrf_field(); ?>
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
                <span class="font-body text-label-sm text-text-secondary bg-surface-container px-sm py-xs rounded-full tabular-nums whitespace-nowrap"><?php echo e($totalContactsCount); ?> contacts</span>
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
                <?php $__currentLoopData = $recentContacts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="/inbox/<?php echo e($c->id); ?>"
                       class="flex items-start gap-md p-md hover:bg-surface-dim transition-colors duration-fast border-b border-border <?php echo e($c->id === $contact->id ? 'bg-primary/5 border-l-4 border-l-primary' : ''); ?>"
                       style="text-decoration:none;">
                        <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 <?php echo e($c->id === $contact->id ? 'bg-primary text-on-primary' : 'bg-primary/10 text-primary'); ?>">
                            <span class="material-symbols-outlined text-[18px]">person</span>
                        </div>
                        <div class="flex-1 min-w-0 flex flex-col gap-xs">
                            <div class="flex items-baseline justify-between gap-sm">
                                <span class="font-headline text-body-sm font-semibold text-text-primary truncate"><?php echo e($c->display_name()); ?></span>
                                <span class="font-body text-label-sm text-text-muted shrink-0"><?php echo e($c->last_inbound_at ? $c->last_inbound_at->diffForHumans() : ''); ?></span>
                            </div>
                            <p class="font-body text-label-sm text-text-secondary truncate" style="margin:0;">
                                <?php echo e($c->latestMessage ? ($c->latestMessage->type === 'text' ? $c->latestMessage->body : ucfirst($c->latestMessage->type)) : 'No messages'); ?>

                            </p>
                            <div class="flex items-center gap-sm">
                                <?php if($c->isOptedOut()): ?>
                                    <span class="font-body text-label-sm text-red-500">Opted out</span>
                                <?php elseif($c->windowOpen()): ?>
                                    <span class="font-body text-label-sm text-green-600">● Window open</span>
                                <?php else: ?>
                                    <span class="font-body text-label-sm text-text-muted">Template only</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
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
                        <span class="font-headline font-semibold text-text-primary"><?php echo e($contact->display_name()); ?></span>
                        <span class="font-body text-label-sm text-text-secondary">+<?php echo e($contact->phone); ?></span>
                    </div>
                    <?php if($contact->isOptedOut()): ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-body text-label-sm uppercase tracking-wide">Opted Out</span>
                    <?php elseif($contact->windowOpen()): ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-green-100 text-green-700 font-body text-label-sm uppercase tracking-wide">● Window Open</span>
                    <?php else: ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-surface-container text-text-secondary font-body text-label-sm uppercase tracking-wide">Template Only</span>
                    <?php endif; ?>
                </div>
                <div class="flex items-center gap-sm font-body text-label-sm text-text-muted">
                    <span><?php echo e($contact->inbound_count); ?> in</span>
                    <span>·</span>
                    <span><?php echo e($contact->outbound_count); ?> out</span>
                </div>
            </div>

            <?php if(session('result')): ?>
                <div class="px-lg py-sm bg-green-50 border-b border-green-200 font-body text-body-sm text-green-800 shrink-0">
                    <span class="material-symbols-outlined text-[16px] align-middle">check_circle</span>
                    <?php echo e(session('result')); ?>

                </div>
            <?php endif; ?>

            <!-- Messages -->
            <div id="message-list" style="flex:1;overflow-y:auto;padding:24px;display:flex;flex-direction:column;gap:12px;">
                <?php if($messages->count() === 0): ?>
                    <div style="flex:1;display:flex;align-items:center;justify-content:center;color:#64748b;font-size:14px;">
                        No messages yet for this contact.
                    </div>
                <?php else: ?>
                    <?php $__currentLoopData = $messages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div style="display:flex;<?php echo e($m->direction === 'in' ? 'justify-content:flex-start' : 'justify-content:flex-end'); ?>">
                            <div style="max-width:65%;<?php echo e($m->direction === 'in'
                                ? 'background:#f8fafc;border:1px solid #e2e8f0;'
                                : 'background:#f0faf7;border:1px solid #bbf0e0;'); ?> border-radius:12px;padding:10px 14px;display:flex;flex-direction:column;gap:4px;">

                                <?php if($m->direction === 'out'): ?>
                                    <span style="font-size:11px;font-weight:600;color:#0c6b58;text-transform:uppercase;letter-spacing:0.05em;">
                                        <?php echo e($m->type === 'template' ? 'Template: ' . $m->template_name : 'You'); ?>

                                    </span>
                                <?php endif; ?>

                                <?php if(in_array($m->type, ['text', 'unknown', 'button', 'interactive'])): ?>
                                    <p style="margin:0;font-size:14px;color:#0f172a;line-height:1.5;"><?php echo e($m->body ?? '—'); ?></p>
                                <?php elseif($m->type === 'template'): ?>
                                    <p style="margin:0;font-size:14px;color:#0f172a;line-height:1.5;"><?php echo e($m->body ?? '(template message)'); ?></p>
                                <?php else: ?>
                                    <div style="display:flex;align-items:center;gap:8px;">
                                        <span class="material-symbols-outlined" style="font-size:20px;color:#475569;">
                                            <?php if(in_array($m->type, ['image', 'sticker'])): ?> image
                                            <?php elseif($m->type === 'video'): ?> videocam
                                            <?php elseif($m->type === 'audio'): ?> mic
                                            <?php elseif($m->type === 'document'): ?> description
                                            <?php else: ?> attach_file <?php endif; ?>
                                        </span>
                                        <div style="flex:1;min-width:0;">
                                            <div style="font-size:13px;color:#0f172a;"><?php echo e(ucfirst($m->type)); ?><?php echo e($m->media_filename ? ': ' . $m->media_filename : ''); ?></div>
                                            <?php if($m->media_caption): ?><div style="font-size:12px;color:#475569;"><?php echo e($m->media_caption); ?></div><?php endif; ?>
                                            <?php if($m->media_url): ?>
                                                <a href="<?php echo e(route('inbox.media.download', $message->id)); ?>" style="font-size:12px;color:#0c6b58;text-decoration:underline;margin-top:2px;display:inline-block;">
                                                    Download file
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if($m->status === 'failed'): ?>
                                    <div style="font-size:11px;color:#dc2626;">✕ Failed<?php echo e($m->error_title ? ': ' . $m->error_title : ''); ?></div>
                                <?php endif; ?>

                                <?php if($m->auto_reply): ?>
                                    <div style="font-size:11px;color:#b7791f;text-transform:uppercase;letter-spacing:0.05em;">Auto reply</div>
                                <?php endif; ?>

                                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                                    <span style="font-size:11px;color:#94a3b8;"><?php echo e($m->sent_at->format('M j, g:i a')); ?></span>
                                    <?php if($m->direction === 'out' && $m->status): ?>
                                        <span style="font-size:11px;color:#94a3b8;">
                                            <?php if($m->status === 'read'): ?> ✓✓
                                            <?php elseif($m->status === 'delivered'): ?> ✓✓
                                            <?php elseif($m->status === 'sent'): ?> ✓
                                            <?php else: ?> <?php echo e($m->status); ?> <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php endif; ?>
            </div>

            <!-- Compose -->
            <div class="bg-surface border-t border-border shrink-0" style="padding:16px;">

                <?php if($contact->isOptedOut()): ?>
                    <div style="padding:12px 16px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;font-size:14px;color:#dc2626;">
                        This contact has opted out. No messages can be sent.
                    </div>

                <?php else: ?>

                    <?php if($contact->windowOpen()): ?>
                        
                        <form method="POST" action="/inbox/<?php echo e($contact->id); ?>/reply" style="margin-bottom:12px;">
                            <?php echo csrf_field(); ?>
                            <div style="display:flex;gap:8px;align-items:flex-end;">
                                <textarea name="body" rows="2" placeholder="Type a reply… (24-hour window is open)"
                                    style="flex:1;border:1px solid #e2e8f0;border-radius:8px;padding:10px 14px;font-size:14px;font-family:inherit;resize:none;min-height:56px;outline:none;background:#f8fafc;"><?php echo e(old('body')); ?></textarea>
                                <button type="submit"
                                    style="display:inline-flex;align-items:center;gap:6px;padding:10px 20px;background:#0c6b58;color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;white-space:nowrap;height:56px;">
                                    <span class="material-symbols-outlined" style="font-size:18px;">send</span>
                                    Send
                                </button>
                            </div>
                            <?php $__errorArgs = ['body'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div style="font-size:12px;color:#dc2626;margin-top:4px;"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            <?php $__currentLoopData = $errors->get('window'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div style="font-size:12px;color:#dc2626;margin-top:4px;"><?php echo e($e); ?></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </form>
                    <?php else: ?>
                        <div style="padding:8px 12px;background:#fefce8;border:1px solid #fde68a;border-radius:6px;font-size:13px;color:#92400e;margin-bottom:12px;">
                            <span class="material-symbols-outlined" style="font-size:14px;vertical-align:middle;">schedule</span>
                            24-hour window closed — use an approved template below.
                        </div>
                    <?php endif; ?>

                    
                    <form method="POST" action="/inbox/<?php echo e($contact->id); ?>/template">
                        <?php echo csrf_field(); ?>
                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                            <select name="template" style="border:1px solid #e2e8f0;border-radius:8px;padding:8px 12px;font-size:14px;font-family:inherit;background:#fff;outline:none;flex:1;min-width:160px;">
                                <?php $__currentLoopData = $choices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $choice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($choice); ?>"><?php echo e($choice); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                            <input name="language" value="en" placeholder="lang" style="border:1px solid #e2e8f0;border-radius:8px;padding:8px 10px;font-size:14px;font-family:inherit;width:64px;outline:none;">
                            <input name="variables" value="<?php echo e($contact->profile_name); ?>" placeholder="Variables, comma separated" style="border:1px solid #e2e8f0;border-radius:8px;padding:8px 12px;font-size:14px;font-family:inherit;flex:2;min-width:140px;outline:none;">
                            <button type="submit"
                                style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;background:#fff;color:#0c6b58;border:1px solid #0c6b58;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;white-space:nowrap;">
                                <span class="material-symbols-outlined" style="font-size:16px;">description</span>
                                Send Template
                            </button>
                        </div>
                        <?php $__currentLoopData = $errors->get('template'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div style="font-size:12px;color:#dc2626;margin-top:4px;"><?php echo e($e); ?></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </form>

                <?php endif; ?>

                
                <?php if(!$contact->isOptedOut()): ?>
                    <form method="POST" action="/inbox/<?php echo e($contact->id); ?>/opt-out" style="margin-top:12px;">
                        <?php echo csrf_field(); ?>
                        <button type="submit" style="background:none;border:none;font-size:12px;color:#94a3b8;cursor:pointer;padding:0;">
                            Mark opted out — stops all automatic messages to this number
                        </button>
                    </form>
                <?php endif; ?>

            </div>
        </section>
    </main>
</div>

<script>
    const list = document.getElementById('message-list');
    if (list) list.scrollTop = list.scrollHeight;
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\etp-wa-inbox\resources\views/inbox/thread.blade.php ENDPATH**/ ?>