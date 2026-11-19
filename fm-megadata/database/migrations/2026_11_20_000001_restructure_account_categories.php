<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Lepas constraint enum lama agar kategori baru bisa disimpan.
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE accounts DROP CONSTRAINT IF EXISTS accounts_category_check');
            DB::statement('ALTER TABLE accounts ALTER COLUMN category TYPE varchar(30)');
        } else {
            Schema::table('accounts', function (Blueprint $table) {
                $table->string('category', 30)->change();
            });
        }

        // 2. Hapus parent akun (struktur bagan akun kini datar).
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
        });

        // 3. Saldo awal per akun + penanda akun Laba Ditahan.
        Schema::table('accounts', function (Blueprint $table) {
            $table->decimal('opening_balance', 18, 2)->default(0)->after('normal_balance');
            $table->boolean('is_retained_earnings')->default(false)->after('opening_balance');
        });

        // 4. Petakan kategori lama (non-destruktif; data tidak dihapus).
        //    aset → lancar (kode 1-1xxxx) / tidak lancar (selain itu); BHP USO → beban lain.
        DB::table('accounts')->where('category', 'aset')
            ->where('code', 'like', '1-1%')->update(['category' => 'aset_lancar']);
        DB::table('accounts')->where('category', 'aset')->update(['category' => 'aset_tidak_lancar']);
        DB::table('accounts')->where('category', 'beban_bhp_uso')->update(['category' => 'beban_lain']);

        DB::table('accounts')->where('category', 'ekuitas')
            ->where('name', 'like', '%laba ditahan%')->update(['is_retained_earnings' => true]);
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn(['opening_balance', 'is_retained_earnings']);
            $table->foreignId('parent_id')->nullable()->constrained('accounts')->nullOnDelete();
        });

        DB::table('accounts')->whereIn('category', ['aset_lancar', 'aset_tidak_lancar'])->update(['category' => 'aset']);
    }
};
