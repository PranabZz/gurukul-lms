<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Services\LmsMarkdown;

// 1. Test custom Rough.js Markdown block rendering
$md = <<<'MD'
## Request Pipeline

Here is **bold** text and `inline_code`.

```rough My Flow
title: Request Lifecycle
flow: Client -> Router -> Controller -> DB
```

> [!TIP] Quick Tip
> Everything is admin-controlled.

| Col A | Col B |
| --- | --- |
| Foo | Bar |
MD;

$html = LmsMarkdown::render($md);
assert(str_contains($html, '<h2 id="request-pipeline"'), 'Heading with anchor ID should render');
assert(str_contains($html, '<strong>') || str_contains($html, '<strong '), 'Bold text should render');
assert(str_contains($html, 'data-rough-dsl="'), 'Rough.js DSL SVG should render');
assert(str_contains($html, 'Request Lifecycle'), 'Rough.js title should render');
assert(str_contains($html, 'Quick Tip'), 'Callout should render');
assert(str_contains($html, '<table'), 'Table should render');

// 2. Test TOC extraction
$toc = LmsMarkdown::extractToc($md);
assert(count($toc) === 1 && $toc[0]['id'] === 'request-pipeline', 'TOC should extract headings outside code fences');

// 3. Test legacy sections_json -> Markdown conversion including diagrams
$legacyMd = LmsMarkdown::fromSections([
    [
        'heading' => 'Architecture',
        'level' => 2,
        'blocks' => [
            ['type' => 'paragraph', 'text' => 'Hello world'],
            ['type' => 'diagram', 'diagram' => 'mvc-lifecycle', 'caption' => 'MVC Flow'],
        ],
    ],
]);
assert(str_contains($legacyMd, '## Architecture'), 'Legacy heading should convert');
assert(str_contains($legacyMd, '```rough MVC Flow'), 'Legacy diagram should convert to rough DSL block');

// Links: safe schemes render, javascript: is dropped (regression: '#' regex delimiter used to throw)
$links = LmsMarkdown::render('[a](/x) [b](https://e.com) [c](#top) [d](javascript:alert(1))');
assert(str_contains($links, 'href="/x"') && str_contains($links, 'href="https://e.com"') && str_contains($links, 'href="#top"'), 'Safe links should render');
assert(!str_contains($links, 'javascript:'), 'javascript: links must be stripped');

// Slugs are generated from titles, never typed
assert(LmsMarkdown::slugify('Routing & Middleware 101!') === 'routing-middleware-101', 'Slug should be derived from title');

// YouTube: a link on its own line embeds; other hosts, inline links and injected attributes don't
assert(LmsMarkdown::youtubeId('https://www.youtube.com/watch?v=dQw4w9WgXcQ') === 'dQw4w9WgXcQ', 'watch URL');
assert(LmsMarkdown::youtubeId('https://youtu.be/dQw4w9WgXcQ?t=42') === 'dQw4w9WgXcQ', 'short URL');
assert(LmsMarkdown::youtubeId('https://evil.com/watch?v=dQw4w9WgXcQ') === null, 'other hosts must not embed');
assert(LmsMarkdown::youtubeId('see https://youtu.be/dQw4w9WgXcQ') === null, 'inline links stay text');
$video = LmsMarkdown::render("Intro\nhttps://youtu.be/dQw4w9WgXcQ\nAfter");
assert(str_contains($video, 'src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"'), 'Video should embed via nocookie domain');
assert(substr_count($video, '<p ') === 2, 'Text around the video stays in separate paragraphs');

echo "OK: LMS Markdown & Rough.js DSL tests passed.\n";
