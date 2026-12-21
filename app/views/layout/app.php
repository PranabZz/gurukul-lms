<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Gurukul', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= asset('img/logo.svg') ?>">
    <script>
        // Set theme before paint to avoid a flash of the wrong mode.
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        /*
         * Design tokens. Surfaces/ink flip between light and dark via CSS vars below.
         * Brand, status colors and radii are fixed: identical in both modes.
         */
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        canvas: 'rgb(var(--canvas) / <alpha-value>)',
                        surface: 'rgb(var(--surface) / <alpha-value>)',
                        subtle: 'rgb(var(--subtle) / <alpha-value>)',
                        line: 'rgb(var(--line) / <alpha-value>)',
                        ink: 'rgb(var(--ink) / <alpha-value>)',
                        muted: 'rgb(var(--muted) / <alpha-value>)',
                        brand: { DEFAULT: '#7047eb', 600: '#7047eb', 700: '#5b35d5' },
                        success: '#15803d',
                        warning: '#f5a524',
                        danger: '#dc2626',
                    },
                    borderRadius: { card: '18px', control: '10px' },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace'],
                    },
                },
            },
        };
    </script>
    <style>
        [hidden] { display: none !important; } /* utility classes like .grid must not unhide */
        :root {
            --canvas: 245 244 250;
            --surface: 255 255 255;
            --subtle: 241 239 247;
            --line: 231 228 240;
            --ink: 23 21 33;
            --muted: 110 106 128;
            color-scheme: light;
        }
        .dark {
            --canvas: 12 11 18;
            --surface: 21 20 30;
            --subtle: 30 28 42;
            --line: 42 39 56;
            --ink: 243 242 248;
            --muted: 152 148 170;
            color-scheme: dark;
        }
    </style>
    <style type="text/tailwindcss">
        @layer components {
            .card { @apply bg-surface border border-line rounded-card; }
            .btn { @apply inline-flex items-center justify-center gap-1.5 h-9 px-3.5 rounded-control text-[13px] font-semibold transition-colors cursor-pointer whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand/50; }
            .btn-primary { @apply bg-brand text-white hover:bg-brand-700; }
            .btn-ghost { @apply bg-surface border border-line text-ink hover:bg-subtle; }
            .btn-danger { @apply bg-transparent border border-danger/40 text-danger hover:bg-danger/10; }
            .field { @apply w-full h-10 rounded-control bg-subtle border border-transparent px-3.5 text-sm text-ink placeholder:text-muted transition-colors focus:outline-none focus:border-brand focus:bg-surface; }
            .label { @apply block text-xs font-medium text-muted mb-1.5; }
            .th { @apply px-4 py-3 text-xs font-medium text-muted text-left whitespace-nowrap; }
            .td { @apply px-4 py-3 align-middle; }
        }
    </style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script src="<?= asset('js/toaster.js') ?>"></script>
    <script>
        document.addEventListener('click', (e) => {
            if (!e.target.closest('[data-theme-toggle]')) return;
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            if (window.__redrawHimalaya) window.__redrawHimalaya();
            if (window.__redrawCharts) window.__redrawCharts();
        });
    </script>
    <style>
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgb(var(--line)); border-radius: 9999px; }
        ::selection { background: rgb(112 71 235 / 0.25); }
    </style>
    <?php if (!empty($withCharts)): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
        <script src="<?= asset('js/dashboard-charts.js') ?>" defer></script>
    <?php endif; ?>
    <?php if (!empty($withDocsAssets)): ?>
        <!-- Code blocks and Rough.js diagrams stay dark panels in both themes. -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/styles/github-dark-dimmed.min.css">
        <style>pre code.hljs { background: transparent !important; padding: 0 !important; }</style>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/highlight.min.js"></script>
        <script src="https://unpkg.com/roughjs@4.6.6/bundled/rough.js"></script>
        <script src="<?= asset('js/rough-markdown.js') ?>"></script>
        <script src="<?= asset('js/ask-ai.js') ?>" defer></script>
    <?php endif; ?>
</head>
