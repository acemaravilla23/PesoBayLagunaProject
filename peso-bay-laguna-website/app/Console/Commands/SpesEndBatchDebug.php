<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SpesEndBatchDebug extends Command
{
    /**
     * The name and signature of the console command.
     *
     * Usage:
     *  php artisan spes:end-batch-debug                 # Uses current ongoing batch
     *  php artisan spes:end-batch-debug 2026            # Explicit batch_id
     *  php artisan spes:end-batch-debug --apply-fix     # Apply fix to reset statuses
     *  php artisan spes:end-batch-debug --dry-run       # Log only, no DB changes
     */
    protected $signature = 'spes:end-batch-debug {batch_id?} {--apply-fix} {--dry-run}';

    /**
     * The console command description.
     */
    protected $description = 'Debug SPES end-batch transitions, log Paused/Applied Renewal, and optionally apply fix to reset statuses to For Renewal.';

    public function handle(): int
    {
        $inputBatchId = $this->argument('batch_id');
        $applyFix = (bool) $this->option('apply-fix');
        $dryRun = (bool) $this->option('dry-run');

        // Resolve target batch
        $batch = null;
        if ($inputBatchId) {
            $batch = DB::table('spes_batch_tbl')->where('spes_batch_id', $inputBatchId)->first();
        } else {
            $batch = DB::table('spes_batch_tbl')->where('status', 'Ongoing')->orderByDesc('spes_batch_id')->first();
        }

        if (!$batch) {
            $this->error('No target batch found. Provide {batch_id} or ensure an Ongoing batch exists.');
            return self::FAILURE;
        }

        $batchId = $batch->spes_batch_id;
        $this->info("Target Batch ID: {$batchId} | Status: {$batch->status}");
        if (isset($batch->batch_name)) {
            $this->line("Batch Name: {$batch->batch_name}");
        }
        if (isset($batch->year)) {
            $this->line("Batch Year: {$batch->year}");
        }

        // Gather scholars in this batch
        $spesInBatch = DB::table('spes_tbl')
            ->select('spes_id', 'status')
            ->where('spes_batch_id', $batchId)
            ->get();

        $totalSpes = $spesInBatch->count();
        $pausedSpesIds = $spesInBatch->where('status', 'Paused Renewal')->pluck('spes_id')->all();
        $appliedSpesIds = $spesInBatch->where('status', 'Applied Renewal')->pluck('spes_id')->all();

        $this->line("Total SPES in batch: {$totalSpes}");
        $this->line('—');
        $this->info('Status Counts (spes_tbl.status):');
        $statusCounts = $spesInBatch->groupBy('status')->map->count();
        foreach ($statusCounts as $status => $count) {
            $this->line("  {$status}: {$count}");
        }

        // Inspect availment statuses for Paused Renewal scholars
        $this->line('—');
        $this->info('Inspecting Paused Renewal scholars in spes_availment_tbl...');
        $pausedAvailments = collect();
        if (!empty($pausedSpesIds)) {
            $pausedAvailments = DB::table('spes_availment_tbl')
                ->select(
                    'spes_id',
                    'status',
                    '1st_availment_status',
                    '2nd_availment_status',
                    '3rd_availment_status',
                    '4th_availment_status'
                )
                ->whereIn('spes_id', $pausedSpesIds)
                ->get();

            $pausedCount = $pausedAvailments->count();
            $this->line("Paused Renewal scholars found: {$pausedCount}");
            if ($pausedCount > 0) {
                $this->line('Sample of first 5 Paused Renewal availment status rows:');
                $pausedAvailments->take(5)->each(function ($row) {
                    $this->line(
                        sprintf(
                            '  spes_id=%s | spes_availment_tbl.status=%s | 1st=%s 2nd=%s 3rd=%s 4th=%s',
                            $row->spes_id,
                            $row->status ?? 'NULL',
                            $row->{'1st_availment_status'} ?? 'NULL',
                            $row->{'2nd_availment_status'} ?? 'NULL',
                            $row->{'3rd_availment_status'} ?? 'NULL',
                            $row->{'4th_availment_status'} ?? 'NULL'
                        )
                    );
                });

                // Aggregate counts of Paused Renewal occurrences across columns
                $columns = ['status', '1st_availment_status', '2nd_availment_status', '3rd_availment_status', '4th_availment_status'];
                foreach ($columns as $col) {
                    $countPaused = $pausedAvailments->filter(function ($row) use ($col) {
                        return ($row->{$col} ?? null) === 'Paused Renewal';
                    })->count();
                    $countForRenewal = $pausedAvailments->filter(function ($row) use ($col) {
                        return ($row->{$col} ?? null) === 'For Renewal';
                    })->count();
                    $countOngoing = $pausedAvailments->filter(function ($row) use ($col) {
                        return ($row->{$col} ?? null) === 'Ongoing';
                    })->count();
                    $this->line("  Column {$col}: Paused={$countPaused} | ForRenewal={$countForRenewal} | Ongoing={$countOngoing}");
                }
            }
        } else {
            $this->line('No Paused Renewal scholars found in this batch.');
        }

        // Inspect Applied Renewal scholars
        $this->line('—');
        $this->info('Inspecting Applied Renewal scholars...');
        $appliedAvailments = collect();
        if (!empty($appliedSpesIds)) {
            $appliedAvailments = DB::table('spes_availment_tbl')
                ->select(
                    'spes_id',
                    'status',
                    '1st_availment_status',
                    '2nd_availment_status',
                    '3rd_availment_status',
                    '4th_availment_status'
                )
                ->whereIn('spes_id', $appliedSpesIds)
                ->get();

            $this->line("Applied Renewal scholars found: " . $appliedAvailments->count());
        } else {
            $this->line('No Applied Renewal scholars found in this batch.');
        }

        // Determine next ongoing batch (if any)
        $nextBatch = DB::table('spes_batch_tbl')
            ->where('status', 'Ongoing')
            ->where('spes_batch_id', '>', $batchId)
            ->orderBy('spes_batch_id')
            ->first();

        if ($nextBatch) {
            $this->line("Next Ongoing Batch ID: {$nextBatch->spes_batch_id}");
        } else {
            $this->line('No next Ongoing batch found. Scholars will retain current batch_id unless updated later.');
        }

        // Optional Fix: Reset Paused Renewal to For Renewal without advancing availments
        if ($applyFix) {
            if ($dryRun) {
                $this->comment('[DRY-RUN] Would apply fix: reset statuses from Paused Renewal to For Renewal');
            } else {
                $this->warn('Applying fix: reset statuses from Paused Renewal to For Renewal...');
            }

            $updatedSpes = 0;
            $updatedAvailmentRows = 0;

            if (!empty($pausedSpesIds)) {
                // Update spes_tbl.status and optionally move to next batch
                if ($dryRun) {
                    $this->line('[DRY-RUN] Would update spes_tbl.status = "For Renewal" for ' . count($pausedSpesIds) . ' records.');
                } else {
                    $updatedSpes = DB::table('spes_tbl')
                        ->whereIn('spes_id', $pausedSpesIds)
                        ->update([
                            'status' => 'For Renewal',
                            // Anchor to the provided batch_id (the cycle being ended)
                            'spes_batch_id' => $batchId,
                        ]);
                    $this->line("Updated spes_tbl rows: {$updatedSpes}");
                }

                // Reset spes_availment_tbl.status and all *_availment_status columns that are Paused Renewal
                if ($dryRun) {
                    $this->line('[DRY-RUN] Would reset spes_availment_tbl statuses to For Renewal for Paused Renewal scholars.');
                } else {
                    // Reset main status when it is Paused Renewal
                    $updatedAvailmentRows += DB::table('spes_availment_tbl')
                        ->whereIn('spes_id', $pausedSpesIds)
                        ->where('status', 'Paused Renewal')
                        ->update(['status' => 'For Renewal']);

                    // Reset each availment_status column from Paused Renewal -> For Renewal
                    $columnsToReset = ['1st_availment_status', '2nd_availment_status', '3rd_availment_status', '4th_availment_status'];
                    foreach ($columnsToReset as $col) {
                        $updatedAvailmentRows += DB::table('spes_availment_tbl')
                            ->whereIn('spes_id', $pausedSpesIds)
                            ->where($col, 'Paused Renewal')
                            ->update([$col => 'For Renewal']);
                    }

                    $this->line("Updated spes_availment_tbl status cells: {$updatedAvailmentRows}");
                }
            } else {
                $this->line('No Paused Renewal scholars to fix.');
            }
        }

        $this->line('—');
        $this->info('Done. Review the above logs to diagnose end-batch behavior.');

        return self::SUCCESS;
    }
}