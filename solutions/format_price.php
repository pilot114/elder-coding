<?php

function formatPrice(int $kopecks): string
{
    return number_format($kopecks / 100, 2, ',', ' ') . ' ₽';
}
