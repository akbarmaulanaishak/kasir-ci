<?php
require_once __DIR__ . '/vendor/autoload.php';

use App\kasir;

$katalog = [
    ['nama' => 'Whopper Flame-Grilled', 'kategori' => 'Burgers', 'harga' => 58000, 'emoji' => '🍔', 'desc' => '100% daging sapi panggang api dengan sayuran segar'],
    ['nama' => 'Double Cheese Burger', 'kategori' => 'Burgers', 'harga' => 45000, 'emoji' => '🧀', 'desc' => 'Dua lapis daging sapi dengan keju cheddar meleleh'],
    ['nama' => 'Crispy Chicken Burger', 'kategori' => 'Burgers', 'harga' => 38000, 'emoji' => '🍗', 'desc' => 'Fillet ayam renyah dengan saus mayo spesial'],
    ['nama' => 'King French Fries (L)', 'kategori' => 'Sides', 'harga' => 22000, 'emoji' => '🍟', 'desc' => 'Kentang goreng renyah ukuran besar'],
    ['nama' => 'Onion Rings (8 pcs)', 'kategori' => 'Sides', 'harga' => 20000, 'emoji' => '🧅', 'desc' => 'Bawang bombay goreng tepung renyah'],
    ['nama' => 'Coca-Cola Regular', 'kategori' => 'Drinks', 'harga' => 14000, 'emoji' => '🥤', 'desc' => 'Minuman bersoda dingin menyegarkan'],
    ['nama' => 'Milo Float', 'kategori' => 'Drinks', 'harga' => 19000, 'emoji' => '🍨', 'desc' => 'Es cokelat Milo dengan topping es krim vanilla'],
    ['nama' => 'Chocolate Sundae', 'kategori' => 'Desserts', 'harga' => 15000, 'emoji' => '🍦', 'desc' => 'Es krim lembut dengan saus cokelat pekat'],
];

$struk = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $kasir = new kasir();
        $tipe = $_POST['tipe_pesanan'] ?? 'Dine In';
        $kasir->setTipePesanan($tipe);

        $qtys = $_POST['qty'] ?? [];
        foreach ($katalog as $index => $produk) {
            $jumlah = (int)($qtys[$index] ?? 0);
            if ($jumlah > 0) {
                $kasir->tambahItem($produk['nama'], $produk['harga'], $jumlah);
            }
        }

        if (empty($kasir->getKeranjang())) {
            throw new Exception("Keranjang masih kosong. Silakan pilih menu terlebih dahulu.");
        }

        $diskon = (float)($_POST['diskon'] ?? 0);
        // Bersihkan koma pada input nominal pembayaran sebelum dihitung PHP
        $bayarRaw = str_replace(',', '', $_POST['bayar'] ?? '0');
        $bayar = (float)$bayarRaw;

        $rincian = $kasir->hitungTotalAkhir($diskon);
        $kembalian = $kasir->prosesPembayaran($rincian['grand_total'], $bayar);

        $struk = [
            'antrean' => 'K-' . rand(101, 299),
            'tipe' => $kasir->getTipePesanan(),
            'waktu' => date('d M Y, H:i'),
            'items' => $kasir->getKeranjang(),
            'rincian' => $rincian,
            'bayar' => $bayar,
            'kembalian' => $kembalian
        ];
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Burger Kiosk POS — Kasir CI</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            body * { visibility: hidden; }
            #modal-struk, #modal-struk * { visibility: visible; }
            #modal-struk { position: absolute; left: 0; top: 0; width: 100%; background: white; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-[#F5EBDC] text-[#502314] min-h-screen font-sans">

    <!-- Top Header -->
    <header class="bg-[#502314] text-[#F5EBDC] px-6 py-4 shadow-md sticky top-0 z-20">
        <div class="max-w-6xl mx-auto flex flex-wrap justify-between items-center gap-3">
            <div class="flex items-center gap-3">
                <span class="text-3xl">🍔</span>
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-white">BURGER <span class="text-[#FF8732]">KIOSK POS</span></h1>
                    <p class="text-xs text-[#F5EBDC]/80">Self-Order & Cashier System</p>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto p-4 sm:p-6">
        <form method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Bagian Kiri: Kategori & Grid Menu -->
            <div class="lg:col-span-8 space-y-4">
                <div class="flex gap-2 overflow-x-auto pb-1">
                    <?php foreach (['All', 'Burgers', 'Sides', 'Drinks', 'Desserts'] as $idx => $cat): ?>
                    <button type="button" onclick="filterKategori('<?= $cat ?>', this)"
                        class="tab-btn px-4 py-2 rounded-full text-sm font-bold transition shadow-sm cursor-pointer <?= $idx === 0 ? 'bg-[#D62300] text-white' : 'bg-white text-[#502314] hover:bg-orange-100' ?>">
                        <?= $cat === 'All' ? 'Semua Menu' : $cat ?>
                    </button>
                    <?php endforeach; ?>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    <?php foreach ($katalog as $i => $item): ?>
                    <div class="menu-card bg-white rounded-2xl p-4 shadow-sm border-2 border-transparent hover:border-[#FF8732] transition flex flex-col justify-between" data-kategori="<?= $item['kategori'] ?>">
                        <div>
                            <span class="text-xs font-bold uppercase px-2.5 py-0.5 rounded-full bg-[#F5EBDC] text-[#502314]">
                                <?= htmlspecialchars($item['kategori']) ?>
                            </span>
                            <div class="text-5xl my-4 text-center select-none"><?= $item['emoji'] ?></div>
                            <h3 class="font-extrabold text-base text-[#502314] leading-snug"><?= htmlspecialchars($item['nama']) ?></h3>
                            <p class="text-xs text-stone-500 mt-1 line-clamp-2"><?= htmlspecialchars($item['desc']) ?></p>
                        </div>

                        <div class="mt-4 pt-3 border-t border-stone-100">
                            <p class="text-base font-extrabold text-[#D62300] mb-2">Rp <?= number_format($item['harga'], 0, '.', ',') ?></p>
                            <div class="flex items-center justify-between bg-[#F5EBDC]/60 rounded-xl p-1">
                                <button type="button" onclick="ubahQty(<?= $i ?>, -1)" class="w-8 h-8 rounded-lg bg-white hover:bg-stone-200 font-extrabold text-lg text-[#502314] shadow-xs cursor-pointer">-</button>
                                <input type="number" id="qty-<?= $i ?>" name="qty[<?= $i ?>]"
                                    value="<?= (!$struk && isset($_POST['qty'][$i])) ? (int)$_POST['qty'][$i] : 0 ?>"
                                    min="0" data-nama="<?= htmlspecialchars($item['nama']) ?>" data-harga="<?= $item['harga'] ?>"
                                    onchange="updateKeranjang()"
                                    class="w-12 text-center bg-transparent font-extrabold text-base text-[#502314] focus:outline-none">
                                <button type="button" onclick="ubahQty(<?= $i ?>, 1)" class="w-8 h-8 rounded-lg bg-[#D62300] hover:bg-red-700 font-extrabold text-lg text-white shadow-xs cursor-pointer">+</button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Bagian Kanan: Panel Pesanan (My Order) -->
            <div class="lg:col-span-4 space-y-4 lg:sticky lg:top-24">
                <div class="bg-white rounded-2xl p-5 shadow-md border border-stone-200">
                    <h2 class="text-lg font-extrabold text-[#502314] border-b border-stone-200 pb-3 mb-4">Pesanan Saya</h2>

                    <!-- Pilihan Dine In / Take Away -->
                    <div class="grid grid-cols-2 gap-2 mb-4">
                        <?php $selectedTipe = $_POST['tipe_pesanan'] ?? 'Dine In'; ?>
                        <label class="cursor-pointer">
                            <input type="radio" name="tipe_pesanan" value="Dine In" class="peer hidden" <?= $selectedTipe === 'Dine In' ? 'checked' : '' ?>>
                            <div class="text-center py-2 px-3 rounded-xl border-2 border-stone-200 font-bold text-xs peer-checked:border-[#D62300] peer-checked:bg-red-50 peer-checked:text-[#D62300] transition">
                                🍽️ Dine In
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="tipe_pesanan" value="Take Away" class="peer hidden" <?= $selectedTipe === 'Take Away' ? 'checked' : '' ?>>
                            <div class="text-center py-2 px-3 rounded-xl border-2 border-stone-200 font-bold text-xs peer-checked:border-[#D62300] peer-checked:bg-red-50 peer-checked:text-[#D62300] transition">
                                🛍️ Take Away
                            </div>
                        </label>
                    </div>

                    <!-- Daftar Item Terpilih -->
                    <div id="live-cart-list" class="space-y-2 max-h-44 overflow-y-auto mb-4 text-xs border-b border-stone-200 pb-3">
                        <p class="text-stone-400 italic text-center py-3">Belum ada menu dipilih</p>
                    </div>

                    <!-- Rincian Harga -->
                    <div class="space-y-1.5 text-sm mb-4">
                        <div class="flex justify-between text-stone-600">
                            <span>Subtotal</span>
                            <span id="est-subtotal" class="font-semibold">Rp 0</span>
                        </div>
                        <div class="flex justify-between text-stone-600">
                            <span>Diskon Kupon</span>
                            <span id="est-diskon" class="text-emerald-600 font-semibold">-Rp 0</span>
                        </div>
                        <div class="flex justify-between text-stone-600">
                            <span>PPN Restoran (11%)</span>
                            <span id="est-pajak" class="font-semibold">Rp 0</span>
                        </div>
                        <div class="flex justify-between font-extrabold text-lg text-[#502314] pt-2 border-t border-stone-200">
                            <span>Total Bayar</span>
                            <span id="est-total" class="text-[#D62300]">Rp 0</span>
                        </div>
                    </div>

                    <!-- Input Kupon & Uang Tunai -->
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-stone-600 mb-1">Kode / Diskon Kupon (%)</label>
                            <input type="number" id="input-diskon" name="diskon" value="<?= (!$struk && isset($_POST['diskon'])) ? htmlspecialchars($_POST['diskon']) : 0 ?>" min="0" max="100" oninput="updateKeranjang()" class="w-full border border-stone-300 rounded-xl px-3 py-2 text-sm font-semibold focus:outline-none focus:border-[#D62300]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-stone-600 mb-1">Nominal Pembayaran (Rp)</label>
                            <input type="text" inputmode="numeric" id="input-bayar" name="bayar"
                                value="<?= (!$struk && isset($_POST['bayar'])) ? htmlspecialchars($_POST['bayar']) : '' ?>"
                                placeholder="Contoh: 100,000" required
                                oninput="formatInputRibuan(this)"
                                class="w-full border border-stone-300 rounded-xl px-3 py-2 text-sm font-semibold focus:outline-none focus:border-[#D62300]">
                        </div>
                        <button type="submit" class="w-full bg-[#D62300] hover:bg-red-700 text-white font-extrabold py-3 rounded-xl shadow transition cursor-pointer tracking-wide">
                            BAYAR & CETAK NOMOR ANTREAN
                        </button>
                    </div>
                </div>

                <!-- Pesan Error -->
                <?php if ($error): ?>
                <div class="bg-red-100 border-l-4 border-[#D62300] text-[#502314] p-4 rounded-xl text-xs font-semibold">
                    ⚠️ <?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>
            </div>

        </form>
    </main>

    <!-- MODAL POP-UP STRUK DI TENGAH LAYAR -->
    <?php if ($struk): ?>
    <div id="modal-struk" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
        <div class="bg-white w-full max-w-sm rounded-3xl shadow-2xl overflow-hidden">
            
            <!-- Header Modal Sukses -->
            <div class="bg-[#502314] text-white text-center py-4 px-5">
                <span class="inline-block bg-emerald-500 text-white text-[11px] font-bold px-3 py-0.5 rounded-full uppercase tracking-wider mb-1">
                    ✓ Pembayaran Berhasil
                </span>
                <p class="text-xs text-[#F5EBDC]/80">Silakan ambil struk & tunggu nomor antrean</p>
            </div>

            <!-- Isi Struk -->
            <div class="p-6 font-mono text-xs">
                <div class="text-center border-b-2 border-dashed border-stone-300 pb-4 mb-4">
                    <p class="text-[11px] uppercase tracking-widest text-stone-400">Nomor Antrean</p>
                    <p class="text-4xl font-black text-[#D62300] my-1"><?= $struk['antrean'] ?></p>
                    <span class="inline-block bg-[#F5EBDC] text-[#502314] border border-[#502314]/20 px-3 py-0.5 rounded-full text-[11px] font-bold">
                        <?= htmlspecialchars($struk['tipe']) ?>
                    </span>
                    <p class="text-stone-400 mt-2 text-[11px]"><?= $struk['waktu'] ?></p>
                </div>

                <div class="space-y-1.5 border-b-2 border-dashed border-stone-300 pb-4 mb-4 max-h-40 overflow-y-auto">
                    <?php foreach ($struk['items'] as $it): ?>
                    <div class="flex justify-between">
                        <span><?= htmlspecialchars($it['nama']) ?> <strong>x<?= $it['qty'] ?></strong></span>
                        <span>Rp <?= number_format($it['subtotal'], 0, '.', ',') ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="space-y-1.5">
                    <div class="flex justify-between text-stone-500">
                        <span>Subtotal</span>
                        <span>Rp <?= number_format($struk['rincian']['subtotal'], 0, '.', ',') ?></span>
                    </div>
                    <div class="flex justify-between text-emerald-600">
                        <span>Diskon Kupon</span>
                        <span>-Rp <?= number_format($struk['rincian']['diskon'], 0, '.', ',') ?></span>
                    </div>
                    <div class="flex justify-between text-stone-500">
                        <span>PPN (11%)</span>
                        <span>Rp <?= number_format($struk['rincian']['pajak'], 0, '.', ',') ?></span>
                    </div>
                    <div class="flex justify-between font-bold text-sm text-[#502314] pt-2 border-t border-stone-200">
                        <span>TOTAL BAYAR</span>
                        <span>Rp <?= number_format($struk['rincian']['grand_total'], 0, '.', ',') ?></span>
                    </div>
                    <div class="flex justify-between pt-1">
                        <span>Tunai</span>
                        <span>Rp <?= number_format($struk['bayar'], 0, '.', ',') ?></span>
                    </div>
                    <div class="flex justify-between font-bold text-sm text-[#D62300]">
                        <span>Kembalian</span>
                        <span>Rp <?= number_format($struk['kembalian'], 0, '.', ',') ?></span>
                    </div>
                </div>

                <!-- Tombol Aksi Modal -->
                <div class="mt-6 grid grid-cols-2 gap-2.5 font-sans no-print">
                    <button type="button" onclick="window.print()" class="py-2.5 px-4 rounded-xl border-2 border-[#502314] text-[#502314] font-bold text-xs hover:bg-stone-100 transition cursor-pointer">
                        🖨️ Cetak Struk
                    </button>
                    <button type="button" onclick="tutupModal()" class="py-2.5 px-4 rounded-xl bg-[#D62300] text-white font-bold text-xs hover:bg-red-700 transition cursor-pointer">
                        Pesanan Baru
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function formatRupiah(angka) {
            return 'Rp ' + Math.round(angka).toLocaleString('en-US');
        }

        function formatInputRibuan(input) {
            let angka = input.value.replace(/[^0-9]/g, '');
            input.value = angka ? parseInt(angka, 10).toLocaleString('en-US') : '';
        }

        function tutupModal() {
            const modal = document.getElementById('modal-struk');
            if (modal) modal.remove();
        }

        function filterKategori(kategori, btn) {
            document.querySelectorAll('.tab-btn').forEach(b => {
                b.classList.remove('bg-[#D62300]', 'text-white');
                b.classList.add('bg-white', 'text-[#502314]');
            });
            btn.classList.remove('bg-white', 'text-[#502314]');
            btn.classList.add('bg-[#D62300]', 'text-white');

            document.querySelectorAll('.menu-card').forEach(card => {
                if (kategori === 'All' || card.dataset.kategori === kategori) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        function ubahQty(index, delta) {
            const input = document.getElementById('qty-' + index);
            let nilai = parseInt(input.value || 0) + delta;
            if (nilai < 0) nilai = 0;
            input.value = nilai;
            updateKeranjang();
        }

        function updateKeranjang() {
            let subtotal = 0;
            let htmlList = '';

            document.querySelectorAll('input[id^="qty-"]').forEach(el => {
                const qty = parseInt(el.value || 0);
                const harga = parseFloat(el.dataset.harga || 0);
                const nama = el.dataset.nama;
                if (qty > 0) {
                    const sub = qty * harga;
                    subtotal += sub;
                    htmlList += `
                        <div class="flex justify-between items-center bg-[#F5EBDC]/50 px-2.5 py-1.5 rounded-lg">
                            <span class="font-bold text-[#502314]">${nama} <span class="text-[#D62300]">x${qty}</span></span>
                            <span class="font-semibold">${formatRupiah(sub)}</span>
                        </div>
                    `;
                }
            });

            const cartContainer = document.getElementById('live-cart-list');
            cartContainer.innerHTML = htmlList || '<p class="text-stone-400 italic text-center py-3">Belum ada menu dipilih</p>';

            const diskonPersen = Math.min(100, Math.max(0, parseFloat(document.getElementById('input-diskon').value || 0)));
            const nominalDiskon = subtotal * (diskonPersen / 100);
            const setelahDiskon = subtotal - nominalDiskon;
            const pajak = setelahDiskon * 0.11;
            const grandTotal = setelahDiskon + pajak;

            document.getElementById('est-subtotal').innerText = formatRupiah(subtotal);
            document.getElementById('est-diskon').innerText = '-' + formatRupiah(nominalDiskon);
            document.getElementById('est-pajak').innerText = formatRupiah(pajak);
            document.getElementById('est-total').innerText = formatRupiah(grandTotal);
        }

        updateKeranjang();
    </script>
</body>
</html>