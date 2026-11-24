<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class BatasCheckout
{
    /**
     * Akhir hari WIB pada (tanggal Idulfitri − hari batas), disimpan dalam UTC.
     */
    public static function untuk(string $tanggalIdulfitri, int $hariBatas): CarbonImmutable
    {
        return CarbonImmutable::parse($tanggalIdulfitri.' 00:00:00', 'Asia/Jakarta')
            ->subDays($hariBatas)
            ->endOfDay()
            ->utc();
    }
}
