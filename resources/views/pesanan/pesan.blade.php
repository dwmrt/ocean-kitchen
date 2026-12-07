@extends('layouts.app')
@section('title', 'Pesanan - Ocean Kitchen')

@section('content')
    <a href="{{ route('katalog') }}" class="text-brand font-semibold">&lt; Kembali</a>
    <h1 class="text-[30px] font-bold mt-3 mb-4">Ringkasan Pesanan</h1>

    @unless ($po['dibuka'] ?? true)
        <div class="mb-4"><x-po-banner :po="$po" /></div>
    @endunless

    <div id="kosong" class="hidden text-center py-16">
        <p class="text-muted mb-4">Keranjang masih kosong.</p>
        <a href="{{ route('katalog') }}" class="btn px-6 py-3">Lihat katalog</a>
    </div>

    <div id="isi" class="hidden border border-brand bg-card p-6">
        <div id="galat" class="hidden bg-[#fbe3e3] border border-[#c33] text-[#c33] px-4 py-3 mb-4 text-sm"></div>

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr>
                        <th class="pb-3">Produk</th>
                        <th class="pb-3">Jumlah</th>
                        <th class="pb-3">Harga</th>
                        <th class="pb-3 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody id="baris"></tbody>
            </table>
        </div>

        <div class="mt-4 space-y-2">
            <p class="flex justify-between">Subtotal produk <span id="subtotal">...</span></p>
            <p class="flex justify-between">Ongkos kirim <span id="ongkir">...</span></p>
            <h3 class="flex justify-between border-t border-brand pt-3.5 text-[22px] font-bold">
                Total bayar <span id="total" class="text-brand">...</span>
            </h3>
        </div>
        <p class="text-muted text-[13px] mt-3">
            Total akhir dihitung ulang oleh server saat pesanan dikirim. Kurangi jumlah sampai habis untuk menghapus produk.
        </p>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
  const K = window.keranjang;
  const $ = id => document.getElementById(id);
  const rp = n => 'Rp ' + Number(n).toLocaleString('id-ID');
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  let hasil = null, seq = 0, timer = null;

  function galat(pesan) {
    $('galat').textContent = pesan || '';
    $('galat').classList.toggle('hidden', !pesan);
  }

  function render() {
    const cart = K.getCart();
    $('kosong').classList.toggle('hidden', cart.length > 0);
    $('isi').classList.toggle('hidden', cart.length === 0);
    if (!cart.length) return;

    const dariServer = {};
    (hasil?.items || []).forEach(r => dariServer[r.id_produk] = r);

    $('baris').innerHTML = cart.map(x => {
      const r = dariServer[x.id];
      const cocok = r && r.jumlah === x.jumlah;
      const harga = cocok ? r.harga_satuan : x.harga;
      const sub = cocok ? r.subtotal : x.harga * x.jumlah;
      const min = x.minOrder > 1
        ? `<br><span class="text-muted text-xs">Minimal ${x.minOrder} ${esc(x.satuan || '')}</span>` : '';
      return `<tr class="border-t border-sand">
        <td class="py-3 pr-3"><b>${esc(x.nama)}</b>${min}</td>
        <td class="py-3 pr-3"><span class="inline-flex items-center border border-brand">
          <button type="button" class="px-3 py-1" data-id="${x.id}" data-d="-1">-</button>
          <span class="px-3">${x.jumlah}</span>
          <button type="button" class="px-3 py-1" data-id="${x.id}" data-d="1">+</button>
        </span></td>
        <td class="py-3 pr-3">${rp(harga)}</td>
        <td class="py-3 text-right">${rp(sub)}</td>
      </tr>`;
    }).join('');

    $('subtotal').textContent = hasil ? rp(hasil.subtotal) : '...';
    $('ongkir').textContent = hasil ? (hasil.ongkir ? rp(hasil.ongkir) : 'Rp 0 (ambil di rumah)') : '...';
    $('total').textContent = hasil ? rp(hasil.total_bayar) : '...';
  }

  async function segarkan() {
    const cart = K.getCart();
    if (!cart.length) { hasil = null; galat(''); render(); return; }
    const ini = ++seq;
    try {
      const { ok, data } = await K.hitung(cart, K.getMetode(), null);
      if (ini !== seq) return;
      if (ok) { hasil = data; galat(''); }
      else {
        hasil = null;
        galat(data.errors ? Object.values(data.errors).flat().join(' ') : data.message);
      }
    } catch {
      hasil = null;
      galat('Gagal menghitung total. Coba lagi.');
    }
    render();
  }

  $('baris').addEventListener('click', e => {
    const b = e.target.closest('button[data-d]');
    if (!b) return;
    K.ubahJumlah(Number(b.dataset.id), Number(b.dataset.d));
    hasil = null; render();
    clearTimeout(timer); timer = setTimeout(segarkan, 300);
  });

  render();
  segarkan();
});
</script>
@endpush