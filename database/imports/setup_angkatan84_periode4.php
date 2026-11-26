<?php

$basePath = dirname(__DIR__, 2);

require $basePath.'/vendor/autoload.php';

$app = require $basePath.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\InvitationCategory;
use App\Models\InvitationRecipient;
use App\Models\InvitationRecipientRole;
use App\Models\YudisiumPeriod;
use Illuminate\Support\Facades\DB;

$source = YudisiumPeriod::query()
    ->where('slug', 'yudisium-tahun-2026-angkatan-83-periode-3')
    ->with(['categories', 'recipients.roles'])
    ->firstOrFail();

DB::transaction(function () use ($source) {
    YudisiumPeriod::query()->where('is_active', true)->update(['is_active' => false]);

    $existing = YudisiumPeriod::query()
        ->where('slug', 'yudisium-tahun-2026-angkatan-84-periode-4')
        ->first();

    if ($existing) {
        echo "Periode sudah ada #{$existing->id}, akan dipakai ulang.\n";
        $period = $existing;
        $period->fill([
            'name' => 'Yudisium Tahun 2026 Angkatan 84 Periode 4',
            'event_year' => 2026,
            'cohort_label' => '84',
            'period_label' => 'Periode 4',
            'event_date' => '2026-12-01',
            'event_time' => $source->event_time ?: '09.00 s/d Selesai',
            'location' => $source->location ?: 'Gedung Hexagon Fakultas Teknik UNMUL',
            'address' => $source->address ?: 'Jl. Sambaliung No.9, Gunung Kelua, Samarinda',
            'agenda_items' => $source->agenda_items,
            'event_notes' => $source->event_notes,
            'signature_city' => 'Samarinda',
            'signer_name' => $source->signer_name,
            'signer_title' => $source->signer_title,
            'is_active' => true,
            'is_published' => true,
            'rsvp_deadline' => '2026-12-01 09:00:00',
            'checkin_opens_at' => '2026-11-01 00:00:00',
            'checkin_closes_at' => '2026-12-01 23:59:59',
            'checkin_latitude' => $source->checkin_latitude,
            'checkin_longitude' => $source->checkin_longitude,
            'checkin_radius_meter' => $source->checkin_radius_meter,
            'checkin_location_required' => $source->checkin_location_required,
        ])->save();
    } else {
        $period = YudisiumPeriod::create([
            'name' => 'Yudisium Tahun 2026 Angkatan 84 Periode 4',
            'slug' => 'yudisium-tahun-2026-angkatan-84-periode-4',
            'event_year' => 2026,
            'cohort_label' => '84',
            'period_label' => 'Periode 4',
            'event_date' => '2026-12-01',
            'event_time' => $source->event_time ?: '09.00 s/d Selesai',
            'location' => $source->location ?: 'Gedung Hexagon Fakultas Teknik UNMUL',
            'address' => $source->address ?: 'Jl. Sambaliung No.9, Gunung Kelua, Samarinda',
            'agenda_items' => $source->agenda_items,
            'event_notes' => $source->event_notes,
            'signature_city' => 'Samarinda',
            'signer_name' => $source->signer_name,
            'signer_title' => $source->signer_title,
            'is_active' => true,
            'is_published' => true,
            'rsvp_deadline' => '2026-12-01 09:00:00',
            'checkin_opens_at' => '2026-11-01 00:00:00',
            'checkin_closes_at' => '2026-12-01 23:59:59',
            'checkin_latitude' => $source->checkin_latitude,
            'checkin_longitude' => $source->checkin_longitude,
            'checkin_radius_meter' => $source->checkin_radius_meter,
            'checkin_location_required' => $source->checkin_location_required,
        ]);
        echo "Periode baru dibuat #{$period->id}\n";
    }

    $categoryMap = [];
    foreach ($source->categories->sortBy('sort_order') as $sourceCategory) {
        $category = InvitationCategory::query()->updateOrCreate(
            [
                'period_id' => $period->id,
                'slug' => $sourceCategory->slug,
            ],
            [
                'title' => $sourceCategory->title,
                'recipient_label' => $sourceCategory->recipient_label,
                'cover_text' => $sourceCategory->cover_text,
                'invitation_text' => $sourceCategory->invitation_text,
                'closing_text' => $sourceCategory->closing_text,
                'sort_order' => $sourceCategory->sort_order,
                'access_mode' => $sourceCategory->access_mode,
                'rsvp_enabled' => $sourceCategory->rsvp_enabled,
            ]
        );
        $categoryMap[$sourceCategory->id] = $category->id;
        echo "CAT {$category->slug} -> #{$category->id}\n";
    }

    // Hapus recipient lama periode ini lalu clone ulang dari sumber, RSVP reset.
    $oldRecipientIds = InvitationRecipient::query()
        ->where('period_id', $period->id)
        ->pluck('id');
    if ($oldRecipientIds->isNotEmpty()) {
        InvitationRecipientRole::query()->whereIn('recipient_id', $oldRecipientIds)->delete();
        InvitationRecipient::query()->whereIn('id', $oldRecipientIds)->delete();
    }

    $cloned = 0;
    foreach ($source->recipients as $sourceRecipient) {
        $newCategoryId = $categoryMap[$sourceRecipient->category_id] ?? null;
        if (! $newCategoryId) {
            echo "SKIP recipient tanpa kategori: {$sourceRecipient->name}\n";
            continue;
        }

        $recipient = InvitationRecipient::create([
            'period_id' => $period->id,
            'category_id' => $newCategoryId,
            'participant_id' => null,
            'salutation' => $sourceRecipient->salutation,
            'name' => $sourceRecipient->name,
            'email' => $sourceRecipient->email,
            'phone' => $sourceRecipient->phone,
            'context_note' => $sourceRecipient->context_note,
            'identifier' => $sourceRecipient->identifier,
            'position' => $sourceRecipient->position,
            'rsvp_status' => 'pending',
            'rsvp_note' => null,
            'rsvp_signature' => null,
            'responded_at' => null,
        ]);

        // Hapus role default dari boot created, lalu buat ulang sesuai sumber.
        $recipient->roles()->delete();

        foreach ($sourceRecipient->roles as $role) {
            $roleCategoryId = $categoryMap[$role->category_id] ?? $newCategoryId;
            InvitationRecipientRole::create([
                'recipient_id' => $recipient->id,
                'category_id' => $roleCategoryId,
                'position' => $role->position,
                'show_on_invitation' => $role->show_on_invitation ?? true,
            ]);
        }

        $cloned++;
    }

    $replacements = [
        'Angkatan 83 Periode 3' => 'Angkatan 84 Periode 4',
        'angkatan 83 periode 3' => 'angkatan 84 periode 4',
        'Angkatan 83' => 'Angkatan 84',
    ];

    foreach ($period->categories()->get() as $category) {
        $dirty = false;
        foreach (['cover_text', 'invitation_text', 'closing_text', 'recipient_label'] as $field) {
            $value = (string) $category->{$field};
            $updated = str_replace(array_keys($replacements), array_values($replacements), $value);
            if ($updated !== $value) {
                $category->{$field} = $updated;
                $dirty = true;
            }
        }
        if ($dirty) {
            $category->save();
        }
    }

    echo "Recipients cloned: {$cloned}\n";
    echo "PERIOD_ID={$period->id}\n";
    echo "PERIOD_SLUG={$period->slug}\n";
});
