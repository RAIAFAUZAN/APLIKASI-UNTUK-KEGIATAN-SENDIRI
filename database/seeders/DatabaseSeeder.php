<?php

namespace Database\Seeders;

use App\Models\ProductivityItem;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'demo@fokusin.test'],
            [
                'name' => 'Demo Fokusin',
                'password' => Hash::make('password'),
                'role' => User::ROLE_USER,
            ],
        );

        User::updateOrCreate(
            ['email' => 'admin@fokusin.test'],
            [
                'name' => 'Admin Fokusin',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
            ],
        );

        User::updateOrCreate(
            ['email' => 'manager@fokusin.test'],
            [
                'name' => 'Project Manager Fokusin',
                'password' => Hash::make('password'),
                'role' => User::ROLE_PROJECT_MANAGER,
            ],
        );

        $samples = [
            ['task', 'Selesaikan tugas Laravel', 'Rapikan CRUD dan pastikan halaman bisa dipakai.', 'high', now()->addHours(3), null],
            ['habit', 'Minum air 8 gelas', 'Catat progres harian sebagai habit sederhana.', 'medium', now()->endOfDay(), 'Setiap hari'],
            ['planner', 'Rencana belajar minggu ini', 'Atur blok belajar, istirahat, dan review.', 'medium', now()->addDay()->setTime(9, 0), 'Mingguan'],
            ['reminder', 'Kumpulkan laporan jumlah', 'Cek jumlah task, habit, reminder, planner, dan catatan.', 'high', now()->addDay()->setTime(15, 30), null],
            ['note', 'Ide fitur berikutnya', 'Tambahkan kategori warna, pencarian cepat, dan mode fokus.', 'low', null, null],
        ];

        foreach ($samples as [$type, $title, $description, $priority, $dueAt, $repeatRule]) {
            ProductivityItem::updateOrCreate(
                ['user_id' => $user->id, 'title' => $title],
                [
                    'type' => $type,
                    'description' => $description,
                    'priority' => $priority,
                    'due_at' => $dueAt,
                    'repeat_rule' => $repeatRule,
                    'is_done' => false,
                ],
            );
        }

        User::updateOrCreate(['email' => 'test@example.com'], [
            'name' => 'Test User',
            'password' => Hash::make('password'),
            'role' => User::ROLE_USER,
        ]);
    }
}
