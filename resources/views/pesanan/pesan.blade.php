@extends('layouts.app')
@section('title', 'Pesanan - Ocean Kitchen')

@section('content')
    <a href="{{ route('katalog') }}" class="text-brand font-semibold">&lt; Kembali</a>
    <h1 class="text-[30px] font-bold mt-3 mb-4">Form Pemesanan</h1>

    @unless ($po['dibuka'] ?? true)
        <div class="mb-4"><x-po-banner :po="$po" /></div>
    @endunless

    <div id="kosong" class="hidden text-center py-16">
        <p class="text-muted mb-4">Keranjang masih kosong.</p>
        <a href="{{ route('katalog') }}" class="btn px-6 py-3">Lihat katalog</a>
    </div>

    <div id="isi" class="hidden grid gap-6 lg:grid-cols-2 items-start">

        {{-- KIRI: ringkasan pesanan --}}
        <div class="border border-brand bg-card p-6">
            <h2 class="text-[22px] font-bold mb-3">Ringkasan Pesanan</h2>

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
                <p class="flex justify-between">Ongkos kirim <span id="nilai-ongkir">...</span></p>
                <h3 class="flex justify-between border-t border-brand pt-3.5 text-[22px] font-bold">
                    Total bayar <span id="total" class="text-brand">...</span>
                </h3>
            </div>
            <p class="text-muted text-[13px] mt-3">
                Total akhir dihitung ulang oleh server saat pesanan dikirim. Kurangi jumlah sampai habis untuk menghapus produk.
            </p>
        </div>

        {{-- KANAN: data pelanggan --}}
        <form id="form-pesan" class="border border-brand bg-card p-6" novalidate>
            <h2 class="text-[22px] font-bold mb-3">Data pelanggan &amp; penerimaan</h2>

            <div id="galat" class="hidden bg-[#fbe3e3] border border-[#c33] text-[#c33] px-4 py-3 mb-4 text-sm"></div>

            <label for="nama_pelanggan" class="block font-semibold mt-2">Nama lengkap</label>
            <input id="nama_pelanggan" type="text" autocomplete="name" class="w-full border border-sand bg-white px-3 py-2.5">
            <p class="hidden text-[#c33] text-xs mt-1" data-err="nama_pelanggan"></p>

            <label for="no_hp" class="block font-semibold mt-4">No. HP / WhatsApp</label>
            <input id="no_hp" type="tel" inputmode="tel" placeholder="08xxxxxxxxxx" autocomplete="tel" class="w-full border border-sand bg-white px-3 py-2.5">
            <p class="hidden text-[#c33] text-xs mt-1" data-err="no_hp"></p>

            <p class="block font-semibold mt-4">Metode penerimaan</p>
            <div class="grid grid-cols-2 gap-2 mt-1">
                <label class="border border-brand px-3 py-2.5 cursor-pointer flex items-center gap-2">
                    <input type="radio" name="metode_terima" value="ambil" checked> Ambil di rumah
                </label>
                <label class="border border-brand px-3 py-2.5 cursor-pointer flex items-center gap-2">
                    <input type="radio" name="metode_terima" value="antar"> Antar (ongkir)
                </label>
            </div>
            <p class="hidden text-[#c33] text-xs mt-1" data-err="metode_terima"></p>

            <div id="blok-antar" class="hidden">
                <div class="bg-sand px-4 py-3 mt-3 text-sm">
                    Antar maks. 10 km, di luar itu dikirim lewat ekspedisi.
                    <a href="{{ $waPenjual }}" target="_blank" rel="noopener" class="text-brand font-semibold underline">Hubungi penjual</a>
                    untuk pengiriman di luar radius.
                </div>

                <label for="alamat" class="block font-semibold mt-4">Alamat lengkap</label>
                <textarea id="alamat" rows="3" placeholder="Tulis lengkap beserta patokan" class="w-full border border-sand bg-white px-3 py-2.5"></textarea>
                <p class="hidden text-[#c33] text-xs mt-1" data-err="alamat"></p>

                <label class="flex items-start gap-2 mt-3 text-sm cursor-pointer">
                    <input id="radius" type="checkbox" class="mt-1">
                    <span>Alamat saya dalam radius 10 km dari toko</span>
                </label>
                <p class="hidden text-[#c33] text-xs mt-1" data-err="radius"></p>
            </div>

            <p class="block font-semibold mt-4">Jadwal terima</p>
            @if ($tanggalTerima)
                <p class="text-sm mt-1">{{ $tanggalTerimaLabel }}</p>
                <label for="jam" class="block text-sm mt-2">Jam</label>
                <input id="jam" type="time" class="border border-sand bg-white px-3 py-2.5">
            @else
                <p class="text-sm text-[#c33] mt-1">Belum ada periode PO yang dibuka, jadwal terima belum tersedia.</p>
            @endif
            <p class="hidden text-[#c33] text-xs mt-1" data-err="jadwal_terima"></p>

            <p class="block font-semibold mt-4">Metode pembayaran</p>
            <div class="space-y-2 mt-1">
                <label class="border border-brand px-3 py-2.5 cursor-pointer flex items-start gap-2">
                    <input type="radio" name="metode_bayar" value="non_tunai" class="mt-1">
                   <span>Non-tunai (QRIS atau transfer {{ config('toko.bank.nama') ?: 'bank' }})<br>
                        <span class="text-muted text-xs">Bayar sebelum batas waktu, lalu unggah bukti pembayaran.</span></span>
                </label>
                <label class="border border-brand px-3 py-2.5 cursor-pointer flex items-start gap-2">
                    <input type="radio" name="metode_bayar" value="cod" class="mt-1">
                    <span>Bayar di tempat (COD)<br>
                        <span class="text-muted text-xs">Bayar saat pesanan diambil atau diantar.</span></span>
                </label>
            </div>
            <p class="hidden text-[#c33] text-xs mt-1" data-err="metode_bayar"></p>

            <button id="kirim" type="submit" class="btn w-full py-3.5 mt-6" @disabled(! ($po['dibuka'] ?? true) || ! $tanggalTerima)>
                Kirim pesanan
            </button>
            <p class="text-muted text-[13px] mt-3">
                Setelah pesanan terkirim, kamu mendapat kode pesanan untuk mengecek status dan, untuk non-tunai, mengunggah bukti pembayaran.
            </p>
        </form>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
  const K = window.keranjang;
  const CFG = {
    tanggalTerima: @json($tanggalTerima),
    idTarifAntar: @json($idTarifAntar),
  };
  const $ = id => document.getElementById(id);
  const rp = n => 'Rp ' + Number(n).toLocaleString('id-ID');
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const radio = nama => (document.querySelector(`input[name="${nama}"]:checked`) || {}).value || '';
  let hasil = null, seq = 0, timer = null, mengirim = false;

  /* ---------- pesan galat ---------- */
  function galat(pesan) {
    $('galat').textContent = pesan || '';
    $('galat').classList.toggle('hidden', !pesan);
  }
  function galatField(errors) {
    document.querySelectorAll('[data-err]').forEach(p => { p.textContent = ''; p.classList.add('hidden'); });
    const umum = [];
    Object.entries(errors).forEach(([k, v]) => {
      const msg = [].concat(v).join(' ');
      const el = document.querySelector(`[data-err="${k}"]`);
      if (el) { el.textContent = msg; el.classList.remove('hidden'); }
      else umum.push(msg);
    });
    galat(umum.join(' '));
  }

  /* ---------- ringkasan ---------- */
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
    $('nilai-ongkir').textContent = hasil
      ? (hasil.metode_terima === 'antar' ? rp(hasil.ongkir) : 'Rp 0 (ambil di rumah)')
      : '...';
    $('total').textContent = hasil ? rp(hasil.total_bayar) : '...';
  }

  async function segarkan() {
    const cart = K.getCart();
    if (!cart.length) { hasil = null; galat(''); render(); return; }
    const metode = radio('metode_terima') || 'ambil';
    if (metode === 'antar' && !CFG.idTarifAntar) {
      hasil = null;
      galat('Tarif antar belum tersedia. Silakan hubungi penjual atau pilih ambil di rumah.');
      render();
      return;
    }
    const ini = ++seq;
    try {
      const { ok, data } = await K.hitung(cart, metode, metode === 'antar' ? CFG.idTarifAntar : null);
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

  /* ---------- metode terima ---------- */
  function terapkanMetode() {
    const m = radio('metode_terima') || 'ambil';
    K.setMetode(m);
    $('blok-antar').classList.toggle('hidden', m !== 'antar');
    hasil = null; render();
    clearTimeout(timer); timer = setTimeout(segarkan, 150);
  }
  document.querySelectorAll('input[name="metode_terima"]').forEach(r => r.addEventListener('change', terapkanMetode));

  // pulihkan pilihan terakhir (disimpan di browser)
  const awal = K.getMetode();
  const rAwal = document.querySelector(`input[name="metode_terima"][value="${awal}"]`);
  if (rAwal) rAwal.checked = true;
  $('blok-antar').classList.toggle('hidden', (radio('metode_terima') || 'ambil') !== 'antar');

  /* ---------- validasi di browser (validasi sebenarnya tetap di server) ---------- */
  function validasi() {
    const e = {};
    if ($('nama_pelanggan').value.trim().length < 2) e.nama_pelanggan = 'Nama wajib diisi.';
    const hp = $('no_hp').value.replace(/[\s\-().]/g, '');
    if (!/^(\+62|62|0)8\d{8,12}$/.test(hp)) e.no_hp = 'Nomor HP tidak valid. Contoh: 081234567890.';
    const m = radio('metode_terima');
    if (!m) e.metode_terima = 'Pilih metode terima: ambil di rumah atau antar.';
    if (m === 'antar') {
      if ($('alamat').value.trim().length < 10) e.alamat = 'Alamat lengkap wajib diisi (minimal 10 karakter).';
      if (!$('radius').checked) e.radius = 'Centang untuk memastikan alamat berada dalam radius 10 km.';
    }
    if (!CFG.tanggalTerima) e.jadwal_terima = 'Belum ada jadwal terima.';
    else if (!$('jam').value) e.jadwal_terima = 'Pilih jam terima.';
    if (!radio('metode_bayar')) e.metode_bayar = 'Pilih metode pembayaran.';
    return e;
  }

  /* ---------- kirim pesanan ke POST /pesan ---------- */
  $('form-pesan').addEventListener('submit', async ev => {
    ev.preventDefault();
    if (mengirim) return;

    const cart = K.getCart();
    if (!cart.length) { galat('Keranjang masih kosong.'); return; }

    const err = validasi();
    galatField(err);
    if (Object.keys(err).length) return;

    const m = radio('metode_terima');
    const body = {
      nama_pelanggan: $('nama_pelanggan').value.trim(),
      no_hp: $('no_hp').value.trim(),
      metode_terima: m,
      jadwal_terima: `${CFG.tanggalTerima} ${$('jam').value}`,
      metode_bayar: radio('metode_bayar'),
      items: cart.map(i => ({ id_produk: i.id, jumlah: i.jumlah })),
    };
    if (m === 'antar') {
      body.alamat = $('alamat').value.trim();
      body.id_tarif = CFG.idTarifAntar;
    }

    mengirim = true;
    const tombol = $('kirim');
    const teks = tombol.textContent;
    tombol.disabled = true;
    tombol.textContent = 'Mengirim...';

    try {
      const r = await fetch('/pesan', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify(body),
      });
      const data = await r.json().catch(() => ({}));

      if (r.status === 201) {
        K.kosongkan();                       // kosongkan keranjang hanya setelah berhasil
        window.location.href = data.url_bayar;
        return;
      }
      if (r.status === 422) {
        galatField(data.errors || {});
        if (!data.errors) galat(data.message || 'Data pesanan tidak valid.');
      } else if (r.status === 429) {
        galat('Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.');
      } else {
        galat('Pesanan gagal dikirim. Coba lagi beberapa saat.');
      }
    } catch {
      galat('Tidak dapat terhubung ke server. Periksa koneksi lalu coba lagi.');
    }

    mengirim = false;
    tombol.disabled = false;
    tombol.textContent = teks;
  });

  render();
  segarkan();
});
</script>
@endpush