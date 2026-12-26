<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DailyDigestMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(
        public array $report,
        public string $date,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Helpdesk daily digest - '.$this->date,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.daily-digest',
            with: ['report' => $this->report, 'date' => $this->date],
        );
    }
}
