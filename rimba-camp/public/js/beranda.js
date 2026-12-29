import { api, htmlJadwal, pasangTanggal, hariIni } from './app.js';
import { ambilPosisi, jarakKm } from './lokasi.js';

pasangTanggal(document.querySelector('[data-form-tanggal]'));

// Jadwal 14 hari di kartu alat
api('/katalog').then(({ data }) => {
  const periode = { mulai: hariIni(), selesai: hariIni() };
  for (const alat of data) {
    const wadah = document.querySelector(`[data-jadwal="${alat.id}"]`);
    if (wadah) wadah.innerHTML = htmlJadwal(alat, periode);
  }
}).catch(() => { /* kartu tetap terbaca tanpa jadwal */ });

const tombol = document.getElementById('cek-jarak');
const hasil = document.getElementById('jarak-toko');
tombol.addEventListener('click', async () => {
  tombol.disabled = true;
  hasil.textContent = 'Mencari lokasimu.';
  try {
    const posisi = await ambilPosisi();
    const km = jarakKm({ lat: Number(tombol.dataset.lat), lng: Number(tombol.dataset.lng) }, posisi);
    const bisa = km <= Number(tombol.dataset.radius);
    hasil.textContent = `Lokasimu ${km.toLocaleString('id-ID')} km dari toko (garis lurus). ${bisa ? 'Bisa diantar.' : 'Di luar jangkauan antar, alat perlu diambil di toko.'}`;
  } catch (galat) {
    hasil.textContent = galat.message;
  } finally {
    tombol.disabled = false;
  }
});
