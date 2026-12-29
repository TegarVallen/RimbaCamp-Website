// Mengambil foto langsung dari kamera perangkat (getUserMedia) dan mengecilkan gambar.

const SISI_TERPANJANG = 1280;

function keBlob(kanvas, jenis, mutu) {
  return new Promise((selesai) => kanvas.toBlob(selesai, jenis, mutu));
}

/**
 * Membuka kamera dalam dialog. Mengembalikan File JPEG, atau null bila dibatalkan.
 * Browser hanya mengizinkan kamera pada localhost atau HTTPS.
 */
export function ambilFoto({ judul = 'Ambil foto', nama = 'foto' } = {}) {
  return new Promise((selesai) => {
    const dialog = document.createElement('dialog');
    dialog.innerHTML = `<div class="dialog-isi">
        <h2>${judul}</h2>
        <div class="kamera-layar"><video autoplay playsinline muted></video><img alt="Hasil foto" hidden></div>
        <p class="pesan pesan-salah" hidden></p>
        <div class="aksi" data-siap>
          <button class="tombol tombol-utama" type="button" data-jepret disabled>Jepret</button>
          <button class="tombol tombol-garis" type="button" data-ganti>Ganti kamera</button>
          <button class="tombol-teks" type="button" data-batal>Batal</button>
        </div>
        <div class="aksi" data-hasil hidden>
          <button class="tombol tombol-utama" type="button" data-pakai>Pakai foto ini</button>
          <button class="tombol tombol-garis" type="button" data-ulang>Foto ulang</button>
        </div>
      </div>`;
    document.body.append(dialog);

    const cari = (s) => dialog.querySelector(s);
    const video = cari('video');
    const hasil = cari('img');
    let aliran = null;
    let arah = 'environment';
    let foto = null;
    let ditutup = false;

    const matikan = () => {
      aliran?.getTracks().forEach((t) => t.stop());
      aliran = null;
    };

    const nyalakan = async () => {
      matikan();
      cari('[data-jepret]').disabled = true;
      try {
        if (!navigator.mediaDevices?.getUserMedia) throw new Error('tidak didukung');
        const baru = await navigator.mediaDevices.getUserMedia({
          video: { facingMode: arah, width: { ideal: 1920 }, height: { ideal: 1440 } },
          audio: false,
        });
        if (ditutup) { // dialog sudah ditutup saat izin masih ditanyakan
          baru.getTracks().forEach((t) => t.stop());
          return;
        }
        aliran = baru;
        video.srcObject = aliran;
        await video.play();
        cari('[data-jepret]').disabled = false;
        cari('.pesan').hidden = true;
      } catch (galat) {
        if (ditutup) return;
        cari('.pesan').hidden = false;
        cari('.pesan').textContent = {
          NotAllowedError: 'Izin kamera ditolak. Izinkan kamera di pengaturan browser, atau pilih file dari perangkat.',
          NotFoundError: 'Kamera tidak ditemukan. Pilih file dari perangkat sebagai gantinya.',
          NotReadableError: 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi itu, lalu coba lagi.',
        }[galat.name] ?? 'Kamera tidak bisa dibuka. Kamera hanya berjalan di localhost atau HTTPS.';
      }
    };

    const tampil = (adaHasil) => {
      video.hidden = adaHasil;
      hasil.hidden = !adaHasil;
      cari('[data-siap]').hidden = adaHasil;
      cari('[data-hasil]').hidden = !adaHasil;
    };

    const tutup = (file) => {
      ditutup = true;
      matikan();
      if (hasil.src) URL.revokeObjectURL(hasil.src);
      dialog.close();
      dialog.remove();
      selesai(file);
    };

    cari('[data-jepret]').onclick = async () => {
      const skala = Math.min(1, SISI_TERPANJANG / Math.max(video.videoWidth, video.videoHeight));
      const kanvas = document.createElement('canvas');
      kanvas.width = Math.round(video.videoWidth * skala);
      kanvas.height = Math.round(video.videoHeight * skala);
      kanvas.getContext('2d').drawImage(video, 0, 0, kanvas.width, kanvas.height);
      foto = new File([await keBlob(kanvas, 'image/jpeg', 0.88)], `${nama}-${Date.now()}.jpg`, { type: 'image/jpeg' });
      hasil.src = URL.createObjectURL(foto);
      matikan();
      tampil(true);
    };
    cari('[data-ulang]').onclick = () => { tampil(false); nyalakan(); };
    cari('[data-pakai]').onclick = () => tutup(foto);
    cari('[data-batal]').onclick = () => tutup(null);
    cari('[data-ganti]').onclick = () => { arah = arah === 'environment' ? 'user' : 'environment'; nyalakan(); };
    dialog.addEventListener('cancel', (e) => { e.preventDefault(); tutup(null); });

    dialog.showModal();
    nyalakan();
  });
}

/** Week 14: gambar besar dikecilkan dan diubah ke WebP sebelum diunggah. */
export async function kecilkanGambar(file) {
  if (!file.type.startsWith('image/') || file.type === 'image/gif') return file;
  try {
    const gambar = await createImageBitmap(file);
    const skala = Math.min(1, SISI_TERPANJANG / Math.max(gambar.width, gambar.height));
    if (skala === 1 && file.size < 300 * 1024) return file;

    const kanvas = document.createElement('canvas');
    kanvas.width = Math.round(gambar.width * skala);
    kanvas.height = Math.round(gambar.height * skala);
    kanvas.getContext('2d').drawImage(gambar, 0, 0, kanvas.width, kanvas.height);

    // Browser lama yang tidak bisa membuat WebP akan memberi PNG, jadi pakai JPEG
    let jenis = 'image/webp';
    let isi = await keBlob(kanvas, jenis, 0.85);
    if (isi.type !== jenis) {
      jenis = 'image/jpeg';
      isi = await keBlob(kanvas, jenis, 0.85);
    }
    if (isi.size >= file.size) return file;
    return new File([isi], file.name.replace(/\.\w+$/, '') + (jenis === 'image/webp' ? '.webp' : '.jpg'), { type: jenis });
  } catch {
    return file; // biarkan validasi server yang memutuskan
  }
}
