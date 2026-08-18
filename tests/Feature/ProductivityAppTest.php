<?php

namespace Tests\Feature;

use App\Models\ProductivityItem;
use App\Models\KanbanBoard;
use App\Models\KanbanCard;
use App\Models\KanbanList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductivityAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_guest_can_choose_user_or_admin_login_page(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('User')
            ->assertSee('Project Manager')
            ->assertSee('Admin')
            ->assertSee('Daftar sebagai user')
            ->assertDontSee('demo@fokusin.test')
            ->assertDontSee('admin@fokusin.test')
            ->assertDontSee('password');
    }

    public function test_guest_can_view_register_page(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Buat akun user')
            ->assertSee('Sudah punya akun? Login');
    }

    public function test_user_can_login_from_login_form(): void
    {
        $user = User::factory()->create([
            'email' => 'demo@fokusin.test',
            'password' => 'password',
            'role' => User::ROLE_USER,
        ]);

        $this->post('/login/user', [
            'login_email' => 'demo@fokusin.test',
            'login_password' => 'password',
        ])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_form_does_not_show_demo_credentials(): void
    {
        $this->get('/login/user')
            ->assertOk()
            ->assertDontSee('Akun demo')
            ->assertDontSee('demo@fokusin.test')
            ->assertDontSee('Password: password');
    }

    public function test_admin_can_login_from_admin_login_form(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@fokusin.test',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->post('/login/admin', [
            'login_email' => 'admin@fokusin.test',
            'login_password' => 'password',
        ])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_project_manager_can_login_from_project_manager_login_form(): void
    {
        $manager = User::factory()->create([
            'email' => 'manager@fokusin.test',
            'password' => 'password',
            'role' => User::ROLE_PROJECT_MANAGER,
        ]);

        $this->post('/login/project_manager', [
            'login_email' => 'manager@fokusin.test',
            'login_password' => 'password',
        ])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($manager);
    }

    public function test_user_account_cannot_login_from_admin_form(): void
    {
        User::factory()->create([
            'email' => 'demo@fokusin.test',
            'password' => 'password',
            'role' => User::ROLE_USER,
        ]);

        $this->post('/login/admin', [
            'login_email' => 'demo@fokusin.test',
            'login_password' => 'password',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_guest_can_register_from_registration_form(): void
    {
        $this->post('/register', [
            'register_name' => 'User Baru',
            'register_email' => 'baru@example.com',
            'register_password' => 'password123',
            'register_password_confirmation' => 'password123',
        ])
            ->assertRedirect('/');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'baru@example.com',
            'name' => 'User Baru',
            'role' => User::ROLE_USER,
        ]);
    }

    public function test_authenticated_user_can_view_dashboard(): void
    {
        $user = User::factory()->create();

        ProductivityItem::create([
            'user_id' => $user->id,
            'type' => 'task',
            'title' => 'Belajar CRUD',
            'priority' => 'medium',
        ]);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Ruang kerja user')
            ->assertSee('Modul produktivitas')
            ->assertSee('Belajar CRUD')
            ->assertSee('Laporan pribadi')
            ->assertDontSee('Pusat kendali utama');
    }

    public function test_user_can_open_each_productivity_module_page(): void
    {
        $user = User::factory()->create();

        $modules = [
            '/tools/todo' => 'To-do list berfungsi untuk mengatur urutan kerja',
            '/tools/habit' => 'Habit tracker berfungsi untuk membangun kedisiplinan harian',
            '/tools/planner' => 'Planner berfungsi untuk merencanakan jadwal',
            '/tools/reminder' => 'Reminder berfungsi untuk mencegah keterlambatan',
            '/tools/notes' => 'Catatan berfungsi untuk menyimpan informasi penting',
        ];

        foreach ($modules as $url => $expectedText) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee($expectedText)
                ->assertSee('Tambah');
        }
    }

    public function test_notes_module_uses_tinymce_editor_without_leaking_css(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/tools/notes')
            ->assertOk()
            ->assertSee('Editor catatan')
            ->assertSee('Tambah Catatan')
            ->assertSee('tinymce.min.js', false)
            ->assertSee('cdn.jsdelivr.net/npm/tinymce@8/tinymce.min.js', false)
            ->assertDontSee('cdn.tiny.cloud', false)
            ->assertSee('id="notes-form"', false)
            ->assertDontSee('.module-form {', false)
            ->assertDontSee('/* Module form improvements */', false);
    }

    public function test_user_can_open_kanban_board_and_default_lists_are_created(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/boards')
            ->assertOk()
            ->assertSee("{$user->name}'s Board")
            ->assertSee('Todo')
            ->assertSee('Doing')
            ->assertSee('Done')
            ->assertSee('js-add-card', false);

        $this->assertDatabaseHas('kanban_boards', [
            'user_id' => $user->id,
            'title' => "{$user->name}'s Board",
        ]);

        $this->assertDatabaseCount('kanban_lists', 3);
    }

    public function test_user_can_create_update_reorder_and_delete_kanban_card(): void
    {
        $user = User::factory()->create();
        $board = KanbanBoard::create(['user_id' => $user->id, 'title' => 'Board Test']);
        $todo = KanbanList::create(['board_id' => $board->id, 'title' => 'Todo', 'position' => 0]);
        $doing = KanbanList::create(['board_id' => $board->id, 'title' => 'Doing', 'position' => 1]);

        $createResponse = $this->actingAs($user)
            ->postJson('/kanban/cards', [
                'list_id' => $todo->id,
                'title' => 'Rancang landing page',
                'description' => 'Siapkan konten dan layout',
            ])
            ->assertOk()
            ->assertJsonPath('card.title', 'Rancang landing page');

        $cardId = $createResponse->json('card.id');

        $this->patchJson("/kanban/cards/{$cardId}", [
            'title' => 'Rancang halaman utama',
            'description' => 'Update deskripsi',
        ])
            ->assertOk()
            ->assertJsonPath('card.title', 'Rancang halaman utama');

        $this->postJson('/kanban/reorder', [
            'columns' => [
                ['list_id' => $todo->id, 'card_ids' => []],
                ['list_id' => $doing->id, 'card_ids' => [$cardId]],
            ],
        ])->assertOk();

        $this->assertDatabaseHas('kanban_cards', [
            'id' => $cardId,
            'list_id' => $doing->id,
            'position' => 0,
            'title' => 'Rancang halaman utama',
        ]);

        $this->deleteJson("/kanban/cards/{$cardId}")
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseMissing('kanban_cards', ['id' => $cardId]);
    }

    public function test_user_cannot_modify_another_users_kanban_card(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $board = KanbanBoard::create(['user_id' => $owner->id, 'title' => 'Board Owner']);
        $list = KanbanList::create(['board_id' => $board->id, 'title' => 'Todo', 'position' => 0]);
        $card = KanbanCard::create([
            'list_id' => $list->id,
            'created_by' => $owner->id,
            'title' => 'Private card',
            'position' => 0,
        ]);

        $this->actingAs($otherUser)
            ->patchJson("/kanban/cards/{$card->id}", [
                'title' => 'Diambil alih',
            ])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->postJson('/kanban/cards', [
                'list_id' => $list->id,
                'title' => 'Masuk board orang',
            ])
            ->assertForbidden();
    }

    public function test_admin_is_redirected_from_user_module_pages(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get('/tools/todo')
            ->assertRedirect('/');
    }

    public function test_project_manager_is_redirected_from_user_module_pages(): void
    {
        $manager = User::factory()->create(['role' => User::ROLE_PROJECT_MANAGER]);

        $this->actingAs($manager)
            ->get('/tools/todo')
            ->assertRedirect('/');
    }

    public function test_authenticated_user_can_create_productivity_item(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/items', [
                'type' => 'habit',
                'title' => 'Olahraga pagi',
                'description' => 'Jalan kaki 20 menit',
                'priority' => 'high',
                'due_at' => now()->addDay()->format('Y-m-d H:i:s'),
                'repeat_rule' => 'Setiap hari',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('productivity_items', [
            'user_id' => $user->id,
            'type' => 'habit',
            'title' => 'Olahraga pagi',
        ]);
    }

    public function test_authenticated_user_can_update_productivity_item(): void
    {
        $user = User::factory()->create();
        $item = ProductivityItem::create([
            'user_id' => $user->id,
            'type' => 'task',
            'title' => 'Judul lama',
            'priority' => 'medium',
        ]);

        $this->actingAs($user)
            ->put("/items/{$item->id}", [
                'type' => 'planner',
                'title' => 'Judul baru',
                'description' => 'Sudah diperbarui',
                'priority' => 'high',
                'due_at' => now()->addDay()->format('Y-m-d H:i:s'),
                'repeat_rule' => 'Mingguan',
            ])
            ->assertRedirect('/');

        $this->assertDatabaseHas('productivity_items', [
            'id' => $item->id,
            'type' => 'planner',
            'title' => 'Judul baru',
            'priority' => 'high',
            'repeat_rule' => 'Mingguan',
        ]);
    }

    public function test_user_cannot_toggle_productivity_item_status(): void
    {
        $user = User::factory()->create();
        $item = ProductivityItem::create([
            'user_id' => $user->id,
            'type' => 'task',
            'title' => 'Toggle item',
            'priority' => 'medium',
            'is_done' => false,
        ]);

        $this->actingAs($user)
            ->patch("/items/{$item->id}/toggle")
            ->assertForbidden();

        $item->refresh();

        $this->assertFalse($item->is_done);
        $this->assertNull($item->done_at);
    }

    public function test_user_dashboard_does_not_show_status_toggle_control(): void
    {
        $user = User::factory()->create();

        ProductivityItem::create([
            'user_id' => $user->id,
            'type' => 'task',
            'title' => 'Item tanpa toggle user',
            'priority' => 'medium',
            'is_done' => false,
        ]);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertDontSee('Ubah status')
            ->assertDontSee('/toggle');
    }

    public function test_authenticated_user_can_delete_productivity_item(): void
    {
        $user = User::factory()->create();
        $item = ProductivityItem::create([
            'user_id' => $user->id,
            'type' => 'note',
            'title' => 'Item hapus',
            'priority' => 'low',
        ]);

        $this->actingAs($user)
            ->delete("/items/{$item->id}")
            ->assertRedirect('/');

        $this->assertDatabaseMissing('productivity_items', [
            'id' => $item->id,
        ]);
    }

    public function test_admin_can_view_items_from_all_users(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        User::factory()->create(['role' => User::ROLE_PROJECT_MANAGER]);

        ProductivityItem::create([
            'user_id' => $user->id,
            'type' => 'task',
            'title' => 'Item milik user',
            'priority' => 'medium',
        ]);

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSee('Pusat kendali utama')
            ->assertSee('Tambah akun baru')
            ->assertSee('Hak akses')
            ->assertSee('Project Manager')
            ->assertSee('Tambah konten untuk user')
            ->assertSee('Pengguna platform')
            ->assertSee('Manajemen konten produktivitas')
            ->assertSee('Item milik user')
            ->assertDontSee('Ubah status');
    }

    public function test_admin_can_create_user_account(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post('/admin/users', [
                'name' => 'User Dibuat Admin',
                'email' => 'dibuat-admin@example.com',
                'role' => User::ROLE_PROJECT_MANAGER,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'name' => 'User Dibuat Admin',
            'email' => 'dibuat-admin@example.com',
            'role' => User::ROLE_PROJECT_MANAGER,
        ]);
    }

    public function test_project_manager_can_view_project_dashboard(): void
    {
        $manager = User::factory()->create(['role' => User::ROLE_PROJECT_MANAGER]);
        $member = User::factory()->create(['role' => User::ROLE_USER, 'name' => 'Anggota Tim']);

        ProductivityItem::create([
            'user_id' => $member->id,
            'type' => 'planner',
            'title' => 'Proyek dashboard',
            'priority' => 'medium',
            'repeat_rule' => 'Rp 5.000.000',
        ]);

        $this->actingAs($manager)
            ->get('/')
            ->assertOk()
            ->assertSee('Ruang kendali proyek')
            ->assertSee('Buat proyek')
            ->assertSee('Bagikan tugas')
            ->assertSee('Pemantauan perkembangan kerja')
            ->assertSee('Anggota Tim')
            ->assertDontSee('Tambah akun baru');
    }

    public function test_project_manager_can_assign_task_to_member(): void
    {
        $manager = User::factory()->create(['role' => User::ROLE_PROJECT_MANAGER]);
        $member = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($manager)
            ->post('/items', [
                'user_id' => $member->id,
                'type' => 'task',
                'title' => 'Tugas dari PM',
                'description' => 'Dibagikan dari dashboard project manager',
                'priority' => 'high',
                'due_at' => now()->addDay()->format('Y-m-d H:i:s'),
                'repeat_rule' => 'Proyek A',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('productivity_items', [
            'user_id' => $member->id,
            'title' => 'Tugas dari PM',
            'type' => 'task',
            'priority' => 'high',
        ]);
    }

    public function test_admin_can_create_productivity_item_for_user(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($admin)
            ->post('/items', [
                'user_id' => $user->id,
                'type' => 'task',
                'title' => 'Konten dari admin',
                'description' => 'Dibuat dari pusat kendali',
                'priority' => 'medium',
                'due_at' => now()->addDay()->format('Y-m-d H:i:s'),
                'repeat_rule' => null,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('productivity_items', [
            'user_id' => $user->id,
            'title' => 'Konten dari admin',
            'type' => 'task',
        ]);
    }
}
