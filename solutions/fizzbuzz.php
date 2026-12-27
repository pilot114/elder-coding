<?php

function fizzBuzz(int $n): array
{
    if (!$n) return [];
    $acc = [];
    foreach(range(1, $n) as $i) {
        $next = '';
        if ($i % 3 === 0) $next .= 'Fizz';
        if ($i % 5 === 0) $next .= 'Buzz';
        if (!$next) $next = "$i";

        $acc[] = $next;
    }
    return $acc;
}
