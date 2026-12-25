@props(['units'])
<select {{ $attributes->merge(['class' => 'isian', 'aria-label' => 'Unit tujuan']) }}>
    <option value="">Semua unit</option>
    @foreach ($units as $u)<option value="{{ $u->id }}">{{ $u->nama }}</option>@endforeach
    <option value="arsip">Arsip Umum</option>
    <option value="tidak_acc">Tidak Disetujui</option>
</select>
