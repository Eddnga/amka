<?php

namespace App\Support;

/** Thrown when there is not enough of something. Nothing is changed when this happens. */
class StockShort extends \RuntimeException
{
    /** @param array<array{0:string,1:float,2:float,3:string}> $items [name, needed, available, unit] */
    public function __construct(public array $items)
    {
        parent::__construct('Not enough stock: ' . implode('; ', array_map(
            fn ($i) => "{$i[0]} (need " . qty($i[1]) . ", have " . qty($i[2]) . " {$i[3]})", $items)) . '.');
    }
}
