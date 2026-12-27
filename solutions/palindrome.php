<?php

function isPalindrome(string $s): bool
{
    $s = mb_strtolower($s);
    $s = preg_replace('#[^\p{L}\p{N}]#u', '', $s);
    $rev = implode('', array_reverse(mb_str_split($s)));
    return $s === $rev;
}
