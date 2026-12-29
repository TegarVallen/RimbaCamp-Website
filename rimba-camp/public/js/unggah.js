// Kotak unggah: pilih file, seret file, atau foto dengan kamera. Dipakai di dokumen dan data alat.
import { aman } from './app.js';
import { ambilFoto, kecilkanGambar } from './kamera.js';

export const MAKS_BYTE = 2048 * 1024;

export function pasangUnggah({ judulKamera, namaFoto }) {
  const kotak = document.getElementById('taruh-file');
  const input = kotak.querySelector('input[type=file]');
  const pratinjau = document.getElementById('pratinjau');
  let url = null;

  const tampilkan = () => {
    if (url) URL.revokeObjectURL(url);
    url = null;
    const file = input.files[0];
    if (!file) {
      pratinjau.innerHTML = '';
      return;
    }
    const ukuran = `${Math.max(1, Math.round(file.size / 1024)).toLocaleString('id-ID')} KB`;
    if (file.type.startsWith('image/')) url = URL.createObjectURL(file);
    pratinjau.innerHTML = `${url ? `<img class="pratinjau" src="${url}" alt="Pratinjau file">` : ''}
      <p>${aman(file.name)}, ${ukuran}</p>
      ${file.size > MAKS_BYTE ? '<p class="salah">File lebih dari 2 MB. Pilih file yang lebih kecil.</p>' : ''}`;
  };

  const isi = async (file) => {
    const data = new DataTransfer();
    data.items.add(await kecilkanGambar(file));
    input.files = data.files;
    tampilkan();
  };

  input.addEventListener('change', () => (input.files[0] ? isi(input.files[0]) : tampilkan()));

  document.getElementById('buka-kamera').addEventListener('click', async () => {
    const foto = await ambilFoto({ judul: judulKamera, nama: namaFoto });
    if (foto) isi(foto);
  });

  kotak.addEventListener('dragover', (e) => { e.preventDefault(); kotak.classList.add('di-atas'); });
  kotak.addEventListener('dragleave', () => kotak.classList.remove('di-atas'));
  kotak.addEventListener('drop', (e) => {
    e.preventDefault();
    kotak.classList.remove('di-atas');
    if (e.dataTransfer.files[0]) isi(e.dataTransfer.files[0]);
  });

  return { kosongkan() { input.value = ''; tampilkan(); } };
}
