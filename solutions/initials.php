<?php

function initials(string $fullName): string
{
    $parts = array_filter(explode(' ', $fullName));

    $a = array_shift($parts);
    $a = mb_ucfirst(mb_strtolower($a));
    
    if ($parts === []) {
        return $a;
    }

    $b = array_map(
        fn($x) => mb_ucfirst(mb_substr($x, 0, 1)) . '.', 
        $parts
    );
    $b = implode(' ', $b);

    return "$a $b";
}
