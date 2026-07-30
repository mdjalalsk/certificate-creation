<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('guests are redirected to the login page', function () {
    $this->get(route('users.index'))->assertRedirect(route('login'));
});

test('non-admins cannot view the users index', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('users.index'))->assertForbidden();
});

test('admins can view the users index', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->count(3)->create();

    $response = $this->actingAs($admin)->get(route('users.index'));

    $response->assertOk();
});

test('admins can view a user profile', function () {
    $admin = User::factory()->admin()->create();
    $employee = User::factory()->create(['name' => 'Profile Target']);

    $response = $this->actingAs($admin)->get(route('users.show', $employee));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('users/show')
        ->where('user.name', 'Profile Target')
        ->has('certificates')
    );
});

test('non-admins cannot view a user profile', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($user)->get(route('users.show', $other))->assertForbidden();
});

test('the users index can be searched by name, email, or department', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->create(['name' => 'Jane Searchable', 'department' => 'Finance']);
    User::factory()->create(['name' => 'Someone Else', 'department' => 'IT']);

    $response = $this->actingAs($admin)->get(route('users.index', ['search' => 'Searchable']));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('users/index')
        ->where('users.data.0.name', 'Jane Searchable')
        ->has('users.data', 1)
    );
});

test('admins can create a user', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'New Employee',
        'email' => 'new.employee@example.com',
        'phone' => '01234567890',
        'department' => 'IT',
        'status' => 'active',
        'password' => 'password123',
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect(route('users.index'));

    $this->assertDatabaseHas('users', [
        'email' => 'new.employee@example.com',
        'department' => 'IT',
        'status' => 'active',
        'role' => 'user',
    ]);
});

test('creating a user with an avatar stores the file on the public disk', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'Avatar Employee',
        'email' => 'avatar.employee@example.com',
        'department' => 'IT',
        'status' => 'active',
        'password' => 'password123',
        'avatar' => UploadedFile::fake()->image('avatar.jpg'),
    ])->assertSessionHasNoErrors();

    $user = User::where('email', 'avatar.employee@example.com')->firstOrFail();

    expect($user->avatar_path)->not->toBeNull();
    Storage::disk('public')->assertExists($user->avatar_path);
});

test('creating a user requires the core fields', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post(route('users.store'), []);

    $response->assertSessionHasErrors(['name', 'email', 'department', 'status', 'password']);
});

test('non-admins cannot create users', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('users.store'), [
        'name' => 'Nope',
        'email' => 'nope@example.com',
        'department' => 'IT',
        'status' => 'active',
        'password' => 'password123',
    ])->assertForbidden();
});

test('admins can update a user without changing the password', function () {
    $admin = User::factory()->admin()->create();
    $employee = User::factory()->create(['name' => 'Old Name']);
    $originalPasswordHash = $employee->password;

    $response = $this->actingAs($admin)->put(route('users.update', $employee), [
        'name' => 'Updated Name',
        'email' => $employee->email,
        'phone' => $employee->phone,
        'department' => $employee->department,
        'status' => 'inactive',
        'password' => '',
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect(route('users.index'));

    $employee->refresh();
    expect($employee->name)->toBe('Updated Name');
    expect($employee->status)->toBe('inactive');
    expect($employee->password)->toBe($originalPasswordHash);
});

test('admins can delete a user', function () {
    $admin = User::factory()->admin()->create();
    $employee = User::factory()->create();

    $response = $this->actingAs($admin)->delete(route('users.destroy', $employee));

    $response->assertRedirect(route('users.index'));
    $this->assertDatabaseMissing('users', ['id' => $employee->id]);
});

test('admins cannot delete their own account from user management', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->delete(route('users.destroy', $admin))->assertForbidden();

    $this->assertDatabaseHas('users', ['id' => $admin->id]);
});

test('non-admins cannot delete users', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($user)->delete(route('users.destroy', $other))->assertForbidden();
});
