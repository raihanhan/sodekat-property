<?php

namespace App\Http\Controllers\PublicSite;

use App\Actions\Inquiries\StoreInquiry;
use App\Http\Controllers\Controller;
use App\Http\Requests\PublicSite\StoreInquiryRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * General inquiries from the contact page (the page itself arrives in Phase 13).
 */
class StoreContactInquiryController extends Controller
{
    public function __invoke(StoreInquiryRequest $request, StoreInquiry $storeInquiry): RedirectResponse
    {
        if (! $request->isLikelySpam()) {
            $storeInquiry->handle($request->inquiryData());
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pesan Anda terkirim. Kami akan segera menghubungi Anda.']);

        return back();
    }
}
