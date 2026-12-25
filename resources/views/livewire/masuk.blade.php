<form id="f" wire:submit="masuk" novalidate>
    @if ($errors->any())
        <p class="pesan" id="pesan" role="alert" data-salah="1">{{ $errors->first() }}</p>
    @else
        <p class="pesan info" id="pesan" role="alert">{{ session('info') }}</p>
    @endif
    <label for="us">Nama pengguna</label>
    <input id="us" name="username" wire:model="username" autocomplete="username" autocapitalize="none" spellcheck="false" autofocus aria-required="true" aria-describedby="pesan" @if ($errors->any()) aria-invalid="true" @endif>
    <label for="pw">Kata sandi</label>
    <div class="isian"><input id="pw" name="password" wire:model="password" type="password" autocomplete="current-password" aria-required="true" aria-describedby="pesan" @if ($errors->any()) aria-invalid="true" @endif><button class="lihat" type="button" aria-label="Lihat kata sandi">Lihat</button></div>
    <button class="tbl tbl-utama kirim" wire:loading.attr="disabled" wire:target="masuk">Masuk</button>
</form>
