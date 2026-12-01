{{-- Saklar Fitrah | Maal untuk satu bagian. Tidak tampil bila jenis zakat sudah di-slice. --}}
@if (empty($q['jenis']))
    <div class="saklar" role="group" aria-label="Jenis zakat">
        <button type="button" data-pilih="fitrah" aria-pressed="{{ $tampil === 'fitrah' ? 'true' : 'false' }}">Fitrah (kg beras)</button>
        <button type="button" data-pilih="maal" aria-pressed="{{ $tampil === 'maal' ? 'true' : 'false' }}">Maal (Rp)</button>
    </div>
@endif
