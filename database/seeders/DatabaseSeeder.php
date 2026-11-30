<?php
namespace Database\Seeders;

use App\Models\{Account, Package, User, VendorProfile};
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => 'admin@cucuklampah.test'], ['name' => 'Admin', 'password' => 'password', 'role' => 'owner']);
        // akun demo - HAPUS / ganti password sebelum dipakai sungguhan
        User::firstOrCreate(['email' => 'foto@cucuklampah.test'], ['name' => 'Fotografer Demo', 'password' => 'password', 'role' => 'fotografer']);
        User::firstOrCreate(['email' => 'editor@cucuklampah.test'], ['name' => 'Editor Demo', 'password' => 'password', 'role' => 'editor_foto']);

        VendorProfile::firstOrCreate([], ['name' => 'Cucuk Lampah', 'tagline' => 'IJ Art Production', 'city' => 'Jakarta', 'signer_name' => 'Owner']);

        $coa = [
            ['1101', 'Kas', 'asset', 1], ['1102', 'Bank', 'asset', 1],
            ['1201', 'Piutang Usaha', 'asset', 0], ['1501', 'Peralatan Foto & Video', 'asset', 0], ['1502', 'Kendaraan', 'asset', 0], ['1503', 'Aset Tetap Lainnya', 'asset', 0],
            ['2101', 'Hutang Usaha', 'liability', 0], ['2102', 'Hutang Lainnya', 'liability', 0],
            ['3101', 'Modal Pemilik', 'equity', 0], ['3102', 'Prive', 'equity', 0],
            ['4101', 'Pendapatan Jasa', 'income', 0], ['4102', 'Pendapatan Lain-lain', 'income', 0],
            ['5101', 'Honor Freelance', 'expense', 0], ['5102', 'Fee Partner', 'expense', 0], ['5103', 'Transport & Akomodasi', 'expense', 0],
            ['5104', 'Operasional & Perlengkapan', 'expense', 0], ['5105', 'Marketing & Iklan', 'expense', 0], ['5106', 'Sewa Alat / Tempat', 'expense', 0],
            ['5107', 'Listrik, Internet & Server', 'expense', 0], ['5199', 'Beban Lain-lain', 'expense', 0],
        ];
        foreach ($coa as [$code, $name, $type, $cash]) {
            Account::firstOrCreate(['code' => $code], ['name' => $name, 'type' => $type, 'is_cash' => (bool) $cash]);
        }

        if (Package::count() === 0) {
            $pk = [
                ['1 Penari', 'penari', 500000, "Layanan penampilan 1 penari Cucuk Lampah"],
                ['2 Penari', 'penari', 1000000, "Layanan penampilan 2 penari Cucuk Lampah"],
                ['3 Penari', 'penari', 1500000, "Layanan penampilan 3 penari Cucuk Lampah"],
            ];
            foreach ($pk as $i => [$n, $c, $p, $items]) Package::create(['name' => $n, 'category' => $c, 'price' => $p, 'items' => $items, 'sort' => $i]);
        }
    }
}
