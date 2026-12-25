<form method="POST" action="{{ $aksi }}" class="row g-4 align-items-end">
    @csrf @if ($b) @method('PUT') @endif
    <div class="col-md-6"><label class="form-label required">Nama bangunan</label><input name="nama" value="{{ $b?->nama }}" class="form-control" required maxlength="120" placeholder="Rumah Utama"></div>
    <div class="col-md-6"><label class="form-label">Jenis</label>
        <select name="jenis" class="form-select">@foreach ($jenisBangunan as $k => $v)<option value="{{ $k }}" @selected(($b?->jenis ?? 'rumah') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="col-6 col-md-4"><label class="form-label">Luas tanah (m²)</label><input type="number" step="0.01" min="0" inputmode="decimal" name="luas_tanah" value="{{ $b?->luas_tanah }}" class="form-control"></div>
    <div class="col-6 col-md-4"><label class="form-label">Luas bangunan (m²)</label><input type="number" step="0.01" min="0" inputmode="decimal" name="luas_bangunan" value="{{ $b?->luas_bangunan }}" class="form-control"></div>
    <div class="col-md-4"><button class="btn btn-primary w-100">Simpan bangunan</button></div>
</form>
