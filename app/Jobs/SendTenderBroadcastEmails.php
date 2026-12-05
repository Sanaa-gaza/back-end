<?php

namespace App\Jobs;

use App\Mail\TenderBroadcastMail;
use App\Models\TenderBroadcast;
use App\Models\User;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Emails a broadcast to each applicant separately.
 *
 * Dispatched with dispatchAfterResponse(): Railway runs no queue worker yet
 * (Sprint 3 spec §5.6). Once a worker exists, implement ShouldQueue (+ Queueable)
 * and switch the call to dispatch().
 */
class SendTenderBroadcastEmails
{
    use Dispatchable;

    /**
     * @param  list<int>  $recipientIds
     */
    public function __construct(public TenderBroadcast $broadcast, public array $recipientIds) {}

    public function handle(): void
    {
        $this->broadcast->loadMissing('tender.institution');

        User::whereIn('id', $this->recipientIds)->each(function (User $user) {
            try {
                Mail::to($user->email)->send(new TenderBroadcastMail($this->broadcast));
            } catch (Throwable $e) {
                // One bad address must not stop the rest.
                report($e);
            }
        });
    }
}
