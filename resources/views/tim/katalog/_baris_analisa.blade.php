<div class="baris-ulang__satu" style="--kolom:minmax(0,1fr) 130px 140px 40px">
    <select name="items[{{ $i }}][material_id]" class="form-select lebar" required aria-label="Material atau upah">
        <option value="">Pilih material atau upah</option>
        @foreach ($material as $m)<option value="{{ $m->id }}" data-harga="{{ (float) $m->harga }}" @selected((int) ($it['material_id'] ?? 0) === $m->id)>{{ $m->nama }} ({{ $m->satuan }})</option>@endforeach
    </select>
    <input type="number" step="0.0001" min="0" inputmode="decimal" name="items[{{ $i }}][koefisien]" value="{{ $it['koefisien'] ?? '' }}" class="form-control" required placeholder="Koefisien" aria-label="Koefisien">
    <div class="text-end fw-semibold text-nowrap" data-subtotal>Rp 0</div>
    <button type="button" class="baris-ulang__hapus" data-hapus-baris aria-label="Hapus baris ini"><i class="ki-outline ki-trash" aria-hidden="true"></i></button>
</div>
