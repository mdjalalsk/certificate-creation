<?php

use App\Models\CertificateBatch;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the dashboard reports accurate stats', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->count(4)->create();

    CertificateBatch::create([
        'name' => 'Running Batch',
        'status' => 'processing',
        'total' => 10,
        'completed' => 4,
        'progress' => 40,
        'created_by' => $admin->id,
    ]);

    CertificateBatch::create([
        'name' => 'Finished Batch',
        'status' => 'completed',
        'total' => 5,
        'completed' => 5,
        'progress' => 100,
        'created_by' => $admin->id,
    ]);

    $response = $this->actingAs($admin)->get(route('dashboard'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('dashboard')
        ->where('stats.totalUsers', 5)
        ->where('stats.runningBatches', 1)
        ->where('stats.completedBatches', 1)
        ->has('recentBatches', 2)
    );
});