<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed 3 tài khoản demo cố định theo nhánh + 5 tài khoản sinh viên Việt Nam mẫu.
     */
    public function run(): void
    {
        $passwordHash = Hash::make('password');

        $users = [
            [
                'name' => 'Nguyễn Minh Khôi',
                'email' => 'fe@hackmate.vn',
                'preferred_role' => 'frontend',
            ],
            [
                'name' => 'Lê Quang Huy',
                'email' => 'be@hackmate.vn',
                'preferred_role' => 'backend',
            ],
            [
                'name' => 'Hoàng Anh Tú',
                'email' => 'db@hackmate.vn',
                'preferred_role' => 'db_security',
            ],
            [
                'name' => 'Phạm Ngọc Ánh',
                'email' => 'anh.pham@hackmate.vn',
                'preferred_role' => 'frontend',
            ],
            [
                'name' => 'Võ Hoàng Nam',
                'email' => 'nam.vo@hackmate.vn',
                'preferred_role' => 'backend',
            ],
            [
                'name' => 'Bùi Anh Đức',
                'email' => 'duc.bui@hackmate.vn',
                'preferred_role' => 'db_security',
            ],
            [
                'name' => 'Trần Thảo Linh',
                'email' => 'linh.tran@hackmate.vn',
                'preferred_role' => 'frontend',
            ],
            [
                'name' => 'Huỳnh Gia Khang',
                'email' => 'khang.huynh@hackmate.vn',
                'preferred_role' => 'backend',
            ],
        ];

        foreach ($users as $item) {
            User::updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'password' => $passwordHash,
                    'preferred_role' => $item['preferred_role'],
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
