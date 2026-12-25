<?php

namespace Tests\Unit;

use App\Support\Rupiah;
use App\Support\Terbilang;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TeksIndonesiaTest extends TestCase
{
    /** @return array<string, array{int, string}> */
    public static function bilangan(): array
    {
        return [
            'nol' => [0, 'nol'],
            'sebelas' => [11, 'sebelas'],
            'belasan' => [17, 'tujuh belas'],
            'seratus' => [100, 'seratus'],
            'seribu' => [1000, 'seribu'],
            'seratus ribu' => [100_000, 'seratus ribu'],
            'juta' => [450_000_000, 'empat ratus lima puluh juta'],
            'campuran' => [1_234_567_811, 'satu miliar dua ratus tiga puluh empat juta lima ratus enam puluh tujuh ribu delapan ratus sebelas'],
        ];
    }

    #[DataProvider('bilangan')]
    public function test_terbilang(int $angka, string $kata): void
    {
        $this->assertSame($kata, mb_strtolower(Terbilang::angka($angka)));
    }

    public function test_rupiah_singkat_memakai_koma(): void
    {
        $this->assertStringContainsString('450', Rupiah::singkat(450_000_000));
        $this->assertStringContainsString('1,5', Rupiah::singkat(1_500_000));
        $this->assertStringNotContainsString('.', Rupiah::singkat(1_500_000));
    }
}
