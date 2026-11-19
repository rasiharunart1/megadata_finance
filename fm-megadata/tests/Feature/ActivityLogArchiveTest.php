<?php

use App\Models\Activity;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config(['activitylog.enabled' => true, 'archive.disk' => 'archive-test', 'archive.keep_months' => 12]);
    config(['filesystems.disks.archive-test' => ['driver' => 'local', 'root' => storage_path('framework/testing/archive-test'), 'throw' => true]]);
    Storage::disk('archive-test')->deleteDirectory('activity-logs');

    $this->tenantA = Tenant::create(['name' => 'PT Arsip A', 'slug' => 'pt-arsip-a', 'is_active' => true]);
    $this->tenantB = Tenant::create(['name' => 'PT Arsip B', 'slug' => 'pt-arsip-b', 'is_active' => true]);
    $this->adminA = User::factory()->admin()->forTenant($this->tenantA->id)->create();
    $this->adminB = User::factory()->admin()->forTenant($this->tenantB->id)->create();
    $this->master = User::factory()->superAdmin()->create();
});

afterEach(function () {
    Storage::disk('archive-test')->deleteDirectory('activity-logs');
});

function archiveLog(User $causer, string $description, string $at, ?int $tenantId): int
{
    $activity = activity('akun')->causedBy($causer)->log($description);
    $activity->forceFill(['tenant_id' => $tenantId, 'created_at' => Carbon::parse($at), 'updated_at' => Carbon::parse($at)])->save();

    return $activity->id;
}

function readArchive(string $path): array
{
    $disk = Storage::disk('archive-test');
    $temp = tempnam(sys_get_temp_dir(), 'tst');
    file_put_contents($temp, $disk->get($path));
    $rows = [];
    $gz = gzopen($temp, 'rb');
    while (! gzeof($gz)) {
        $line = gzgets($gz);
        if ($line !== false && trim($line) !== '') {
            $rows[] = json_decode($line, true);
        }
    }
    gzclose($gz);
    unlink($temp);

    return $rows;
}

test('old logs are archived per month and scope, then removed from the database', function () {
    $old = Carbon::now()->subMonths(14)->startOfMonth()->addDays(3)->toDateTimeString();
    $recent = Carbon::now()->subDays(5)->toDateTimeString();

    $a1 = archiveLog($this->adminA, 'A lama 1', $old, $this->tenantA->id);
    $a2 = archiveLog($this->adminA, 'A lama 2', $old, $this->tenantA->id);
    $b1 = archiveLog($this->adminB, 'B lama', $old, $this->tenantB->id);
    $m1 = archiveLog($this->master, 'Master lama', $old, $this->tenantA->id);
    $keep = archiveLog($this->adminA, 'A baru', $recent, $this->tenantA->id);

    $this->artisan('logs:archive')->assertExitCode(0);

    expect(DB::table('activity_log')->pluck('id')->all())->toBe([$keep]);

    $month = Carbon::parse($old);
    $dir = 'activity-logs/'.$month->format('Y').'/'.$month->format('m');
    $disk = Storage::disk('archive-test');

    expect($disk->exists("$dir/tenant-{$this->tenantA->id}.part-1.jsonl.gz"))->toBeTrue()
        ->and($disk->exists("$dir/tenant-{$this->tenantB->id}.part-1.jsonl.gz"))->toBeTrue()
        ->and($disk->exists("$dir/platform.part-1.jsonl.gz"))->toBeTrue();

    $tenantARows = readArchive("$dir/tenant-{$this->tenantA->id}.part-1.jsonl.gz");
    expect(collect($tenantARows)->pluck('id')->all())->toBe([$a1, $a2])
        ->and(collect($tenantARows)->pluck('description')->all())->toBe(['A lama 1', 'A lama 2']);

    // Log Super Admin (walau terjadi di dalam perusahaan A) hanya ada di arsip platform
    $platformRows = readArchive("$dir/platform.part-1.jsonl.gz");
    expect(collect($platformRows)->pluck('id')->all())->toBe([$m1])
        ->and(collect($tenantARows)->pluck('id')->contains($m1))->toBeFalse()
        ->and($b1)->toBeInt();
});

test('manifest records rows, hash and schema version', function () {
    $old = Carbon::now()->subMonths(13)->startOfMonth()->addDay()->toDateTimeString();
    archiveLog($this->adminA, 'Satu', $old, $this->tenantA->id);
    archiveLog($this->adminA, 'Dua', $old, $this->tenantA->id);

    $this->artisan('logs:archive')->assertExitCode(0);

    $month = Carbon::parse($old);
    $path = 'activity-logs/'.$month->format('Y').'/'.$month->format('m')."/tenant-{$this->tenantA->id}.part-1.jsonl.gz";
    $manifest = json_decode(Storage::disk('archive-test')->get($path.'.manifest.json'), true);

    expect($manifest['rows'])->toBe(2)
        ->and($manifest['scope'])->toBe("tenant-{$this->tenantA->id}")
        ->and($manifest['month'])->toBe($month->format('Y-m'))
        ->and($manifest['schema_version'])->toBe(1)
        ->and($manifest['sha256'])->toBe(hash('sha256', Storage::disk('archive-test')->get($path)));
});

test('dry run changes nothing', function () {
    $old = Carbon::now()->subMonths(15)->toDateTimeString();
    archiveLog($this->adminA, 'Tetap ada', $old, $this->tenantA->id);

    $this->artisan('logs:archive', ['--dry-run' => true])->expectsOutputToContain('Akan mengarsipkan')->assertExitCode(0);

    expect(DB::table('activity_log')->count())->toBe(1)
        ->and(Storage::disk('archive-test')->allFiles('activity-logs'))->toBeEmpty();
});

test('nothing is archived when all logs are within the retention window', function () {
    archiveLog($this->adminA, 'Baru', Carbon::now()->subDays(2)->toDateTimeString(), $this->tenantA->id);

    $this->artisan('logs:archive')->expectsOutputToContain('Tidak ada log')->assertExitCode(0);

    expect(DB::table('activity_log')->count())->toBe(1);
});

test('running the archive twice does not duplicate or lose rows', function () {
    $old = Carbon::now()->subMonths(14)->toDateTimeString();
    archiveLog($this->adminA, 'Sekali saja', $old, $this->tenantA->id);

    $this->artisan('logs:archive')->assertExitCode(0);
    $this->artisan('logs:archive')->assertExitCode(0);

    $files = collect(Storage::disk('archive-test')->allFiles('activity-logs'))->filter(fn ($f) => str_ends_with($f, '.jsonl.gz'));
    expect($files)->toHaveCount(1);

    // Baris susulan untuk bulan yang sama masuk ke part berikutnya
    archiveLog($this->adminA, 'Susulan', $old, $this->tenantA->id);
    $this->artisan('logs:archive')->assertExitCode(0);

    $files = collect(Storage::disk('archive-test')->allFiles('activity-logs'))->filter(fn ($f) => str_ends_with($f, '.jsonl.gz'));
    expect($files)->toHaveCount(2)->and(DB::table('activity_log')->count())->toBe(0);
});

test('verify passes for intact archives and fails when a file is tampered with', function () {
    archiveLog($this->adminA, 'Utuh', Carbon::now()->subMonths(14)->toDateTimeString(), $this->tenantA->id);
    $this->artisan('logs:archive')->assertExitCode(0);

    $this->artisan('logs:verify')->assertExitCode(0);

    $file = collect(Storage::disk('archive-test')->allFiles('activity-logs'))->first(fn ($f) => str_ends_with($f, '.jsonl.gz'));
    Storage::disk('archive-test')->put($file, 'rusak');

    $this->artisan('logs:verify')->expectsOutputToContain('HASH BEDA')->assertExitCode(1);
});

test('verify reports a missing data file', function () {
    archiveLog($this->adminA, 'Akan hilang', Carbon::now()->subMonths(14)->toDateTimeString(), $this->tenantA->id);
    $this->artisan('logs:archive')->assertExitCode(0);

    $file = collect(Storage::disk('archive-test')->allFiles('activity-logs'))->first(fn ($f) => str_ends_with($f, '.jsonl.gz'));
    Storage::disk('archive-test')->delete($file);

    $this->artisan('logs:verify')->expectsOutputToContain('HILANG')->assertExitCode(1);
});

test('oversized log properties are trimmed before they are stored', function () {
    $activity = activity('akun')
        ->causedBy($this->adminA)
        ->withProperties([
            'catatan' => str_repeat('x', 5000),
            'ids' => range(1, 300),
            'kecil' => 'aman',
        ])
        ->log('Properti besar');

    $stored = Activity::withoutGlobalScopes()->find($activity->id)->properties->toArray();

    expect(mb_strlen($stored['catatan']))->toBeLessThan(600)
        ->and($stored['catatan'])->toContain('[dipotong]')
        ->and(count($stored['ids']))->toBeLessThanOrEqual(51)
        ->and($stored['kecil'])->toBe('aman');
});

test('properties that stay huge are reduced to their keys', function () {
    $payload = [];
    for ($i = 0; $i < 60; $i++) {
        $payload["kolom_{$i}"] = array_fill(0, 49, str_repeat('y', 480));
    }

    $slim = Activity::slimProperties($payload);

    expect($slim)->toHaveKey('_dipotong')->and($slim['_dipotong'])->toBeTrue()->and($slim['kunci'])->toBeArray();
});
