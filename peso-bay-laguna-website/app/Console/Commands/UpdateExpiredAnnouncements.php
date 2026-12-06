<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Announcement;

class UpdateExpiredAnnouncements extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'announcements:update-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update expired announcements to inactive status';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = now()->format('Y-m-d');

        // Update announcements where due_date_to has passed and status is Active
        $updatedCount = Announcement::where('status', 'Active')
            ->where('due_date_to', '<', $today)
            ->whereNotNull('due_date_to')
            ->update(['status' => 'Inactive']);

        if ($updatedCount > 0) {
            $this->info("Updated {$updatedCount} expired announcement(s) to inactive status.");
        } else {
            $this->info('No expired announcements found.');
        }

        return 0;
    }
}
