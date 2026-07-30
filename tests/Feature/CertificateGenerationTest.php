<?php

use App\Actions\GenerateCertificatePdfAction;
use App\Jobs\GenerateCertificateJob;
use App\Models\CertificateBatch;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

test('guests are redirected to the login page', function () {
    $this->get(route('certificates.create'))->assertRedirect(route('login'));
});

test('non-admins cannot view the certificate generation page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('certificates.create'))->assertForbidden();
});

test('admins can view the certificate generation page', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->count(3)->create();

    $this->actingAs($admin)->get(route('certificates.create'))->assertOk();
});

test('the certificate generation employee picker is paginated', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->count(30)->create();

    $response = $this->actingAs($admin)->get(route('certificates.create'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('certificates/create')
        ->has('users.data', 15)
        ->has('users.links')
    );
});

test('non-admins cannot view the certificate list page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('certificates.index'))->assertForbidden();
});

test('the certificate list page hides filters when no certificates have been generated yet', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get(route('certificates.index'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('certificates/index')
        ->where('hasAnyCertificates', false)
        ->has('certificates.data', 0)
    );
});

test('the certificate list page lists individual certificates, not batches', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $employee = User::factory()->create(['name' => 'Listed Employee']);

    $batch = CertificateBatch::create([
        'name' => 'Batch #1',
        'status' => 'completed',
        'total' => 1,
        'completed' => 1,
        'progress' => 100,
        'created_by' => $admin->id,
    ]);

    $batch->certificates()->create([
        'user_id' => $employee->id,
        'certificate_number' => 'CERT-LIST-0001',
        'status' => 'completed',
        'pdf_path' => 'certificates/1/CERT-LIST-0001.pdf',
    ]);

    $response = $this->actingAs($admin)->get(route('certificates.index'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('certificates/index')
        ->where('hasAnyCertificates', true)
        ->where('certificates.data.0.user_name', 'Listed Employee')
        ->where('certificates.data.0.certificate_number', 'CERT-LIST-0001')
    );
});

test('the certificate list page can be filtered by status', function () {
    $admin = User::factory()->admin()->create();
    $employees = User::factory()->count(2)->create();

    $batch = CertificateBatch::create([
        'name' => 'Batch #1',
        'status' => 'completed_with_errors',
        'total' => 2,
        'completed' => 1,
        'failed' => 1,
        'progress' => 100,
        'created_by' => $admin->id,
    ]);

    $batch->certificates()->create([
        'user_id' => $employees[0]->id,
        'certificate_number' => 'CERT-FILTER-OK',
        'status' => 'completed',
        'pdf_path' => 'certificates/1/CERT-FILTER-OK.pdf',
    ]);

    $batch->certificates()->create([
        'user_id' => $employees[1]->id,
        'certificate_number' => 'CERT-FILTER-FAIL',
        'status' => 'failed',
    ]);

    $response = $this->actingAs($admin)->get(route('certificates.index', ['status' => 'failed']));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('certificates/index')
        ->has('certificates.data', 1)
        ->where('certificates.data.0.certificate_number', 'CERT-FILTER-FAIL')
    );
});

test('generating certificates requires at least one selected user', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('certificates.store'), [
        'user_ids' => [],
    ])->assertSessionHasErrors('user_ids');
});

test('generating certificates rejects a duplicate user id in the submission', function () {
    Queue::fake();

    $admin = User::factory()->admin()->create();
    $employee = User::factory()->create();

    $this->actingAs($admin)->post(route('certificates.store'), [
        'user_ids' => [$employee->id, $employee->id],
    ])->assertSessionHasErrors('user_ids.0')
        ->assertSessionHasErrors('user_ids.1');

    $this->assertDatabaseCount('certificate_batches', 0);
    $this->assertDatabaseCount('certificates', 0);
    Queue::assertNothingPushed();
});

test('the database rejects a duplicate certificate within the same batch', function () {
    $admin = User::factory()->admin()->create();
    $employee = User::factory()->create();

    $batch = CertificateBatch::create([
        'name' => 'Batch #1',
        'status' => 'pending',
        'total' => 1,
        'created_by' => $admin->id,
    ]);

    $batch->certificates()->create([
        'user_id' => $employee->id,
        'certificate_number' => 'CERT-DUP-0001',
        'status' => 'pending',
    ]);

    expect(fn () => $batch->certificates()->create([
        'user_id' => $employee->id,
        'certificate_number' => 'CERT-DUP-0002',
        'status' => 'pending',
    ]))->toThrow(QueryException::class);
});

test('admins can generate a certificate batch for selected users', function () {
    Queue::fake();

    $admin = User::factory()->admin()->create();
    $employees = User::factory()->count(3)->create();

    $response = $this->actingAs($admin)->post(route('certificates.store'), [
        'user_ids' => $employees->pluck('id')->all(),
    ]);

    $batch = CertificateBatch::firstOrFail();

    $response->assertRedirect(route('certificates.show', $batch));

    expect($batch->total)->toBe(3);
    expect($batch->status)->toBe('pending');
    expect($batch->created_by)->toBe($admin->id);

    $this->assertDatabaseCount('certificates', 3);

    foreach ($employees as $employee) {
        $this->assertDatabaseHas('certificates', [
            'batch_id' => $batch->id,
            'user_id' => $employee->id,
            'status' => 'pending',
        ]);
    }

    Queue::assertPushed(GenerateCertificateJob::class, 3);
});

test('non-admins cannot generate certificates', function () {
    Queue::fake();

    $user = User::factory()->create();
    $employee = User::factory()->create();

    $this->actingAs($user)->post(route('certificates.store'), [
        'user_ids' => [$employee->id],
    ])->assertForbidden();

    Queue::assertNothingPushed();
});

test('non-admins cannot view a batch progress page', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $batch = CertificateBatch::create([
        'name' => 'Batch #1',
        'status' => 'pending',
        'total' => 1,
        'created_by' => $admin->id,
    ]);

    $this->actingAs($user)->get(route('certificates.show', $batch))->assertForbidden();
});

test('admins can view a completed certificate pdf', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $employee = User::factory()->create();

    $batch = CertificateBatch::create([
        'name' => 'Batch #1',
        'status' => 'completed',
        'total' => 1,
        'completed' => 1,
        'progress' => 100,
        'created_by' => $admin->id,
    ]);

    $path = 'certificates/1/CERT-TEST-VIEW.pdf';
    Storage::disk('local')->put($path, '%PDF-1.4 fake');

    $certificate = $batch->certificates()->create([
        'user_id' => $employee->id,
        'certificate_number' => 'CERT-TEST-VIEW',
        'status' => 'completed',
        'pdf_path' => $path,
    ]);

    $response = $this->actingAs($admin)->get(route('certificates.pdf', $certificate));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/pdf');
});

test('a certificate pdf that has not finished generating returns 404', function () {
    $admin = User::factory()->admin()->create();
    $employee = User::factory()->create();

    $batch = CertificateBatch::create([
        'name' => 'Batch #1',
        'status' => 'processing',
        'total' => 1,
        'created_by' => $admin->id,
    ]);

    $certificate = $batch->certificates()->create([
        'user_id' => $employee->id,
        'certificate_number' => 'CERT-TEST-PENDING',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)->get(route('certificates.pdf', $certificate))->assertNotFound();
});

test('non-admins cannot view a certificate pdf', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $employee = User::factory()->create();

    $batch = CertificateBatch::create([
        'name' => 'Batch #1',
        'status' => 'completed',
        'total' => 1,
        'completed' => 1,
        'progress' => 100,
        'created_by' => $admin->id,
    ]);

    $path = 'certificates/1/CERT-TEST-FORBIDDEN.pdf';
    Storage::disk('local')->put($path, '%PDF-1.4 fake');

    $certificate = $batch->certificates()->create([
        'user_id' => $employee->id,
        'certificate_number' => 'CERT-TEST-FORBIDDEN',
        'status' => 'completed',
        'pdf_path' => $path,
    ]);

    $this->actingAs($user)->get(route('certificates.pdf', $certificate))->assertForbidden();
});

test('admins can download a completed certificate pdf', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $employee = User::factory()->create();

    $batch = CertificateBatch::create([
        'name' => 'Batch #1',
        'status' => 'completed',
        'total' => 1,
        'completed' => 1,
        'progress' => 100,
        'created_by' => $admin->id,
    ]);

    $path = 'certificates/1/CERT-TEST-DOWNLOAD.pdf';
    Storage::disk('local')->put($path, '%PDF-1.4 fake');

    $certificate = $batch->certificates()->create([
        'user_id' => $employee->id,
        'certificate_number' => 'CERT-TEST-DOWNLOAD',
        'status' => 'completed',
        'pdf_path' => $path,
    ]);

    $response = $this->actingAs($admin)->get(route('certificates.pdf.download', $certificate));

    $response->assertOk();
    $response->assertHeader('Content-Disposition');
    expect($response->headers->get('Content-Disposition'))->toContain('attachment');
});

test('admins can delete a completed certificate and the batch counters are recalculated', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $employees = User::factory()->count(2)->create();

    $batch = CertificateBatch::create([
        'name' => 'Batch #1',
        'status' => 'completed',
        'total' => 2,
        'completed' => 2,
        'progress' => 100,
        'created_by' => $admin->id,
    ]);

    $path = 'certificates/1/CERT-TEST-DELETE.pdf';
    Storage::disk('local')->put($path, '%PDF-1.4 fake');

    $certificate = $batch->certificates()->create([
        'user_id' => $employees[0]->id,
        'certificate_number' => 'CERT-TEST-DELETE',
        'status' => 'completed',
        'pdf_path' => $path,
    ]);

    $batch->certificates()->create([
        'user_id' => $employees[1]->id,
        'certificate_number' => 'CERT-TEST-KEEP',
        'status' => 'completed',
    ]);

    $response = $this->actingAs($admin)->delete(route('certificates.pdf.destroy', $certificate));

    $response->assertRedirect();

    $this->assertDatabaseMissing('certificates', ['id' => $certificate->id]);
    Storage::disk('local')->assertMissing($path);

    $batch->refresh();
    expect($batch->total)->toBe(1);
    expect($batch->completed)->toBe(1);
    expect($batch->status)->toBe('completed');
});

test('a still-processing certificate cannot be deleted', function () {
    $admin = User::factory()->admin()->create();
    $employee = User::factory()->create();

    $batch = CertificateBatch::create([
        'name' => 'Batch #1',
        'status' => 'processing',
        'total' => 1,
        'created_by' => $admin->id,
    ]);

    $certificate = $batch->certificates()->create([
        'user_id' => $employee->id,
        'certificate_number' => 'CERT-TEST-PENDING-DELETE',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)->delete(route('certificates.pdf.destroy', $certificate))
        ->assertStatus(422);

    $this->assertDatabaseHas('certificates', ['id' => $certificate->id]);
});

test('non-admins cannot delete a certificate', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $employee = User::factory()->create();

    $batch = CertificateBatch::create([
        'name' => 'Batch #1',
        'status' => 'completed',
        'total' => 1,
        'completed' => 1,
        'progress' => 100,
        'created_by' => $admin->id,
    ]);

    $certificate = $batch->certificates()->create([
        'user_id' => $employee->id,
        'certificate_number' => 'CERT-TEST-NOAUTH-DELETE',
        'status' => 'completed',
        'pdf_path' => 'certificates/1/CERT-TEST-NOAUTH-DELETE.pdf',
    ]);

    $this->actingAs($user)->delete(route('certificates.pdf.destroy', $certificate))->assertForbidden();

    $this->assertDatabaseHas('certificates', ['id' => $certificate->id]);
});

test('processing a job generates a certificate PDF and completes the batch', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $employee = User::factory()->create(['name' => 'Job Test Employee']);

    $batch = CertificateBatch::create([
        'name' => 'Single User Batch',
        'status' => 'pending',
        'total' => 1,
        'created_by' => $admin->id,
    ]);

    $certificate = $batch->certificates()->create([
        'user_id' => $employee->id,
        'certificate_number' => 'CERT-TEST-0001',
        'status' => 'pending',
    ]);

    (new GenerateCertificateJob($certificate->id))->handle(app(GenerateCertificatePdfAction::class));

    $certificate->refresh();
    $batch->refresh();

    expect($certificate->status)->toBe('completed');
    expect($certificate->pdf_path)->not->toBeNull();
    Storage::disk('local')->assertExists($certificate->pdf_path);

    expect($batch->status)->toBe('completed');
    expect($batch->completed)->toBe(1);
    expect($batch->failed)->toBe(0);
    expect($batch->progress)->toBe(100);
    expect($batch->current_user_name)->toBeNull();
})->group('slow');

test('a batch stays processing with partial progress until every job finishes', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $employees = User::factory()->count(2)->create();

    $batch = CertificateBatch::create([
        'name' => 'Two User Batch',
        'status' => 'pending',
        'total' => 2,
        'created_by' => $admin->id,
    ]);

    $certificates = $employees->map(fn (User $employee, int $i) => $batch->certificates()->create([
        'user_id' => $employee->id,
        'certificate_number' => "CERT-TEST-PARTIAL-{$i}",
        'status' => 'pending',
    ]));

    (new GenerateCertificateJob($certificates[0]->id))->handle(app(GenerateCertificatePdfAction::class));

    $batch->refresh();

    expect($batch->status)->toBe('processing');
    expect($batch->completed)->toBe(1);
    expect($batch->progress)->toBe(50);

    (new GenerateCertificateJob($certificates[1]->id))->handle(app(GenerateCertificatePdfAction::class));

    $batch->refresh();

    expect($batch->status)->toBe('completed');
    expect($batch->completed)->toBe(2);
    expect($batch->progress)->toBe(100);
})->group('slow');
