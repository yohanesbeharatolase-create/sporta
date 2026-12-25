/* Gelombang hijau emas yang menghubungkan halaman depan dengan Masuk dan Daftar. */
export const tenang = matchMedia('(prefers-reduced-motion: reduce)').matches;
const mulus = (x) => x * x * (3 - 2 * x);
let svg;

const tepi = (q, f) => {
    const [W, H] = [innerWidth, innerHeight];
    const u = Math.min(1, Math.max(0, q));
    const y = H * (1.1 - 1.3 * mulus(u));
    const k = Math.sin(Math.PI * u) * H * 0.13;
    let d = `M0 ${H + 5}`;
    for (let i = 0; i <= 24; i++) d += `L${((i / 24) * W).toFixed(1)} ${(y + k * Math.sin((i / 24) * 4.6 + f + u * 2.4)).toFixed(1)}`;
    return `${d}L${W} ${H + 5}Z`;
};

const pergi = (selesai) => {
    if (tenang) return selesai();
    if (svg) return;
    svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', 'gelombang');
    svg.setAttribute('aria-hidden', 'true');
    svg.innerHTML = '<path fill="#F8C300"/><path fill="#00923F"/>';
    // Di dalam dialog yang terbuka supaya tetap di lapisan paling atas.
    (document.querySelector('dialog[open]') ?? document.body).append(svg);
    const [emas, hijau] = svg.children;
    const mulai = performance.now();
    let sudah = false;
    const akhir = () => { if (!sudah) { sudah = true; sessionStorage.gelombang = '1'; selesai(); } };
    const gambar = (t) => {
        const p = Math.min(1, Math.max(0, (t - mulai) / 640));
        emas.setAttribute('d', tepi(p * 1.25, 0.4));
        hijau.setAttribute('d', tepi(p * 1.25 - 0.16, 0.8));
        if (p < 1) requestAnimationFrame(gambar); else akhir();
    };
    requestAnimationFrame(gambar);
    setTimeout(akhir, 900);
};

document.querySelectorAll('a[data-gelombang]').forEach((a) => a.addEventListener('click', (e) => {
    if (e.ctrlKey || e.metaKey || e.shiftKey || e.button) return;
    e.preventDefault();
    pergi(() => { location.href = a.href; });
}));
document.querySelectorAll('form[data-gelombang]').forEach((f) => f.addEventListener('submit', (e) => {
    e.preventDefault();
    pergi(() => f.submit());
}));
// Kembali dengan tombol browser: gelombangnya jangan tertinggal menutupi halaman.
addEventListener('pageshow', (e) => { if (e.persisted) { svg?.remove(); svg = null; delete sessionStorage.gelombang; } });
