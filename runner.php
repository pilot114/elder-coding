<?php

declare(strict_types=1);

// Проверка решений. При подключении даёт run() и passed(); запущенный сам —
// php runner.php <файл с кодом> <id задачи> — гоняет тесты и печатает JSON-отчёт после MARKER.

namespace Runner;

const MARKER = "\0REPORT\0";

/** Проверяет код в отдельном процессе: ['error' => ?string, 'tests' => [...]]. */
function run(array $task, string $code, float $timeout = 5.0): array
{
    $file = tempnam(sys_get_temp_dir(), 'trainer');
    file_put_contents($file, $code);
    $proc = proc_open(
        [PHP_BINARY, '-d', 'display_errors=0', '-d', 'memory_limit=256M', __FILE__, $file, $task['id']],
        [['file', '/dev/null', 'r'], ['pipe', 'w'], ['file', '/dev/null', 'w']],
        $pipes,
    );
    stream_set_blocking($pipes[1], false);
    $out = '';
    $deadline = microtime(true) + $timeout;
    while (!feof($pipes[1]) && ($left = $deadline - microtime(true)) > 0) {
        $read = [$pipes[1]];
        $none = null;
        if (stream_select($read, $none, $none, 0, (int) min($left * 1e6, 200_000))) {
            $out .= fread($pipes[1], 65536);
        }
    }
    $timedOut = !feof($pipes[1]);
    if ($timedOut) {
        proc_terminate($proc, 9);
    }
    fclose($pipes[1]);
    proc_close($proc);
    unlink($file);

    $pos = strpos($out, MARKER);
    return ($pos === false ? null : json_decode(substr($out, $pos + strlen(MARKER)), true)) ?? [
        'error' => $timedOut ? "Превышено время выполнения ($timeout с) — возможно, бесконечный цикл" : 'Процесс PHP аварийно завершился',
        'tests' => [],
    ];
}

function passed(array $task, array $report): bool
{
    return $report['error'] === null
        && count($report['tests']) === count($task['tests'])
        && array_all($report['tests'], fn ($t) => $t['ok']);
}

/** Как ===, но int и float сравниваются по значению. */
function same(mixed $expected, mixed $actual): bool
{
    return match (true) {
        is_int($expected) || is_float($expected) => (is_int($actual) || is_float($actual)) && abs($expected - $actual) < 1e-9,
        is_array($expected) && is_array($actual) => array_keys($expected) === array_keys($actual)
            && array_all($expected, fn ($v, $k) => same($v, $actual[$k])),
        default => $expected === $actual,
    };
}

/** Значение одной строкой в синтаксисе PHP. */
function export(mixed $v): string
{
    return match (true) {
        is_array($v) => '[' . implode(', ', array_map(
            fn ($k) => (array_is_list($v) ? '' : export($k) . ' => ') . export($v[$k]),
            array_keys($v),
        )) . ']',
        is_string($v) => "'" . str_replace(['\\', "'", "\n", "\t"], ['\\\\', "\\'", '\n', '\t'], $v) . "'",
        $v === null => 'null',
        is_scalar($v) => var_export($v, true),
        default => get_debug_type($v),
    };
}

/** «Класс: сообщение (строка N)», N — строка в коде ученика. */
function describe(\Throwable $e, string $file): string
{
    $frame = array_find([['file' => $e->getFile(), 'line' => $e->getLine()], ...$e->getTrace()], fn ($f) => ($f['file'] ?? '') === $file);
    return $e::class . ': ' . str_replace($file, 'solution.php', $e->getMessage()) . ($frame ? " (строка {$frame['line']})" : '');
}

if (get_included_files()[0] !== __FILE__) {
    return; // подключён как библиотека
}

[, $file, $id] = $argv + ['', '', ''];
$task = array_find(require __DIR__ . '/tasks.php', fn ($t) => $t['id'] === $id) ?? throw new \InvalidArgumentException("Нет задачи $id");
$file = realpath($file) ?: throw new \InvalidArgumentException("Нет файла $file");
$report = ['error' => null, 'tests' => []];

register_shutdown_function(function () use (&$report, $task, $file) {
    $fatal = error_get_last();
    if ($fatal && $fatal['type'] & (E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR)) {
        $report['error'] ??= 'Фатальная ошибка: ' . str_replace($file, 'solution.php', $fatal['message'])
            . ($fatal['file'] === $file ? " (строка {$fatal['line']})" : '');
    }
    if (count($report['tests']) < count($task['tests'])) {
        $report['error'] ??= 'Выполнение прервано до окончания тестов (exit/die?)';
    }
    while (ob_get_level()) {
        ob_end_clean();
    }
    echo MARKER, json_encode($report, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
});

set_error_handler(
    fn (int $no, string $msg, string $f, int $line) => throw new \ErrorException($msg, 0, $no, $f, $line),
    E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED,
);

ob_start();
try {
    (static fn () => require $file)(); // переменные кода ученика не смешиваются с нашими
} catch (\Throwable $e) {
    $report['error'] = describe($e, $file);
}
ob_end_clean();
if (!$report['error'] && !function_exists($task['fn'])) {
    $report['error'] = "Функция {$task['fn']}() не объявлена — не меняйте её имя";
}
if ($report['error']) {
    exit;
}

foreach ($task['tests'] as [$args, $expected]) {
    $test = ['call' => "{$task['fn']}(" . implode(', ', array_map(export(...), $args)) . ')', 'ok' => false, 'expected' => export($expected), 'actual' => null, 'exception' => null];
    ob_start();
    try {
        $actual = $task['fn'](...$args);
        $test['actual'] = export($actual);
        $test['ok'] = same($expected, $actual);
    } catch (\Throwable $e) {
        $test['exception'] = describe($e, $file);
    }
    $test['output'] = mb_strimwidth((string) ob_get_clean(), 0, 300, '…');
    $report['tests'][] = $test;
}
