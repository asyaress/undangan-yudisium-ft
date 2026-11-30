<?php

namespace Tests\Feature;

use App\Models\InvitationCategory;
use App\Models\User;
use App\Models\YudisiumPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventCoverTextTest extends TestCase
{
    use RefreshDatabase;

    private function makePeriodWithCategories(): YudisiumPeriod
    {
        $period = YudisiumPeriod::query()->create([
            'name' => 'Yudisium Test',
            'slug' => 'yudisium-test',
            'event_year' => 2026,
            'is_active' => true,
            'is_published' => true,
        ]);

        foreach (['pejabat', 'tendik'] as $index => $slug) {
            InvitationCategory::query()->create([
                'period_id' => $period->id,
                'slug' => $slug,
                'title' => ucfirst($slug),
                'recipient_label' => ucfirst($slug),
                'cover_text' => 'Program Sarjana Angkatan 84 Periode 4 Tahun 2026.',
                'invitation_text' => 'Teks.',
                'closing_text' => 'Terima kasih.',
                'sort_order' => $index + 1,
                'access_mode' => InvitationCategory::ACCESS_PRIVATE,
                'rsvp_enabled' => true,
            ]);
        }

        return $period;
    }

    public function test_event_cover_text_updates_every_category(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $period = $this->makePeriodWithCategories();
        $text = 'Program Magister dan Sarjana Angkatan 84 Periode 4 Tahun 2026.';

        $this->actingAs($admin)
            ->putJson(route('admin.periods.update', $period), [
                'name' => $period->name,
                'checkin_radius_meter' => 300,
                'cover_text' => $text,
            ])
            ->assertOk();

        $this->assertSame([$text, $text], $period->categories()->orderBy('id')->pluck('cover_text')->all());
    }

    public function test_blank_event_cover_text_keeps_category_texts(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $period = $this->makePeriodWithCategories();
        $period->categories()->where('slug', 'tendik')->update(['cover_text' => 'Teks khusus tendik.']);

        $this->actingAs($admin)
            ->putJson(route('admin.periods.update', $period), [
                'name' => $period->name,
                'checkin_radius_meter' => 300,
                'cover_text' => '',
            ])
            ->assertOk();

        $this->assertSame(
            ['Program Sarjana Angkatan 84 Periode 4 Tahun 2026.', 'Teks khusus tendik.'],
            $period->categories()->orderBy('id')->pluck('cover_text')->all()
        );
    }
}
