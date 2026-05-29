<?php

namespace App\Console\Commands;

use App\Models\SalesVisaApplication;
use App\Services\VisaApiService;
use Illuminate\Console\Command;

class BackfillVisaPackNames extends Command
{
    protected $signature   = 'visa:backfill-pack-names';
    protected $description = 'Backfill visa_pack_name for existing applications that have a null pack name';

    public function handle(VisaApiService $visaService): int
    {
        $applications = SalesVisaApplication::whereNull('visa_pack_name')->get();

        if ($applications->isEmpty()) {
            $this->info('Nothing to backfill — all applications already have a pack name.');
            return Command::SUCCESS;
        }

        $this->info("Backfilling {$applications->count()} application(s)...");

        // Cache packs by country to avoid repeated API calls
        $packCache = [];
        $updated   = 0;
        $failed    = 0;

        foreach ($applications as $application) {
            $countryId = $application->country_id;

            if (!isset($packCache[$countryId])) {
                $packCache[$countryId] = collect($visaService->getVisaPacks($countryId));
            }

            $pack = $packCache[$countryId]->firstWhere('id', $application->visa_pack_id);
            $name = $pack['title'] ?? ($pack['visa_type']['title'] ?? null);

            if ($name) {
                $application->update(['visa_pack_name' => $name]);
                $this->line("  ✓ App #{$application->id} → {$name}");
                $updated++;
            } else {
                $this->warn("  ✗ App #{$application->id} — could not resolve pack ID {$application->visa_pack_id} for country {$countryId}");
                $failed++;
            }
        }

        $this->newLine();
        $this->info("Done: {$updated} updated, {$failed} could not be resolved.");

        return Command::SUCCESS;
    }
}
