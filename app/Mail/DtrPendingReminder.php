<?php

namespace App\Mail;

use App\Models\DailyTimeRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DtrPendingReminder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public DailyTimeRecord $dtr,
        public string $studentName,
        public string $minutesPending,
        public string $coordinatorName,
        public string $approveUrl
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[OJT System] Reminder: DTR Pending Approval – ' . $this->studentName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.dtr-pending-reminder',
        );
    }
}

