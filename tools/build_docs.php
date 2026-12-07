<?php

/**
 * Convert the Markdown documentation into print-ready HTML files.
 *
 * Usage:  php tools/build_docs.php
 */

require __DIR__.'/../vendor/autoload.php';

use League\CommonMark\GithubFlavoredMarkdownConverter;

$converter = new GithubFlavoredMarkdownConverter([
    'html_input' => 'allow',
    'allow_unsafe_links' => false,
]);

$documents = [
    'docs/01-requirements/SRS.md' => 'Software Requirements Specification',
    'docs/02-design/Design.md' => 'System Design Document',
    'docs/03-testing/TestPlan.md' => 'Test Plan and Test Cases',
    'docs/04-final-report/FinalReport.md' => 'Final Project Report',
];

$template = static function (string $title, string $body): string {
    $date = date('d F Y');

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$title} — Nahya Luxury Motors</title>
<style>
    :root { --gold: #cfa717; --ink: #1a2230; --muted: #5d6b7d; --line: #d9dee6; }
    * { box-sizing: border-box; }
    body {
        margin: 0;
        background: #eef1f5;
        color: var(--ink);
        font-family: "Segoe UI", Arial, Helvetica, sans-serif;
        font-size: 15px;
        line-height: 1.7;
    }
    .sheet {
        max-width: 900px;
        margin: 30px auto;
        background: #fff;
        padding: 60px 70px;
        box-shadow: 0 10px 40px rgba(15, 23, 42, 0.12);
    }
    h1 { font-size: 30px; line-height: 1.3; border-bottom: 4px solid var(--gold); padding-bottom: 14px; margin: 0 0 26px; }
    h2 { font-size: 22px; margin: 40px 0 14px; color: #14213a; border-bottom: 1px solid var(--line); padding-bottom: 8px; }
    h3 { font-size: 17px; margin: 26px 0 10px; color: #1f2f4a; }
    p { margin: 0 0 12px; }
    a { color: #1d4ed8; }
    table { width: 100%; border-collapse: collapse; margin: 16px 0 22px; font-size: 13.5px; }
    th { background: #14213a; color: #fff; text-align: left; padding: 9px 11px; font-weight: 600; }
    td { border: 1px solid var(--line); padding: 8px 11px; vertical-align: top; }
    tr:nth-child(even) td { background: #f6f8fb; }
    code { background: #f1f4f9; padding: 1px 6px; border-radius: 4px; font-size: 0.9em; }
    pre { background: #14213a; color: #dbe4f3; padding: 16px 18px; border-radius: 8px; overflow-x: auto; font-size: 13px; line-height: 1.55; }
    pre code { background: none; color: inherit; padding: 0; }
    img { max-width: 100%; height: auto; display: block; margin: 18px auto; border: 1px solid var(--line); border-radius: 8px; padding: 8px; background: #fff; }
    blockquote { border-left: 4px solid var(--gold); background: #fbf7ea; margin: 18px 0; padding: 10px 18px; color: #4b5563; }
    ul, ol { padding-left: 24px; margin: 0 0 14px; }
    hr { border: none; border-top: 1px solid var(--line); margin: 34px 0; }
    .print-hint {
        max-width: 900px; margin: 18px auto -10px; font-size: 12px; color: var(--muted);
        text-align: right;
    }
    @page { size: A4; margin: 16mm; }
    @media print {
        body { background: #fff; }
        .sheet { box-shadow: none; margin: 0; padding: 0; max-width: none; }
        .print-hint { display: none; }
        h2 { page-break-after: avoid; }
        table, pre, img { page-break-inside: avoid; }
    }
</style>
</head>
<body>
<div class="print-hint">Printed {$date} — use your browser's Print dialog to export this document as PDF.</div>
<div class="sheet">
{$body}
</div>
</body>
</html>
HTML;
};

foreach ($documents as $path => $title) {
    $absolute = __DIR__.'/../'.$path;

    if (! is_file($absolute)) {
        fwrite(STDERR, "Missing: {$path}\n");

        continue;
    }

    $markdown = file_get_contents($absolute);
    $html = (string) $converter->convert($markdown);
    $output = preg_replace('/\.md$/', '.html', $absolute);

    file_put_contents($output, $template($title, $html));

    echo "Built {$output}\n";
}
