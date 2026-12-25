/* Gerak dan tombol di halaman depan. Tanpa skrip ini semua isinya tetap terbaca. */
import { tenang } from './gelombang';

const $ = (s, di = document) => di.querySelector(s);
const $$ = (s, di = document) => [...di.querySelectorAll(s)];
const akar = document.documentElement;

/* ---------- Gambar bergerak: mulai saat terlihat, diputar lagi saat diarahkan mouse ---------- */
const putarUlang = (g) => {
    if (tenang) return;
    g.classList.remove('hidup');
    void g.getBoundingClientRect();
    g.classList.add('hidup');
};
const lihat = new IntersectionObserver((daftar) => daftar.forEach(({ isIntersecting, target }) => {
    if (!isIntersecting) return;
    lihat.unobserve(target);
    target.classList.add('tampak');
    const jeda = Number(getComputedStyle(target).getPropertyValue('--n') || 0) * 50;
    $$('.gambar', target).filter((g) => !g.closest('[data-gambar]:not(.kini)')).forEach((g) => setTimeout(() => putarUlang(g), jeda + 150));
}), { threshold: 0.15 });
$$('[data-m]').forEach((e) => lihat.observe(e));
$$('.kartu, .artikel').forEach((e) => {
    let sibuk = 0;
    const main = () => { if (performance.now() - sibuk > 2500) { sibuk = performance.now(); putarUlang($('.gambar', e)); } };
    e.addEventListener('pointerenter', (x) => x.pointerType === 'mouse' && main());
    e.addEventListener('focusin', (x) => x.target.matches(':focus-visible') && main());
});

/* Tiga gambar pembuka berulang bergantian, selama terlihat dan tidak dijeda. */
const ulang = $$('[data-ulang]');
let giliran = 0;
let pembukaTerlihat = true;
new IntersectionObserver(([x]) => { pembukaTerlihat = x.isIntersecting; }).observe($('#mosaik'));
ulang.forEach((g, i) => setTimeout(() => putarUlang(g), (akar.classList.contains('datang') ? 500 : 150) + i * 200));
setInterval(() => {
    if (tenang || document.hidden || !pembukaTerlihat || akar.classList.contains('jeda')) return;
    putarUlang(ulang[giliran++ % ulang.length]);
}, 5000);
$('#jeda').addEventListener('click', (e) => e.currentTarget.setAttribute('aria-pressed', akar.classList.toggle('jeda')));

/* ---------- Menu ---------- */
const kepala = $('#kepala');
const tautan = $$('#menu a');
const bagian = new IntersectionObserver((daftar) => daftar.forEach((x) => {
    tautan.find((a) => a.hash === `#${x.target.id}`)?.classList.toggle('kini', x.isIntersecting);
}), { rootMargin: '-45% 0px -50% 0px' });
$$('main section[id]').forEach((s) => bagian.observe(s));
const tombolMenu = $('#tombol-menu');
const bukaMenu = (ya) => { kepala.classList.toggle('buka', ya); tombolMenu.setAttribute('aria-expanded', ya); };
tombolMenu.addEventListener('click', () => bukaMenu(!kepala.classList.contains('buka')));
$('#menu').addEventListener('click', (e) => e.target.closest('a') && bukaMenu(false));
addEventListener('keydown', (e) => { if (e.key === 'Escape' && kepala.classList.contains('buka')) { bukaMenu(false); tombolMenu.focus(); } });
addEventListener('pointerdown', (e) => kepala.contains(e.target) || bukaMenu(false));

/* ---------- Bidang: empat kartu dulu; saat disaring atau dibuka semua, kartunya berpindah dengan halus ---------- */
const AWAL = 4;
const daftarBidang = $('#daftar-bidang');
const kartu = [...daftarBidang.children];
const tab = $$('[data-saring]');
const pilih = $('#pilih-kelompok');
const semuaBidang = $('#semua-bidang');
let saring = '';
const terapkan = (gerak = true) => {
    const letak = new Map(kartu.filter((x) => !x.hidden).map((x) => [x, x.getBoundingClientRect()]));
    const buka = semuaBidang.getAttribute('aria-expanded') === 'true';
    const cocok = kartu.filter((x) => saring === '' || x.dataset.kelompok === saring);
    const tampil = buka ? cocok : cocok.slice(0, AWAL);
    kartu.forEach((x) => { x.hidden = !tampil.includes(x); });
    daftarBidang.classList.toggle('semua', buka);
    daftarBidang.scrollLeft = 0;
    semuaBidang.hidden = cocok.length <= AWAL;
    semuaBidang.textContent = buka ? 'Tampilkan lebih sedikit' : 'Lihat semua bidang';
    tab.forEach((x) => x.setAttribute('aria-pressed', x.dataset.saring === saring));
    if (pilih) pilih.value = saring;
    if (!gerak) return;
    $('#kabar-bidang').textContent = `${tampil.length} bidang ditampilkan`;
    if (tenang) return;
    tampil.forEach((x) => {
        const a = letak.get(x);
        const b = x.getBoundingClientRect();
        x.classList.add('tampak');
        x.animate([a ? { transform: `translate(${a.left - b.left}px, ${a.top - b.top}px)` } : { opacity: 0, transform: 'translateY(16px)' }, { opacity: 1, transform: 'none' }], { duration: 400, easing: 'cubic-bezier(.22,.8,.25,1)' });
    });
};
tab.forEach((t) => t.addEventListener('click', () => { saring = t.dataset.saring; terapkan(); }));
pilih?.addEventListener('change', () => { saring = pilih.value; terapkan(); });
semuaBidang.addEventListener('click', () => { semuaBidang.setAttribute('aria-expanded', semuaBidang.getAttribute('aria-expanded') !== 'true'); terapkan(); });
terapkan(false);

/* ---------- Panduan ---------- */
const semuaPanduan = $('#semua-panduan');
const panduanLain = $('#panduan-lain');
semuaPanduan.hidden = false;
panduanLain.hidden = true;
semuaPanduan.addEventListener('click', () => {
    const buka = panduanLain.hidden;
    panduanLain.hidden = !buka;
    semuaPanduan.setAttribute('aria-expanded', buka);
    semuaPanduan.textContent = buka ? 'Tampilkan lebih sedikit' : 'Panduan lainnya';
});
const tutup = (d) => {
    if (tenang) return d.close();
    d.classList.add('tutup');
    setTimeout(() => { d.classList.remove('tutup'); d.close(); }, 160);
};
$$('[data-buka]').forEach((b) => b.addEventListener('click', () => {
    const d = document.getElementById(b.dataset.buka);
    d.showModal();
    putarUlang($('.gambar', d));
}));
$$('dialog').forEach((d) => {
    d.addEventListener('click', (e) => { if (e.target === d || e.target.closest('[data-tutup]')) tutup(d); });
    d.addEventListener('cancel', (e) => { e.preventDefault(); tutup(d); });
});

/* ---------- Perjalanan satu surat ---------- */
const jejak = $('#jejak');
const LAMA = 4200;
const tahap = $$('[data-tahap]');
const isi = $$('[data-isi]');
const gambar = $$('[data-gambar]');
const titik = $$('.putar-kotak circle');
const bulatan = $$('.titik i');
let kini = 0;
let jam = null;
jejak.style.setProperty('--lama', `${LAMA}ms`);
const ke = (i) => {
    if (i !== kini) {
        gambar.forEach((g, n) => { g.classList.toggle('tadi', n === kini); g.classList.toggle('kini', n === i); });
        putarUlang($('.gambar', gambar[i]));
    }
    kini = i;
    tahap.forEach((t, n) => { t.setAttribute('aria-pressed', n === i); t.classList.toggle('lewat', n < i); });
    isi.forEach((x, n) => { x.hidden = n !== i; });
    bulatan.forEach((b, n) => b.classList.toggle('kini', n === i));
    $('#tempat').textContent = tahap[i].dataset.tempat;
    titik.forEach((c, n) => c.classList.toggle('lewat', n <= i));
    // Letak titik di sepanjang garis, bukan dibagi rata.
    jejak.style.setProperty('--sampai', [0, 0.27, 0.73, 1][i]);
    $('#berikut').textContent = i === tahap.length - 1 ? 'Ulangi dari awal' : 'Tahap berikutnya';
};
const berhenti = () => { clearTimeout(jam); jam = null; jejak.classList.remove('memutar'); $('#putar').setAttribute('aria-pressed', false); };
const lanjut = () => { jam = setTimeout(() => { if (kini === tahap.length - 1) return berhenti(); ke(kini + 1); lanjut(); }, LAMA); };
$('#putar').addEventListener('click', () => {
    if (jam) return berhenti();
    if (kini === tahap.length - 1) ke(0);
    jejak.classList.add('memutar');
    $('#putar').setAttribute('aria-pressed', true);
    lanjut();
});
tahap.forEach((t, i) => t.addEventListener('click', () => { berhenti(); ke(i); }));
$('#berikut').addEventListener('click', () => { berhenti(); ke((kini + 1) % tahap.length); });
ke(0);

window.berandaSiap = true;
