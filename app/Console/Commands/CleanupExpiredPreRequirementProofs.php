<?php

namespace App\Console\Commands;

use App\Models\PreRequirement;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupExpiredPreRequirementProofs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pre-requirements:cleanup-proofs {--days=60 : Number of days after upload to retain each payment proof image}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete individual pre-requirement payment proof images older than 60 days from their upload date';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $expired = PreRequirement::query()
            ->whereNotNull('payment_image')
            ->whereRaw('COALESCE(payment_image_uploaded_at, paid_at, updated_at) <= ?', [$cutoff])
            ->get();

        $filesDeleted = 0;
        $recordsCleared = 0;

        foreach ($expired as $item) {
            if ($item->payment_image && Storage::disk('public')->exists($item->payment_image)) {
                if (Storage::disk('public')->delete($item->payment_image)) {
                    $filesDeleted++;
                }
            }

            $item->forceFill([
                'payment_image' => null,
                'payment_image_uploaded_at' => null,
            ])->save();

            $recordsCleared++;
        }

        $this->info("Pre-requirement proof cleanup complete (cutoff <= {$cutoff->toDateTimeString()}, retention: {$days} days).");
        $this->line(" - Records cleared in DB: {$recordsCleared}");
        $this->line(" - Image files deleted: {$filesDeleted}");

        return Command::SUCCESS;
    }
}
