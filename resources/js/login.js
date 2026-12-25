/* Halaman Masuk dan Daftar. Formnya dikirim oleh Livewire. */
import './gelombang';

const f = document.getElementById('f');
f.addEventListener('click', (e) => {
    const b = e.target.closest('.lihat');
    if (!b) return;
    const lihat = b.textContent === 'Lihat';
    f.querySelectorAll('[name^=password]').forEach((i) => { i.type = lihat ? 'text' : 'password'; });
    b.textContent = lihat ? 'Tutup' : 'Lihat';
    b.setAttribute('aria-label', lihat ? 'Sembunyikan kata sandi' : 'Lihat kata sandi');
});

// Setelah ditolak: form bergetar dan isian pertama yang salah dituju.
const salah = () => {
    if (!document.getElementById('pesan').dataset.salah) return;
    f.classList.remove('goyang');
    void f.offsetWidth;
    f.classList.add('goyang');
    f.querySelector('[aria-invalid=true]')?.focus();
};
const pasang = () => {
    Livewire.hook('commit', ({ succeed }) => succeed(() => setTimeout(salah)));
    Livewire.hook('request', ({ fail }) => fail(({ status, preventDefault }) => {
        preventDefault();
        if (status === 419) return location.reload();
        const p = document.getElementById('pesan');
        p.classList.remove('info');
        p.textContent = 'Terjadi gangguan. Coba lagi.';
    }));
};
if (window.Livewire) pasang(); else document.addEventListener('livewire:init', pasang);
