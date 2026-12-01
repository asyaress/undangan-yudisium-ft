<?php

namespace Tests\Feature;

use App\Models\StudyProgram;
use App\Models\User;
use App\Models\YudisiumParticipant;
use App\Models\YudisiumPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminParticipantManualTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_add_student_manually_with_auto_sequence(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $period = $this->period();
        $studyProgram = $this->studyProgram();

        YudisiumParticipant::query()->create([
            'period_id' => $period->id,
            'sequence_number' => 7,
            'study_program_id' => $studyProgram->id,
            'nim' => '2100000001',
            'name' => 'Mahasiswa Lama',
            'study_program' => $studyProgram->name,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.participants.store'), [
                'period_id' => $period->id,
                'study_program_id' => $studyProgram->id,
                'nim' => '2100000002',
                'name' => 'Mahasiswa Manual',
                'birth_date' => '2001-04-12',
                'email' => 'manual@example.com',
                'phone' => '08123456789',
            ])
            ->assertRedirect(route('admin.participants.index', ['period_id' => $period->id]))
            ->assertSessionHas('success', 'Data mahasiswa berhasil ditambahkan.');

        $this->assertDatabaseHas('yudisium_participants', [
            'period_id' => $period->id,
            'sequence_number' => 8,
            'study_program_id' => $studyProgram->id,
            'nim' => '2100000002',
            'name' => 'Mahasiswa Manual',
            'study_program' => 'Teknik Sipil',
            'faculty' => 'Fakultas Teknik',
            'email' => 'manual@example.com',
            'phone' => '08123456789',
        ]);
    }

    public function test_manual_student_nim_must_be_numeric(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $period = $this->period();
        $studyProgram = $this->studyProgram();

        $this->actingAs($admin)
            ->post(route('admin.participants.store'), [
                'period_id' => $period->id,
                'study_program_id' => $studyProgram->id,
                'nim' => 'ABC123',
                'name' => 'Mahasiswa Manual',
            ])
            ->assertSessionHasErrors(['nim']);
    }

    public function test_admin_can_reset_student_rsvp_without_touching_checkin(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $period = $this->period();
        $studyProgram = $this->studyProgram();

        $participant = YudisiumParticipant::query()->create([
            'period_id' => $period->id,
            'study_program_id' => $studyProgram->id,
            'nim' => '2100000009',
            'name' => 'Salah Klik',
            'study_program' => $studyProgram->name,
        ]);
        $participant->submitRsvp('declined', 'Salah pilih');
        $participant->forceFill([
            'checkin_status' => 'checked_in',
            'checked_in_at' => now(),
        ])->save();
        $proofCode = $participant->fresh()->rsvp_proof_code;

        $this->actingAs($admin)
            ->get(route('admin.participants.index', ['period_id' => $period->id]))
            ->assertOk()
            ->assertSee('Reset konfirmasi');

        $this->actingAs($admin)
            ->post(route('admin.participants.reset-rsvp', $participant), ['q' => 'Salah'])
            ->assertRedirect(route('admin.participants.index', ['period_id' => $period->id, 'q' => 'Salah']))
            ->assertSessionHas('success');

        $participant->refresh();
        $this->assertSame('pending', $participant->rsvp_status);
        $this->assertNull($participant->rsvp_note);
        $this->assertNull($participant->rsvp_signature);
        $this->assertNull($participant->rsvp_responded_at);
        $this->assertSame($proofCode, $participant->rsvp_proof_code);
        $this->assertSame('checked_in', $participant->checkin_status);
        $this->assertNotNull($participant->checked_in_at);
    }

    public function test_guest_cannot_reset_student_rsvp(): void
    {
        $period = $this->period();
        $studyProgram = $this->studyProgram();
        $participant = YudisiumParticipant::query()->create([
            'period_id' => $period->id,
            'study_program_id' => $studyProgram->id,
            'nim' => '2100000010',
            'name' => 'Bukan Admin',
            'study_program' => $studyProgram->name,
        ]);
        $participant->submitRsvp('declined', 'Berhalangan');

        $this->post(route('admin.participants.reset-rsvp', $participant))
            ->assertRedirect(route('login'));

        $this->assertSame('declined', $participant->fresh()->rsvp_status);
    }

    private function period(): YudisiumPeriod
    {
        return YudisiumPeriod::query()->create([
            'name' => 'Yudisium Test',
            'slug' => 'yudisium-test',
            'event_year' => 2026,
            'event_date' => '2026-09-12',
            'location' => 'Gedung Hexagon',
            'is_active' => true,
            'is_published' => true,
        ]);
    }

    private function studyProgram(): StudyProgram
    {
        return StudyProgram::query()->create([
            'code' => '01',
            'name' => 'Teknik Sipil',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }
}
