<?php

use App\Models\Inquiry;

test('inquiries are pruned twelve months after closing or after their last update', function () {
    $oldClosed = Inquiry::factory()->closed()->create(['closed_at' => now()->subMonths(13)]);
    $oldOpen = Inquiry::factory()->create(['updated_at' => now()->subMonths(13)]);
    $recentClosed = Inquiry::factory()->closed()->create(['closed_at' => now()->subMonths(2), 'updated_at' => now()->subMonths(14)]);
    $recentOpen = Inquiry::factory()->create(['updated_at' => now()->subMonths(11)]);

    $this->artisan('model:prune', ['--model' => [Inquiry::class]])->assertSuccessful();

    expect(Inquiry::pluck('id')->sort()->values()->all())
        ->toBe(collect([$recentClosed->id, $recentOpen->id])->sort()->values()->all());
    expect(Inquiry::find($oldClosed->id))->toBeNull()
        ->and(Inquiry::find($oldOpen->id))->toBeNull();
});

test('a pretend run deletes nothing', function () {
    Inquiry::factory()->closed()->create(['closed_at' => now()->subYears(2)]);

    $this->artisan('model:prune', ['--model' => [Inquiry::class], '--pretend' => true])->assertSuccessful();

    expect(Inquiry::count())->toBe(1);
});
