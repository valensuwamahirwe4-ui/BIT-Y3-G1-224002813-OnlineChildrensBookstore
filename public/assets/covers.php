<?php
declare(strict_types=1);

function svgText(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function titleLines(string $title, int $maxChars = 22, int $maxLines = 4): array
{
    $words = preg_split('/\s+/', trim($title)) ?: [];
    $lines = [];
    $line = '';
    foreach ($words as $word) {
        $candidate = $line === '' ? $word : $line . ' ' . $word;
        if (mb_strlen($candidate) > $maxChars && $line !== '') {
            $lines[] = $line;
            $line = $word;
            if (count($lines) === $maxLines) {
                break;
            }
        } else {
            $line = $candidate;
        }
    }
    if ($line !== '' && count($lines) < $maxLines) {
        $lines[] = $line;
    }
    return $lines;
}

$title = trim((string)($_GET['title'] ?? 'Library Book'));
$author = trim((string)($_GET['author'] ?? 'Readers Library'));
$age = trim((string)($_GET['age'] ?? '10-14'));

$palette = match ($age) {
    '15-19' => ['#2878b5', '#d8efff', '#173f68'],
    '20-24' => ['#32845b', '#dcf3e5', '#184c32'],
    '25+' => ['#8056a8', '#eadff5', '#50336f'],
    default => ['#e76f51', '#ffe1cf', '#713f3f'],
};

$lines = titleLines($title);
$titleY = 300 - ((count($lines) - 1) * 23);
$titleSvg = '';
foreach ($lines as $index => $line) {
    $titleSvg .= '<text x="200" y="' . ($titleY + ($index * 46)) . '" text-anchor="middle" fill="' . $palette[2] . '" font-family="Arial, sans-serif" font-size="36" font-weight="700">' . svgText($line) . '</text>';
}

header('Content-Type: image/svg+xml; charset=UTF-8');
header('Cache-Control: public, max-age=86400');

echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 560" role="img" aria-label="' . svgText($title) . '">';
echo '<defs><linearGradient id="cover" x1="0" y1="0" x2="1" y2="1"><stop stop-color="' . $palette[1] . '"/><stop offset="1" stop-color="#ffffff"/></linearGradient></defs>';
echo '<rect width="400" height="560" rx="22" fill="url(#cover)"/>';
echo '<rect x="22" y="22" width="356" height="516" rx="14" fill="none" stroke="' . $palette[0] . '" stroke-width="7"/>';
echo '<rect x="48" y="72" width="304" height="18" rx="9" fill="' . $palette[0] . '" opacity=".18"/>';
echo '<circle cx="200" cy="145" r="58" fill="' . $palette[0] . '" opacity=".12"/>';
echo '<path d="M155 176c9-38 81-38 90 0v58H155z" fill="' . $palette[0] . '"/>';
echo '<circle cx="200" cy="145" r="31" fill="' . $palette[1] . '"/>';
echo '<path d="M200 114v62M169 145h62" stroke="' . $palette[0] . '" stroke-width="8" stroke-linecap="round"/>';
echo $titleSvg;
echo '<text x="200" y="475" text-anchor="middle" fill="' . $palette[2] . '" font-family="Arial, sans-serif" font-size="22">by ' . svgText($author) . '</text>';
echo '<rect x="68" y="510" width="264" height="8" rx="4" fill="' . $palette[0] . '" opacity=".8"/>';
echo '<text x="200" y="544" text-anchor="middle" fill="' . $palette[2] . '" font-family="Arial, sans-serif" font-size="18" font-weight="700">READERS LIBRARY · AGES ' . svgText($age) . '</text>';
echo '</svg>';
