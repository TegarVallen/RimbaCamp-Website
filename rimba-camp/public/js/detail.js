// Kalender sisa unit per hari dan tombol masuk keranjang.
import { api, rupiah, tanggal, rentang, htmlJadwal, hariIni, tambahHari, lamaSewa, sewa, simpanSewa, muat, kabar, SITUS_URL } from './app.js';

const kotak = document.getElementById('kalender');
const alat = {
  id: Number(kotak.dataset.id),
  slug: kotak.dataset.slug,
  nama: kotak.dataset.nama,
  harga: Number(kotak.dataset.harga),
  stok: Number(kotak.dataset.stok),
  gambar: kotak.dataset.gambar,
};

const pilihan = sewa();
let { mulai, selesai } = pilihan;
let memilihSelesai = false;
let jumlah = pilihan.items.find((i) => i.id === alat.id)?.jumlah ?? 1;
let bulan = mulai.slice(0, 7);
const sisa = {}; // { '2026-01-10': 3 }

const geserBulan = (b, n) => {
  const [y, m] = b.split('-').map(Number);
  const d = new Date(y, m - 1 + n, 1);
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
};

async function ambilBulan(b) {
  if (sisa[`${b}-01`] === undefined) {
    const { data } = await api(`/katalog/${encodeURIComponent(alat.slug)}/ketersediaan?bulan=${b}`);
    Object.assign(sisa, data.hari);
  }
}

/** Sisa paling sedikit pada rentang yang dipilih. */
function sisaRentang() {
  let terkecil = alat.stok;
  for (let t = mulai; t <= selesai; t = tambahHari(t, 1)) terkecil = Math.min(terkecil, sisa[t] ?? alat.stok);
  return terkecil;
}

function gambarKalender() {
  const [y, m] = bulan.split('-').map(Number);
  const geser = (new Date(y, m - 1, 1).getDay() + 6) % 7; // Senin sebagai kolom pertama
  const banyakHari = new Date(y, m, 0).getDate();
  let sel = '<span></span>'.repeat(geser);

  for (let h = 1; h <= banyakHari; h++) {
    const t = `${bulan}-${String(h).padStart(2, '0')}`;
    const lewat = t < hariIni();
    const n = sisa[t] ?? 0;
    const kelas = [n === 0 && !lewat ? 'habis' : '', t >= mulai && t <= selesai ? 'dipilih' : ''].join(' ');
    sel += `<button type="button" class="tgl ${kelas}" data-t="${t}" ${lewat ? 'disabled' : ''}
      aria-pressed="${t >= mulai && t <= selesai}" aria-label="${tanggal(t, { day: 'numeric', month: 'long' })}, ${n ? `sisa ${n}` : 'habis'}">${h}<small>${lewat ? '' : n || 'habis'}</small></button>`;
  }

  const tersedia = sisaRentang();
  jumlah = Math.min(Math.max(1, jumlah), Math.max(1, tersedia));
  const lama = lamaSewa(mulai, selesai);

  kotak.innerHTML = `
    <div class="kalender-kepala">
      <button type="button" data-geser="-1" aria-label="Bulan sebelumnya" ${bulan <= hariIni().slice(0, 7) ? 'disabled' : ''}>&#8249;</button>
      <h2 style="font-size:1.25rem">${tanggal(`${bulan}-01`, { month: 'long', year: 'numeric' })}</h2>
      <button type="button" data-geser="1" aria-label="Bulan berikutnya">&#8250;</button>
    </div>
    <div class="kalender-kisi">${['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'].map((x) => `<span class="hari">${x}</span>`).join('')}${sel}</div>
    <div class="ringkas-sewa">
      <p aria-live="polite">${memilihSelesai ? `Ambil ${tanggal(mulai)}. Sekarang pilih tanggal kembali.` : `<strong>${rentang(mulai, selesai)}</strong>, ${lama} hari`}</p>
      ${tersedia < 1
        ? '<p class="pesan pesan-salah">Alat habis pada tanggal ini. Pilih tanggal yang tidak diarsir.</p>'
        : `<div class="aksi">
            <span class="jumlah"><button type="button" data-jumlah="-1" aria-label="Kurangi" ${jumlah <= 1 ? 'disabled' : ''}>&#8722;</button><output aria-label="Jumlah">${jumlah}</output><button type="button" data-jumlah="1" aria-label="Tambah" ${jumlah >= tersedia ? 'disabled' : ''}>+</button></span>
            <span>Sisa ${tersedia} unit</span>
          </div>
          <button type="button" class="tombol tombol-utama" data-masukkan ${memilihSelesai ? 'disabled' : ''}>Masukkan keranjang, ${rupiah(alat.harga * jumlah * lama)}</button>`}
    </div>`;
}

const tampilkan = () => muat(kotak, async () => {
  // Rentang bisa melewati pergantian bulan, jadi kedua bulannya dibutuhkan
  await Promise.all([...new Set([bulan, mulai.slice(0, 7), selesai.slice(0, 7)])].map(ambilBulan));
  gambarKalender();
});

kotak.addEventListener('click', (e) => {
  const tombol = e.target.closest('button');
  if (!tombol) return;

  if (tombol.dataset.t) {
    const t = tombol.dataset.t;
    if (memilihSelesai && t >= mulai && t <= tambahHari(mulai, 30)) {
      selesai = t;
      memilihSelesai = false;
      simpanSewa({ ...sewa(), mulai, selesai });
    } else {
      mulai = t;
      selesai = t;
      memilihSelesai = true;
    }
    tampilkan().then(() => kotak.querySelector(`[data-t="${t}"]`)?.focus());
  } else if (tombol.dataset.geser) {
    bulan = geserBulan(bulan, Number(tombol.dataset.geser));
    tampilkan();
  } else if (tombol.dataset.jumlah) {
    jumlah += Number(tombol.dataset.jumlah);
    gambarKalender();
  } else if ('masukkan' in tombol.dataset) {
    const data = sewa();
    const item = { ...alat, jumlah };
    simpanSewa({ mulai, selesai, items: [...data.items.filter((i) => i.id !== alat.id), item] });
    kabar(`${alat.nama} masuk keranjang.`);
    tombol.outerHTML = `<div class="aksi"><a class="tombol tombol-utama" href="${SITUS_URL}/keranjang">Buka keranjang</a><a href="${SITUS_URL}/alat">Tambah alat lain</a></div>`;
  }
});

tampilkan();

// Jadwal untuk alat serupa
api(`/katalog?mulai=${mulai}&selesai=${selesai}`).then(({ data, periode }) => {
  for (const a of data) {
    const wadah = document.querySelector(`[data-jadwal="${a.id}"]`);
    if (wadah) wadah.innerHTML = htmlJadwal(a, periode);
  }
}).catch(() => {});
