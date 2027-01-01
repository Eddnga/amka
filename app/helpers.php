<?php

/** KSh 1,500 (cents only when there are some) */
function money(float|int|string|null $n): string
{
    $n = round((float) $n, 2);

    return ($n < 0 ? '-' : '') . 'KSh ' . number_format(abs($n), fmod($n, 1) ? 2 : 0);
}

/** 2.5, 12, 0.25: a quantity without extra zeros */
function qty(float|int|string|null $n): string
{
    $s = number_format((float) $n, 3);

    return rtrim(rtrim($s, '0'), '.');
}
