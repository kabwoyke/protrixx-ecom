<?php

use App\Domain\Customers\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(fn () => $this->seed(RoleSeeder::class));

it('sends guests to the admin login', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('lets owners and staff into the panel', function (Role $role) {
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user)->get('/admin')->assertOk();
})->with(Role::cases());

it('keeps customers out of the panel', function () {
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
});
