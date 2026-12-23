<?php

namespace App\Services;

/**
 * LmsMarkdown — Custom Markdown + Rough.js Diagram Engine for S-PHP LMS.
 *
 * Supports standard Markdown (headings, paragraphs, lists, tables, callouts,
 * fenced code blocks, inline formatting) plus custom ```rough fenced blocks
 * that render hand-drawn Rough.js SVG diagrams on the client.
 *
 * Testing
 * we will now test for the students to be able to add notes to the lms
 * as of now the only plan is to be able to add notes to the resouces to logged in student but for test we might allow everyone
 */

class LmsMarkdown
{
    /**
     * Render Markdown (with ```rough blocks) into safe HTML.
     */
    public static function render(string $markdown, array $line_with_notes = []): string
    {
        $markdown = str_replace(["\r\n", "\r"], "\n", trim($markdown));
        if ($markdown === '') {
            return '<p class="text-sm text-muted italic">No content yet.</p>';
        }

        $lines = explode("\n", $markdown);
        $count = count($lines);
        $html = [];
        $i = 0;



        while ($i < $count) {
            $line = $lines[$i];
            $trimmed = trim($line);

            // Blank line
            if ($trimmed === '') {
                $i++;
                continue;
            }

            // Fenced code block or ```rough diagram block
            if (preg_match('/^```([a-zA-Z0-9_-]*)(?:\s+(.*))?$/', $trimmed, $m)) {
                $lang = strtolower($m[1] ?? '');
                $meta = trim($m[2] ?? '');
                $i++;
                $codeLines = [];
                while ($i < $count && !preg_match('/^```\s*$/', trim($lines[$i]))) {
                    $codeLines[] = $lines[$i];
                    $i++;
                }
                if ($i < $count) {
                    $i++; // consume closing ```
                }
                $codeContent = implode("\n", $codeLines);

                if ($lang === 'rough') {
                    $html[] = self::renderRoughBlock($codeContent, $meta);
                } else {
                    $html[] = self::renderCodeBlock($codeContent, $lang, $meta);
                }
                continue;
            }

            // Headings (#, ##, ###)
            if (preg_match('/^(#{1,3})\s+(.+)$/', $trimmed, $m)) {
                $level = strlen($m[1]);
                $text = trim($m[2]);
                $id = self::slugify($text);
                $safe = self::inline($text);
                if ($level === 1) {
                    $html[] = '<h1 id="' . $id . '" class="text-3xl font-bold text-ink tracking-tight mt-8 mb-4 scroll-mt-20">' . $safe . '</h1>';
                } elseif ($level === 2) {
                    $html[] = '<h2 id="' . $id . '" class="text-[22px] font-semibold text-ink tracking-tight mt-9 mb-3.5 scroll-mt-20">' . $safe . '</h2>';
                } else {
                    $html[] = '<h3 id="' . $id . '" class="text-lg font-semibold text-ink tracking-tight mt-7 mb-2.5 scroll-mt-20">' . $safe . '</h3>';
                }
                $i++;
                continue;
            }

            // Horizontal rule
            if (preg_match('/^(\*{3,}|-{3,}|_{3,})$/', $trimmed)) {
                $html[] = '<hr class="my-8 border-line">';
                $i++;
                continue;
            }

            // Blockquote / Callout (> [!NOTE], > [!TIP], > [!WARNING])
            if (str_starts_with($trimmed, '>')) {
                $quoteLines = [];
                while ($i < $count && str_starts_with(trim($lines[$i]), '>')) {
                    $quoteLines[] = preg_replace('/^>\s?/', '', trim($lines[$i]));
                    $i++;
                }
                $html[] = self::renderQuoteOrCallout($quoteLines);
                continue;
            }

            // Markdown Table
            if (str_contains($line, '|') && $i + 1 < $count && preg_match('/^\s*\|?[\s:-]+\|[\s|:-]*$/', $lines[$i + 1])) {
                $headers = self::parseTableRow($line);
                $i += 2; // skip header and separator
                $rows = [];
                while ($i < $count && trim($lines[$i]) !== '' && str_contains($lines[$i], '|')) {
                    $rows[] = self::parseTableRow($lines[$i]);
                    $i++;
                }
                $html[] = self::renderTable($headers, $rows);
                continue;
            }

            // Unordered list
            if (preg_match('/^[-*+]\s+(.+)$/', $trimmed)) {
                $items = [];
                while ($i < $count && preg_match('/^[-*+]\s+(.+)$/', trim($lines[$i]), $lm)) {
                    $items[] = '<li>' . self::inline($lm[1]) . '</li>';
                    $i++;
                }
                $html[] = '<ul class="my-4 space-y-2 pl-5 list-disc marker:text-muted/70 text-[15px] leading-7 text-ink">' . implode('', $items) . '</ul>';
                continue;
            }

            // Ordered list
            if (preg_match('/^\d+\.\s+(.+)$/', $trimmed)) {
                $items = [];
                while ($i < $count && preg_match('/^\d+\.\s+(.+)$/', trim($lines[$i]), $lm)) {
                    $items[] = '<li>' . self::inline($lm[1]) . '</li>';
                    $i++;
                }
                $html[] = '<ol class="my-4 space-y-2 pl-5 list-decimal marker:text-muted text-[15px] leading-7 text-ink">' . implode('', $items) . '</ol>';
                continue;
            }

            // YouTube link on its own line -> embedded player
            if (($videoId = self::youtubeId($trimmed)) !== null) {
                $html[] = self::renderYoutube($videoId);
                $i++;
                continue;
            }

            // Paragraph
            $paraStart = $i + 1;
            $paraLines = [];
            while (
                $i < $count
                && trim($lines[$i]) !== ''
                && self::youtubeId(trim($lines[$i])) === null
                && !preg_match('/^(#{1,3}\s|```|>|[-*+]\s|\d+\.\s|-{3,}$|\*{3,}$)/', trim($lines[$i]))
            ) {
                $paraLines[] = trim($lines[$i]);
                $i++;
            }
            $paraEnd = $i;

            $matchedNoteLine = null;
            foreach ($line_with_notes as $noteLine) {
                $ln = (int) $noteLine;
                if ($ln >= $paraStart && $ln <= $paraEnd) {
                    $matchedNoteLine = $ln;
                    break;
                }
            }

            if (!empty($paraLines)) {
                $pClass = $matchedNoteLine !== null
                    ? 'text-[15px] leading-[1.8] mb-4 bg-amber-50/40 dark:bg-amber-950/15 border-l border-amber-400/70 pl-3 text-ink'
                    : 'text-[15px] leading-[1.8] mb-4 text-ink';
                $pinHtml = $matchedNoteLine !== null
                    ? ' <button type="button" class="sticky-note-pin inline-flex items-center ml-1 px-1 py-0.5 text-[11px] opacity-70 hover:opacity-100 transition-opacity align-baseline cursor-pointer" data-line="' . $matchedNoteLine . '" title="View sticky note">📌</button>'
                    : '';
                $html[] = '<p class="' . $pClass . '" data-line="' . $paraStart . '">' .
                    self::inline(implode(' ', $paraLines)) .
                    $pinHtml .
                    '</p>';
            }
        }

        return implode("\n", $html);
    }

    /**
     * Extract Table of Contents entries from Markdown headings (## and ###).
     *
     * @return array<int, array{id: string, heading: string, level: int}>
     */
    public static function extractToc(string $markdown): array
    {
        $toc = [];
        $inFence = false;
        foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $markdown)) as $line) {
            $trimmed = trim($line);
            if (str_starts_with($trimmed, '```')) {
                $inFence = !$inFence;
                continue;
            }
            if ($inFence) {
                continue;
            }
            if (preg_match('/^(#{2,3})\s+(.+)$/', $trimmed, $m)) {
                $rawHeading = trim($m[2]);
                $cleanHeading = preg_replace('/\*\*([^*]+)\*\*|\*([^*]+)\*|`([^`]+)`/', '$1$2$3', $rawHeading) ?? $rawHeading;
                $toc[] = [
                    'id' => self::slugify($rawHeading),
                    'heading' => $cleanHeading,
                    'level' => strlen($m[1]),
                ];
            }
        }
        return $toc;
    }

    /**
     * Convert legacy structured `sections_json` arrays into editable Markdown.
     *
     * @param array<int, array<string, mixed>> $sections
     */
    public static function fromSections(array $sections): string
    {
        $out = [];
        foreach ($sections as $section) {
            $level = (($section['level'] ?? 2) === 3) ? '###' : '##';
            $out[] = $level . ' ' . ($section['heading'] ?? 'Section');
            $out[] = '';
            if (!empty($section['lead'])) {
                $out[] = (string) $section['lead'];
                $out[] = '';
            }
            foreach ($section['blocks'] ?? [] as $block) {
                $type = $block['type'] ?? 'paragraph';
                if ($type === 'paragraph') {
                    $out[] = (string) ($block['text'] ?? '');
                    $out[] = '';
                } elseif ($type === 'list') {
                    foreach ($block['items'] ?? [] as $item) {
                        $out[] = '- ' . $item;
                    }
                    $out[] = '';
                } elseif ($type === 'code') {
                    $lang = $block['lang'] ?? '';
                    $file = !empty($block['filename']) ? ' ' . $block['filename'] : '';
                    $out[] = '```' . $lang . $file;
                    $out[] = (string) ($block['code'] ?? '');
                    $out[] = '```';
                    $out[] = '';
                } elseif ($type === 'callout') {
                    $variant = strtoupper((string) ($block['variant'] ?? 'NOTE'));
                    $out[] = '> [!' . $variant . '] ' . ($block['title'] ?? 'Note');
                    $out[] = '> ' . ($block['text'] ?? '');
                    $out[] = '';
                } elseif ($type === 'diagram') {
                    $caption = (string) ($block['caption'] ?? '');
                    $out[] = '```rough' . ($caption !== '' ? ' ' . $caption : '');
                    $out[] = self::legacyDiagramToDsl((string) ($block['diagram'] ?? 'mvc-lifecycle'));
                    $out[] = '```';
                    $out[] = '';
                } elseif ($type === 'table') {
                    $headers = $block['headers'] ?? [];
                    if (!empty($headers)) {
                        $out[] = '| ' . implode(' | ', $headers) . ' |';
                        $out[] = '| ' . implode(' | ', array_fill(0, count($headers), '---')) . ' |';
                        foreach ($block['rows'] ?? [] as $row) {
                            $out[] = '| ' . implode(' | ', $row) . ' |';
                        }
                        $out[] = '';
                    }
                }
            }
        }
        return trim(implode("\n", $out));
    }

    /**
     * Map legacy preset diagram names into editable Rough.js Markdown DSL.
     */
    private static function legacyDiagramToDsl(string $preset): string
    {
        return match ($preset) {
            'eloquent-erd' => implode("\n", [
                'title: Eloquent Relationships',
                'box users "Users" at 30,70 size 130,60 color #ff2d20',
                'box posts "Posts" at 260,70 size 130,60 color #38bdf8',
                'box comments "Comments" at 490,70 size 150,60 color #10b981',
                'arrow users -> posts "hasMany"',
                'arrow posts -> comments "hasMany"',
            ]),
            'filament-ai-stack' => implode("\n", [
                'title: Filament + Laravel AI Stack',
                'box ui "Filament UI" at 25,70 size 140,60 color #f59e0b',
                'box agent "AI Agent" at 245,70 size 140,60 color #ff2d20',
                'box llm "LLM Provider" at 475,70 size 155,60 color #38bdf8',
                'arrow ui -> agent "Prompt"',
                'arrow agent -> llm "JSON / Tools"',
            ]),
            'atomic-checkout' => implode("\n", [
                'title: Atomic Checkout Flow',
                'flow: Cart -> DB::transaction -> Lock Stock -> Create Order -> Dispatch Mail',
            ]),
            default => implode("\n", [
                'title: MVC Request Lifecycle',
                'box client "Browser" at 20,70 size 120,60 color #ff2d20',
                'box router "Router" at 200,70 size 120,60 color #a1a1aa',
                'box ctrl "Controller" at 380,70 size 130,60 color #38bdf8',
                'box view "View / DB" at 570,70 size 120,60 color #10b981',
                'arrow client -> router "HTTP"',
                'arrow router -> ctrl "Match"',
                'arrow ctrl -> view "Render"',
            ]),
        };
    }

    private static function renderRoughBlock(string $dsl, string $caption = ''): string
    {
        $title = $caption;
        foreach (explode("\n", $dsl) as $line) {
            if (preg_match('/^\s*title\s*:\s*(.+)$/i', $line, $m)) {
                $title = trim($m[1]);
                break;
            }
        }
        $encoded = htmlspecialchars($dsl, ENT_QUOTES, 'UTF-8');
        $safeTitle = htmlspecialchars($title !== '' ? $title : 'Hand-Drawn Diagram', ENT_QUOTES, 'UTF-8');
        $capHtml = $caption !== ''
            ? '<figcaption class="mt-3 text-xs text-muted text-center">' . htmlspecialchars($caption, ENT_QUOTES, 'UTF-8') . '</figcaption>'
            : '';

        return <<<HTML
<figure class="my-7 rounded-xl border border-zinc-800/90 bg-[#0e0e11] p-4 sm:p-5 overflow-hidden">
    <div class="flex items-center justify-between gap-3 mb-3 text-[11px] text-zinc-500">
        <span class="font-mono flex items-center gap-2">
            <span class="text-[#a48bff]">{$safeTitle}</span>
            <span class="text-zinc-600">·</span>
            <span>Rough.js</span>
        </span>
        <button type="button" onclick="window.LmsRough?.downloadSvg(this)" class="font-mono text-[10px] px-2 py-0.5 rounded border border-zinc-800 text-zinc-400 hover:text-white hover:border-zinc-700 transition-colors cursor-pointer bg-transparent">
            Download SVG
        </button>
    </div>
    <div class="w-full overflow-x-auto">
        <svg data-rough-dsl="{$encoded}" viewBox="0 0 720 220" class="w-full min-w-[540px] h-auto block" role="img" aria-label="{$safeTitle}"></svg>
    </div>
    {$capHtml}
</figure>
HTML;
    }

    private static function renderCodeBlock(string $code, string $lang, string $filename): string
    {
        $safeCode = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
        $safeLang = htmlspecialchars($lang !== '' ? $lang : 'plaintext', ENT_QUOTES, 'UTF-8');
        $label = $filename !== '' ? $filename : ($lang !== '' ? $lang : 'Code');
        $safeLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<div class="my-6 rounded-xl border border-zinc-800/90 bg-[#111114] overflow-hidden">
    <div class="flex items-center justify-between px-4 py-2 border-b border-zinc-800/80 bg-[#151519] text-xs text-zinc-400">
        <span class="font-mono text-[11px]">{$safeLabel}</span>
        <button type="button" onclick="navigator.clipboard?.writeText(this.closest('div').nextElementSibling.innerText).then(()=>{this.textContent='Copied';setTimeout(()=>this.textContent='Copy',1200)})" class="text-[11px] text-zinc-400 hover:text-white transition-colors">Copy</button>
    </div>
    <pre class="p-4 overflow-x-auto text-[13px] leading-relaxed m-0"><code class="language-{$safeLang}">{$safeCode}</code></pre>
</div>
HTML;
    }

    /**
     * @param array<int, string> $lines
     */
    private static function renderQuoteOrCallout(array $lines): string
    {
        $first = $lines[0] ?? '';
        if (preg_match('/^\[!(NOTE|TIP|WARNING|IMPORTANT)\]\s*(.*)$/i', $first, $m)) {
            $variant = strtolower($m[1]);
            $title = trim($m[2]) !== '' ? trim($m[2]) : ucfirst($variant);
            array_shift($lines);
            $body = self::inline(implode(' ', array_filter($lines, fn($l) => $l !== '')));
            $styles = match ($variant) {
                'warning' => 'border-warning/50 bg-warning/10 text-ink',
                'tip' => 'border-success/40 bg-success/10 text-ink',
                'important' => 'border-brand/40 bg-brand/10 text-ink',
                default => 'border-sky-500/40 bg-sky-500/10 text-ink',
            };
            $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
            return '<div class="my-6 rounded-xl border px-4 py-3.5 text-sm ' . $styles . '"><p class="font-semibold mb-1">' . $safeTitle . '</p><p class="opacity-90 leading-relaxed">' . $body . '</p></div>';
        }

        $body = self::inline(implode(' ', $lines));
        return '<blockquote class="my-5 border-l-2 border-brand pl-4 text-[15px] italic text-muted">' . $body . '</blockquote>';
    }

    /**
     * @return array<int, string>
     */
    private static function parseTableRow(string $line): array
    {
        $trimmed = trim($line, " \t|");
        return array_map('trim', explode('|', $trimmed));
    }

    /**
     * @param array<int, string> $headers
     * @param array<int, array<int, string>> $rows
     */
    private static function renderTable(array $headers, array $rows): string
    {
        $ths = '';
        foreach ($headers as $h) {
            $ths .= '<th class="px-4 py-2.5 font-medium text-xs">' . self::inline($h) . '</th>';
        }
        $trs = '';
        foreach ($rows as $row) {
            $tds = '';
            foreach ($row as $idx => $cell) {
                $cls = $idx === 0 ? 'font-mono text-ink' : 'text-muted';
                $tds .= '<td class="px-4 py-2.5 ' . $cls . '">' . self::inline($cell) . '</td>';
            }
            $trs .= '<tr class="hover:bg-subtle transition-colors">' . $tds . '</tr>';
        }

        return '<div class="my-6 overflow-x-auto rounded-lg border border-line"><table class="w-full text-left border-collapse text-sm"><thead><tr class="border-b border-line bg-subtle text-ink">' . $ths . '</tr></thead><tbody class="divide-y divide-line bg-surface">' . $trs . '</tbody></table></div>';
    }

    private static function inline(string $text): string
    {
        $safe = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        // Inline code
        $safe = preg_replace('/`([^`]+)`/', '<code class="px-1.5 py-0.5 rounded bg-subtle text-ink text-[13px] font-mono">$1</code>', $safe) ?? $safe;

        // Bold
        $safe = preg_replace('/\*\*([^*]+)\*\*/', '<strong class="font-semibold text-ink">$1</strong>', $safe) ?? $safe;

        // Italic
        $safe = preg_replace('/\*([^*]+)\*/', '<em class="italic text-ink">$1</em>', $safe) ?? $safe;

        // Links [label](url) — only allow safe http(s), internal / paths (no // or \), or #anchors
        $safe = preg_replace_callback('/\[([^\]]+)\]\(([^)]+)\)/', function ($m) {
            $label = $m[1];
            $url = trim(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'));
            if ($url === '' || preg_match('/[\x00-\x1f\x7f\\\\\s]/', $url)) {
                return $label;
            }
            $isExternal = (bool) preg_match('~^https?://~i', $url);
            $isInternal = !$isExternal && ($url[0] === '#' || GuestProgress::safeNext($url) !== null);
            if (!$isExternal && !$isInternal) {
                return $label;
            }
            $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
            $rel = $isExternal ? ' rel="noopener noreferrer"' : '';
            return '<a href="' . $safeUrl . '"' . $rel . ' class="text-brand hover:underline">' . $label . '</a>';
        }, $safe) ?? $safe;

        return $safe;
    }

    /**
     * Video ID when the whole line is a YouTube watch/short/embed/youtu.be URL, else null.
     */
    public static function youtubeId(string $line): ?string
    {
        $pattern = '~^(?:https?://)?(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:\S*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&#]\S*)?$~i';
        return preg_match($pattern, $line, $m) ? $m[1] : null;
    }

    private static function renderYoutube(string $id): string
    {
        // $id is validated to [A-Za-z0-9_-]{11}; privacy-enhanced domain sets no cookies until play.
        return '<div class="my-6 aspect-video w-full overflow-hidden rounded-xl border border-line bg-black">'
            . '<iframe src="https://www.youtube-nocookie.com/embed/' . $id . '" title="YouTube video" class="w-full h-full" loading="lazy"'
            . ' allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"'
            . ' referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>';
    }

    public static function slugify(string $text): string
    {
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $text) ?? '', '-'));
        return $slug !== '' ? $slug : 'section';
    }
}
