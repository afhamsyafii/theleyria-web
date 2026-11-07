<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class CommunicationMessage extends Mailable
{
    public function __construct(public array $snapshot) {}

    public function build()
    {
        return $this->to($this->snapshot['recipient'])->from($this->snapshot['from_address'], $this->snapshot['sender_name'])->replyTo($this->snapshot['reply_to'])->subject($this->snapshot['subject'])->view('emails.communication', ['snapshot' => $this->snapshot])->text('emails.communication-text', ['snapshot' => $this->snapshot]);
    }
}
