<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['slug' => 'users.manage', 'name' => 'Kelola User & Role', 'module' => 'rbac'],
            ['slug' => 'invitations.staff', 'name' => 'Undang Staff Internal', 'module' => 'rbac'],
            ['slug' => 'invitations.jamaah', 'name' => 'Undang Jamaah ke Portal', 'module' => 'rbac'],
            ['slug' => 'audit.view', 'name' => 'Lihat Log Audit', 'module' => 'audit'],
            ['slug' => 'catalog.manage', 'name' => 'Kelola Paket & Jadwal', 'module' => 'catalog'],
            ['slug' => 'destinations.manage', 'name' => 'Kelola Destinasi & Peta', 'module' => 'destinations'],
            ['slug' => 'spiritual.draft', 'name' => 'Susun Draft Konten Ibadah', 'module' => 'spiritual'],
            ['slug' => 'spiritual.review', 'name' => 'Tinjau & Setujui Konten Ibadah', 'module' => 'spiritual'],
            ['slug' => 'spiritual.publish', 'name' => 'Terbitkan Konten Ibadah', 'module' => 'spiritual'],
            ['slug' => 'leads.manage', 'name' => 'Kelola Konsultasi / Leads', 'module' => 'leads'],
            ['slug' => 'bookings.manage', 'name' => 'Kelola Booking & Pembayaran', 'module' => 'bookings'],
            ['slug' => 'portal.access', 'name' => 'Akses Portal Jamaah', 'module' => 'portal'],
            ['slug' => 'bookings.own', 'name' => 'Lihat Booking Sendiri', 'module' => 'portal'],
            ['slug' => 'documents.own', 'name' => 'Kelola Dokumen Sendiri', 'module' => 'portal'],
        ];

        $permissionMap = [];
        foreach ($permissions as $perm) {
            $permissionMap[$perm['slug']] = Permission::updateOrCreate(
                ['slug' => $perm['slug']],
                ['name' => $perm['name'], 'module' => $perm['module']]
            )->id;
        }

        $roles = [
            [
                'slug' => 'admin',
                'name' => 'Administrator',
                'description' => 'Akses penuh operasional, RBAC, dan audit log.',
                'is_staff' => true,
                'is_active' => true,
                'permissions' => array_keys($permissionMap),
            ],
            [
                'slug' => 'sales',
                'name' => 'Sales / Konsultan',
                'description' => 'Menangani leads, proposal, booking, dan undangan jamaah.',
                'is_staff' => true,
                'is_active' => true,
                'permissions' => ['leads.manage', 'bookings.manage', 'invitations.jamaah'],
            ],
            [
                'slug' => 'content_manager',
                'name' => 'Content Manager',
                'description' => 'Mengelola katalog paket, destinasi, dan draft konten ibadah.',
                'is_staff' => true,
                'is_active' => true,
                'permissions' => ['catalog.manage', 'destinations.manage', 'spiritual.draft'],
            ],
            [
                'slug' => 'reviewer',
                'name' => 'Reviewer / Pembimbing Ibadah',
                'description' => 'Meninjau, menyetujui, dan menerbitkan konten doa serta panduan manasik.',
                'is_staff' => true,
                'is_active' => true,
                'permissions' => ['spiritual.review', 'spiritual.publish'],
            ],
            [
                'slug' => 'jamaah',
                'name' => 'Jamaah',
                'description' => 'Akses portal jamaah untuk jadwal, tagihan, dan dokumen privat.',
                'is_staff' => false,
                'is_active' => true,
                'permissions' => ['portal.access', 'bookings.own', 'documents.own'],
            ],
            [
                'slug' => 'tour_leader',
                'name' => 'Tour Leader (Reserved P1)',
                'description' => 'Dicadangkan untuk fase P1 — dinonaktifkan selama MVP.',
                'is_staff' => true,
                'is_active' => false,
                'permissions' => [],
            ],
        ];

        foreach ($roles as $data) {
            $permSlugs = $data['permissions'];
            unset($data['permissions']);

            $role = Role::updateOrCreate(['slug' => $data['slug']], $data);
            $ids = collect($permSlugs)->map(fn(string $slug) => $permissionMap[$slug])->all();
            $role->permissions()->sync($ids);
        }
    }
}