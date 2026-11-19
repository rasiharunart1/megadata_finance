<?php

use App\Models\Account;
use App\Models\JournalTemplate;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->operator = User::factory()->create();
    $this->cash = Account::create([
        'code' => '1010', 'name' => 'Kas', 'category' => 'aset_lancar',
        'normal_balance' => 'D', 'is_active' => true,
    ]);
    $this->expense = Account::create([
        'code' => '5010', 'name' => 'Biaya Upstream', 'category' => 'biaya_produksi',
        'normal_balance' => 'D', 'is_active' => true,
    ]);
    $this->ppn = Account::create([
        'code' => '1410', 'name' => 'PPN Masukan', 'category' => 'aset_lancar',
        'normal_balance' => 'D', 'is_active' => true,
    ]);
    $this->ap = Account::create([
        'code' => '2010', 'name' => 'Hutang Usaha', 'category' => 'hutang',
        'normal_balance' => 'K', 'is_active' => true,
    ]);
});

function templatePayload($cash, $expense, $ppn, $ap)
{
    return [
        'name' => 'Tagihan Upstream + PPN',
        'description' => 'Pembelian bandwidth dengan PPN 11%',
        'lines' => [
            ['account_id' => $expense->id, 'side' => 'debit', 'amount_type' => 'ratio', 'amount' => 100],
            ['account_id' => $ppn->id, 'side' => 'debit', 'amount_type' => 'ratio', 'amount' => 11],
            ['account_id' => $ap->id, 'side' => 'credit', 'amount_type' => 'ratio', 'amount' => 111],
        ],
    ];
}

test('admin can create template', function () {
    $response = $this->actingAs($this->admin)->post('/journal-templates', templatePayload($this->cash, $this->expense, $this->ppn, $this->ap));

    $response->assertRedirect(route('journal-templates.index', absolute: false));
    $this->assertDatabaseHas('journal_templates', ['name' => 'Tagihan Upstream + PPN']);
    $this->assertDatabaseCount('journal_template_lines', 3);
});

test('operator cannot create template', function () {
    $response = $this->actingAs($this->operator)->post('/journal-templates', templatePayload($this->cash, $this->expense, $this->ppn, $this->ap));

    $response->assertForbidden();
});

test('template must have both debit and credit sides', function () {
    $payload = templatePayload($this->cash, $this->expense, $this->ppn, $this->ap);
    $payload['lines'][2]['side'] = 'debit';

    $response = $this->actingAs($this->admin)->post('/journal-templates', $payload);

    $response->assertSessionHasErrors('lines');
});

test('template ratio must balance debit vs credit', function () {
    $payload = templatePayload($this->cash, $this->expense, $this->ppn, $this->ap);
    $payload['lines'][2]['amount'] = 100; // credit 100 vs debit 111 -> unbalanced

    $response = $this->actingAs($this->admin)->post('/journal-templates', $payload);

    $response->assertSessionHasErrors('lines');
});

test('admin can update template', function () {
    $this->actingAs($this->admin)->post('/journal-templates', templatePayload($this->cash, $this->expense, $this->ppn, $this->ap));
    $template = JournalTemplate::first();

    $payload = templatePayload($this->cash, $this->expense, $this->ppn, $this->ap);
    $payload['name'] = 'Template Revisi';

    $response = $this->actingAs($this->admin)->put("/journal-templates/{$template->id}", $payload);

    $response->assertRedirect();
    expect($template->fresh()->name)->toBe('Template Revisi');
});

test('delete template removes it permanently with its lines', function () {
    $this->actingAs($this->admin)->post('/journal-templates', templatePayload($this->cash, $this->expense, $this->ppn, $this->ap));
    $template = JournalTemplate::first();

    $response = $this->actingAs($this->admin)->delete("/journal-templates/{$template->id}");

    $response->assertRedirect();
    expect(JournalTemplate::find($template->id))->toBeNull();
    $this->assertDatabaseCount('journal_templates', 0);
    $this->assertDatabaseCount('journal_template_lines', 0);
});
