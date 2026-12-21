
import * as keranjang from './keranjang';
window.keranjang = keranjang;

window.tambahKeKeranjang = (el) => {
  const d = el.dataset;
  keranjang.tambah({
    id: Number(d.id), nama: d.nama, harga: Number(d.harga),
    gambar: d.gambar, satuan: d.satuan, minOrder: Number(d.min) || 1,
  });
  if (!el.dataset.teksAsli) {
    el.dataset.teksAsli = el.textContent;
  }
  clearTimeout(el._timerKeranjang);
  el.textContent = 'Ditambahkan ✓';
  el._timerKeranjang = setTimeout(() => {
    el.textContent = el.dataset.teksAsli;
  }, 900);
};
