import {
    Chart, ArcElement, CategoryScale, DoughnutController, Filler, LinearScale,
    LineController, LineElement, PointElement, Tooltip,
} from 'chart.js';

Chart.register(ArcElement, CategoryScale, DoughnutController, Filler, LinearScale, LineController, LineElement, PointElement, Tooltip);

const tenang = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
const warna = (nama) => getComputedStyle(document.documentElement).getPropertyValue(`--color-${nama}`).trim();
const MAKS_SCAN = 20 * 1024 * 1024;

/* Kode ini selalu berjalan sebelum halaman selesai dimuat. Bila tidak, SPORTA baru diperbarui dan tab ini masih
   memakai kode lama: tombol baru tampak tetapi tidak bekerja. Halamannya dimuat ulang supaya kode barunya terpasang. */
if (document.readyState === 'complete') location.reload();

document.addEventListener('alpine:init', () => {
    const { Alpine } = window;

    /* Modal: Esc menutup, isian yang belum disimpan ditanyakan dulu. */
    Alpine.data('modal', (buka) => ({
        buka,
        kotor: false,
        tanya: false,
        init() {
            this.$watch('buka', (v) => {
                this.kotor = false;
                this.tanya = false;
                if (v) this.fokuskan();
            });
        },
        /* Diulang sampai isian pertama benar-benar tampil dan menerima kursor. */
        fokuskan(sisa = 40) {
            const isian = this.$root.querySelector('[autofocus]');
            if (!this.buka || !isian || this.kotor) return;
            isian.focus();
            if (document.activeElement !== isian && sisa) setTimeout(() => this.fokuskan(sisa - 1), 40);
        },
        tutup() {
            if (this.kotor) {
                this.asal = document.activeElement;
                this.tanya = true;
                this.$nextTick(() => this.$refs.lanjutIsi?.focus());
            } else {
                this.buka = false;
            }
        },
        /* Kembali ke isian yang tadi, bukan ke awal form. */
        lanjutkan() {
            this.tanya = false;
            // Ditunda sebentar: perangkap fokus dialog lebih dulu memilih isian pertama.
            setTimeout(() => this.asal?.focus(), 60);
        },
    }));

    Alpine.data('notifikasi', (awal) => ({
        daftar: [],
        init() { if (awal) this.tambah(awal); },
        tambah({ pesan, jenis = 'sukses', url = null }) {
            const id = Date.now() + Math.random();
            this.daftar.push({ id, pesan, jenis, url, tampil: false });
            this.$nextTick(() => { const n = this.daftar.find((x) => x.id === id); if (n) n.tampil = true; });
            // Pesan gangguan dan pesan bertautan tidak hilang sendiri, supaya sempat dibaca dan ditekan.
            if (jenis !== 'bahaya' && !url) this.jadwalkan(id);
        },
        /* Waktunya berhenti selama mouse atau fokus keyboard ada di pesan. */
        jadwalkan(id) {
            setTimeout(() => {
                if (this.$root.querySelector(':hover, :focus-within')) this.jadwalkan(id);
                else this.buang(id);
            }, 8000);
        },
        buang(id) {
            const n = this.daftar.find((x) => x.id === id);
            if (!n) return;
            n.tampil = false;
            setTimeout(() => { this.daftar = this.daftar.filter((x) => x.id !== id); }, 200);
        },
    }));

    /* Menu kiri: lebar atau kecil. Pilihan diingat di komputer ini; pada layar sempit selalu mulai kecil. */
    Alpine.data('menuSamping', () => ({
        hp: innerWidth < 768,
        init() {
            const lagi = () => {
                if (!this.$root.matches(':hover')) this.tutupIntip();
                this.lipat();
                requestAnimationFrame(() => this.geser());
            };
            document.addEventListener('livewire:navigated', lagi);
            addEventListener('resize', () => {
                if (this.hp !== innerWidth < 768) {
                    this.hp = !this.hp;
                    this.tutupIntip();
                    this.$root.classList.add('kecil');
                }
                this.geser();
            });
            lagi();
        },
        /* Menu kecil melebar sendiri selama mouse di atasnya; halaman di belakangnya tidak ikut bergeser. */
        intip(e) {
            if (e.pointerType !== 'mouse' || innerWidth < 768) return;
            clearTimeout(this.jam);
            this.jam = setTimeout(() => this.bukaIntip(), 120);
        },
        bukaIntip() {
            if (innerWidth < 768 || !this.$root.classList.contains('kecil')) return;
            this.$root.classList.add('intip');
            this.$root.classList.remove('kecil');
        },
        /* Tombol Tab juga melebarkan menu, supaya nama menunya terbaca. */
        fokus(e) { if (e.target.matches(':focus-visible')) this.bukaIntip(); },
        lepas(e) { if (e.relatedTarget && !this.$root.contains(e.relatedTarget) && !this.$root.matches(':hover')) this.tutupIntip(); },
        usai(e) {
            if (e.pointerType !== 'mouse') return;
            clearTimeout(this.jam);
            if (this.$root.classList.contains('intip')) this.jam = setTimeout(() => this.tutupIntip(), 200);
        },
        tutupIntip() {
            clearTimeout(this.jam);
            if (!this.$root.classList.contains('intip')) return;
            this.$root.classList.add('kecil');
            this.$root.classList.remove('intip');
            this.geser();
        },
        ubah() {
            this.$root.classList.toggle('kecil');
            this.geser();
            // Ditunda sampai laci benar-benar tampil; sebelum itu tautannya belum dapat menerima fokus.
            if (this.laci()) setTimeout(() => this.$refs.nav.querySelector('.menu')?.focus(), 80);
        },
        laci() { return innerWidth < 768 && !this.$root.classList.contains('kecil'); },
        batal() {
            const laci = this.laci();
            this.tutupIntip();
            this.lipat();
            if (laci) this.$nextTick(() => document.querySelector('[aria-controls=menu-samping]')?.focus());
        },
        lipat() { if (!this.$root.classList.contains('intip')) this.$root.classList.add('kecil'); this.$nextTick(() => this.geser()); },
        /* Tonjolan di tepi mengikuti menu yang aktif. */
        geser() {
            const { nav, tonjolan } = this.$refs;
            nav.querySelectorAll('a.menu').forEach((a) => (a.matches('.aktif') ? a.setAttribute('aria-current', 'page') : a.removeAttribute('aria-current')));
            // Selama laci di HP terbuka, halaman di belakangnya tidak dapat dijangkau.
            const area = document.querySelector('.area');
            if (area) area.inert = this.laci();
            document.querySelector('[aria-controls=menu-samping]')?.setAttribute('aria-expanded', this.laci());
            const m = nav.querySelector('.menu.aktif')?.getBoundingClientRect();
            const n = nav.getBoundingClientRect();
            const y = m ? m.top + m.height / 2 : -1;
            tonjolan.style.opacity = y > n.top && y < n.bottom ? 1 : 0;
            if (m) tonjolan.style.transform = `translateY(${y - 48}px)`;
        },
    }));

    /* Lonceng terbuka saat diarahkan mouse; diklik supaya tetap terbuka. */
    Alpine.data('lonceng', () => ({
        buka: false, tahan: false, jam: null,
        masuk(e) {
            if (e.pointerType !== 'mouse') return;
            clearTimeout(this.jam);
            this.jam = setTimeout(() => { this.buka = true; }, 120);
        },
        pergi(e) {
            if (e.pointerType !== 'mouse') return;
            clearTimeout(this.jam);
            if (!this.tahan) this.jam = setTimeout(() => { this.buka = false; }, 250);
        },
        klik() {
            clearTimeout(this.jam);
            this.tahan = !(this.buka && this.tahan);
            this.buka = this.tahan;
        },
        tutup() {
            clearTimeout(this.jam);
            if (this.buka && document.activeElement.closest('#isi-lonceng')) this.$root.querySelector('button').focus();
            this.buka = this.tahan = false;
        },
        destroy() { clearTimeout(this.jam); },
    }));

    /* Latar pil bergeser ke pilihan yang aktif. */
    Alpine.data('pil', () => ({
        init() {
            this.pindah();
            requestAnimationFrame(() => this.$refs.latar?.classList.add('siap'));
            this.amati = new MutationObserver(() => this.pindah(true));
            this.amati.observe(this.$root, { subtree: true, attributeFilter: ['aria-pressed'] });
            this.ukur = new ResizeObserver(() => this.pindah());
            this.ukur.observe(this.$root);
            // Lebar tombol berubah setelah hurufnya selesai dimuat.
            document.fonts.ready.then(() => this.$root?.isConnected && this.pindah());
        },
        pindah(gulir = false) {
            const b = this.$root.querySelector('[aria-pressed=true]');
            if (!b) return;
            this.$refs.latar.style.width = `${b.offsetWidth}px`;
            this.$refs.latar.style.transform = `translateX(${b.offsetLeft}px)`;
            const kiri = b.offsetLeft - (this.$root.clientWidth - b.offsetWidth) / 2;
            this.$root.scrollTo({ left: kiri, behavior: gulir && !tenang() ? 'smooth' : 'auto' });
        },
        destroy() { this.amati?.disconnect(); this.ukur?.disconnect(); },
    }));

    /* Area unggah: ukuran diperiksa sebelum dikirim. */
    Alpine.data('unggah', () => ({
        nama: '', progres: null, galat: '', seret: false,
        pilih(e) {
            const f = e.target.files[0];
            this.galat = '';
            this.nama = f ? f.name : '';
            if (f && f.size > MAKS_SCAN) {
                e.stopImmediatePropagation();
                e.target.value = '';
                this.nama = '';
                this.galat = 'Ukuran berkas melebihi 20 MB. Turunkan resolusi pindaian, lalu pilih kembali.';
            }
        },
    }));

    /* Isi otomatis dari scan. Isian yang sudah disentuh petugas tidak pernah ditimpa, hanya diberi saran. */
    Alpine.data('bacaScan', () => ({
        keadaan: '', pesan: '', jumlah: 0, tanda: {}, saran: {}, sentuh: {}, id: null, jam: null,
        init() {
            this.$watch('buka', (v) => {
                if (v) return;
                if (this.id) this.$wire.tutupBaca();
                this.kosongkan();
            });
        },
        destroy() { clearTimeout(this.jam); },
        kosongkan() {
            clearTimeout(this.jam);
            Object.assign(this, { keadaan: '', pesan: '', jumlah: 0, tanda: {}, saran: {}, sentuh: {}, id: null });
        },
        /* input dan change hanya datang dari petugas; nilai dari scan dipasang tanpa peristiwa itu. */
        disentuh(e) {
            const k = e.target.closest('[data-isian]')?.dataset.isian;
            if (!k) return;
            this.sentuh[k] = true;
            delete this.tanda[k];
        },
        periksa(k) { delete this.tanda[k]; this.sentuh[k] = true; },
        siap({ id, baca, ulang }) {
            clearTimeout(this.jam);
            // Isian dari surat sebelumnya yang belum diperiksa tidak boleh tertinggal.
            if (!ulang) Object.keys(this.tanda).forEach((k) => this.$wire.set(k, k === 'sifat' ? 'biasa' : '', false));
            if (!ulang) this.tanda = {};
            this.saran = {};
            this.id = id;
            this.keadaan = baca ? 'baca' : '';
            this.mulai = Date.now();
            if (baca) this.tengok(id);
        },
        async tengok(id) {
            let h = null;
            try {
                const r = await fetch(`/baca-scan/${id}`, { headers: { Accept: 'application/json' } });
                h = r.ok ? await r.json() : { status: 'gagal', pesan: 'Hasil pembacaan tidak dapat diambil.' };
            } catch { /* server sedang sibuk: dicoba lagi */ }
            if (this.id !== id || this.keadaan !== 'baca') return;
            if (h?.status === 'selesai') return this.pasang(h.isian);
            if (h?.status === 'gagal' || Date.now() - this.mulai > 65000) {
                this.keadaan = 'gagal';
                this.pesan = h?.pesan ?? 'Surat belum selesai terbaca dalam 60 detik.';
                return;
            }
            this.jam = setTimeout(() => this.tengok(id), 1000);
        },
        pasang(isian) {
            const bawaan = { sifat: 'biasa' };
            let ada = 0;
            Object.entries(isian).forEach(([k, x]) => {
                const input = this.$root.querySelector(`[data-isian='${k}'] .isian`);
                const kini = String(this.$wire[k] ?? '').trim();
                const kosong = k in bawaan ? !this.sentuh[k] && kini === bawaan[k] : !input.value.trim();
                ada++;
                if (this.tanda[k] || kosong) {
                    this.isi(k, x);
                    if (document.activeElement === input) this.$nextTick(() => input.select?.());
                } else if (kini !== x.nilai && input.value.trim() !== x.nilai) {
                    this.saran[k] = x;
                }
            });
            this.jumlah = ada;
            this.keadaan = 'selesai';
            if (ada) this.$wire.$commit(); // Supaya surat kembar langsung diperiksa.
        },
        isi(k, x) {
            this.$wire.set(k, x.nilai, false);
            this.tanda[k] = x.yakin ? 'hijau' : 'kuning';
            this.kotor = true;
        },
        pakai(k) {
            this.isi(k, this.saran[k]);
            delete this.saran[k];
            this.$wire.$commit();
        },
        tulis(k) {
            const v = this.saran[k]?.nilai ?? '';
            return k === 'tanggal_surat' ? keTeks(v) : k === 'sifat' ? v.charAt(0).toUpperCase() + v.slice(1) : v;
        },
        lewati() {
            clearTimeout(this.jam);
            this.keadaan = 'lewat';
            fetch(`/baca-scan/${this.id}/lewati`, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } }).catch(() => {});
        },
    }));

    /* Unggah folder: file dikirim dan dibaca dua-dua, lalu tiap surat muncul sebagai baris untuk diperiksa. */
    Alpine.data('unggahFolder', (maks, maksHalaman) => ({
        satu: false, lihat: null, antre: [], total: 0, selesai: 0, bekerja: false, galat: [], henti: false,
        init() {
            this.tahan = (e) => { if (this.bekerja) e.preventDefault(); };
            addEventListener('beforeunload', this.tahan);
            // Sisa unggahan sebelumnya yang masih dibaca.
            const menunggu = JSON.parse(this.$root.dataset.menunggu);
            this.lihat = Object.keys(this.$wire.baris)[0] ?? null;
            if (menunggu.length) this.jalankan(menunggu.map((id) => () => this.tunggu(id)));
        },
        destroy() { this.henti = true; removeEventListener('beforeunload', this.tahan); },
        async pilih(e) {
            const semua = [...e.target.files];
            e.target.value = '';
            this.galat = [];
            const letak = (f) => f.webkitRelativePath || f.name;
            let daftar = semua.filter((f) => /\.(pdf|jpe?g|png)$/i.test(f.name) && !f.name.startsWith('.'));
            const lain = semua.length - daftar.length;
            if (lain) this.galat.push(`${lain} file dilewati karena bukan PDF, JPG, atau PNG.`);
            daftar = daftar.filter((f) => f.size <= MAKS_SCAN || (this.galat.push(`${f.name}: ukurannya melebihi 20 MB.`), false));
            daftar.sort((a, b) => letak(a).localeCompare(letak(b), 'id', { numeric: true }));
            if (!daftar.length) { if (!this.galat.length) this.galat.push('Tidak ada pindaian di folder ini.'); return; }
            const mulai = Date.now();
            if (this.satu && daftar.length > 1) {
                if (daftar.some((f) => /\.pdf$/i.test(f.name))) { this.galat.push('Hanya gambar JPG atau PNG yang dapat digabung. Untuk PDF, pilih satu berkas saja atau gunakan "Banyak surat".'); return; }
                if (daftar.length > maksHalaman) { this.galat.push(`Satu surat paling banyak ${maksHalaman} halaman.`); return; }
                return this.gabung(daftar, mulai);
            }
            const sisa = maks - Object.keys(this.$wire.baris).length;
            if (daftar.length > sisa) {
                this.galat.push(`Paling banyak ${maks} surat sekaligus. ${daftar.length - Math.max(0, sisa)} berkas belum diunggah. Simpan surat yang ada terlebih dahulu, lalu unggah sisanya.`);
                daftar = daftar.slice(0, Math.max(0, sisa));
            }
            this.jalankan(daftar.map((f, i) => async () => {
                const id = await this.kirim(f, { nama: letak(f), urut: mulai + i, jenis: 'folder' });
                if (id) await this.tunggu(id);
            }));
        },
        async jalankan(tugas) {
            if (!tugas.length) return;
            this.antre.push(...tugas);
            this.total += tugas.length;
            if (this.bekerja) return;
            this.bekerja = true;
            const pekerja = async () => {
                while (this.antre.length && !this.henti) {
                    await this.antre.shift()();
                    this.selesai++;
                }
            };
            await Promise.all([pekerja(), pekerja()]);
            Object.assign(this, { bekerja: false, total: 0, selesai: 0 });
        },
        gabung(daftar, mulai) {
            return this.jalankan([async () => {
                const id = [];
                for (const [i, f] of daftar.entries()) {
                    if (this.henti) return;
                    const h = await this.kirim(f, { nama: f.name, urut: mulai + i, jenis: 'halaman' });
                    if (!h) { this.galat.push('Surat belum digabung karena ada halaman yang gagal diunggah.'); return; }
                    id.push(h);
                }
                const isi = new FormData();
                id.forEach((x) => isi.append('id[]', x));
                const induk = daftar[0].webkitRelativePath?.split('/').slice(0, -1).pop();
                isi.append('nama', `${induk || daftar[0].name} (${daftar.length} halaman)`);
                const baru = await this.pos('/unggah-folder/gabung', isi, 'Gabungan halaman');
                if (baru) await this.tunggu(baru);
            }]);
        },
        kirim(f, data) {
            const isi = new FormData();
            Object.entries(data).forEach(([k, v]) => isi.append(k, v));
            isi.append('scan', f);
            return this.pos('/unggah-folder', isi, f.name);
        },
        async pos(alamat, isi, nama) {
            // Mengunggah dihitung sebagai kegiatan, supaya petugas tidak dikeluarkan di tengah jalan.
            localStorage.setItem('sporta-kegiatan', Date.now());
            try {
                const r = await fetch(alamat, { method: 'POST', body: isi, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
                const h = await r.json().catch(() => ({}));
                if (r.ok && h.id) return h.id;
                this.galat.push(`${nama}: ${r.status === 422 && h.message ? h.message : 'gagal diunggah. Muat ulang halaman, lalu coba lagi.'}`);
            } catch { this.galat.push(`${nama}: gagal diunggah. Periksa apakah SPORTA masih menyala.`); }
            return null;
        },
        async tunggu(id) {
            const mulai = Date.now();
            while (!this.henti && Date.now() - mulai < 70000) {
                localStorage.setItem('sporta-kegiatan', Date.now());
                try {
                    const r = await fetch(`/baca-scan/${id}`, { headers: { Accept: 'application/json' } });
                    if (!r.ok || (await r.json()).status !== 'jalan') break;
                } catch { /* server sedang sibuk: dicoba lagi */ }
                await new Promise((s) => setTimeout(s, 1000));
            }
            if (this.henti) return;
            await this.$wire.muat(id);
            this.lihat ??= id;
        },
    }));

    /* Isian tanggal dd/mm/yyyy; nilai yang dikirim ke server tetap yyyy-mm-dd. */
    const keTeks = (iso) => (/^\d{4}-\d{2}-\d{2}$/.test(iso ?? '') ? iso.split('-').reverse().join('/') : (iso ?? ''));
    const keIso = (teks) => {
        const m = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec(teks.trim());
        if (!m) return null;
        const [h, b, t] = m.slice(1).map(Number);
        const d = new Date(t, b - 1, h);
        return d.getMonth() === b - 1 && d.getDate() === h ? `${t}-${String(b).padStart(2, '0')}-${String(h).padStart(2, '0')}` : null;
    };
    Alpine.data('tanggal', (nilai) => ({
        nilai,
        teks: '',
        init() {
            this.teks = keTeks(this.nilai);
            this.$watch('nilai', (v) => { if (keIso(this.teks) !== v) this.teks = keTeks(v); });
        },
        ketik(e) {
            // Garis miring ditambahkan sendiri saat mengetik angka saja.
            if (e.inputType === 'insertText' && /^\d{2}$|^\d{2}\/\d{2}$/.test(this.teks)) this.teks += '/';
            if (/^\d{8}$/.test(this.teks)) this.teks = this.teks.replace(/(\d{2})(\d{2})(\d{4})/, '$1/$2/$3');
            const iso = keIso(this.teks);
            if (iso || this.teks === '') this.nilai = iso ?? '';
        },
        kalender() { this.$refs.kalender.showPicker(); },
        selesai() { if (this.teks !== '' && !keIso(this.teks)) this.nilai = this.teks; },
        pilih(iso) {
            this.nilai = iso;
            this.teks = keTeks(iso);
            this.$root.dispatchEvent(new Event('change', { bubbles: true }));
        },
    }));

    Alpine.data('hitung', (sampai) => ({
        angka: tenang() ? sampai : 0,
        init() {
            if (tenang() || !sampai) { this.angka = sampai; return; }
            const mulai = performance.now();
            const langkah = (t) => {
                const p = Math.min(1, (t - mulai) / 600);
                this.angka = Math.round(sampai * (1 - (1 - p) ** 3));
                if (p < 1) requestAnimationFrame(langkah);
            };
            requestAnimationFrame(langkah);
            // Tab latar belakang menghentikan animasi; angka akhir tetap harus benar.
            setTimeout(() => { this.angka = sampai; }, 700);
        },
    }));

    const dasar = () => ({
        responsive: true,
        maintainAspectRatio: false,
        animation: tenang() ? false : { duration: 650, easing: 'easeOutCubic' },
        plugins: {
            tooltip: {
                backgroundColor: warna('tinta'), padding: 10, cornerRadius: 10, displayColors: true, boxPadding: 4,
                titleFont: { family: 'Plus Jakarta Sans', size: 13 }, bodyFont: { family: 'Plus Jakarta Sans', size: 13 },
            },
        },
    });

    Alpine.data('grafikDonat', (data) => ({
        init() {
            this.grafik = new Chart(this.$refs.kanvas, {
                type: 'doughnut',
                data: {
                    labels: data.map((d) => d.label),
                    datasets: [{ data: data.map((d) => d.jumlah), backgroundColor: data.map((d) => warna(`grafik-${d.kunci}`)), borderColor: warna('putih'), borderWidth: 3, borderRadius: 4 }],
                },
                options: { ...dasar(), cutout: '74%' },
            });
        },
        destroy() { this.grafik?.destroy(); },
    }));

    Alpine.data('grafikGaris', (label, masuk, keluar) => ({
        init() {
            const seri = (nama, data, w, lain = {}) => ({ label: nama, data, borderColor: warna(w), backgroundColor: warna(w), pointBackgroundColor: warna(w), pointBorderColor: warna('putih'), pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6, borderWidth: 2.5, cubicInterpolationMode: 'monotone', ...lain });
            const huruf = { family: 'Plus Jakarta Sans', size: 12 };
            this.grafik = new Chart(this.$refs.kanvas, {
                type: 'line',
                data: { labels: label, datasets: [seri('Surat masuk', masuk, 'hijau-logo'), seri('Surat keluar', keluar, 'emas-tua', { borderDash: [7, 5], pointStyle: 'rectRot', pointRadius: 6 })] },
                options: {
                    ...dasar(),
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        x: { grid: { display: false }, border: { display: false }, ticks: { color: warna('redup'), font: huruf } },
                        y: { beginAtZero: true, suggestedMax: 5, border: { display: false }, grid: { color: warna('garis') }, ticks: { precision: 0, maxTicksLimit: 5, color: warna('redup'), font: huruf } },
                    },
                },
            });
        },
        destroy() { this.grafik?.destroy(); },
    }));

    /* Keluar otomatis setelah 10 menit diam, dengan peringatan 1 menit sebelumnya. */
    Alpine.data('penjagaSesi', (menit) => ({
        sisa: null,
        init() {
            const KUNCI = 'sporta-kegiatan';
            const batas = menit * 60;
            let catat = 0;
            let kirim = Date.now();
            const kegiatan = () => {
                const kini = Date.now();
                if (this.sisa !== null || kini - catat < 1000) return;
                catat = kini;
                localStorage.setItem(KUNCI, kini);
                if (kini - kirim > 30000) { kirim = kini; this.sapa(); }
            };
            this.lanjut = () => {
                this.sisa = null;
                catat = kirim = Date.now();
                localStorage.setItem(KUNCI, catat);
                this.sapa();
            };
            localStorage.setItem(KUNCI, Date.now());
            const peristiwa = ['pointerdown', 'pointermove', 'keydown', 'wheel'];
            peristiwa.forEach((p) => addEventListener(p, kegiatan, { passive: true }));
            this.jam = setInterval(() => {
                const diam = Math.floor((Date.now() - Number(localStorage.getItem(KUNCI) || 0)) / 1000);
                if (diam >= batas) { clearInterval(this.jam); this.$refs.keluar.submit(); return; }
                this.sisa = diam >= batas - 60 ? batas - diam : null;
            }, 1000);
            this.bersih = () => { clearInterval(this.jam); peristiwa.forEach((p) => removeEventListener(p, kegiatan)); };
        },
        sapa() {
            fetch('/masih-aktif', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } })
                .then((r) => { if (r.status === 401 || r.status === 419 || r.redirected) location.reload(); })
                .catch(() => {});
        },
        destroy() { this.bersih?.(); },
    }));
});

/* Arah gerak antar halaman mengikuti urutan menu; halaman detail berada "di dalam" daftarnya. */
const akar = document.documentElement;
const MENU = ['', 'surat-masuk', 'surat-turun', 'surat-keluar', 'undangan', 'rekap', 'pengaturan', 'akun-saya'];
const letak = (url) => {
    const [induk, anak] = new URL(url, location.href).pathname.split('/').filter(Boolean);
    return induk === 'impor' ? [MENU.indexOf('rekap'), 1] : [MENU.indexOf(induk ?? ''), anak ? 1 : 0];
};
let asal = letak(location.href);
let jamArah;
let sudah = false;
const pasangArah = (url) => {
    const tuju = letak(url);
    akar.dataset.arah = tuju[1] !== asal[1] ? (tuju[1] ? 'masuk' : 'balik') : (tuju[0] < asal[0] ? 'naik' : 'turun');
};
document.addEventListener('livewire:navigate', (e) => {
    pasangArah(e.detail.url);
    akar.dataset.pergi = '';
    clearTimeout(jamArah);
    jamArah = setTimeout(() => delete akar.dataset.pergi, 8000);
});
document.addEventListener('livewire:navigated', () => {
    delete akar.dataset.pergi;
    asal = letak(location.href);
    clearTimeout(jamArah);
    jamArah = setTimeout(() => delete akar.dataset.arah, 900);
    // Halaman baru dibacakan pembaca layar mulai dari judulnya. Saat pertama dibuka, urutan Tab tetap dari awal.
    if (sudah && document.activeElement === document.body) document.querySelector('.area h1')?.focus({ preventScroll: true });
    sudah = true;
});

/* Buka hasil cetak di tab baru; bila diblokir browser, tampilkan tautannya. */
addEventListener('buka-tab', (e) => {
    if (!window.open(e.detail.url, '_blank')) {
        dispatchEvent(new CustomEvent('notif', { detail: { pesan: 'Peramban memblokir tab baru.', jenis: 'info', url: e.detail.url } }));
    }
});

/* Setelah Simpan ditolak, kursor pindah ke isian pertama yang salah. */
let dikirim = null;
addEventListener('submit', (e) => { dikirim = e.target; }, true);

document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ component, succeed }) => {
        const form = dikirim;
        if (!form || !component.el.contains(form)) return;
        dikirim = null;
        succeed(() => setTimeout(() => {
            const salah = [...form.querySelectorAll('[aria-invalid=true]')].find((x) => x.offsetParent);
            (salah?.matches('fieldset') ? salah.querySelector('input') : salah)?.focus();
        }));
    });
    window.Livewire.hook('request', ({ fail }) => {
        fail(({ status, preventDefault }) => {
            const pesan = {
                401: 'Sesi berakhir. Masuk lagi untuk melanjutkan.',
                403: 'Anda tidak memiliki hak akses untuk langkah ini.',
                404: 'Surat tidak ditemukan. Mungkin sudah dihapus.',
                419: 'Sesi berakhir. Masuk lagi untuk melanjutkan.',
            }[status] ?? 'Terjadi gangguan. Silakan coba lagi. Jika terus berulang, tutup dan buka kembali SPORTA.';
            preventDefault();
            dispatchEvent(new CustomEvent('notif', { detail: { pesan, jenis: 'bahaya' } }));
            if (status === 401 || status === 419) setTimeout(() => location.reload(), 1500);
        });
    });
});
