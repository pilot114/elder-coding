<?php

function pluralize(int $n, string $one, string $few, string $many): string
{
    $mod = abs($n) % 100;
    
    if ($mod >= 11 && $mod <= 14) return "$n $many";
    
    $mod = abs($n) % 10;
    
    if ($mod === 1) return "$n $one";
    if ($mod >= 2 && $mod <= 4) return "$n $few";
    return "$n $many";
}
