<?php

/**
 * Isolasi tenant pada data keuangan: user perusahaan A tidak boleh melihat atau memengaruhi data perusahaan B
 * lewat web, API, laporan, dan service. Data fiktif.
 */

use App\Models\Journal;
use App\Models\Period;
use App\Models\Tenant;
use App\Models\User;
use App\Services\IncomeStatementService;
use App\Services\JournalService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Finance\FinanceFixtures as Fx;

beforeEach(function () {
    foreach (['a' => 'Perusahaan A', 'b' => 'Perusahaan B'] as $key => $name) {
        $tenant = Tenant::create(['name' => $name, 'slug' => "iso-{$key}", 'is_active' => true]);
        $this->{'tenant'.strtoupper($key)} = $tenant;

        TenantContext::set($tenant->id);
        $accounts = Fx::chart();
        $period = Period::create(['year' => 2026, 'month' => 3, 'status' => 'open']);
        // A: pendapatan 1.000 ; B: pendapatan 9.000.000
        $amount = $key === 'a' ? '1000.00' : '9000000.00';
        $this->{'accounts'.strtoupper($key)} = $accounts;
        $this->{'period'.strtoupper($key)} = $period;
        $this->{'journal'.strtoupper($key)} = Fx::post($period, '2026-03-10', [[$accounts['cash'], $amount, '0'], [$accounts['revenue'], '0', $amount]]);
        $this->{'admin'.strtoupper($key)} = User::factory()->forTenant($tenant->id)->admin()->create();
        TenantContext::forget();
    }
});

test('tenant A tidak bisa membuka, menyetujui, atau mengedit jurnal tenant B', function () {
    $b = $this->journalB;
    $b->update(['status' => 'draft']);

    $this->actingAs($this->adminA)->get("/journals/{$b->id}")->assertNotFound();
    $this->actingAs($this->adminA)->post("/journals/{$b->id}/approve")->assertNotFound();
    $this->actingAs($this->adminA)->get("/journals/{$b->id}/edit")->assertNotFound();
    $this->actingAs($this->adminA)->delete("/journals/{$b->id}")->assertNotFound();

    expect($b->fresh()->status)->toBe('draft');
});

test('neraca saldo dan laba rugi tenant A hanya memuat angka tenant A', function () {
    $tb = $this->actingAs($this->adminA)->get('/ledger/trial-balance?year=2026&month=3')->assertOk();
    expect($tb->viewData('totalDebit'))->toEqualWithDelta(1000.0, 0.005);

    TenantContext::set($this->tenantA->id);
    expect(app(IncomeStatementService::class)->ytdTotals(2026, 3)['revenue'])->toBe(1000.0);
    TenantContext::forget();
});

test('API jurnal hanya mengembalikan jurnal tenant sendiri', function () {
    Sanctum::actingAs($this->adminA);

    $ids = collect($this->getJson('/api/v1/journals')->assertOk()->json('data'))->pluck('id');

    expect($ids->all())->toBe([$this->journalA->id]);
    $this->getJson("/api/v1/journals/{$this->journalB->id}")->assertNotFound();
});

test('API neraca tenant A tidak memuat saldo tenant B', function () {
    Sanctum::actingAs($this->adminA);

    $bs = $this->getJson('/api/v1/reports/balance-sheet?year=2026&month=3')->assertOk();

    expect((float) $bs->json('total_assets'))->toEqualWithDelta(1000.0, 0.005);
});

test('jurnal baru tenant A tidak bisa memakai akun tenant B', function () {
    TenantContext::set($this->tenantA->id);

    expect(fn () => app(JournalService::class)->create(
        Fx::payload([[$this->accountsB['cash'], '100.00', '0'], [$this->accountsA['revenue'], '0', '100.00']]),
        $this->adminA->id
    ))->toThrow(ValidationException::class);

    TenantContext::forget();
});

test('akun tenant B tidak bisa diakses tenant A', function () {
    $this->actingAs($this->adminA)->get("/accounts/{$this->accountsB['cash']->id}/edit")->assertNotFound();
    $this->actingAs($this->adminA)->get("/ledger/accounts/{$this->accountsB['cash']->id}")->assertNotFound();
});

test('nomor jurnal dan kode akun boleh sama di dua tenant (unik per tenant)', function () {
    expect($this->accountsA['cash']->code)->toBe($this->accountsB['cash']->code);

    TenantContext::set($this->tenantA->id);
    $a = DB::transaction(fn () => app(JournalService::class)->nextJournalNumber('JU', '2026-03-10'));
    TenantContext::set($this->tenantB->id);
    $b = DB::transaction(fn () => app(JournalService::class)->nextJournalNumber('JU', '2026-03-10'));
    TenantContext::forget();

    expect($a)->toBe($b);
});

test('data tenant B tetap utuh setelah tenant A mengubah datanya', function () {
    $this->journalB->update(['status' => 'draft']);
    $before = Journal::withoutGlobalScopes()->where('tenant_id', $this->tenantB->id)->count();

    $this->actingAs($this->adminA)->delete('/journals/bulk-destroy', ['ids' => [$this->journalB->id]]);
    $this->actingAs($this->adminA)->post('/journals/bulk-approve', ['ids' => [$this->journalB->id]]);

    // Draft milik B tidak terhapus dan tidak ikut disetujui oleh admin A.
    expect(Journal::withoutGlobalScopes()->where('tenant_id', $this->tenantB->id)->count())->toBe($before)
        ->and(Journal::withoutGlobalScopes()->find($this->journalB->id)->status)->toBe('draft');
});
