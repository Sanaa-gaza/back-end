<?php

namespace App\Mail;

use App\Models\TenderBroadcast;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** One copy per recipient, so applicants never see each other's addresses (S3-05). */
class TenderBroadcastMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public TenderBroadcast $broadcast) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->broadcast->subject.' - صنعة');
    }

    public function content(): Content
    {
        $tender = $this->broadcast->tender;

        return new Content(
            htmlString: sprintf(
                '<div dir="rtl"><p>رسالة من %s بخصوص المناقصة «%s» (%s):</p><p>%s</p><p style="color:#888">وصلتك هذه الرسالة لأنك قدّمت عرضاً على هذه المناقصة في منصة صنعة.</p></div>',
                e($tender->institution->institution_name),
                e($tender->title),
                e($tender->reference_number),
                nl2br(e($this->broadcast->body))
            ),
        );
    }
}
