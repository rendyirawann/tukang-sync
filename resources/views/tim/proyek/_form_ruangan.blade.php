<form method="POST" action="{{ $aksi }}" class="row g-4 align-items-end">
    @csrf @if ($r) @method('PUT') @endif
    <div class="col-md-4"><label class="form-label required">Nama ruangan</label><input name="nama" value="{{ $r?->nama }}" class="form-control" required maxlength="120" placeholder="Kamar Tidur 1"></div>
    @foreach (['panjang' => 'Panjang (m)', 'lebar' => 'Lebar (m)', 'tinggi' => 'Tinggi (m)'] as $k => $label)
        <div class="col-4 col-md-2"><label class="form-label text-nowrap">{{ $label }}</label><input type="number" step="0.01" min="0" inputmode="decimal" name="{{ $k }}" value="{{ $r?->{$k} }}" class="form-control"></div>
    @endforeach
    <div class="col-md-2"><button class="btn btn-primary w-100">Simpan</button></div>
</form>
