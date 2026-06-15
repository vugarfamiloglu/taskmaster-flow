<?php

namespace App\Mail;

use App\Models\Employee;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;
use Illuminate\Queue\SerializesModels;

class DeadlineReminder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Employee $employee,
        public Collection $tasks,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'TaskMaster Flow — '.$this->tasks->count().' task(s) need your attention',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.deadline-reminder',
        );
    }
}
