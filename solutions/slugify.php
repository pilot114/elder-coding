<?php

function slugify(string $title): string
{
    $lower = strtolower($title);
    $words = preg_replace('#[^a-zA-Z0-9]+#', '-', $lower);
    return trim($words, '-');
}
