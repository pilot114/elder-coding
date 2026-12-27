<?php

// Эталонные решения всех задач (спойлер!). Используются только tests/check.php.

function slugify(string $title): string
{
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-');
}

function formatPrice(int $kopecks): string
{
    $abs = abs($kopecks);
    return ($kopecks < 0 ? '-' : '') . number_format(intdiv($abs, 100), 0, '', ' ') . ',' . sprintf('%02d', $abs % 100) . ' ₽';
}

function isPalindrome(string $s): bool
{
    $c = mb_str_split(mb_strtolower(preg_replace('/[^\p{L}\p{N}]/u', '', $s)));
    return $c === array_reverse($c);
}

function fizzBuzz(int $n): array
{
    $out = [];
    for ($i = 1; $i <= $n; $i++) {
        $out[] = ($i % 3 ? '' : 'Fizz') . ($i % 5 ? '' : 'Buzz') ?: (string) $i;
    }
    return $out;
}

function maskCard(string $number): string
{
    $d = str_replace([' ', '-'], '', $number);
    return implode(' ', str_split(str_repeat('*', max(0, strlen($d) - 4)) . substr($d, -4), 4));
}

function pluralize(int $n, string $one, string $few, string $many): string
{
    $m = abs($n) % 100;
    $l = $m % 10;
    $form = ($m >= 11 && $m <= 14) ? $many : ($l === 1 ? $one : ($l >= 2 && $l <= 4 ? $few : $many));
    return "$n $form";
}

function initials(string $fullName): string
{
    $p = preg_split('/\s+/u', trim($fullName), -1, PREG_SPLIT_NO_EMPTY);
    $res = mb_convert_case(array_shift($p), MB_CASE_TITLE);
    foreach ($p as $w) {
        $res .= ' ' . mb_strtoupper(mb_substr($w, 0, 1)) . '.';
    }
    return $res;
}

function normalizePhone(string $phone): ?string
{
    $d = preg_replace('/\D/', '', $phone);
    if (strlen($d) === 11 && ($d[0] === '7' || $d[0] === '8')) {
        $d = substr($d, 1);
    }
    return strlen($d) === 10 && $d[0] === '9' ? '+7' . $d : null;
}

function truncate(string $text, int $limit): string
{
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    $cut = mb_substr($text, 0, $limit);
    if (mb_substr($text, $limit, 1) !== ' ' && ($p = mb_strrpos($cut, ' ')) !== false) {
        $cut = mb_substr($cut, 0, $p);
    }
    return rtrim($cut) . '...';
}

function humanFileSize(int $bytes): string
{
    if ($bytes < 1024) {
        return "$bytes B";
    }
    $units = ['KB', 'MB', 'GB', 'TB'];
    $v = $bytes / 1024;
    for ($i = 0; $v >= 1024 && $i < 3; $i++) {
        $v /= 1024;
    }
    return number_format($v, 1, '.', '') . ' ' . $units[$i];
}

function camelToSnake(string $name): string
{
    return strtolower(preg_replace(['/([a-z0-9])([A-Z])/', '/([A-Z])([A-Z][a-z])/'], '$1_$2', $name));
}

function wordFrequency(string $text, int $top): array
{
    preg_match_all('/\p{L}+/u', mb_strtolower($text), $m);
    $c = array_count_values($m[0]);
    uksort($c, fn ($a, $b) => $c[$b] <=> $c[$a] ?: strcmp($a, $b));
    return array_slice($c, 0, $top, true);
}

function validateBrackets(string $code): bool
{
    $pairs = [')' => '(', ']' => '[', '}' => '{'];
    $stack = [];
    foreach (str_split($code) as $ch) {
        if (in_array($ch, $pairs, true)) {
            $stack[] = $ch;
        } elseif (isset($pairs[$ch]) && array_pop($stack) !== $pairs[$ch]) {
            return false;
        }
    }
    return !$stack;
}

function ordersSummary(array $orders): array
{
    $r = [];
    foreach ($orders as $o) {
        if ($o['amount'] > 0) {
            $r[$o['customer']] ??= ['count' => 0, 'total' => 0];
            $r[$o['customer']]['count']++;
            $r[$o['customer']]['total'] += $o['amount'];
        }
    }
    uksort($r, fn ($a, $b) => $r[$b]['total'] <=> $r[$a]['total'] ?: strcmp($a, $b));
    return $r;
}

function intToRoman(int $n): string
{
    $map = ['M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400, 'C' => 100, 'XC' => 90, 'L' => 50, 'XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1];
    $s = '';
    foreach ($map as $r => $v) {
        $s .= str_repeat($r, intdiv($n, $v));
        $n %= $v;
    }
    return $s;
}

function isValidCard(string $number): bool
{
    $d = str_replace(' ', '', $number);
    if (!preg_match('/^\d{13,19}$/', $d)) {
        return false;
    }
    $sum = 0;
    foreach (array_reverse(str_split($d)) as $i => $ch) {
        $x = (int) $ch * ($i % 2 + 1);
        $sum += $x > 9 ? $x - 9 : $x;
    }
    return $sum % 10 === 0;
}

function compressRanges(array $pages): string
{
    $n = array_values(array_unique($pages));
    sort($n);
    $out = [];
    for ($i = 0, $c = count($n); $i < $c; $i = $j + 1) {
        for ($j = $i; $j + 1 < $c && $n[$j + 1] === $n[$j] + 1; $j++);
        if ($j - $i >= 2) {
            $out[] = "{$n[$i]}-{$n[$j]}";
        } else {
            array_push($out, ...array_slice($n, $i, $j - $i + 1));
        }
    }
    return implode(',', $out);
}

function paginate(int $current, int $total): array
{
    $pages = array_unique(array_filter([1, $current - 1, $current, $current + 1, $total], fn ($p) => $p >= 1 && $p <= $total));
    sort($pages);
    $out = [];
    $prev = 0;
    foreach ($pages as $p) {
        if ($p - $prev === 2) {
            $out[] = $p - 1;
        } elseif ($p - $prev > 2) {
            $out[] = '...';
        }
        $out[] = $prev = $p;
    }
    return $out;
}

function mergeIntervals(array $intervals): array
{
    usort($intervals, fn ($a, $b) => $a[0] <=> $b[0]);
    $out = [];
    foreach ($intervals as [$s, $e]) {
        if ($out && $s <= $out[count($out) - 1][1]) {
            $out[count($out) - 1][1] = max($e, $out[count($out) - 1][1]);
        } else {
            $out[] = [$s, $e];
        }
    }
    return $out;
}

function renderTemplate(string $template, array $vars): string
{
    return preg_replace_callback('/\{\{\s*([\w.]+)\s*\}\}/', function ($m) use ($vars) {
        $v = $vars;
        foreach (explode('.', $m[1]) as $k) {
            if (!is_array($v) || !array_key_exists($k, $v)) {
                return '';
            }
            $v = $v[$k];
        }
        return (string) $v;
    }, $template);
}

function timeAgo(int $timestamp, int $now): string
{
    $d = $now - $timestamp;
    if ($d < 60) {
        return 'только что';
    }
    [$n, $f] = match (true) {
        $d < 3600 => [intdiv($d, 60), ['минуту', 'минуты', 'минут']],
        $d < 86400 => [intdiv($d, 3600), ['час', 'часа', 'часов']],
        default => [intdiv($d, 86400), ['день', 'дня', 'дней']],
    };
    return pluralize($n, ...$f) . ' назад';
}

function validatePassword(string $password): array
{
    $checks = ['no_digit' => '/\d/', 'no_lower' => '/[a-z]/', 'no_upper' => '/[A-Z]/', 'no_special' => '/[^a-zA-Z0-9]/'];
    $e = mb_strlen($password) < 8 ? ['too_short'] : [];
    foreach ($checks as $code => $re) {
        if (!preg_match($re, $password)) {
            $e[] = $code;
        }
    }
    return $e;
}

function evaluate(string $expr): float
{
    preg_match_all('/\d+(?:\.\d+)?|[-+*\/()]/', $expr, $m);
    $t = $m[0];
    $i = 0;
    return ev_sum($t, $i);
}

function ev_sum(array $t, int &$i): float
{
    $v = ev_product($t, $i);
    while (in_array($t[$i] ?? null, ['+', '-'], true)) {
        $v = $t[$i++] === '+' ? $v + ev_product($t, $i) : $v - ev_product($t, $i);
    }
    return $v;
}

function ev_product(array $t, int &$i): float
{
    $v = ev_factor($t, $i);
    while (in_array($t[$i] ?? null, ['*', '/'], true)) {
        $v = $t[$i++] === '*' ? $v * ev_factor($t, $i) : $v / ev_factor($t, $i);
    }
    return $v;
}

function ev_factor(array $t, int &$i): float
{
    $tok = $t[$i++];
    if ($tok === '-') {
        return -ev_factor($t, $i);
    }
    if ($tok === '(') {
        $v = ev_sum($t, $i);
        $i++;
        return $v;
    }
    return (float) $tok;
}

function lruCache(int $capacity, array $ops): array
{
    $c = [];
    $out = [];
    foreach ($ops as $op) {
        $k = $op[1];
        if ($op[0] === 'get') {
            if (!array_key_exists($k, $c)) {
                $out[] = null;
                continue;
            }
            $op[2] = $c[$k];
            $out[] = $op[2];
        }
        unset($c[$k]);
        $c[$k] = $op[2];
        if (count($c) > $capacity) {
            unset($c[array_key_first($c)]);
        }
    }
    return $out;
}

function installOrder(array $deps): ?array
{
    $need = [];
    foreach ($deps as $p => $ds) {
        $need[$p] = array_unique($ds);
        foreach ($ds as $d) {
            $need[$d] ??= [];
        }
    }
    $order = [];
    while ($need) {
        $ready = array_keys(array_filter($need, fn ($d) => !$d));
        if (!$ready) {
            return null;
        }
        sort($ready, SORT_STRING);
        $order[] = $pick = $ready[0];
        unset($need[$pick]);
        foreach ($need as &$d) {
            $d = array_diff($d, [$pick]);
        }
        unset($d);
    }
    return $order;
}

function markdownToHtml(string $md): string
{
    $blocks = $para = $list = [];
    $inline = fn ($s) => preg_replace(['/`(.+?)`/', '/\*\*(.+?)\*\*/', '/\*(.+?)\*/'], ['<code>$1</code>', '<strong>$1</strong>', '<em>$1</em>'], $s);
    $flush = function () use (&$blocks, &$para, &$list, $inline) {
        if ($para) {
            $blocks[] = '<p>' . $inline(implode(' ', $para)) . '</p>';
        }
        if ($list) {
            $blocks[] = '<ul>' . implode('', array_map(fn ($i) => '<li>' . $inline($i) . '</li>', $list)) . '</ul>';
        }
        $para = $list = [];
    };
    foreach (explode("\n", htmlspecialchars($md, ENT_NOQUOTES)) as $line) {
        $line = trim($line);
        if ($line === '') {
            $flush();
        } elseif (preg_match('/^(#{1,3}) (.*)$/', $line, $m)) {
            $flush();
            $n = strlen($m[1]);
            $blocks[] = "<h$n>" . $inline($m[2]) . "</h$n>";
        } elseif (str_starts_with($line, '- ')) {
            if ($para) {
                $flush();
            }
            $list[] = substr($line, 2);
        } else {
            if ($list) {
                $flush();
            }
            $para[] = $line;
        }
    }
    $flush();
    return implode("\n", $blocks);
}

function cronMatches(string $expr, int $timestamp): bool
{
    $now = array_map('intval', explode(' ', gmdate('i G j n w', $timestamp)));
    $bounds = [[0, 59], [0, 23], [1, 31], [1, 12], [0, 6]];
    foreach (preg_split('/\s+/', trim($expr)) as $i => $field) {
        if (!cron_field($field, $now[$i], ...$bounds[$i])) {
            return false;
        }
    }
    return true;
}

function cron_field(string $field, int $v, int $min, int $max): bool
{
    foreach (explode(',', $field) as $part) {
        [$range, $step] = explode('/', $part) + [1 => 1];
        [$a, $b] = $range === '*' ? [$min, $max] : array_map('intval', explode('-', $range . '-' . $range));
        if ($v >= $a && $v <= $b && ($v - $a) % (int) $step === 0) {
            return true;
        }
    }
    return false;
}

function shortestPath(array $graph, string $from, string $to): ?array
{
    $dist = [$from => 0];
    $prev = [];
    $done = [];
    while (true) {
        $u = null;
        foreach ($dist as $n => $d) {
            if (!isset($done[$n]) && ($u === null || $d < $dist[$u])) {
                $u = $n;
            }
        }
        if ($u === null) {
            return null;
        }
        if ((string) $u === $to) {
            break;
        }
        $done[$u] = true;
        foreach ($graph[$u] ?? [] as $v => $w) {
            if (!isset($dist[$v]) || $dist[$u] + $w < $dist[$v]) {
                $dist[$v] = $dist[$u] + $w;
                $prev[$v] = $u;
            }
        }
    }
    $path = [$to];
    for ($n = $to; $n !== $from; $n = (string) $prev[$n]) {
        array_unshift($path, (string) $prev[$n]);
    }
    return ['distance' => $dist[$to], 'path' => $path];
}

function rateLimit(array $timestamps, int $limit, int $window): array
{
    $allowed = [];
    $out = [];
    foreach ($timestamps as $t) {
        $allowed = array_filter($allowed, fn ($a) => $a > $t - $window);
        if ($out[] = count($allowed) < $limit) {
            $allowed[] = $t;
        }
    }
    return $out;
}

function parseArgs(string $command): array
{
    $args = [];
    $cur = '';
    $has = false;
    $q = null;
    for ($i = 0, $len = strlen($command); $i < $len; $i++) {
        $c = $command[$i];
        if ($q === "'") {
            $c === "'" ? $q = null : $cur .= $c;
        } elseif ($q === '"') {
            if ($c === '"') {
                $q = null;
            } elseif ($c === '\\' && in_array($command[$i + 1] ?? '', ['"', '\\'], true)) {
                $cur .= $command[++$i];
            } else {
                $cur .= $c;
            }
        } elseif ($c === "'" || $c === '"') {
            $q = $c;
            $has = true;
        } elseif ($c === '\\' && $i + 1 < $len) {
            $cur .= $command[++$i];
            $has = true;
        } elseif (ctype_space($c)) {
            if ($has) {
                $args[] = $cur;
            }
            $cur = '';
            $has = false;
        } else {
            $cur .= $c;
            $has = true;
        }
    }
    if ($has) {
        $args[] = $cur;
    }
    return $args;
}

function justify(string $text, int $width): array
{
    $lines = [];
    $cur = [];
    $len = 0;
    foreach (preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) as $w) {
        if ($cur && $len + count($cur) + mb_strlen($w) > $width) {
            $lines[] = $cur;
            $cur = [];
            $len = 0;
        }
        $cur[] = $w;
        $len += mb_strlen($w);
    }
    if ($cur) {
        $lines[] = $cur;
    }
    $out = [];
    foreach ($lines as $i => $ws) {
        $gaps = count($ws) - 1;
        if ($i === count($lines) - 1 || $gaps === 0) {
            $s = implode(' ', $ws);
            $out[] = $s . str_repeat(' ', $width - mb_strlen($s));
            continue;
        }
        $spaces = $width - array_sum(array_map('mb_strlen', $ws));
        $s = '';
        foreach ($ws as $j => $w) {
            $s .= $w . ($j < $gaps ? str_repeat(' ', intdiv($spaces, $gaps) + ($j < $spaces % $gaps ? 1 : 0)) : '');
        }
        $out[] = $s;
    }
    return $out;
}

function evaluateCells(array $cells): array
{
    $memo = [];
    $visiting = [];
    $eval = function (string $ref) use (&$eval, &$memo, &$visiting, $cells) {
        if (array_key_exists($ref, $memo)) {
            return $memo[$ref];
        }
        if (!isset($cells[$ref])) {
            return 0;
        }
        if (isset($visiting[$ref])) {
            return '#CYCLE';
        }
        $visiting[$ref] = true;
        $src = trim($cells[$ref]);
        if ($src[0] !== '=') {
            $val = (int) $src;
        } else {
            $val = 0;
            preg_match_all('/([+-]?)\s*([A-Z]+\d+|\d+)/', substr($src, 1), $m, PREG_SET_ORDER);
            foreach ($m as [, $sign, $tok]) {
                $x = ctype_digit($tok) ? (int) $tok : $eval($tok);
                if ($x === '#CYCLE') {
                    $val = $x;
                    break;
                }
                $val += $sign === '-' ? -$x : $x;
            }
        }
        unset($visiting[$ref]);
        return $memo[$ref] = $val;
    };
    $out = [];
    foreach ($cells as $k => $_) {
        $out[$k] = $eval((string) $k);
    }
    return $out;
}

function splitAmount(int $total, array $weights): array
{
    $sum = array_sum($weights);
    $res = $rem = [];
    foreach ($weights as $i => $w) {
        $res[$i] = intdiv($total * $w, $sum);
        $rem[$i] = $total * $w % $sum;
    }
    $idx = array_keys($rem);
    usort($idx, fn ($a, $b) => $rem[$b] <=> $rem[$a] ?: $a <=> $b);
    for ($k = $total - array_sum($res), $j = 0; $k > 0; $k--, $j++) {
        $res[$idx[$j]]++;
    }
    return $res;
}
