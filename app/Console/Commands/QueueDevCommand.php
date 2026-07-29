<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class QueueDevCommand extends Command
{
    protected $signature = 'queue:dev
                            {--timeout=900 : Seconds before a job times out (match promotion-generate Horizon supervisor)}
                            {--tries=3 : Number of attempts per job}';

    protected $description = 'Run promotion queue workers (Windows-compatible alternative to Horizon)';

    public function handle(): int
    {
        $queues = implode(',', [
            (string) config('promotion.queues.generate', 'promotion-generate'),
            (string) config('promotion.queues.publish', 'promotion-publish'),
            'default',
        ]);

        $this->components->info("Processing queues: {$queues}");

        if (PHP_OS_FAMILY === 'Windows') {
            $this->components->warn('Horizon cannot run on Windows — using queue:work instead.');
            $this->components->warn('View the dashboard at /horizon once jobs are dispatched to Redis.');
        }

        return $this->call('queue:work', [
            '--queue' => $queues,
            '--tries' => (string) $this->option('tries'),
            '--timeout' => (string) $this->option('timeout'),
            '--sleep' => '3',
            '--rest' => '1',
        ]);
    }
}
