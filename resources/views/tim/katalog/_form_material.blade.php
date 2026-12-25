<form method="POST" action="{{ $aksi }}" class="row g-5" id="fMaterial">
    @csrf <input type="hidden" name="_method" value="POST"><input type="hidden" name="_id" value="">
    <div class="col-md-8"><label class="form-label required" for="mNama">Nama</label><input id="mNama" name="nama" class="form-control" required maxlength="150"></div>
    <div class="col-md-4"><label class="form-label" for="mKode">Kode</label><input id="mKode" name="kode" class="form-control" maxlength="30"></div>
    <div class="col-md-6"><label class="form-label required" for="mKategori">Kategori</label><select id="mKategori" name="kategori" class="form-select">@foreach (\App\Models\Material::KATEGORI as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
    <div class="col-md-6"><label class="form-label" for="mMerek">Merek</label><input id="mMerek" name="merek" class="form-control" maxlength="80"></div>
    <div class="col-6"><label class="form-label required" for="mSatuan">Satuan</label><input id="mSatuan" name="satuan" class="form-control" required maxlength="30" placeholder="zak"></div>
    <div class="col-6"><label class="form-label required" for="mHarga">Harga (Rp)</label><input id="mHarga" name="harga" class="form-control" data-rupiah required></div>
    <div class="col-12"><label class="form-check form-switch"><input type="hidden" name="aktif" value="0"><input class="form-check-input" type="checkbox" name="aktif" value="1" id="mAktif" checked> <span class="form-check-label">Aktif, bisa dipilih di analisa dan belanja</span></label></div>
    <div class="col-12 d-flex gap-3 justify-content-end"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
</form>
