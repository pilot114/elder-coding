<?php

declare(strict_types=1);

// Самопроверка: эталоны проходят все тесты, заготовки и сломанный код дают внятный отчёт.
// Запуск: php tests/check.php

require __DIR__ . '/../runner.php';

$tasks = require __DIR__ . '/../tasks.php';
$reference = file_get_contents(__DIR__ . '/reference.php');
$failures = [];

foreach ([1, 2, 3] as $level) {
    if (($n = count(array_filter($tasks, fn ($t) => $t['level'] === $level))) < 10) {
        $failures[] = "уровень $level: задач $n < 10";
    }
}
foreach ($tasks as $task) {
    if (!Runner\passed($task, $report = Runner\run($task, $reference))) {
        $failures[] = "{$task['id']}: эталон " . json_encode($report, JSON_UNESCAPED_UNICODE);
    }
    $report = Runner\run($task, $task['template']);
    if (count($report['tests']) !== count($task['tests']) || Runner\passed($task, $report)) {
        $failures[] = "{$task['id']}: заготовка";
    }
}

$broken = [ // код решения slugify => что должно быть в отчёте
    "<?php\nfunction slugify(\$s) {\n  return \$s +;\n}" => '/ParseError.*строка 3/',
    '<?php function slugify($s) { exit; }' => '/прервано/',
    '<?php function slug($s) {}' => '/slugify\(\) не объявлена/',
    '<?php function slugify($s) { echo "dbg"; return $x; }' => '/ErrorException: Undefined variable \$x.*"output":"dbg"/',
    '<?php function slugify($s) { while (true); }' => '/Превышено время/',
];
foreach ($broken as $code => $pattern) {
    $json = json_encode(Runner\run($tasks[0], $code, timeout: 2), JSON_UNESCAPED_UNICODE);
    if (!preg_match($pattern, $json)) {
        $failures[] = "$pattern: $json";
    }
}

echo $failures ? implode("\n", $failures) . "\n" : 'OK: ' . count($tasks) . " задач\n";
exit($failures ? 1 : 0);
