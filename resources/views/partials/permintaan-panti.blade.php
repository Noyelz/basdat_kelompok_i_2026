{{-- Ringkasan satu permintaan panti. Variabel: $minta --}}
<small class="d-block text-success">Permintaan panti:
    @if ($minta->beras_kg) beras {{ number_format($minta->beras_kg, 2, ',', '.') }} kg @endif
    @if ($minta->beras_kg && $minta->nominal) dan @endif
    @if ($minta->nominal) uang Rp{{ number_format($minta->nominal, 0, ',', '.') }} @endif
    — {{ $minta->keterangan }}</small>
