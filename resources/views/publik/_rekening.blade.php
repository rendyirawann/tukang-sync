{{-- $rekening: koleksi BankAccount aktif. Dipakai di pendaftaran, status tim, dan langganan. --}}
@foreach ($rekening as $r)
    <div class="rekening">
        <div class="min-w-0"><div class="text-muted fs-7">{{ $r->bank }} a.n. {{ $r->atas_nama }}</div><div class="rekening__nomor">{{ $r->nomor }}</div></div>
        <button type="button" class="btn btn-sm btn-garis" data-copy="{{ $r->nomor }}">Salin</button>
    </div>
@endforeach
