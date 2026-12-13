<?php

namespace App\Console\Commands;

use App\Services\Magazine\MagazineEditionGenerationService;
use Illuminate\Console\Command;
use InvalidArgumentException;

final class GenerateMagazineEditions extends Command
{
    protected $signature = 'magazine:generate-drafts {--date= : Reference date in Asia/Dhaka (YYYY-MM-DD)} {--dry-run : Preview without writing}';

    protected $description = 'Ensure current weekly and monthly Magazine editions exist without publishing them';

    public function handle(MagazineEditionGenerationService $service): int
    {
        $date = $this->option('date');

        try {
            $reference = $service->reference($date);
            if ($this->option('dry-run')) {
                foreach ($service->preview($reference) as $row) {
                    $this->line($row['key'].' '.$row['start'].' to '.$row['end'].' '.($row['exists'] ? 'exists' : 'would create'));
                }
                $this->info('Dry run: no writes.');

                return self::SUCCESS;
            }
            $service->generate($reference);
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Weekly and monthly editions ensured; no publication or activation performed.');

        return self::SUCCESS;
    }
}
