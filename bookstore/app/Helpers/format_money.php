<?php
/** 125000 -> "125.000đ" */
function format_money(int|float $amount): string
{
    return number_format($amount, 0, ',', '.') . 'đ';
}
