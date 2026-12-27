<?php

declare(strict_types=1);

// Консольный тренажёр по PHP. Запуск в терминале: php trainer.php (нужен PHP 8.5+ и mbstring).

require __DIR__ . '/runner.php';

const LEVELS = [1 => ['Лёгкий', 32], 2 => ['Средний', 33], 3 => ['Сложный', 31]]; // название, цвет ANSI

enum Key
{
    case Up; case Down; case Left; case Right; case Home; case End; case PageUp; case PageDown;
    case Enter; case Tab; case Backspace; case Delete; case Escape; case Run; case Save; case Quit;
}

const KEYS = [
    "\e[A" => Key::Up, "\eOA" => Key::Up, "\e[B" => Key::Down, "\eOB" => Key::Down,
    "\e[D" => Key::Left, "\eOD" => Key::Left, "\e[C" => Key::Right, "\eOC" => Key::Right,
    "\e[H" => Key::Home, "\eOH" => Key::Home, "\e[1~" => Key::Home,
    "\e[F" => Key::End, "\eOF" => Key::End, "\e[4~" => Key::End,
    "\e[5~" => Key::PageUp, "\e[6~" => Key::PageDown, "\r" => Key::Enter, "\n" => Key::Enter, "\t" => Key::Tab,
    "\x7f" => Key::Backspace, "\x08" => Key::Backspace, "\e[3~" => Key::Delete, "\e" => Key::Escape,
    "\e[15~" => Key::Run, "\x12" => Key::Run, "\x13" => Key::Save, "\x03" => Key::Quit, "\x11" => Key::Quit, // F5, Ctrl+R/S/C/Q
];

final class Editor
{
    public private(set) array $lines = [''];
    public private(set) int $row = 0, $col = 0, $scrollY = 0, $scrollX = 0;
    public string $text { get => implode("\n", $this->lines); }

    public function __construct(string $text, int $row = 0, int $col = 0)
    {
        $this->insert($text);
        [$this->row, $this->col] = [$row, $col];
    }

    public function handle(Key|string $key, int $page): void
    {
        $before = mb_substr($this->lines[$this->row], 0, $this->col);
        $last = count($this->lines) - 1;
        match ($key) {
            Key::Up => $this->row = max(0, $this->row - 1),
            Key::Down => $this->row = min($last, $this->row + 1),
            Key::PageUp => $this->row = max(0, $this->row - $page),
            Key::PageDown => $this->row = min($last, $this->row + $page),
            Key::Home => $this->col = 0,
            Key::End => $this->col = PHP_INT_MAX,
            Key::Left => $this->left(),
            Key::Right => $this->right(),
            Key::Delete => $this->delete(),
            Key::Backspace => $this->backspace($before),
            Key::Tab => $this->insert(str_repeat(' ', 4 - $this->col % 4)),
            // отступ как у текущей строки, после открывающей скобки — на уровень глубже
            Key::Enter => $this->insert("\n" . str_repeat(' ', strspn($before, ' ') + (preg_match('/[{\[(]\s*$/', $before) ? 4 : 0))),
            '}' => $this->closeBrace($before),
            default => is_string($key) ? $this->insert($key) : null,
        };
        $this->col = min($this->col, mb_strlen($this->lines[$this->row]));
    }

    public function scroll(int $height, int $width): void
    {
        $this->scrollY = max(min($this->scrollY, $this->row), $this->row - $height + 1);
        $this->scrollX = max(min($this->scrollX, $this->col), $this->col - $width + 1);
    }

    private function insert(string $text): void
    {
        $line = $this->lines[$this->row];
        $tail = mb_substr($line, $this->col);
        $parts = explode("\n", mb_substr($line, 0, $this->col) . str_replace(["\r\n", "\r", "\t"], ["\n", "\n", '    '], $text));
        $this->col = mb_strlen(array_last($parts));
        $parts[array_key_last($parts)] .= $tail;
        array_splice($this->lines, $this->row, 1, $parts);
        $this->row += count($parts) - 1;
    }

    private function left(): void
    {
        if ($this->col > 0) {
            $this->col--;
        } elseif ($this->row > 0) {
            $this->col = mb_strlen($this->lines[--$this->row]);
        }
    }

    private function right(): void
    {
        if ($this->col < mb_strlen($this->lines[$this->row])) {
            $this->col++;
        } elseif ($this->row < count($this->lines) - 1) {
            [$this->row, $this->col] = [$this->row + 1, 0];
        }
    }

    private function delete(): void
    {
        $line = $this->lines[$this->row];
        if ($this->col < mb_strlen($line)) {
            $this->lines[$this->row] = mb_substr($line, 0, $this->col) . mb_substr($line, $this->col + 1);
        } elseif ($this->row < count($this->lines) - 1) {
            array_splice($this->lines, $this->row, 2, [$line . $this->lines[$this->row + 1]]);
        }
    }

    private function backspace(string $before): void
    {
        $count = $this->col > 0 && trim($before) === '' ? ($this->col - 1) % 4 + 1 : 1; // в отступе — до позиции табуляции
        for ($i = 0; $i < $count && ($this->row > 0 || $this->col > 0); $i++) {
            $this->left();
            $this->delete();
        }
    }

    private function closeBrace(string $before): void
    {
        if ($this->col > 0 && trim($before) === '') {
            $this->backspace($before); // '}' в отступе — на уровень левее
        }
        $this->insert('}');
    }
}

function pad(string $s, int $width): string
{
    return mb_str_pad(mb_substr($s, 0, max(0, $width)), max(0, $width));
}

function color(string $s, ?int $color): string
{
    return $color ? "\e[{$color}m$s\e[39m" : $s;
}

/** Перенос по словам; слишком длинное слово режется посимвольно. */
function wrap(string $text, int $width): array
{
    $lines = [];
    foreach (explode("\n", $text) as $line) {
        while (mb_strlen($line) > $width) {
            $cut = mb_strrpos(mb_substr($line, 0, $width + 1), ' ') ?: $width;
            $lines[] = mb_substr($line, 0, $cut);
            $line = mb_substr($line, $cut) |> ltrim(...);
        }
        $lines[] = $line;
    }
    return $lines;
}

/** [ширина, высота]; при изменении размера экран очищается. */
function size(): array
{
    static $last;
    preg_match('/(\d+) (\d+)/', (string) shell_exec('stty size 2>/dev/null'), $m);
    $size = [max(60, (int) ($m[2] ?? 80)), max(16, (int) ($m[1] ?? 24))];
    if ($size !== $last) {
        echo "\e[2J";
        $last = $size;
    }
    return $size;
}

/** Выводит строки экрана (ключ — номер строки с 0) и ставит курсор [строка, столбец]; без него курсор скрыт. */
function paint(array $rows, ?array $cursor = null): void
{
    $out = "\e[?25l";
    foreach ($rows as $i => $row) {
        $out .= "\e[" . ($i + 1) . ";1H$row\e[0m\e[K";
    }
    echo $out, $cursor ? "\e[$cursor[0];$cursor[1]H\e[?25h" : '';
}

function read(int $length): string
{
    $s = '';
    while (strlen($s) < $length && ($chunk = fread(STDIN, $length - strlen($s))) !== false && $chunk !== '') {
        $s .= $chunk;
    }
    return $s;
}

/** Key для управляющих клавиш, строка — для набранного или вставленного текста ('' — неизвестная клавиша). */
function readKey(): Key|string
{
    $seq = read(1);
    if ($seq === '') {
        exit; // терминал закрыт
    }
    $input = [STDIN];
    $none = null;
    if ($seq === "\e" && stream_select($input, $none, $none, 0, 50_000)) {
        $seq .= read(1);
        if ($seq === "\e[") {
            do {
                $seq .= $byte = read(1);
            } while ($byte !== '' && (ord($byte) < 0x40 || ord($byte) > 0x7E)); // до финального байта CSI
        } elseif ($seq === "\eO") {
            $seq .= read(1);
        }
    } elseif (ord($seq) >= 0xC0) {
        $seq .= read(ord($seq) >= 0xF0 ? 3 : (ord($seq) >= 0xE0 ? 2 : 1)); // остаток символа UTF-8
    }
    if ($seq === "\e[200~") { // вставка из буфера: побайтно до маркера конца, чтобы не захватить следующий ввод
        for ($text = ''; !str_ends_with($text, "\e[201~") && ($byte = read(1)) !== ''; $text .= $byte);
        return substr($text, 0, -6);
    }
    return KEYS[$seq] ?? (ord($seq) < 32 ? '' : $seq);
}

function solutionFile(array $task): string
{
    return __DIR__ . "/solutions/{$task['id']}.php";
}

/** Каталог; возвращает индекс выбранной задачи или null для выхода. */
function catalog(array $tasks, int $sel): ?int
{
    $top = 0;
    while (true) {
        [$w, $h] = size();
        $top = max(min($top, $sel), $sel - $h + 4);
        $stats = array_map(function (int $level) use ($tasks) {
            $all = array_filter($tasks, fn ($t) => $t['level'] === $level);
            return LEVELS[$level][0] . ' ' . count(array_filter($all, fn ($t) => is_file(solutionFile($t)))) . '/' . count($all);
        }, array_keys(LEVELS));

        $rows = ["\e[7m" . pad(' PHP-тренажёр │ решено: ' . implode(', ', $stats), $w), color('    #  Статус     Сложность  Задача', 90)];
        foreach (array_slice($tasks, $top, $h - 3, true) as $i => $t) {
            [$level, $levelColor] = LEVELS[$t['level']];
            $line = sprintf(' %3d. ', $i + 1)
                . (is_file(solutionFile($t)) ? color('✓ решена   ', 32) : color('  не решена', 90))
                . color(pad($level, 11), $levelColor) . pad($t['title'], $w - 28);
            $rows[] = $i === $sel ? "\e[7m$line\e[27m" : $line;
        }
        $rows = array_pad($rows, $h - 1, '');
        $rows[] = color(' ↑/↓ — выбор   Enter — открыть задачу   q — выход', 90);
        paint($rows);

        $key = readKey();
        if ($key === Key::Enter) {
            return $sel;
        }
        if (in_array($key, [Key::Quit, 'q', 'й'], true)) {
            return null;
        }
        $sel = max(0, min(count($tasks) - 1, match ($key) {
            Key::Up => $sel - 1,
            Key::Down => $sel + 1,
            Key::PageUp => $sel - $h + 3,
            Key::PageDown => $sel + $h - 3,
            Key::Home => 0,
            Key::End => PHP_INT_MAX,
            default => $sel,
        }));
    }
}

/** Экран задачи до выхода в каталог. $state — редактор и результаты с прошлого открытия. */
function taskScreen(array $task, ?array $state): array
{
    $file = solutionFile($task);
    ['editor' => $editor, 'results' => $results, 'passed' => $passed] = $state ?? [
        'editor' => is_file($file) ? new Editor(file_get_contents($file)) : new Editor($task['template'], 4, 4), // курсор — в тело функции
        'results' => [['F5 или Ctrl+R — запустить тесты.', 90]],
        'passed' => null, // код, прошедший все тесты при последнем запуске
    ];
    $message = '';
    while (true) {
        [$w, $h] = size();
        $sidebarWidth = max(30, intdiv($w * 2, 5));
        $codeWidth = $w - $sidebarWidth - 6;
        $editor->scroll($h - 2, $codeWidth);

        $rows = ["\e[7m" . pad(' ' . LEVELS[$task['level']][0] . " │ {$task['title']}" . (is_file($file) ? '   ✓ решена' : ''), $w)];
        foreach (sidebar($task['text'], $results, $sidebarWidth, $h - 2) as $i => $left) {
            $n = $editor->scrollY + $i;
            $code = isset($editor->lines[$n]) ? color(sprintf('%4d ', $n + 1), 90) . mb_substr($editor->lines[$n], $editor->scrollX, $codeWidth) : '';
            $rows[] = $left . color('│', 90) . $code;
        }
        $rows[] = $message !== ''
            ? color(pad(" $message", $w - 1), 33)
            : color(pad(' F5/Ctrl+R — запустить   Ctrl+S — сохранить эталон   Esc — к списку задач', $w - 1), 90);
        paint($rows, [2 + $editor->row - $editor->scrollY, $sidebarWidth + 7 + $editor->col - $editor->scrollX]);

        $key = readKey();
        $message = '';
        if ($key === Key::Escape || $key === Key::Quit) {
            return ['editor' => $editor, 'results' => $results, 'passed' => $passed];
        }
        if ($key === Key::Run) {
            paint([$h - 1 => color(' Выполняется…', 33)]);
            $report = Runner\run($task, $editor->text);
            $results = results($task, $report);
            $passed = Runner\passed($task, $report) ? $editor->text : null;
        } elseif ($key === Key::Save) {
            $message = match (true) {
                $passed !== $editor->text => 'Сохранить можно только код, прошедший все тесты: сначала запустите его (F5).',
                (is_dir(dirname($file)) || mkdir(dirname($file))) && file_put_contents($file, $passed) !== false => 'Решение сохранено как эталонное.',
                default => "Не удалось записать $file",
            };
        } else {
            $editor->handle($key, $h - 2);
        }
    }
}

/** Условие сверху, результат снизу: ровно $height строк шириной $width. Длинный результат теснит условие до половины высоты. */
function sidebar(string $text, array $results, int $width, int $height): array
{
    $clip = fn (array $lines, int $max) => count($lines) > $max ? [...array_slice($lines, 0, $max - 1), ['…', null]] : $lines;
    $task = array_map(fn ($line) => [$line, null], wrap($text, $width - 2));
    $result = array_merge(...array_map(fn ($r) => array_map(fn ($line) => [$line, $r[1]], wrap($r[0], $width - 2)), $results));

    $lines = [...$clip($task, max(1, $height - 1 - min(count($result), intdiv($height, 2)))), ['── Результат ' . str_repeat('─', $width), 90]];
    $lines = array_pad([...$lines, ...$clip($result, $height - count($lines))], $height, ['', null]);
    return array_map(fn ($l) => ' ' . color(pad($l[0], $width - 1), $l[1]), $lines);
}

/** Отчёт проверки → строки панели результата [текст, цвет]. */
function results(array $task, array $report): array
{
    $lines = $report['error'] ? [['Ошибка: ' . $report['error'], 31]] : [];
    foreach ($report['tests'] as $t) {
        if ($t['ok']) {
            $lines[] = ['✓ ' . $t['call'], 32];
        } else {
            $lines[] = ['✗ ' . $t['call'], 31];
            $lines[] = ['  ожидалось: ' . $t['expected'], null];
            $lines[] = $t['exception'] !== null ? ['  исключение: ' . $t['exception'], 31] : ['  получено:   ' . $t['actual'], null];
        }
        if ($t['output'] !== '') {
            $lines[] = ['  вывод: ' . $t['output'], 90];
        }
    }
    $total = count($task['tests']);
    $lines[] = Runner\passed($task, $report)
        ? ["Все тесты пройдены ($total/$total). Ctrl+S — сохранить как эталонное решение.", 32]
        : ['Пройдено ' . count(array_filter(array_column($report['tests'], 'ok'))) . " из $total.", 33];
    return $lines;
}

if (!stream_isatty(STDIN) || !stream_isatty(STDOUT)) {
    fwrite(STDERR, "Запустите в терминале: php trainer.php\n");
    exit(1);
}
$stty = trim(shell_exec('stty -g'));
system('stty raw -echo -ixon');
stream_set_read_buffer(STDIN, 0);
echo "\e[?1049h\e[?2004h"; // альтернативный экран, bracketed paste
register_shutdown_function(function () use ($stty) {
    echo "\e[?2004l\e[0m\e[?25h\e[?1049l";
    system('stty ' . escapeshellarg($stty));
});

$tasks = require __DIR__ . '/tasks.php';
$states = [];
$sel = 0;
while (($sel = catalog($tasks, $sel)) !== null) {
    $states[$tasks[$sel]['id']] = taskScreen($tasks[$sel], $states[$tasks[$sel]['id']] ?? null);
}
