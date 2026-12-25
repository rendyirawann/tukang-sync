{{-- $u: User|null, $idModal: dipakai membuka lagi modal yang sama bila isian ditolak --}}
@php
    $lama = old('_modal') === $idModal;
    $isi = fn (string $k, $asal) => $lama ? old($k) : $asal;
@endphp
<form method="POST" action="{{ $aksi }}" class="row g-5">
    @csrf @if ($u) @method('PUT') @endif
    <input type="hidden" name="_modal" value="{{ $idModal }}">
    <div class="col-md-6"><label class="form-label required" for="nama{{ $idModal }}">Nama</label><input id="nama{{ $idModal }}" name="name" value="{{ $isi('name', $u?->name) }}" class="form-control" required maxlength="120"></div>
    <div class="col-md-6"><label class="form-label required" for="email{{ $idModal }}">Email</label><input id="email{{ $idModal }}" type="email" name="email" value="{{ $isi('email', $u?->email) }}" class="form-control" required></div>
    <div class="col-md-6"><label class="form-label required" for="peran{{ $idModal }}">Peran</label>
        <select id="peran{{ $idModal }}" name="peran" class="form-select">@foreach ($peran as $p)<option value="{{ $p->value }}" @selected($isi('peran', $u?->peran?->value ?? 'anggota') === $p->value)>{{ $p->label() }}</option>@endforeach</select></div>
    <div class="col-md-6"><label class="form-label" for="wa{{ $idModal }}">No. WhatsApp</label><input id="wa{{ $idModal }}" type="tel" name="no_wa" value="{{ $isi('no_wa', $u?->no_wa) }}" class="form-control"></div>
    <div class="col-md-6"><label class="form-label" for="jabatan{{ $idModal }}">Jabatan</label><input id="jabatan{{ $idModal }}" name="jabatan" value="{{ $isi('jabatan', $u?->jabatan) }}" class="form-control"></div>
    <div class="col-md-6"><label class="form-label {{ $u ? '' : 'required' }}" for="sandi{{ $idModal }}">{{ $u ? 'Password baru' : 'Password' }}</label>
        <input id="sandi{{ $idModal }}" type="password" name="password" class="form-control" @if ($u) placeholder="Kosongkan bila tetap" @else required @endif autocomplete="new-password"></div>
    @if ($u)
        <div class="col-12"><label class="form-check form-switch"><input type="hidden" name="is_active" value="0"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($isi('is_active', $u->is_active))> <span class="form-check-label">Akun aktif</span></label></div>
    @endif
    <div class="col-12 d-flex gap-3 justify-content-end"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">{{ $u ? 'Simpan perubahan' : 'Tambah anggota' }}</button></div>
</form>
