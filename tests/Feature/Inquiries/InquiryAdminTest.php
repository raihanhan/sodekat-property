<?php

use App\Enums\InquiryStatus;
use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Resources\Inquiries\Pages\ListInquiries;
use App\Filament\Resources\Inquiries\Pages\ViewInquiry;
use App\Models\Inquiry;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('administrators can list and view inquiries', function () {
    $this->actingAs($this->admin);
    $inquiries = Inquiry::factory()->count(3)->create();

    Livewire::test(ListInquiries::class)->assertCanSeeTableRecords($inquiries);
    $this->get(InquiryResource::getUrl('view', ['record' => $inquiries->first()]))
        ->assertOk()
        ->assertSee($inquiries->first()->message);
});

test('non-admin users cannot see inquiries', function () {
    $inquiry = Inquiry::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->get(InquiryResource::getUrl('index'))->assertForbidden();
    $this->get(InquiryResource::getUrl('view', ['record' => $inquiry]))->assertForbidden();
});

test('administrators cannot create or edit inquiries', function () {
    expect(Route::has('filament.admin.resources.inquiries.create'))->toBeFalse()
        ->and(Route::has('filament.admin.resources.inquiries.edit'))->toBeFalse()
        ->and($this->admin->can('create', Inquiry::class))->toBeFalse();
});

test('status changes keep closed_at consistent', function () {
    $this->actingAs($this->admin);
    $inquiry = Inquiry::factory()->create();

    Livewire::test(ViewInquiry::class, ['record' => $inquiry->getRouteKey()])->callAction('markInProgress');
    expect($inquiry->refresh())->status->toBe(InquiryStatus::InProgress)->closed_at->toBeNull();

    Livewire::test(ViewInquiry::class, ['record' => $inquiry->getRouteKey()])->callAction('markClosed');
    expect($inquiry->refresh())->status->toBe(InquiryStatus::Closed)->closed_at->not->toBeNull();

    Livewire::test(ViewInquiry::class, ['record' => $inquiry->getRouteKey()])->callAction('reopen');
    expect($inquiry->refresh())->status->toBe(InquiryStatus::New)->closed_at->toBeNull();
});

test('administrators can delete an inquiry permanently', function () {
    $this->actingAs($this->admin);
    $inquiry = Inquiry::factory()->create();

    Livewire::test(ListInquiries::class)->callAction(TestAction::make('delete')->table($inquiry));

    expect(Inquiry::count())->toBe(0);
});

test('the navigation badge counts new inquiries only', function () {
    Inquiry::factory()->count(2)->create();
    Inquiry::factory()->closed()->create();

    expect(InquiryResource::getNavigationBadge())->toBe('2');
});
