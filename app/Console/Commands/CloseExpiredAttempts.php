<?php

namespace App\Console\Commands;

use App\Services\Contracts\AttemptServiceInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class CloseExpiredAttempts extends Command
{
    protected $signature = 'attempts:close-expired';

    protected $description = 'Submit and score exam attempts whose active section is past its grace period';

    public function handle(AttemptServiceInterface $attempts): int
    {
        $closed = 0;
        $failed = 0;

        foreach ($attempts->expiredSections() as $section) {
            try {
                $submitted = $attempts->closeExpired($section->attempt_id, $section->id);
            } catch (Throwable $exception) {
                report($exception);
                $this->error("Could not close exam attempt {$section->attempt_id}.");
                $failed++;

                continue;
            }

            if ($submitted) {
                $closed++;
                Log::info('Expired exam attempt auto-submitted.', [
                    'attempt_id' => $section->attempt_id,
                    'attempt_section_id' => $section->id,
                ]);
            }
        }

        $this->info("Closed {$closed} expired attempt(s); {$failed} failed.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
