<?php

namespace App\Traits;

use App\Models\ChangeOrderLog;

trait LogsChangeOrderActivity
{
    /**
     * Record an event log for a change order.
     */
   public function logActivity(int $changeOrderId, string $action, string $title, ?string $description = null, ?array $metaData = null): void
    {
        ChangeOrderLog::create([
            'change_order_id' => $changeOrderId,
            'user_id'         => auth()->id(),
            'action'          => $action,
            'title'           => $title,
            'description'     => $description,
            'meta_data'       => $metaData ? json_encode($metaData) : null,
        ]);
    }
}   