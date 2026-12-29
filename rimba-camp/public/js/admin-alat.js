// CRUD alat: daftar dan hapus di /admin/alat, tambah dan ubah lewat form.
import { api, aman, rupiah, gambar, saatKirim, pengguna, muat, kabar, GalatApi, SITUS_URL } from './app.js';
import { pasangUnggah, MAKS_BYTE } from './unggah.js';

const tabel = document.getElementById('tabel-alat');
const form = document.getElementById('form-alat');

const tampilkan = () => muat(tabel, async () => {
  const { data } = await api('/alat');
  tabel.innerHTML = data.length
    ? `<div class="tabel-gulir"><table>
        <thead><tr><th scope="col">Gambar</th><th scope="col">Nama</th><th scope="col">Kategori</th><th scope="col" class="kanan">Harga per hari</th><th scope="col" class="kanan">Stok</th><th scope="col">Aksi</th></tr></thead>
        <tbody>${data.map((a) => `<tr>
          <td><img src="${aman(gambar(a))}" alt="" width="64" height="48" loading="lazy"></td>
          <td><a href="${SITUS_URL}/alat/${encodeURIComponent(a.slug)}">${aman(a.nama)}</a></td>
          <td>${aman(a.kategori.nama)}</td>
          <td class="kanan angka">${rupiah(a.harga_sewa)}</td>
          <td class="kanan angka">${a.stok}</td>
          <td><div class="aksi" style="flex-wrap:nowrap"><a class="tombol tombol-garis tombol-kecil" href="${SITUS_URL}/admin/alat/${a.id}/edit">Ubah</a>
            <button class="tombol tombol-bahaya tombol-kecil" type="button" data-hapus="${a.id}" data-nama="${aman(a.nama)}">Hapus</button></div></td>
        </tr>`).join('')}</tbody></table></div>`
    : '<div class="kosong"><h2>Belum ada alat</h2><p>Tambahkan alat pertama supaya muncul di katalog.</p></div>';
});

if (tabel && pengguna()?.role === 'admin') {
  tampilkan();
  tabel.addEventListener('click', async (e) => {
    const { hapus, nama } = e.target.closest('button')?.dataset ?? {};
    if (!hapus || !confirm(`Hapus ${nama}? Alat ini hilang dari katalog.`)) return;
    try {
      kabar((await api(`/alat/${hapus}`, { method: 'DELETE' })).message);
      tampilkan();
    } catch (galat) {
      kabar(galat.message, true);
    }
  });
}

if (form) {
  pasangUnggah({ judulKamera: 'Foto alat', namaFoto: 'alat' });

  saatKirim(form, async (data) => {
    const file = form.image.files[0];
    if (file?.size > MAKS_BYTE) throw new GalatApi('', 422, { image: ['Gambar maksimal 2 MB.'] });
    if (!file) data.delete('image'); // gambar lama tetap dipakai

    const { id } = form.dataset;
    // PHP hanya membaca file pada POST, jadi PUT dikirim sebagai POST + _method
    if (id) data.append('_method', 'PUT');
    await api(id ? `/alat/${id}` : '/alat', { method: 'POST', body: data });
    location.href = `${SITUS_URL}/admin/alat`;
  });
}
