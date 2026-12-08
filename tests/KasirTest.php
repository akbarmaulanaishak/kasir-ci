<?php

use PHPUnit\Framework\TestCase;
use App\kasir;

class KasirTest extends TestCase
{
    private kasir $kasir;

    protected function setUp(): void
    {
        $this->kasir = new kasir();
    }

    public function testTambahItemDanHitungSubtotal(): void
    {
        $this->kasir->tambahItem('Whopper Jr', 45000, 2);
        $this->kasir->tambahItem('French Fries', 18000, 1);

        $this->assertCount(2, $this->kasir->getKeranjang());
        $this->assertEquals(108000, $this->kasir->hitungSubtotal());
    }

    public function testValidasiInputItemTidakValid(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->kasir->tambahItem('Burger', -5000, 1);
    }

    public function testSetTipePesananValidDanInvalid(): void
    {
        $this->kasir->setTipePesanan('Take Away');
        $this->assertEquals('Take Away', $this->kasir->getTipePesanan());

        $this->expectException(InvalidArgumentException::class);
        $this->kasir->setTipePesanan('Delivery');
    }

    public function testHitungTotalDenganDiskonDanPajak(): void
    {
        $this->kasir->tambahItem('Cheese Whopper', 50000, 2);
        $hasil = $this->kasir->hitungTotalAkhir(10);

        $this->assertEquals(100000, $hasil['subtotal']);
        $this->assertEquals(10000, $hasil['diskon']);
        $this->assertEquals(9900, $hasil['pajak']);
        $this->assertEquals(99900, $hasil['grand_total']);
    }

    public function testValidasiDiskonMelebihiBatas(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->kasir->hitungTotalAkhir(150);
    }

    public function testProsesPembayaranBerhasil(): void
    {
        $kembalian = $this->kasir->prosesPembayaran(99900, 100000);
        $this->assertEquals(100, $kembalian);
    }

    public function testProsesPembayaranUangKurang(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->kasir->prosesPembayaran(50000, 45000);
    }
}