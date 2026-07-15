<?php

namespace Database\Seeders;

use App\Models\Budget;
use App\Models\Category;
use App\Models\CompanyBalance;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Staff', 'slug' => Role::STAFF, 'description' => 'Pembuat pengajuan transaksi'],
            ['name' => 'Supervisor (SPV)', 'slug' => Role::SPV, 'description' => 'Approver level 1'],
            ['name' => 'Manager', 'slug' => Role::MANAGER, 'description' => 'Approver level 2'],
            ['name' => 'Direktur', 'slug' => Role::DIRECTOR, 'description' => 'Approver level 3 / PO Produk'],
            ['name' => 'Finance', 'slug' => Role::FINANCE, 'description' => 'Validasi saldo & pembayaran'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['slug' => $role['slug']], $role);
        }

        $users = [
            ['name' => 'Staff Demo', 'email' => 'staff@test.com', 'role' => Role::STAFF],
            ['name' => 'SPV Demo', 'email' => 'spv@test.com', 'role' => Role::SPV],
            ['name' => 'Manager Demo', 'email' => 'manager@test.com', 'role' => Role::MANAGER],
            ['name' => 'Direktur Demo', 'email' => 'direktur@test.com', 'role' => Role::DIRECTOR],
            ['name' => 'Finance Demo', 'email' => 'finance@test.com', 'role' => Role::FINANCE],
        ];

        foreach ($users as $data) {
            $role = Role::where('slug', $data['role'])->first();
            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'role_id' => $role->id,
                    'email_verified_at' => now(),
                ]
            );
        }

        $categories = [
            [
                'name' => 'PO Produk',
                'slug' => 'po-produk',
                'is_po_product' => true,
                'description' => 'Purchase Order Produk — langsung ke Direktur',
                'budget' => 100_000_000,
            ],
            [
                'name' => 'Operasional',
                'slug' => 'operasional',
                'is_po_product' => false,
                'description' => 'Biaya operasional harian',
                'budget' => 50_000_000,
            ],
            [
                'name' => 'Perjalanan Dinas',
                'slug' => 'perjalanan-dinas',
                'is_po_product' => false,
                'description' => 'Biaya perjalanan dinas karyawan',
                'budget' => 30_000_000,
            ],
            [
                'name' => 'Marketing',
                'slug' => 'marketing',
                'is_po_product' => false,
                'description' => 'Biaya pemasaran dan promosi',
                'budget' => 40_000_000,
            ],
            [
                'name' => 'Maintenance',
                'slug' => 'maintenance',
                'is_po_product' => false,
                'description' => 'Perawatan aset dan fasilitas',
                'budget' => 25_000_000,
            ],
        ];

        $year = (int) now()->year;

        foreach ($categories as $cat) {
            $category = Category::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'is_po_product' => $cat['is_po_product'],
                    'description' => $cat['description'],
                    'is_active' => true,
                ]
            );

            Budget::updateOrCreate(
                ['category_id' => $category->id, 'period_year' => $year],
                [
                    'amount' => $cat['budget'],
                    'used_amount' => 0,
                    'is_active' => true,
                ]
            );
        }

        CompanyBalance::updateOrCreate(
            ['id' => 1],
            [
                'amount' => 200_000_000,
                'description' => 'Saldo Kas Perusahaan',
            ]
        );
    }
}
