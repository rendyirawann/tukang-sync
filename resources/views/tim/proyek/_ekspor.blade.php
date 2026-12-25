{{-- Dialog ekspor laporan satu proyek. Pilihan awalnya mengikuti tab yang dibuka. --}}
@php
    use App\Enums\JenisLaporan;
    $terpilih = JenisLaporan::untukTab($tab);
@endphp
<div class="modal fade" id="ekspor" tabindex="-1" aria-labelledby="judulEkspor" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><form class="modal-content" id="formEkspor" onsubmit="return false">
        <div class="modal-header"><h2 class="modal-title fs-4 fw-bold" id="judulEkspor">Ekspor laporan</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
            <fieldset>
                <legend class="visually-hidden">Jenis laporan</legend>
                @foreach (JenisLaporan::cases() as $j)
                    <label class="pilih">
                        <input class="form-check-input" type="radio" name="jenis" value="{{ $j->value }}" data-url="{{ route('tim.proyek.ekspor', [$tim->slug, $proyek, $j]) }}" @checked($j === $terpilih)>
                        <span class="flex-grow-1 min-w-0"><span class="fw-bold d-block">{{ $j->label() }}</span><span class="text-muted fs-7">{{ $j->keterangan() }}</span></span>
                        <i class="ki-outline {{ $j->ikon() }} fs-2 text-muted" aria-hidden="true"></i>
                    </label>
                @endforeach
            </fieldset>
            <div class="row g-4" id="eksporPeriode" hidden>
                <div class="col-6"><label class="form-label" for="eDari">Dari tanggal</label><input type="date" id="eDari" class="form-control"></div>
                <div class="col-6"><label class="form-label" for="eSampai">Sampai tanggal</label><input type="date" id="eSampai" class="form-control"></div>
                <div class="col-12 form-text mt-2">Kosongkan untuk semua tanggal.</div>
            </div>
            <div class="text-muted fs-7 mt-4">Laporan harian diunduh dari tab <a href="{{ route('tim.proyek.show', [$tim->slug, $proyek, 'tab' => 'log']) }}">Laporan Harian</a>.</div>
        </div>
        <div class="modal-footer ekspor-kaki">
            <a href="#" class="btn btn-garis" target="_blank" rel="noopener" data-bentuk="pdf"><i class="ki-outline ki-eye" aria-hidden="true"></i>Lihat PDF</a>
            <a href="#" class="btn btn-success" data-bentuk="excel" data-unduh><i class="ki-outline ki-file-sheet" aria-hidden="true"></i>Unduh Excel</a>
            <a href="#" class="btn btn-primary" data-bentuk="pdf" data-unduh><i class="ki-outline ki-file-down" aria-hidden="true"></i>Unduh PDF</a>
        </div>
    </form></div>
</div>
@push('scripts')
<script>
(function () {
    var f = document.getElementById('formEkspor'), periode = document.getElementById('eksporPeriode'),
        dari = document.getElementById('eDari'), sampai = document.getElementById('eSampai');
    function susun() {
        var j = f.querySelector('[name=jenis]:checked'), belanja = j.value === 'belanja';
        periode.hidden = !belanja;
        sampai.min = dari.value;
        f.querySelectorAll('[data-bentuk]').forEach(function (a) {
            var q = new URLSearchParams({ bentuk: a.dataset.bentuk });
            if (a.hasAttribute('data-unduh')) { q.set('unduh', '1'); }
            if (belanja && dari.value) { q.set('dari', dari.value); }
            if (belanja && sampai.value) { q.set('sampai', sampai.value); }
            a.href = j.dataset.url + '?' + q;
        });
    }
    f.addEventListener('input', susun);
    susun();
})();
</script>
@endpush
