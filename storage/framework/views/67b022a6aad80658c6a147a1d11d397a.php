<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
<title><?php echo e($title ?? 'E Tax Planner inbox'); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=Manrope:wght@600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
<?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
<script src="https://cdn.tailwindcss.com?plugins=forms"></script>
<script>
tailwind.config = {
  theme: {
    extend: {
      colors: {
        primary: '#0c6b58',
        'primary-hover': '#0e7b65',
        'on-primary': '#ffffff',
        secondary: '#4c626c',
        surface: '#ffffff',
        'surface-dim': '#f8fafc',
        'surface-container': '#f1f5f9',
        'text-primary': '#0f172a',
        'text-secondary': '#475569',
        'text-muted': '#94a3b8',
        border: '#e2e8f0',
        'border-subtle': '#f1f5f9',
        accent: '#b7791f',
      },
      fontFamily: {
        headline: ['Manrope', 'sans-serif'],
        body: ['IBM Plex Sans', 'sans-serif'],
      },
      fontSize: {
        'title-lg':    ['20px', { lineHeight: '1.3',  fontWeight: '600' }],
        'headline-md': ['28px', { lineHeight: '1.25', fontWeight: '600' }],
        'body-md':     ['16px', { lineHeight: '1.5',  fontWeight: '400' }],
        'body-sm':     ['14px', { lineHeight: '1.5',  fontWeight: '400' }],
        'label-sm':    ['12px', { lineHeight: '1.5',  fontWeight: '500' }],
      },
      spacing: {
        xs: '4px', sm: '8px', md: '16px', lg: '24px', xl: '32px',
      },
      borderRadius: {
        md: '6px', lg: '8px', xl: '12px', full: '9999px',
      },
      transitionDuration: { fast: '150ms' },
    },
  },
}
</script>
<style>
  * { box-sizing: border-box; }
  html, body { height: 100%; margin: 0; }
  body { font-family: 'IBM Plex Sans', sans-serif; color: #0f172a; background: #f8fafc; display: flex; }
  a { color: inherit; text-decoration: none; }
  .material-symbols-outlined {
    display: inline-block; width: 1em; height: 1em;
    line-height: 1 !important; box-sizing: content-box;
    overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle;
  }
  /* custom scrollbar */
  ::-webkit-scrollbar { width: 6px; }
  ::-webkit-scrollbar-track { background: transparent; }
  ::-webkit-scrollbar-thumb { background: #dfe4ec; border-radius: 3px; }
  ::-webkit-scrollbar-thumb:hover { background: #c8cdd5; }
</style>
</head>
<body>

<!-- Left Icon Rail -->
<aside style="width:64px;shrink:0;" class="bg-surface border-r border-border flex flex-col items-center justify-between py-md shrink-0">
    <div class="flex flex-col items-center gap-lg">
        <a href="/inbox" aria-label="E Tax Planner Home" class="w-10 h-10 rounded-lg bg-primary text-on-primary flex items-center justify-center shadow-sm">
            <span class="font-headline font-bold text-base">E</span>
        </a>
        <nav class="flex flex-col items-center gap-sm">
            <a href="/inbox" title="Client Inbox" class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center transition-colors duration-fast">
                <span class="material-symbols-outlined text-[20px]">chat_bubble</span>
            </a>
            <a href="#" title="Address Book" class="w-10 h-10 rounded-lg text-text-secondary hover:bg-surface-container flex items-center justify-center transition-colors duration-fast">
                <span class="material-symbols-outlined text-[20px]">contacts</span>
            </a>
            <a href="#" title="Approved Templates" class="w-10 h-10 rounded-lg text-text-secondary hover:bg-surface-container flex items-center justify-center transition-colors duration-fast">
                <span class="material-symbols-outlined text-[20px]">description</span>
            </a>
            <a href="#" title="Audit Log" class="w-10 h-10 rounded-lg text-text-secondary hover:bg-surface-container flex items-center justify-center transition-colors duration-fast">
                <span class="material-symbols-outlined text-[20px]">policy</span>
            </a>
        </nav>
    </div>
    <div>
        <a href="#" title="Settings" class="w-10 h-10 rounded-lg text-text-secondary hover:bg-surface-container flex items-center justify-center transition-colors duration-fast">
            <span class="material-symbols-outlined text-[20px]">settings</span>
        </a>
    </div>
</aside>

<!-- Main content -->
<div style="flex:1;min-width:0;display:flex;flex-direction:column;height:100vh;overflow:hidden;">
<?php echo $__env->yieldContent('content'); ?>
</div>

<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH D:\etp-wa-inbox\resources\views/layout.blade.php ENDPATH**/ ?>