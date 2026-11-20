<?php

use App\Models\Account;
use App\Models\Asset;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;
use App\Services\DepreciationService;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->superAdmin = User::factory()->create(['role' => 'super_admin']);
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->operator = User::factory()->create(['role' => 'owner']);

    $this->period = Period::create(['year' => 2026, 'month' => 10, 'status' => 'open']);

    $this->assetAccount = Account::create([
        'code' => '1100', 'name' => 'Peralatan', 'category' => 'aset_lancar',
        'normal_balance' => 'D', 'is_active' => true,
    ]);
    $this->accumAccount = Account::create([
        'code' => '1200', 'name' => 'Akumulasi Penyusutan Peralatan', 'category' => 'aset_lancar',
        'normal_balance' => 'K', 'is_active' => true,
    ]);
    $this->expenseAccount = Account::create([
        'code' => '6100', 'name' => 'Beban Penyusutan', 'category' => 'biaya_operasional',
        'normal_balance' => 'D', 'is_active' => true,
    ]);
});

function createDepAsset($assetAccount, $accumAccount, $expenseAccount, array $overrides = []): Asset
{
    return Asset::create(array_merge([
        'code' => 'AST-001',
        'name' => 'Router Core',
        'asset_account_id' => $assetAccount->id,
        'accumulated_depreciation_account_id' => $accumAccount->id,
        'expense_account_id' => $expenseAccount->id,
        'acquisition_cost' => 12000000,
        'acquisition_date' => '2026-01-01',
        'useful_life_months' => 36,
        'salvage_value' => 0,
        'is_active' => true,
    ], $overrides));
}

test('admin can create asset via form', function () {
    $response = $this->actingAs($this->admin)->post('/assets', [
        'code' => 'AST-001',
        'name' => 'Router Core',
        'asset_account_id' => $this->assetAccount->id,
        'accumulated_depreciation_account_id' => $this->accumAccount->id,
        'expense_account_id' => $this->expenseAccount->id,
        'acquisition_cost' => 12000000,
        'acquisition_date' => '2026-01-01',
        'useful_life_months' => 36,
        'salvage_value' => 0,
        'is_active' => '1',
    ]);

    $response->assertRedirect(route('assets.index'));
    $this->assertDatabaseHas('assets', ['code' => 'AST-001', 'acquisition_cost' => 12000000]);
});

test('operator cannot manage assets', function () {
    $this->actingAs($this->operator)->post('/assets', [
        'code' => 'AST-X', 'name' => 'X',
        'asset_account_id' => $this->assetAccount->id,
        'accumulated_depreciation_account_id' => $this->accumAccount->id,
        'expense_account_id' => $this->expenseAccount->id,
        'acquisition_cost' => 100, 'acquisition_date' => '2026-01-01',
        'useful_life_months' => 12,
    ])->assertStatus(403);

    $this->actingAs($this->operator)->get('/assets')->assertStatus(403);
});

test('straight line monthly depreciation is calculated', function () {
    $asset = createDepAsset($this->assetAccount, $this->accumAccount, $this->expenseAccount);

    expect($asset->straightLineMonthly())->toBe(333333.33);
});

test('generate depreciation creates balanced draft journal', function () {
    $asset = createDepAsset($this->assetAccount, $this->accumAccount, $this->expenseAccount);

    $service = app(DepreciationService::class);
    $journal = $service->createMonthlyJournal($asset, $this->period, $this->admin->id);

    expect($journal->type)->toBe('depreciation')
        ->and($journal->status)->toBe('draft')
        ->and((float) $journal->total_debit)->toBe(333333.33)
        ->and($journal->isBalanced())->toBeTrue();

    $this->assertDatabaseHas('journal_lines', [
        'journal_id' => $journal->id,
        'account_id' => $this->expenseAccount->id,
        'debit' => 333333.33,
    ]);
    $this->assertDatabaseHas('journal_lines', [
        'journal_id' => $journal->id,
        'account_id' => $this->accumAccount->id,
        'credit' => 333333.33,
    ]);
});

test('generate depreciation twice for same period is rejected', function () {
    $asset = createDepAsset($this->assetAccount, $this->accumAccount, $this->expenseAccount);

    $service = app(DepreciationService::class);
    $service->createMonthlyJournal($asset, $this->period, $this->admin->id);

    $service->createMonthlyJournal($asset, $this->period, $this->admin->id);
})->throws(ValidationException::class);

test('generate via HTTP for all assets skips fully depreciated', function () {
    $asset = createDepAsset($this->assetAccount, $this->accumAccount, $this->expenseAccount, [
        'acquisition_cost' => 100,
        'useful_life_months' => 1,
    ]);

    $response = $this->actingAs($this->admin)->post('/assets/generate-depreciation', [
        'year' => 2026, 'month' => 10,
    ]);

    $response->assertRedirect(route('journals.index', ['type' => 'depreciation']));
    // jurnal dibuat 100 (cost 100, umur 1 bulan)
    $this->assertDatabaseHas('journals', ['type' => 'depreciation', 'total_debit' => 100]);
});

test('accumulated depreciation and book value reflect approved journals', function () {
    $asset = createDepAsset($this->assetAccount, $this->accumAccount, $this->expenseAccount);

    $service = app(DepreciationService::class);
    $journal = $service->createMonthlyJournal($asset, $this->period, $this->admin->id);

    // draft: belum terhitung
    expect($asset->accumulatedDepreciation())->toBe(0.0);

    $journal->update(['status' => 'approved', 'approved_by' => $this->admin->id, 'approved_at' => now()]);

    expect($asset->accumulatedDepreciation())->toBe(333333.33)
        ->and($asset->bookValue())->toBe(11666666.67);
});

test('asset activity is logged', function () {
    $this->actingAs($this->admin)->post('/assets', [
        'code' => 'AST-001',
        'name' => 'Router Core',
        'asset_account_id' => $this->assetAccount->id,
        'accumulated_depreciation_account_id' => $this->accumAccount->id,
        'expense_account_id' => $this->expenseAccount->id,
        'acquisition_cost' => 12000000,
        'acquisition_date' => '2026-01-01',
        'useful_life_months' => 36,
        'is_active' => '1',
    ]);

    expect(
        Activity::where('log_name', 'aset')
            ->where('description', 'like', '%AST-001%')
            ->where('causer_id', $this->admin->id)
            ->exists()
    )->toBeTrue();
});

test('depreciation is rejected before the depreciation start date', function () {
    $asset = createDepAsset($this->assetAccount, $this->accumAccount, $this->expenseAccount, [
        'depreciation_start_date' => '2026-11-01',
    ]);

    app(DepreciationService::class)->createMonthlyJournal($asset, $this->period, $this->admin->id);
})->throws(ValidationException::class);

test('depreciation is allowed in the month of the start date', function () {
    $asset = createDepAsset($this->assetAccount, $this->accumAccount, $this->expenseAccount, [
        'depreciation_start_date' => '2026-10-15',
    ]);

    $journal = app(DepreciationService::class)->createMonthlyJournal($asset, $this->period, $this->admin->id);

    expect($journal->type)->toBe('depreciation');
});

test('draft depreciation journals count toward the remaining depreciable amount', function () {
    $asset = createDepAsset($this->assetAccount, $this->accumAccount, $this->expenseAccount, [
        'acquisition_cost' => 150,
        'useful_life_months' => 1,
    ]);
    $service = app(DepreciationService::class);
    $service->createMonthlyJournal($asset, $this->period, $this->admin->id);

    $november = Period::create(['year' => 2026, 'month' => 11, 'status' => 'open']);
    $service->createMonthlyJournal($asset, $november, $this->admin->id);
})->throws(ValidationException::class);

function disposalSetup($test): array
{
    $cash = Account::create(['code' => '1000', 'name' => 'Kas', 'category' => 'aset_lancar', 'normal_balance' => 'D', 'is_cash' => true, 'is_active' => true]);
    $gainLoss = Account::create(['code' => '7100', 'name' => 'Laba/Rugi Pelepasan Aset', 'category' => 'beban_lain', 'normal_balance' => 'D', 'is_active' => true]);
    $asset = createDepAsset($test->assetAccount, $test->accumAccount, $test->expenseAccount, ['acquisition_cost' => 12000, 'useful_life_months' => 12]);
    $journal = app(DepreciationService::class)->createMonthlyJournal($asset, $test->period, $test->admin->id);
    $journal->update(['status' => 'approved', 'approved_by' => $test->admin->id, 'approved_at' => now()]);

    return [$asset, $cash, $gainLoss];
}

test('selling an asset above book value records a gain and deactivates the asset', function () {
    [$asset, $cash, $gainLoss] = disposalSetup($this);

    $response = $this->actingAs($this->admin)->post(route('assets.dispose', $asset), [
        'disposal_date' => '2026-10-20', 'proceeds' => 12000,
        'cash_account_id' => $cash->id, 'gain_loss_account_id' => $gainLoss->id,
    ]);

    $asset->refresh();
    $journal = Journal::find($asset->disposal_journal_id);
    $response->assertRedirect(route('journals.show', $journal));

    // biaya 12000, akumulasi 1000, nilai buku 11000, jual 12000 => laba 1000
    expect($asset->isDisposed())->toBeTrue()
        ->and($asset->is_active)->toBeFalse()
        ->and($journal->status)->toBe('draft')
        ->and($journal->isBalanced())->toBeTrue()
        ->and((float) $journal->total_debit)->toBe(13000.0);
    $this->assertDatabaseHas('journal_lines', ['journal_id' => $journal->id, 'account_id' => $gainLoss->id, 'credit' => 1000]);
    $this->assertDatabaseHas('journal_lines', ['journal_id' => $journal->id, 'account_id' => $this->assetAccount->id, 'credit' => 12000]);
});

test('writing off an asset without proceeds records a loss equal to book value', function () {
    [$asset, , $gainLoss] = disposalSetup($this);

    $this->actingAs($this->admin)->post(route('assets.dispose', $asset), [
        'disposal_date' => '2026-10-20', 'proceeds' => 0, 'gain_loss_account_id' => $gainLoss->id,
    ])->assertRedirect();

    $journal = Journal::find($asset->fresh()->disposal_journal_id);
    expect($journal->isBalanced())->toBeTrue();
    $this->assertDatabaseHas('journal_lines', ['journal_id' => $journal->id, 'account_id' => $gainLoss->id, 'debit' => 11000]);
});

test('a disposed asset cannot be disposed or depreciated again', function () {
    [$asset, , $gainLoss] = disposalSetup($this);
    $this->actingAs($this->admin)->post(route('assets.dispose', $asset), [
        'disposal_date' => '2026-10-20', 'proceeds' => 0, 'gain_loss_account_id' => $gainLoss->id,
    ]);

    $this->actingAs($this->admin)->post(route('assets.dispose', $asset), [
        'disposal_date' => '2026-10-21', 'proceeds' => 0, 'gain_loss_account_id' => $gainLoss->id,
    ])->assertSessionHasErrors('asset');

    $november = Period::create(['year' => 2026, 'month' => 11, 'status' => 'open']);
    app(DepreciationService::class)->createMonthlyJournal($asset->fresh(), $november, $this->admin->id);
})->throws(ValidationException::class);

test('disposal requires a gain loss account when there is a difference and is admin only', function () {
    [$asset] = disposalSetup($this);

    $this->actingAs($this->admin)->post(route('assets.dispose', $asset), [
        'disposal_date' => '2026-10-20', 'proceeds' => 0,
    ])->assertSessionHasErrors('gain_loss_account_id');

    $this->actingAs($this->operator)->post(route('assets.dispose', $asset), [
        'disposal_date' => '2026-10-20', 'proceeds' => 0,
    ])->assertStatus(403);
    expect($asset->fresh()->isDisposed())->toBeFalse();
});

test('declining balance depreciation starts at double the straight line rate', function () {
    $asset = createDepAsset($this->assetAccount, $this->accumAccount, $this->expenseAccount, [
        'acquisition_cost' => 12000, 'useful_life_months' => 12, 'method' => 'declining_balance',
    ]);

    $journal = app(DepreciationService::class)->createMonthlyJournal($asset, $this->period, $this->admin->id);

    // 12000 x 2 / 12 = 2000 (garis lurus hanya 1000)
    expect((float) $journal->total_debit)->toBe(2000.0)
        ->and($asset->nextMonthlyDepreciation())->toBe(1666.67);
});

test('declining balance depreciation fully depreciates to salvage within the useful life', function () {
    $asset = createDepAsset($this->assetAccount, $this->accumAccount, $this->expenseAccount, [
        'acquisition_cost' => 12000, 'salvage_value' => 1000, 'useful_life_months' => 12, 'method' => 'declining_balance',
    ]);
    $service = app(DepreciationService::class);

    $month = 10;
    $year = 2026;
    for ($i = 0; $i < 12; $i++) {
        $period = Period::firstOrCreate(['year' => $year, 'month' => $month], ['status' => 'open']);
        $service->createMonthlyJournal($asset, $period, $this->admin->id);
        $month++;
        if ($month > 12) {
            $month = 1;
            $year++;
        }
    }

    expect($asset->accumulatedDepreciation(null, ['draft', 'approved']))->toBe(11000.0)
        ->and($asset->nextMonthlyDepreciation())->toBe(0.0)
        ->and($asset->depreciatedMonths())->toBe(12);
});

test('asset form saves the depreciation method and defaults to straight line', function () {
    $payload = [
        'code' => 'AST-DB', 'name' => 'Mesin',
        'asset_account_id' => $this->assetAccount->id,
        'accumulated_depreciation_account_id' => $this->accumAccount->id,
        'expense_account_id' => $this->expenseAccount->id,
        'acquisition_cost' => 1000, 'acquisition_date' => '2026-01-01', 'useful_life_months' => 12,
    ];

    $this->actingAs($this->admin)->post('/assets', $payload + ['method' => 'declining_balance'])->assertRedirect();
    $this->actingAs($this->admin)->post('/assets', array_merge($payload, ['code' => 'AST-SL']))->assertRedirect();
    $this->actingAs($this->admin)->post('/assets', array_merge($payload, ['code' => 'AST-BAD', 'method' => 'x']))->assertSessionHasErrors('method');

    expect(Asset::where('code', 'AST-DB')->value('method'))->toBe('declining_balance')
        ->and(Asset::where('code', 'AST-SL')->value('method'))->toBe('straight_line');
});

test('asset form with an empty quantity field defaults the quantity to one', function () {
    $this->actingAs($this->admin)->post('/assets', [
        'code' => 'AST-Q', 'name' => 'Switch',
        'asset_account_id' => $this->assetAccount->id,
        'accumulated_depreciation_account_id' => $this->accumAccount->id,
        'expense_account_id' => $this->expenseAccount->id,
        'acquisition_cost' => 1000, 'acquisition_date' => '2026-01-01', 'useful_life_months' => 12,
        'quantity' => '', 'unit' => '', 'unit_price' => '',
    ])->assertRedirect();

    expect((float) Asset::where('code', 'AST-Q')->value('quantity'))->toBe(1.0);
});
