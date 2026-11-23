<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AuditMigrationLedger extends Command
{
    protected $signature = 'migration:audit {--fail-on-pending : Return a failure status when migrations are pending}';

    protected $description = 'Check that migration files are tracked by the central database and no research database has a split ledger';

    public function handle(): int
    {
        $defaultConnection = config('database.default');
        $centralDatabase = DB::connection($defaultConnection)->getDatabaseName();
        $files = collect(glob(database_path('migrations/*.php')))
            ->map(fn (string $path): string => pathinfo($path, PATHINFO_FILENAME))
            ->sort()
            ->values();

        if (! Schema::connection($defaultConnection)->hasTable('migrations')) {
            $this->error("Central migration table is missing from {$centralDatabase}.");

            return self::FAILURE;
        }

        $records = DB::connection($defaultConnection)->table('migrations')->get(['migration', 'batch']);
        $recorded = $records->pluck('migration');
        $pending = $files->diff($recorded)->values();
        $orphaned = $recorded->diff($files)->values();
        $invalidBatch = $records->where('batch', '<=', 0)->pluck('migration')->values();
        $duplicates = $recorded->duplicates()->unique()->values();
        $splitLedgers = $this->splitLedgers($defaultConnection, $centralDatabase);

        $this->table(['Check', 'Result'], [
            ['Central database', $centralDatabase],
            ['Migration files', (string) $files->count()],
            ['Central records', (string) $records->count()],
            ['Pending', (string) $pending->count()],
            ['Unknown records', (string) $orphaned->count()],
            ['Invalid batches', (string) $invalidBatch->count()],
            ['Duplicate records', (string) $duplicates->count()],
            ['Split ledgers', (string) count($splitLedgers)],
        ]);

        $this->reportList('Pending migrations', $pending->all());
        $this->reportList('Records without files', $orphaned->all());
        $this->reportList('Records with batch <= 0', $invalidBatch->all());
        $this->reportList('Duplicate records', $duplicates->all());
        $this->reportList('Non-central migration tables', $splitLedgers);

        $hasStructuralError = $orphaned->isNotEmpty()
            || $invalidBatch->isNotEmpty()
            || $duplicates->isNotEmpty()
            || $splitLedgers !== [];

        if ($hasStructuralError || ($this->option('fail-on-pending') && $pending->isNotEmpty())) {
            $this->error('Migration ledger audit failed. Do not run migrations until the mismatch is understood.');

            return self::FAILURE;
        }

        if ($pending->isNotEmpty()) {
            $this->warn('Pending migrations found. Review them, back up all databases, then run migrate explicitly.');
        } else {
            $this->info('Migration ledger is consistent.');
        }

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function splitLedgers(string $defaultConnection, string $centralDatabase): array
    {
        $found = [];

        foreach (array_keys(config('database.connections', [])) as $connection) {
            if ($connection === $defaultConnection) {
                continue;
            }

            try {
                $database = DB::connection($connection)->getDatabaseName();
                if ($database === $centralDatabase) {
                    continue;
                }
                if (Schema::connection($connection)->hasTable('migrations')) {
                    $found[] = "{$connection}:{$database}.migrations";
                }
            } catch (Throwable) {
                // Optional databases may not exist in every environment.
            }
        }

        return array_values(array_unique($found));
    }

    /** @param list<string> $items */
    private function reportList(string $title, array $items): void
    {
        if ($items === []) {
            return;
        }

        $this->newLine();
        $this->warn($title.':');
        foreach ($items as $item) {
            $this->line('  - '.$item);
        }
    }
}
