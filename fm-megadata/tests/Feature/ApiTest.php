<?php

use App\Models\Account;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->superAdmin = User::factory()->create(['role' => 'super_admin']);
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->operator = User::factory()->create(['role' => 'owner']);

    $this->period = Period::create(['year' => 2026, 'month' => 10, 'status' => 'open']);

    $this->cashAccount = Account::create([
        'code' => '1100', 'name' => 'Kas', 'category' => 'aset_lancar',
        'normal_balance' => 'D', 'is_active' => true,
    ]);
    $this->revenueAccount = Account::create([
        'code' => '4100', 'name' => 'Pendapatan Internet', 'category' => 'pendapatan',
        'normal_balance' => 'K', 'is_active' => true,
    ]);
});

function apiLogin(User $user): string
{
    return $user->createToken('test-device')->plainTextToken;
}

function apiJournalPayload(Account $cash, Account $revenue): array
{
    return [
        'transaction_date' => '2026-10-15',
        'type' => 'transaction',
        'description' => 'Penjualan internet Oktober',
        'year' => 2026,
        'month' => 10,
        'lines' => [
            ['account_id' => $cash->id, 'debit' => 500000, 'credit' => 0],
            ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 500000],
        ],
    ];
}

test('issue token with valid credentials', function () {
    $user = User::factory()->create([
        'email' => 'mobile@megadata.local',
        'password' => Hash::make('Secret123!'),
    ]);

    $response = $this->postJson('/api/v1/auth/token', [
        'email' => 'mobile@megadata.local',
        'password' => 'Secret123!',
        'device_name' => 'android-test',
    ]);

    $response->assertStatus(201)
        ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'name', 'email', 'role', 'role_label']]);

    expect($response->json('token'))->not->toBeEmpty();
});

test('issue token rejects wrong password', function () {
    $response = $this->postJson('/api/v1/auth/token', [
        'email' => $this->operator->email,
        'password' => 'wrong-password',
    ]);

    $response->assertStatus(422);
});

test('issue token rejects inactive user', function () {
    $user = User::factory()->create([
        'email' => 'inactive@megadata.local',
        'password' => Hash::make('Secret123!'),
        'is_active' => false,
    ]);

    $response = $this->postJson('/api/v1/auth/token', [
        'email' => 'inactive@megadata.local',
        'password' => 'Secret123!',
    ]);

    $response->assertStatus(422);
});

test('protected endpoints require token', function () {
    $this->getJson('/api/v1/journals')->assertStatus(401);
    $this->getJson('/api/v1/reports/summary')->assertStatus(401);
});

test('auth me returns current user', function () {
    $token = apiLogin($this->operator);

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertStatus(200)
        ->assertJson(['email' => $this->operator->email, 'role' => 'owner']);
});

test('revoke token logs out', function () {
    $token = apiLogin($this->admin);

    $this->withToken($token)
        ->deleteJson('/api/v1/auth/token')
        ->assertStatus(200);

    // Token sudah dihapus dari DB — request berikutnya (proses baru) akan 401
    expect($this->admin->tokens()->count())->toBe(0);
});

test('operator can list journals via api', function () {
    $token = apiLogin($this->operator);

    $this->withToken($token)
        ->getJson('/api/v1/journals')
        ->assertStatus(200)
        ->assertJsonStructure(['data', 'current_page', 'total']);
});

test('admin can create journal draft via api', function () {
    $token = apiLogin($this->admin);

    $response = $this->withToken($token)
        ->postJson('/api/v1/journals', apiJournalPayload($this->cashAccount, $this->revenueAccount));

    $response->assertStatus(201)
        ->assertJsonPath('status', 'draft')
        ->assertJsonPath('type', 'transaction');

    expect(Journal::where('journal_no', $response->json('journal_no'))->exists())->toBeTrue();
});

test('api journal creation is logged in activity log', function () {
    $token = apiLogin($this->admin);

    $this->withToken($token)
        ->postJson('/api/v1/journals', apiJournalPayload($this->cashAccount, $this->revenueAccount));

    expect(Activity::where('log_name', 'jurnal')->where('description', 'like', '%(API)%')->count())->toBe(1);
});

test('owner cannot approve journal via api', function () {
    $adminToken = apiLogin($this->admin);

    $this->withToken($adminToken)
        ->postJson('/api/v1/journals', apiJournalPayload($this->cashAccount, $this->revenueAccount));

    $journal = Journal::latest('id')->first();

    $this->app['auth']->forgetGuards();
    $token = apiLogin($this->operator);

    $this->withToken($token)
        ->postJson("/api/v1/journals/{$journal->id}/approve")
        ->assertStatus(403);

    expect($journal->fresh()->status)->toBe('draft');
});

test('owner cannot create any journal via api', function () {
    $token = apiLogin($this->operator);

    $payload = apiJournalPayload($this->cashAccount, $this->revenueAccount);

    $this->withToken($token)
        ->postJson('/api/v1/journals', $payload)
        ->assertStatus(403);
});

test('admin can approve journal via api', function () {
    // Admin membuat jurnal, admin lain mengonfirmasi
    $maker = User::factory()->admin()->create();
    $operatorToken = apiLogin($maker);

    $createResponse = $this->withToken($operatorToken)
        ->postJson('/api/v1/journals', apiJournalPayload($this->cashAccount, $this->revenueAccount));
    $createResponse->assertStatus(201);

    $journal = Journal::latest('id')->first();
    expect($journal)->not->toBeNull();
    expect($journal->created_by)->toBe($maker->id);

    // Reset auth state agar Sanctum resolve user baru dari token admin
    $this->app['auth']->forgetGuards();

    $adminToken = apiLogin($this->admin);
    $approveResponse = $this->withToken($adminToken)
        ->postJson("/api/v1/journals/{$journal->id}/approve");

    $approveResponse->assertStatus(200)
        ->assertJsonPath('status', 'approved');

    expect($journal->fresh()->status)->toBe('approved');
});

test('admin can self-approve own journal via api', function () {
    $token = apiLogin($this->admin);

    $this->withToken($token)
        ->postJson('/api/v1/journals', apiJournalPayload($this->cashAccount, $this->revenueAccount));

    $journal = Journal::latest('id')->first();

    // Satu perusahaan hanya punya admin + owner: admin mengonfirmasi jurnalnya sendiri
    $this->withToken($token)
        ->postJson("/api/v1/journals/{$journal->id}/approve")
        ->assertStatus(200);

    expect($journal->fresh()->status)->toBe('approved');
});

test('admin can reject journal with reason via api', function () {
    $token = apiLogin($this->admin);

    $this->withToken($token)
        ->postJson('/api/v1/journals', apiJournalPayload($this->cashAccount, $this->revenueAccount));

    $journal = Journal::latest('id')->first();

    $this->withToken($token)
        ->postJson("/api/v1/journals/{$journal->id}/reject", [
            'rejection_reason' => 'Nilai tidak sesuai bukti',
        ])
        ->assertStatus(200)
        ->assertJsonPath('status', 'rejected');

    expect($journal->fresh()->rejection_reason)->toBe('Nilai tidak sesuai bukti');
});

test('admin can reverse approved journal via api', function () {
    $token = apiLogin($this->admin);

    $this->withToken($token)
        ->postJson('/api/v1/journals', apiJournalPayload($this->cashAccount, $this->revenueAccount));

    $journal = Journal::latest('id')->first();
    $journal->update(['status' => 'approved', 'approved_by' => $this->admin->id, 'approved_at' => now()]);

    $response = $this->withToken($token)
        ->postJson("/api/v1/journals/{$journal->id}/reverse", ['reason' => 'Salah input']);

    $response->assertStatus(201);

    expect($journal->fresh()->status)->toBe('approved');
    expect(Journal::where('reversed_journal_id', $journal->id)->exists())->toBeTrue();
});

test('api meta returns accounts and open periods', function () {
    $token = apiLogin($this->operator);

    $this->withToken($token)
        ->getJson('/api/v1/journals/meta')
        ->assertStatus(200)
        ->assertJsonStructure([
            'accounts' => [['id', 'code', 'name', 'category', 'normal_balance']],
            'open_periods' => [['id', 'year', 'month', 'status']],
            'types',
        ]);
});

test('api reports summary works', function () {
    $token = apiLogin($this->admin);

    // Buat + approve jurnal pendapatan
    $this->withToken($token)
        ->postJson('/api/v1/journals', apiJournalPayload($this->cashAccount, $this->revenueAccount));
    $journal = Journal::latest('id')->first();
    $journal->update(['status' => 'approved', 'approved_by' => $this->admin->id, 'approved_at' => now()]);

    $response = $this->withToken($token)
        ->getJson('/api/v1/reports/summary')
        ->assertStatus(200)
        ->assertJsonStructure(['period', 'revenue', 'expense', 'profit', 'pending_approvals']);

    expect((float) $response->json('revenue'))->toBe(500000.0);
});

test('api income statement and balance sheet work', function () {
    $token = apiLogin($this->admin);

    $this->withToken($token)
        ->postJson('/api/v1/journals', apiJournalPayload($this->cashAccount, $this->revenueAccount));
    $journal = Journal::latest('id')->first();
    $journal->update(['status' => 'approved', 'approved_by' => $this->admin->id, 'approved_at' => now()]);

    $this->withToken($token)
        ->getJson('/api/v1/reports/income-statement?year=2026&month=10')
        ->assertStatus(200)
        ->assertJsonPath('revenue', fn ($v) => (float) $v === 500000.0)
        ->assertJsonPath('net_profit', fn ($v) => (float) $v === 500000.0);

    $this->withToken($token)
        ->getJson('/api/v1/reports/balance-sheet?year=2026&month=10')
        ->assertStatus(200)
        ->assertJsonStructure(['assets', 'liabilities', 'equity', 'total_assets', 'total_liabilities', 'total_equity']);
});

test('unbalanced journal via api returns 422', function () {
    $token = apiLogin($this->admin);

    $payload = apiJournalPayload($this->cashAccount, $this->revenueAccount);
    $payload['lines'][0]['debit'] = 400000; // tidak balance

    $this->withToken($token)
        ->postJson('/api/v1/journals', $payload)
        ->assertStatus(422);

    expect(Journal::count())->toBe(0);
});

test('platform super admin without a company can call the stateless api without a server error', function () {
    $platformAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($platformAdmin, 'sanctum')->getJson('/api/v1/auth/me')->assertOk();
    // FIN-014: data keuangan tanpa konteks perusahaan ditolak (409), bukan data semua perusahaan tercampur.
    $this->actingAs($platformAdmin, 'sanctum')->getJson('/api/v1/journals')->assertStatus(409)
        ->assertJsonPath('message', fn ($m) => str_contains($m, 'Pilih perusahaan'));
});
