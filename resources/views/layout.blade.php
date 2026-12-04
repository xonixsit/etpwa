<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ?? 'E Tax Planner inbox' }}</title>
<link href="https://fonts.googleapis.com" rel="preconnect">
<link crossorigin href="https://fonts.gstatic.com" rel="preconnect">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&amp;family=Manrope:wght@600;700&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
  theme: {
    extend: {
      colors: {
        primary: '#0c6b58',
        'primary-hover': '#0e7b65',
        'on-primary': '#ffffff',
        secondary: '#4c626c',
        'surface': '#ffffff',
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
        label: ['IBM Plex Sans', 'sans-serif'],
      },
      fontSize: {
        'title-lg': ['20px', { lineHeight: '1.3', fontWeight: '600' }],
        'headline-md': ['28px', { lineHeight: '1.25', fontWeight: '600' }],
        'body-md': ['16px', { lineHeight: '1.5', fontWeight: '400' }],
        'body-sm': ['14px', { lineHeight: '1.5', fontWeight: '400' }],
        'label-sm': ['12px', { lineHeight: '1.5', fontWeight: '500' }],
      },
      spacing: {
        xs: '4px', sm: '8px', md: '16px', lg: '24px', xl: '32px',
      },
      borderRadius: {
        lg: '8px', xl: '12px', full: '9999px',
      },
      transitionDuration: {
        fast: '150ms',
      },
    },
  },
}
</script>
<style>
.material-symbols-outlined {
    display: inline-block;
    width: 1em;
    height: 1em;
    line-height: 1 !important;
    box-sizing: content-box;
    overflow: hidden;
    white-space: nowrap;
    direction: ltr;
    vertical-align: middle;
}
* { box-sizing:border-box; }
body { font:15px/1.5 -apple-system,"Segoe UI",Arial,sans-serif; color:#0f172a; margin:0; background:#f8fafc; }
a { color:#0c6b58; text-decoration:none; }
a:hover { color:#0e7b65; }
/* Sidebar menu */
.sidebar {
    position: fixed;
    left: 0;
    top: 0;
    bottom: 0;
    width: 80px;
    background: #fff;
    border-right: 1px solid #dfe4ec;
    display: flex;
    flex-direction: column;
    align-items: center;
    z-index: 100;
}
.sidebar-header {
    padding-top: 20px;
    padding-bottom: 24px;
    text-align: center;
}
.sidebar-brand {
    font-family: 'Manrope', sans-serif;
    font-size: 16px;
    font-weight: 700;
    color: #0c6b58;
}
.sidebar-nav {
    flex: 1;
    overflow-y: auto;
    padding: 12px 0;
    width: 100%;
}
.sidebar a {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    border-radius: 8px;
    color: #475569;
    margin: 4px 10px;
    transition: all 0.15s ease;
}
.sidebar a:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.sidebar a.active {
    background: rgba(12, 107, 88, 0.1);
    color: #0c6b58;
}
.sidebar-footer {
    padding: 12px 10px;
    width: 100%;
}
/* Main content */
.main-content {
    margin-left: 80px;
    height: 100vh;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}
/* Scrollbar for sidebar */
.sidebar-nav::-webkit-scrollbar {
    width: 4px;
}
.sidebar-nav::-webkit-scrollbar-track {
    background: transparent;
}
.sidebar-nav::-webkit-scrollbar-thumb {
    background: #dfe4ec;
    border-radius: 2px;
}
.sidebar-nav::-webkit-scrollbar-thumb:hover {
    background: #cfd5dd;
}
/* Scrollbar for contact list */
.queue-scroll::-webkit-scrollbar {
    width: 6px;
}
.queue-scroll::-webkit-scrollbar-track {
    background: #f8fafc;
}
.queue-scroll::-webkit-scrollbar-thumb {
    background: #dfe4ec;
    border-radius: 3px;
}
.queue-scroll::-webkit-scrollbar-thumb:hover {
    background: #cfd5dd;
}
</style>
</head>
<body>
<div class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-brand">ETP</div>
    </div>
    <nav class="sidebar-nav">
        <a href="/inbox" class="active" title="Client Inbox">
            <span class="material-symbols-outlined text-[20px]">chat_bubble</span>
        </a>
        <a href="#" title="Address Book">
            <span class="material-symbols-outlined text-[20px]">contacts</span>
        </a>
        <a href="#" title="Approved Templates">
            <span class="material-symbols-outlined text-[20px]">description</span>
        </a>
        <a href="#" title="Audit Log">
            <span class="material-symbols-outlined text-[20px]">policy</span>
        </a>
    </nav>
    <div class="sidebar-footer">
        <a href="#" title="Workspace Settings">
            <span class="material-symbols-outlined text-[20px]">settings</span>
        </a>
    </div>
</div>
<div class="main-content">
@yield('content')
</div>
@stack('scripts')
</body>
</html>
