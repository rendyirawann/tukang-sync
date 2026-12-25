<?php

declare(strict_types=1);

namespace App\Services\Laporan;

use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DokumenPdf;

/** Menulis LembarLaporan sebagai PDF A4 berkop, siap cetak. */
final class PenulisPdf
{
    /**
     * DomPDF menahan seluruh tabel di memori: 800 baris memakai ±260 MB dan
     * ±11 detik, 1.500 baris menembus memory_limit 512 MB di server. Laporan
     * sepanjang itu lebih berguna sebagai Excel.
     */
    public const MAKS_BARIS = 800;

    /**
     * @param  list<LembarLaporan>  $lembar
     * @param  array{nama: string, alamat: string, telepon: string, email: string}  $kop
     */
    public function buat(array $lembar, array $kop, string $pencetak): DokumenPdf
    {
        $pdf = Pdf::loadView('pdf.laporan-proyek', ['lembar' => $lembar, 'kop' => $kop])
            ->setPaper('a4', $lembar[0]->mendatar ? 'landscape' : 'portrait')
            ->setOption('isFontSubsettingEnabled', true);

        $pdf->render();
        $kanvas = $pdf->getCanvas();
        $huruf = $pdf->getFontMetrics()->getFont('DejaVu Sans');
        $abu = [0.45, 0.5, 0.56];
        $y = $kanvas->get_height() - 26;
        $kanvas->page_text(37, $y, 'Dicetak '.now()->translatedFormat('j F Y H.i').' oleh '.$pencetak, $huruf, 7, $abu);
        $kanvas->page_text($kanvas->get_width() - 110, $y, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $huruf, 7, $abu);

        return $pdf;
    }
}
