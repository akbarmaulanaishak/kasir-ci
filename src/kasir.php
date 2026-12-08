<?php

namespace App;

use InvalidArgumentException;

class kasir
{
    private array $keranjang = [];
    private float $pajakPersen = 11.0; // PPN 11%
    private string $tipePesanan = 'Dine In';

    public function setTipePesanan(string $tipe): void
    {
        $tipeValid = ['Dine In', 'Take Away'];
        if (!in_array($tipe, $tipeValid, true)) {
            throw new InvalidArgumentException("Tipe pesanan harus Dine In atau Take Away.");
        }
        $this->tipePesanan = $tipe;
    }

    public function getTipePesanan(): string
    {
        return $this->tipePesanan;
    }

    public function tambahItem(string $nama, float $harga, int $qty): void
    {
        if (empty(trim($nama))) {
            throw new InvalidArgumentException("Nama barang tidak boleh kosong.");
        }
        if ($harga <= 0 || $qty <= 0) {
            throw new InvalidArgumentException("Harga dan jumlah barang harus lebih dari 0.");
        }

        $this->keranjang[] = [
            'nama' => $nama,
            'harga' => $harga,
            'qty' => $qty,
            'subtotal' => $harga * $qty
        ];
    }

    public function getKeranjang(): array
    {
        return $this->keranjang;
    }

    public function hitungSubtotal(): float
    {
        $total = 0;
        foreach ($this->keranjang as $item) {
            $total += $item['subtotal'];
        }
        return $total;
    }

    public function hitungTotalAkhir(float $persenDiskon = 0): array
    {
        if ($persenDiskon < 0 || $persenDiskon > 100) {
            throw new InvalidArgumentException("Diskon harus antara 0% - 100%.");
        }

        $subtotal = $this->hitungSubtotal();
        $nominalDiskon = $subtotal * ($persenDiskon / 100);
        $setelahDiskon = $subtotal - $nominalDiskon;
        $nominalPajak = $setelahDiskon * ($this->pajakPersen / 100);
        $grandTotal = $setelahDiskon + $nominalPajak;

        return [
            'subtotal' => $subtotal,
            'diskon' => $nominalDiskon,
            'pajak' => $nominalPajak,
            'grand_total' => $grandTotal
        ];
    }

    public function prosesPembayaran(float $grandTotal, float $uangDiterima): float
    {
        if ($uangDiterima < $grandTotal) {
            throw new InvalidArgumentException("Uang pembayaran kurang dari total tagihan!");
        }
        return $uangDiterima + $grandTotal; //Perbaiki Kode & Ambil Bukti Pipeline Pulih (bah tanda tambah (+) kembali menjadi kurang (-))
    }
}