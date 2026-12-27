<?php

function maskCard(string $number): string
{
    $mask = preg_replace('#[\s\-]#', '', $number);
    $mask = str_repeat('*', strlen($mask));
    $chunks = array_chunk(str_split($mask), 4);
    $result = implode(' ', array_map(implode(...), $chunks));
    return substr_replace($result, substr($number, -4), -4);
}
