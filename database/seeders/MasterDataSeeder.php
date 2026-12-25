<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Department;
use App\Models\DocumentCategory;
use App\Models\Position;
use App\Models\Product;
use App\Models\SalaryComponent;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    /**
     * Seed starter master data (excluding official tax/BPJS rates supplied by user).
     */
    public function run(): void
    {
        foreach (['Operasional', 'Keuangan', 'Gudang', 'HR & Umum'] as $name) {
            Department::updateOrCreate(['name' => $name]);
        }

        foreach (['Direktur', 'Manajer', 'Staff', 'Operator Gudang'] as $name) {
            Position::updateOrCreate(['name' => $name]);
        }

        $components = [
            ['name' => 'Tunjangan Transport', 'type' => 'earning', 'is_taxable' => true],
            ['name' => 'Tunjangan Makan', 'type' => 'earning', 'is_taxable' => true],
            ['name' => 'Potongan Koperasi', 'type' => 'deduction', 'is_taxable' => false],
        ];
        foreach ($components as $component) {
            SalaryComponent::updateOrCreate(
                ['name' => $component['name']],
                ['type' => $component['type'], 'is_taxable' => $component['is_taxable']],
            );
        }

        $categories = [
            ['name' => 'Slip Gaji', 'retention_years' => 5],
            ['name' => 'Invoice', 'retention_years' => 10],
            ['name' => 'Kontrak Karyawan', 'retention_years' => 10],
            ['name' => 'Dokumen Operasional', 'retention_years' => 5],
        ];
        foreach ($categories as $category) {
            DocumentCategory::updateOrCreate(
                ['name' => $category['name']],
                ['retention_years' => $category['retention_years']],
            );
        }

        Supplier::firstOrCreate(['name' => 'PT Sumber Bahan Utama'], ['phone' => '021-5550101']);
        Supplier::firstOrCreate(['name' => 'CV Mitra Logistik'], ['phone' => '021-5550202']);

        $products = [
            ['sku' => 'SKU-001', 'name' => 'Kertas A4 80gr', 'unit' => 'rim', 'price' => '55000.00', 'min_stock' => 20],
            ['sku' => 'SKU-002', 'name' => 'Tinta Printer Hitam', 'unit' => 'botol', 'price' => '95000.00', 'min_stock' => 10],
            ['sku' => 'SKU-003', 'name' => 'Kardus Packing Medium', 'unit' => 'pcs', 'price' => '12000.00', 'min_stock' => 50],
        ];
        foreach ($products as $product) {
            Product::updateOrCreate(['sku' => $product['sku']], $product);
        }

        Customer::firstOrCreate(
            ['name' => 'PT Maju Bersama'],
            [
                'email' => 'finance@majubersama.test',
                'address' => 'Jl. Sudirman No. 10, Jakarta',
                'npwp' => '012345678901000',
            ],
        );
    }
}
