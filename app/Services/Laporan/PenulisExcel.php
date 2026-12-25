<?php

declare(strict_types=1);

namespace App\Services\Laporan;

use Carbon\CarbonInterface;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Menulis LembarLaporan sebagai Excel, satu tabel per lembar kerja.
 *
 * Angka ditulis sebagai angka dan jumlahnya sebagai rumus, supaya bisa
 * dilanjutkan di Excel. Teks dari pengguna SELALU ditulis bertipe teks:
 * nama barang yang diawali "=" tidak boleh berubah menjadi rumus.
 */
final class PenulisExcel
{
    private const NAVY = '1E3A5F';

    private const LATAR_KEPALA = 'E3EAF4';

    private const LATAR_JUMLAH = 'F1F4F9';

    private const GARIS = 'AAB4C1';

    /**
     * @param  list<LembarLaporan>  $lembar
     * @param  array{nama: string, alamat: string, telepon: string, email: string}  $kop
     * @return string isi berkas .xlsx
     */
    public function buat(array $lembar, array $kop, string $pencetak): string
    {
        $buku = new Spreadsheet;
        $buku->getProperties()->setCreator($kop['nama'])->setTitle($lembar[0]->judul);
        $buku->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
        $buku->getDefaultStyle()->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        $buku->removeSheetByIndex(0);

        foreach ($lembar as $l) {
            foreach ($l->tabel as $t) {
                $kertas = $buku->createSheet();
                $kertas->setTitle($t->lembar);
                $this->tulis($kertas, $l, $t, $kop, $pencetak);
            }
        }

        $buku->setActiveSheetIndex(0);

        $berkas = tempnam(sys_get_temp_dir(), 'xls');

        try {
            (new Xlsx($buku))->save($berkas);

            return (string) file_get_contents($berkas);
        } finally {
            // Lembar dan buku saling menunjuk; tanpa ini memorinya menumpuk
            // di worker Octane yang hidup lama.
            $buku->disconnectWorksheets();
            @unlink($berkas);
        }
    }

    /** @param  array{nama: string, alamat: string, telepon: string, email: string}  $kop */
    private function tulis(Worksheet $s, LembarLaporan $l, TabelLaporan $t, array $kop, string $pencetak): void
    {
        $kolom = [];
        foreach (array_keys($t->kolom) as $i => $kunci) {
            $kolom[$kunci] = Coordinate::stringFromColumnIndex($i + 1);
        }
        $akhir = (string) end($kolom);

        $b = $this->kepala($s, $l, $t, $kop);
        $awal = $b;

        foreach ($t->kolom as $kunci => $k) {
            $s->getColumnDimension($kolom[$kunci])->setWidth($this->lebar($kunci, $k));
            $s->setCellValueExplicit($kolom[$kunci].$b, $k->judul, DataType::TYPE_STRING);
        }
        $s->getStyle("A{$b}:{$akhir}{$b}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => self::NAVY]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::LATAR_KEPALA]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $s->getRowDimension($b)->setRowHeight(28);
        $s->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($b, $b);
        $b++;

        $isiAwal = $b;
        $tebal = [];

        foreach ($t->grup as $g) {
            if (isset($g['judul'])) {
                $tebal[] = $b;
                $this->ringkas($s, $t, $kolom, $b, $g['no'] ?? '', $g['judul'], $t->jumlahkan($g['baris'], $g['isi'] ?? []), $b + 1, $b + count($g['baris']));
                $b++;
            }
            foreach ($g['baris'] as $baris) {
                foreach ($t->kolom as $kunci => $k) {
                    $this->sel($s, $kolom[$kunci].$b, $k->tipe, $baris[$kunci] ?? null);
                }
                $b++;
            }
        }

        $tebal[] = $b;
        $this->ringkas($s, $t, $kolom, $b, '', $t->labelJumlah, $t->jumlahkan($t->baris(), $t->isiJumlah), $isiAwal, $b - 1);

        $this->hiasi($s, $t, $kolom, $awal, $isiAwal, $b, $tebal);
        $b += 2;

        foreach (array_filter([$l->terbilang ? 'Terbilang: '.$l->terbilang : null, $t->catatan]) as $teks) {
            $s->mergeCells("A{$b}:{$akhir}{$b}");
            $s->setCellValueExplicit("A{$b}", $teks, DataType::TYPE_STRING);
            $s->getStyle("A{$b}")->applyFromArray(['font' => ['italic' => true], 'alignment' => ['wrapText' => true]]);
            // Sel gabungan tidak meninggikan barisnya sendiri di Excel.
            $s->getRowDimension($b)->setRowHeight(28);
            $b++;
        }

        $s->setCellValueExplicit("A{$b}", 'Dibuat '.now()->translatedFormat('j F Y H.i').' oleh '.$pencetak, DataType::TYPE_STRING);
        $s->getStyle("A{$b}")->getFont()->setSize(8)->getColor()->setRGB('6B7280');

        $s->setShowGridlines(false);
        $s->setSelectedCell('A1');
        $s->getPageMargins()->setTop(0.5)->setBottom(0.6)->setLeft(0.45)->setRight(0.45);
        $s->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation($l->mendatar || count($t->kolom) > 7 ? PageSetup::ORIENTATION_LANDSCAPE : PageSetup::ORIENTATION_PORTRAIT)
            ->setFitToWidth(1)->setFitToHeight(0);
        $s->getHeaderFooter()->setOddFooter('&RHalaman &P dari &N');
    }

    /**
     * Kop, judul, identitas, dan angka ringkas.
     *
     * @param  array{nama: string, alamat: string, telepon: string, email: string}  $kop
     * @return int baris tempat kepala tabel dimulai
     */
    private function kepala(Worksheet $s, LembarLaporan $l, TabelLaporan $t, array $kop): int
    {
        $s->setCellValueExplicit('A1', $kop['nama'], DataType::TYPE_STRING);
        $s->setCellValueExplicit('A2', $kop['alamat'].' · Telp/WA '.$kop['telepon'], DataType::TYPE_STRING);
        $s->setCellValueExplicit('A4', $l->judul.(count($l->tabel) > 1 ? ' · '.mb_strtoupper($t->judul) : ''), DataType::TYPE_STRING);
        $s->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB(self::NAVY);
        $s->getStyle('A2')->getFont()->setSize(9)->getColor()->setRGB('4B5563');
        $s->getStyle('A4')->getFont()->setBold(true)->setSize(12)->getColor()->setRGB(self::NAVY);

        $b = 5;
        foreach ([...$l->identitas, ...$l->ringkasan] as [$label, $isi]) {
            // Label dan isi dalam satu sel: lebar kolom mengikuti tabel di
            // bawahnya, jadi dua sel terpisah akan berjauhan atau terpotong.
            $teks = new RichText;
            $teks->createText($label.': ');
            $teks->createTextRun($isi)->getFont()?->setName('Arial')->setSize(10)->setBold(true);
            $s->getCell("A{$b}")->setValueExplicit($teks, DataType::TYPE_INLINE);
            $b++;
        }

        return $b + 1;
    }

    /**
     * Baris judul grup atau baris jumlah. Penjumlahannya memakai SUBTOTAL agar
     * jumlah total tidak ikut menghitung jumlah per grup.
     *
     * @param  array<string, string>  $kolom
     * @param  array<string, mixed>  $isi
     */
    private function ringkas(Worksheet $s, TabelLaporan $t, array $kolom, int $b, string $no, string $judul, array $isi, int $dari, int $sampai): void
    {
        $huruf = array_values($kolom);
        $rentang = TabelLaporan::rentangJudul($t->kolom);

        $s->setCellValueExplicit("A{$b}", $no, DataType::TYPE_STRING);
        $s->setCellValueExplicit("B{$b}", $judul, DataType::TYPE_STRING);
        if ($rentang > 1) {
            $s->mergeCells("B{$b}:{$huruf[$rentang]}{$b}");
        }

        foreach ($isi as $kunci => $nilai) {
            $k = $t->kolom[$kunci];
            if ($k->dijumlah) {
                $s->setCellValueExplicit($kolom[$kunci].$b, "=SUBTOTAL(9,{$kolom[$kunci]}{$dari}:{$kolom[$kunci]}{$sampai})", DataType::TYPE_FORMULA);
            } else {
                $this->sel($s, $kolom[$kunci].$b, $k->tipe, $nilai);
            }
        }
    }

    private function sel(Worksheet $s, string $sel, TipeKolom $tipe, mixed $nilai): void
    {
        if ($nilai === null || $nilai === '') {
            return;
        }

        match (true) {
            $tipe === TipeKolom::Tanggal && $nilai instanceof CarbonInterface => $s->setCellValueExplicit($sel, Date::dateTimeToExcel($nilai), DataType::TYPE_NUMERIC),
            $tipe === TipeKolom::Persen => $s->setCellValueExplicit($sel, (float) $nilai / 100, DataType::TYPE_NUMERIC),
            in_array($tipe, [TipeKolom::Angka, TipeKolom::Rupiah], true) => $s->setCellValueExplicit($sel, $nilai, DataType::TYPE_NUMERIC),
            is_int($nilai) => $s->setCellValueExplicit($sel, $nilai, DataType::TYPE_NUMERIC),
            default => $s->setCellValueExplicit($sel, (string) $nilai, DataType::TYPE_STRING),
        };

        // Per sel, karena format berdesimal menyisakan koma menggantung ("12,") pada bilangan bulat.
        if ($tipe === TipeKolom::Angka) {
            $s->getStyle($sel)->getNumberFormat()->setFormatCode(floor((float) $nilai) === (float) $nilai ? '#,##0' : '#,##0.00#');
        }
    }

    /**
     * @param  array<string, string>  $kolom
     * @param  list<int>  $tebal  baris grup dan jumlah
     */
    private function hiasi(Worksheet $s, TabelLaporan $t, array $kolom, int $awal, int $isiAwal, int $akhirBaris, array $tebal): void
    {
        $akhir = (string) end($kolom);

        foreach ($t->kolom as $kunci => $k) {
            $gaya = $s->getStyle("{$kolom[$kunci]}{$isiAwal}:{$kolom[$kunci]}{$akhirBaris}");
            match ($k->tipe) {
                TipeKolom::Teks => $gaya->getAlignment()->setWrapText(true),
                TipeKolom::Tengah => $gaya->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER),
                TipeKolom::Rupiah => $gaya->getNumberFormat()->setFormatCode('#,##0;[Red]-#,##0'),
                TipeKolom::Persen => $gaya->getNumberFormat()->setFormatCode('0.00%'),
                TipeKolom::Tanggal => $gaya->applyFromArray(['alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER], 'numberFormat' => ['formatCode' => 'dd-mm-yyyy']]),
                TipeKolom::Angka => null,
            };
        }

        $s->getStyle("A{$awal}:{$akhir}{$akhirBaris}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::GARIS]]],
        ]);

        foreach ($tebal as $b) {
            $s->getStyle("A{$b}:{$akhir}{$b}")->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::LATAR_JUMLAH]],
            ]);
            $s->getStyle("B{$b}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        }
    }

    /** Lebar kolom dalam satuan huruf, diturunkan dari lebar di kertas. */
    private function lebar(string $kunci, Kolom $k): float
    {
        return match (true) {
            $kunci === 'no' => 6,
            $k->menumpang !== null => 28,
            $k->lebar === null => 44,
            default => max(11, $k->lebar / 1.7),
        };
    }
}
