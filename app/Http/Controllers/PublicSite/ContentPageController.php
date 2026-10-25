<?php

namespace App\Http\Controllers\PublicSite;

use App\Enums\SiteSettingKey;
use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Support\Seo;
use App\Support\SiteSettings;
use Inertia\Inertia;
use Inertia\Response;

class ContentPageController extends Controller
{
    public function about(SiteSettings $settings, Seo $seo): Response
    {
        return Inertia::render('public/about', [
            'seo' => $seo->page('Tentang kami', 'Tentang Sodekat, situs untuk menelusuri properti yang dijual dan disewakan.', route('about')),
            // Neutral default: describes the website only, with no invented history or achievements.
            'content' => $settings->get(
                SiteSettingKey::AboutContent,
                "Sodekat adalah situs untuk menelusuri properti yang dijual maupun disewakan.\n\nSetiap listing menampilkan informasi utama seperti harga, lokasi, luas, dan kontak yang dapat Anda hubungi langsung.",
            ),
        ]);
    }

    public function contact(Seo $seo): Response
    {
        return Inertia::render('public/contact', [
            'seo' => $seo->page('Kontak', 'Hubungi Sodekat untuk pertanyaan tentang properti atau layanan kami.', route('contact')),
            'inquiryUrl' => route('contact.inquiries.store'),
        ]);
    }

    public function faq(Seo $seo): Response
    {
        return Inertia::render('public/faq', [
            'seo' => $seo->page('Pertanyaan yang sering diajukan', 'Jawaban atas pertanyaan yang sering diajukan tentang mencari properti di Sodekat.', route('faq')),
            'faqs' => Faq::query()->published()->get(['id', 'question', 'answer'])
                ->map(fn (Faq $faq): array => ['id' => $faq->id, 'question' => $faq->question, 'answer' => $faq->answer])
                ->all(),
        ]);
    }

    public function privacy(Seo $seo): Response
    {
        return Inertia::render('public/privacy', [
            'seo' => $seo->page('Kebijakan privasi', 'Data yang dikumpulkan Sodekat melalui situs ini dan cara kami menggunakannya.', route('privacy')),
            'retentionMonths' => config()->integer('inquiries.retention_months'),
        ]);
    }
}
