<form id="f" wire:submit="daftar" novalidate>
    <p class="pesan info" id="pesan" role="alert" @if ($errors->any()) data-salah="1" @endif>Akun dapat dipakai setelah disetujui Admin</p>
    <div class="dua">
    @foreach ([['nama', 'Nama lengkap', 'text', 'name'], ['username', 'Nama pengguna', 'text', 'username'], ['password', 'Kata sandi, minimal 8 karakter', 'password', 'new-password'], ['password_confirmation', 'Ulangi kata sandi', 'password', 'new-password']] as [$n, $label, $jenis, $isi])
        <div><label for="d-{{ $n }}">{{ $label }}</label>
        <div class="isian"><input id="d-{{ $n }}" name="{{ $n }}" type="{{ $jenis }}" wire:model="{{ $n }}" autocomplete="{{ $isi }}" @if ($n === 'username') autocapitalize="none" spellcheck="false" @endif @if ($loop->first) autofocus @endif aria-required="true" @error($n) aria-invalid="true" aria-describedby="g-{{ $n }}" @enderror>@if ($n === 'password')<button class="lihat" type="button" aria-label="Lihat kata sandi">Lihat</button>@endif</div>
        @error($n)<p class="galat" id="g-{{ $n }}">{{ $message }}</p>@enderror</div>
    @endforeach
    </div>
    <button class="tbl tbl-utama kirim" wire:loading.attr="disabled" wire:target="daftar">Daftar</button>
</form>
