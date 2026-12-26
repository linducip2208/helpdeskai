<?php

namespace App\Console\Commands;

use App\Services\EmailPipingService;
use Illuminate\Console\Command;

class ParseInboundEmail extends Command
{
    protected $signature = 'email:parse {--file= : JSON payload file (reads STDIN when omitted)}';

    protected $description = 'Pipe an inbound email payload (JSON) into a ticket or ticket reply';

    public function handle(EmailPipingService $piping): int
    {
        $raw = $this->option('file')
            ? @file_get_contents((string) $this->option('file'))
            : stream_get_contents(STDIN);

        if ($raw === false || trim((string) $raw) === '') {
            $this->error('No email payload provided. Pass JSON via --file=path or STDIN.');

            return self::FAILURE;
        }

        $payload = json_decode((string) $raw, true);

        if (! is_array($payload)) {
            $this->error('Payload must be valid JSON.');

            return self::FAILURE;
        }

        $ticket = $piping->processEmail($payload);

        if (! $ticket) {
            $this->error('Email processing failed. Inspect email_logs for details.');

            return self::FAILURE;
        }

        $this->info("Processed email into ticket {$ticket->uid} (#{$ticket->id}).");

        return self::SUCCESS;
    }
}
