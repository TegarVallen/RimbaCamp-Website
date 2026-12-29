// Fungsi yang dipakai semua halaman: memanggil API, token, format, dan menu.

const meta = (nama) => document.querySelector(`meta[name="${nama}"]`).content.replace(/\/$/, '');
export const API_URL = meta('api-url');
export const SITUS_URL = meta('situs-url');

// ---------- Penyimpanan di browser ----------
export function simpan(kunci, nilai) {
  try {
    if (nilai === null) localStorage.removeItem(kunci);
    else localStorage.setItem(kunci, JSON.stringify(nilai));
  } catch { /* mode privat bisa menolak penyimpanan */ }
}
export function baca(kunci, bawaan = null) {
  try {
    return JSON.parse(localStorage.getItem(kunci)) ?? bawaan;
  } catch {
    return bawaan;
  }
}

// ---------- Login ----------
export const token = () => baca('rimba.token');
export const pengguna = () => baca('rimba.pengguna');

export function simpanLogin(respons) {
  simpan('rimba.token', respons.access_token);
  simpan('rimba.pengguna', respons.user);
}
export function hapusLogin() {
  simpan('rimba.token', null);
  simpan('rimba.pengguna', null);
}
export function keHalamanMasuk() {
  sessionStorage.setItem('rimba.tujuan', location.pathname + location.search);
  location.replace(`${SITUS_URL}/masuk`);
}

// ---------- Memanggil API (Week 13) ----------
export class GalatApi extends Error {
  constructor(pesan, status, errors = {}) {
    super(pesan);
    this.status = status;
    this.errors = errors;
  }
}

/**
 * api('/pesanan')                                      GET
 * api('/pesanan', { method: 'POST', body: {...} })     kirim JSON
 * api('/dokumen', { method: 'POST', body: formData })  kirim file
 */
export async function api(alamat, { method = 'GET', body = null, hasil = 'json' } = {}) {
  const headers = { Accept: 'application/json' };
  if (token()) headers.Authorization = `Bearer ${token()}`;

  // Untuk FormData, Content-Type dan boundary diatur oleh browser
  if (body && !(body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
    body = JSON.stringify(body);
  }

  let respons;
  try {
    respons = await fetch(API_URL + alamat, { method, headers, body });
  } catch {
    throw new GalatApi('Server tidak bisa dihubungi. Periksa koneksi, lalu coba lagi.', 0);
  }

  if (respons.ok && hasil === 'blob') return respons.blob();

  const data = await respons.json().catch(() => ({}));
  if (respons.ok) return data;

  if (respons.status === 401 && token()) {
    // Token habis masa berlakunya atau sudah dicabut
    hapusLogin();
    keHalamanMasuk();
  }

  const pesanStatus = {
    413: 'File terlalu besar untuk diterima server.',
    429: 'Terlalu banyak percobaan. Tunggu satu menit, lalu coba lagi.',
    500: 'Terjadi kesalahan di server. Coba lagi sebentar lagi.',
  };
  throw new GalatApi(pesanStatus[respons.status] ?? data.message ?? 'Permintaan gagal.', respons.status, data.errors);
}

/** Mengambil file privat (identitas, bukti bayar, foto) yang butuh token. */
export async function urlFile(alamat) {
  return URL.createObjectURL(await api(alamat, { hasil: 'blob' }));
}

/** Tab dibuka lebih dulu supaya tidak diblokir browser sebagai pop-up. */
export async function bukaFile(alamat, nama = 'dokumen') {
  const tab = window.open('', '_blank');
  try {
    const isi = await api(alamat, { hasil: 'blob' });
    const url = URL.createObjectURL(isi);
    if (/^(image\/|application\/pdf)/.test(isi.type) && tab) {
      tab.location = url;
    } else {
      tab?.close();
      unduh(url, nama);
    }
  } catch (galat) {
    tab?.close();
    kabar(galat.message, true);
  }
}

export function unduh(url, nama) {
  const a = document.createElement('a');
  a.href = url;
  a.download = nama;
  a.click();
}

// ---------- Teks aman dan format ----------
/** Mencegah isi dari pengguna dijalankan sebagai HTML (XSS). */
export const aman = (teks) => String(teks ?? '').replace(/[&<>"']/g, (h) => `&#${h.charCodeAt(0)};`);

export const rupiah = (angka) => `Rp${Number(angka).toLocaleString('id-ID')}`;

const keTanggal = (iso) => new Date(iso.length === 10 ? `${iso}T00:00:00` : iso.replace(' ', 'T'));

export const tanggal = (iso, opsi = { day: 'numeric', month: 'short', year: 'numeric' }) =>
  keTanggal(iso).toLocaleDateString('id-ID', opsi);

export const tanggalJam = (iso) =>
  `${tanggal(iso, { weekday: 'long', day: 'numeric', month: 'long' })}, ${iso.slice(11, 16).replace(':', '.')}`;

export function rentang(mulai, selesai) {
  if (mulai === selesai) return tanggal(mulai);
  const tahunSama = mulai.slice(0, 4) === selesai.slice(0, 4);
  return `${tanggal(mulai, { day: 'numeric', month: 'short', ...(tahunSama ? {} : { year: 'numeric' }) })} sampai ${tanggal(selesai)}`;
}

export const keIso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
export const hariIni = () => keIso(new Date());
export function tambahHari(iso, jumlah) {
  const d = keTanggal(iso);
  d.setDate(d.getDate() + jumlah);
  return keIso(d);
}
export const lamaSewa = (mulai, selesai) =>
  Math.max(1, Math.round((keTanggal(selesai) - keTanggal(mulai)) / 86400000));

export const NAMA_STATUS = {
  menunggu: 'Menunggu konfirmasi',
  dikonfirmasi: 'Dikonfirmasi',
  disewa: 'Sedang disewa',
  selesai: 'Selesai',
  dibatalkan: 'Dibatalkan',
};
export const lencanaStatus = (status, nama = NAMA_STATUS[status] ?? status) =>
  `<span class="status status-${aman(status)}">${aman(nama)}</span>`;

export const gambar = (alat) => alat?.image_url ?? `${SITUS_URL}/img/alat-kosong.svg`;

// ---------- Pemberitahuan di bawah layar ----------
export function kabar(teks, gagal = false) {
  const el = document.createElement('div');
  el.textContent = teks;
  if (gagal) el.className = 'gagal';
  document.getElementById('kabar').append(el);
  setTimeout(() => el.remove(), 5000);
}

// ---------- Form ----------
export function tampilkanGalat(form, galat) {
  form.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));
  form.querySelectorAll('.salah').forEach((el) => el.remove());
  const kotak = form.querySelector('[data-galat]');
  if (kotak) kotak.hidden = true;
  if (!galat) return;

  const sisa = [];
  let pertama = null;
  for (const [nama, pesan] of Object.entries(galat.errors ?? {})) {
    const input = form.querySelector(`[name="${nama}"]:not([type=radio])`);
    if (!input) {
      sisa.push(pesan[0]);
      continue;
    }
    input.setAttribute('aria-invalid', 'true');
    input.insertAdjacentHTML('afterend', `<span class="salah">${aman(pesan[0])}</span>`);
    pertama ??= input;
  }
  if (!pertama && !sisa.length) sisa.push(galat.message);
  if (sisa.length && kotak) {
    kotak.textContent = [...new Set(sisa)].join(' ');
    kotak.hidden = false;
    if (!pertama) kotak.scrollIntoView({ block: 'center' });
  }
  pertama?.focus();
}

/** Menonaktifkan tombol selama proses berjalan agar data tidak terkirim dua kali. */
export function saatKirim(form, proses) {
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const tombol = form.querySelector('[type=submit]');
    tampilkanGalat(form, null);
    tombol.disabled = true;
    try {
      await proses(new FormData(form));
    } catch (galat) {
      if (!(galat instanceof GalatApi)) console.error(galat);
      tampilkanGalat(form, galat);
    } finally {
      tombol.disabled = false;
    }
  });
}

/** Isi elemen dengan data dari API, atau pesan galat dengan tombol coba lagi. */
export async function muat(wadah, ambil) {
  try {
    await ambil();
  } catch (galat) {
    if (!(galat instanceof GalatApi)) console.error(galat);
    wadah.innerHTML = `<div class="pesan pesan-salah"><p>${aman(galat instanceof GalatApi ? galat.message : 'Data tidak bisa ditampilkan.')}</p>
      <button class="tombol-teks" type="button">Coba lagi</button></div>`;
    wadah.querySelector('button').onclick = () => muat(wadah, ambil);
  }
}

// ---------- Data sewa sementara: tanggal dan keranjang ----------
export function sewa() {
  const data = baca('rimba.sewa', {});
  if (!data.mulai || data.mulai < hariIni()) {
    data.mulai = tambahHari(hariIni(), 1);
    data.selesai = tambahHari(hariIni(), 3);
  }
  data.items ??= [];
  return data;
}
export function simpanSewa(data) {
  simpan('rimba.sewa', data);
  perbaruiKeranjang();
}

function perbaruiKeranjang() {
  const jumlah = sewa().items.reduce((total, item) => total + item.jumlah, 0);
  document.querySelectorAll('[data-jumlah-keranjang]').forEach((el) => {
    el.textContent = jumlah;
    el.hidden = jumlah === 0;
  });
}

/** Menghubungkan dua input tanggal: terisi otomatis, dan kembali tidak bisa sebelum ambil. */
export function pasangTanggal(wadah, saatUbah) {
  const [mulai, selesai] = wadah.querySelectorAll('input[type=date]');
  const data = sewa();
  mulai.min = hariIni();
  mulai.value = data.mulai;
  selesai.value = data.selesai;

  const rapikan = () => {
    selesai.min = mulai.value || hariIni();
    selesai.max = mulai.value ? tambahHari(mulai.value, 30) : '';
  };
  rapikan();

  const ubah = () => {
    if (!mulai.value || mulai.value < mulai.min) return;
    if (!selesai.value || selesai.value < mulai.value || selesai.value > tambahHari(mulai.value, 30)) {
      selesai.value = tambahHari(mulai.value, 2);
    }
    rapikan();
    simpanSewa({ ...sewa(), mulai: mulai.value, selesai: selesai.value });
    saatUbah?.();
  };
  mulai.addEventListener('change', ubah);
  selesai.addEventListener('change', ubah);
}

/** Batang 14 hari: tinggi batang menunjukkan sisa unit, arsiran berarti habis. */
export function htmlJadwal(alat, periode) {
  const hari = Object.entries(alat.jadwal);
  const batang = hari.map(([tgl, sisa]) => {
    const dipilih = tgl >= periode.mulai && tgl <= periode.selesai ? 'dipilih' : '';
    return `<i class="${sisa === 0 ? 'habis' : ''} ${dipilih}" style="--isi-batang:${alat.stok ? sisa / alat.stok : 0}" title="${tanggal(tgl)}: sisa ${sisa}"></i>`;
  }).join('');
  const habis = alat.tersedia < 1;
  const kapan = periode.mulai === periode.selesai
    ? tanggal(periode.mulai, { day: 'numeric', month: 'short' })
    : `${tanggal(periode.mulai, { day: 'numeric', month: 'short' })} sampai ${tanggal(periode.selesai, { day: 'numeric', month: 'short' })}`;

  return `<div class="jadwal">
      <div class="jadwal-batang" aria-hidden="true">${batang}</div>
      <div class="jadwal-kaki" aria-hidden="true"><span>${tanggal(hari[0][0], { day: 'numeric', month: 'short' })}</span><span>${tanggal(hari.at(-1)[0], { day: 'numeric', month: 'short' })}</span></div>
    </div>
    <p class="status-stok ${habis ? 'habis' : ''}">${habis ? 'Habis' : `Sisa ${alat.tersedia} dari ${alat.stok}`}, ${kapan}</p>`;
}

// ---------- Menu dan hak akses halaman ----------
function aturMenu() {
  const p = token() ? pengguna() : null;
  document.querySelectorAll('[data-tamu]').forEach((el) => { el.hidden = Boolean(p); });
  document.querySelectorAll('[data-anggota]').forEach((el) => { el.hidden = !p; });
  document.querySelectorAll('[data-admin]').forEach((el) => { el.hidden = p?.role !== 'admin'; });

  // Ini hanya untuk kenyamanan tampilan. Pemeriksaan sebenarnya ada di middleware jwt dan admin.
  if (document.querySelector('[data-wajib-masuk]') && !p) keHalamanMasuk();
  if (document.querySelector('[data-wajib-admin]')) {
    if (!p) keHalamanMasuk();
    else if (p.role !== 'admin') location.replace(`${SITUS_URL}/dasbor`);
  }
}

document.querySelector('.buka-menu').addEventListener('click', (e) => {
  const terbuka = document.getElementById('menu').classList.toggle('terbuka');
  e.currentTarget.setAttribute('aria-expanded', terbuka);
});

document.querySelector('[data-keluar]').addEventListener('click', async () => {
  await api('/logout', { method: 'POST' }).catch(() => {});
  hapusLogin();
  location.href = SITUS_URL;
});

aturMenu();
perbaruiKeranjang();

// Pengingat hanya diperiksa bila sudah login
if (token()) import('./notifikasi.js').then((m) => m.mulai());
