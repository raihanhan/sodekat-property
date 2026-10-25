<?php

namespace App\Actions\Inquiries;

use App\Enums\InquirySource;
use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use App\Models\Property;

class StoreInquiry
{
    /**
     * Store a visitor inquiry. Only the submitted contact details, the message,
     * and the consent time are kept; no IP address or user agent is recorded.
     *
     * @param  array{name: string, phone: string|null, email: string|null, message: string}  $data
     */
    public function handle(array $data, ?Property $property = null): Inquiry
    {
        $inquiry = new Inquiry($data);
        $inquiry->source = $property === null ? InquirySource::Contact : InquirySource::Property;
        $inquiry->property_id = $property?->id;
        $inquiry->property_title_snapshot = $property?->title;
        $inquiry->status = InquiryStatus::New;
        $inquiry->consented_at = now();
        $inquiry->save();

        return $inquiry;
    }
}
