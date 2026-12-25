<form method="POST" action="{{ $aksi }}" class="row g-4 align-items-end">
    @csrf @if ($l) @method('PUT') @endif
    <div class="col-8 col-md-4"><label class="form-label required">Nama lantai</label><input name="nama" value="{{ $l?->nama ?? 'Lantai '.$nomor }}" class="form-control" required maxlength="80"></div>
    <div class="col-4 col-md-2"><label class="form-label required">Nomor</label><input type="number" name="nomor" value="{{ $nomor }}" class="form-control" required></div>
    <div class="col-6 col-md-2"><label class="form-label">Luas (m²)</label><input type="number" step="0.01" min="0" inputmode="decimal" name="luas" value="{{ $l?->luas }}" class="form-control"></div>
    <div class="col-6 col-md-2"><label class="form-label">Tinggi (m)</label><input type="number" step="0.01" min="0" inputmode="decimal" name="tinggi" value="{{ $l?->tinggi }}" class="form-control"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Simpan</button></div>
</form>
