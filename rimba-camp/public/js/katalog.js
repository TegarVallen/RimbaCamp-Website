// Week 13: GET /api/katalog, baca JSON, lalu bentuk daftar alat.
import { api, aman, rupiah, gambar, htmlJadwal, pasangTanggal, sewa, simpanSewa, muat, SITUS_URL } from './app.js';

const form = document.getElementById('saring');
const daftar = document.getElementById('daftar-alat');
const hasil = document.getElementById('hasil-saring');

// Tanggal dari beranda: /alat?mulai=...&selesai=...
const url = new URLSearchParams(location.search);
if (/^\d{4}-\d\d-\d\d$/.test(url.get('mulai') ?? '') && /^\d{4}-\d\d-\d\d$/.test(url.get('selesai') ?? '')) {
  simpanSewa({ ...sewa(), mulai: url.get('mulai'), selesai: url.get('selesai') });
}
form.q.value = url.get('q') ?? '';

function kartu(alat, periode) {
  return `<li class="alat">
      <img src="${aman(gambar(alat))}" alt="${aman(alat.nama)}" width="800" height="600" loading="lazy">
      <h3><a href="${SITUS_URL}/alat/${encodeURIComponent(alat.slug)}">${aman(alat.nama)}</a></h3>
      <p class="harga"><strong class="angka">${rupiah(alat.harga_sewa)}</strong> per hari</p>
      ${htmlJadwal(alat, periode)}
    </li>`;
}

let urutan = 0;
function perbarui() {
  return muat(daftar, async () => {
    const nomor = ++urutan;
    const filter = new URLSearchParams();
    for (const nama of ['q', 'mulai', 'selesai', 'urut']) if (form[nama].value) filter.set(nama, form[nama].value);
    if (form.tersedia.checked) filter.set('tersedia', '1');
    if (form.dataset.kategori) filter.set('kategori', form.dataset.kategori);

    const { data, periode } = await api(`/katalog?${filter}`);
    if (nomor !== urutan) return; // sudah ada pencarian yang lebih baru

    hasil.textContent = `${data.length} alat ditemukan`;
    daftar.innerHTML = data.length
      ? data.map((alat) => kartu(alat, periode)).join('')
      : `<li class="kosong"><h3>Tidak ada alat yang cocok</h3>
           <p>Coba kata lain, geser tanggal, atau tampilkan juga alat yang habis.</p></li>`;
  });
}

let jeda;
form.q.addEventListener('input', () => { clearTimeout(jeda); jeda = setTimeout(perbarui, 300); });
form.urut.addEventListener('change', perbarui);
form.tersedia.addEventListener('change', perbarui);
form.addEventListener('submit', (e) => { e.preventDefault(); perbarui(); });
pasangTanggal(form, perbarui);
perbarui();
