<?php

if (! function_exists('rupiah')) {
    function rupiah(?int $nilai): string
    {
        return $nilai === null ? '-' : 'Rp '.number_format($nilai, 0, ',', '.');
    }
}

if (! function_exists('angka')) {
    function angka(?int $nilai): string
    {
        return $nilai === null ? '-' : number_format($nilai, 0, ',', '.');
    }
}
