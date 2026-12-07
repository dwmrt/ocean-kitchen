import * as keranjang from './keranjang';
window.keranjang = keranjang;

window.tambahKeKeranjang = (el) => {
  const d = el.dataset;
  keranjang.tambah({
    id: Number(d.id), nama: d.nama, harga: Number(d.harga),
    gambar: d.gambar, satuan: d.satuan, minOrder: Number(d.min) || 1,
  });
  const teks = el.textContent;
  el.textContent = 'Ditambahkan ✓';
  setTimeout(() => { el.textContent = teks; }, 900);
};