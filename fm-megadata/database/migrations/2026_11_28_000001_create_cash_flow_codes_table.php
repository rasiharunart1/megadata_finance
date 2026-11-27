<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master Kode Arus Kas (template Excel, sheet Setup kolom G-I). Setiap baris jurnal akun kas/bank
 * nantinya membawa satu kode; laporan arus kas dikelompokkan lewat kolom `activity`, bukan awalan kode.
 *
 * Perusahaan yang sudah ada langsung diberi kode bawaan (filter tenant_id eksplisit per perusahaan).
 */
return new class extends Migration
{
    /** Salinan beku App\Models\CashFlowCode::DEFAULTS per 2026-11-28. */
    private const DEFAULTS = [
        ['OPR-001', 'Penerimaan Pelanggan', 'operasi'],
        ['OPR-002', 'Pembayaran Pemasok', 'operasi'],
        ['OPR-003', 'Pembayaran Gaji Karyawan', 'operasi'],
        ['OPR-004', 'Pembayaran Operasional', 'operasi'],
        ['OPR-005', 'Pembayaran Pajak', 'operasi'],
        ['INV-001', 'Pembelian Peralatan', 'investasi'],
        ['INV-002', 'Pembelian Kendaraan', 'investasi'],
        ['FIN-001', 'Setoran modal pemilik', 'pendanaan'],
        ['FIN-002', 'Pembagian Dividen', 'pendanaan'],
        ['TRF-001', 'Mutasi antar Kas/Bank', 'internal'],
    ];

    public function up(): void
    {
        Schema::create('cash_flow_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('code', 20);
            $table->string('name', 150);
            $table->string('activity', 16);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'code']);
            $table->index('tenant_id');
        });

        $now = now();
        foreach (DB::table('tenants')->pluck('id') as $tenantId) {
            foreach (self::DEFAULTS as $i => [$code, $name, $activity]) {
                DB::table('cash_flow_codes')->insert([
                    'tenant_id' => $tenantId,
                    'code' => $code,
                    'name' => $name,
                    'activity' => $activity,
                    'is_active' => true,
                    'sort_order' => ($i + 1) * 10,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_flow_codes');
    }
};
