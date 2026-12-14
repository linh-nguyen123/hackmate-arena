<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed 2 tài khoản demo (fe@, be@) và 2 tài khoản mẫu cho Bảng xếp hạng.
     */
    public function run(): void
    {
        $passwordHash = Hash::make('password');

        $users = [
            [
                'name' => 'Nguyễn Minh Khôi',
                'email' => 'fe@hackmate.vn',
            ],
            [
                'name' => 'Lê Quang Huy',
                'email' => 'be@hackmate.vn',
            ],
            [
                'name' => 'Phạm Ngọc Ánh',
                'email' => 'anh.pham@hackmate.vn',
            ],
            [
                'name' => 'Võ Hoàng Nam',
                'email' => 'nam.vo@hackmate.vn',
            ],
        ];

        foreach ($users as $item) {
            User::updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'password' => $passwordHash,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
