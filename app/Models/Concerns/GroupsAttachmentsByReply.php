<?php

namespace App\Models\Concerns;

use Illuminate\Support\Collection;

/**
 * Splits a thread's attachments between the original message and its replies.
 * Attachments saved before the reply was recorded on them are matched by
 * uploader and time (they were saved within the same request as the reply).
 */
trait GroupsAttachmentsByReply
{
    abstract protected function replyKeyName(): string;

    public function attachmentsForReply($reply): Collection
    {
        return $this->attachments->filter(fn ($a) => $this->replyIdOf($a) === $reply->id)->values();
    }

    public function originalAttachments(): Collection
    {
        return $this->attachments->filter(fn ($a) => $this->replyIdOf($a) === null)->values();
    }

    private function replyIdOf($attachment): ?int
    {
        if ($id = $attachment->{$this->replyKeyName()}) {
            return (int) $id;
        }

        return $this->replies
            ->first(fn ($r) => $r->user_id === $attachment->uploaded_by
                && $r->created_at && $attachment->created_at
                && $r->created_at->diffInSeconds($attachment->created_at, true) <= 10)
            ?->id;
    }
}
