<?php

namespace App\Actions\Inquiries;

use App\Enums\InquiryStatus;
use App\Models\Inquiry;

class ChangeInquiryStatus
{
    /**
     * closed_at is set exactly when the inquiry is closed; it drives retention.
     */
    public function handle(Inquiry $inquiry, InquiryStatus $status): void
    {
        $inquiry->status = $status;
        $inquiry->closed_at = $status === InquiryStatus::Closed ? ($inquiry->closed_at ?? now()) : null;
        $inquiry->save();
    }
}
