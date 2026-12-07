const KEY = 'ok_cart';

export const getCart = () => {
  try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch { return []; }
};
const save = c => { try { localStorage.setItem(KEY, JSON.stringify(c)); } catch {} };

export function tambah(item) {
  const c = getCart(), i = c.find(x => x.id === item.id);
  if (i) i.jumlah++;
  else c.push({ ...item, jumlah: item.minOrder || 1 });
  save(c);
}

export function ubahJumlah(id, delta) {
  const c = getCart().flatMap(x => {
    if (x.id !== id) return [x];
    const j = x.jumlah + delta;
    return j < (x.minOrder || 1) ? [] : [{ ...x, jumlah: j }];
  });
  save(c);
}

export const getMetode = () => {
  try { return localStorage.getItem('ok_metode') || 'ambil'; } catch { return 'ambil'; }
};

export async function hitung(items, metode = 'ambil', idTarif = null) {
  const body = {
    items: items.map(i => ({ id_produk: i.id, jumlah: i.jumlah })),
    metode_terima: metode,
  };
  if (metode === 'antar') body.id_tarif = idTarif;

  const r = await fetch('/api/hitung-total', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
    },
    body: JSON.stringify(body),
  });
  const data = await r.json();
  return { ok: r.ok, data };
}