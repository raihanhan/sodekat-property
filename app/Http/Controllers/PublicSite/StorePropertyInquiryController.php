<?php

namespace App\Http\Controllers\PublicSite;

use App\Actions\Inquiries\StoreInquiry;
use App\Http\Controllers\Controller;
use App\Http\Requests\PublicSite\StoreInquiryRequest;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class StorePropertyInquiryController extends Controller
{
    public function __invoke(StoreInquiryRequest $request, string $slug, StoreInquiry $storeInquiry): RedirectResponse
    {
        $property = Property::query()->publiclyVisible()->where('slug', $slug)->firstOrFail();

        // Honeypot hits get the same response as real submissions but are not stored.
        if (! $request->isLikelySpam()) {
            $storeInquiry->handle($request->inquiryData(), $property);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pertanyaan Anda terkirim. Kami akan segera menghubungi Anda.']);

        return back();
    }
}
