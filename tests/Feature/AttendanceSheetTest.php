<?php

namespace Tests\Feature;

use App\Models\StudyProgram;
use App\Models\User;
use App\Models\YudisiumParticipant;
use App\Models\YudisiumPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceSheetTest extends TestCase
{
    use RefreshDatabase;

    public function test_attendance_sheet_lists_students_per_prodi_with_signature(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $period = YudisiumPeriod::query()->create([
            'name' => 'Yudisium Test',
            'slug' => 'yudisium-test',
            'event_year' => 2026,
            'cohort_label' => '84',
            'period_label' => 'Periode 4',
            'event_date' => '2026-12-01',
            'is_active' => true,
            'is_published' => true,
        ]);
        $sipil = StudyProgram::query()->create(['code' => '01', 'name' => 'Teknik Sipil', 'sort_order' => 1, 'is_active' => true]);
        $s2 = StudyProgram::query()->create(['code' => '11', 'name' => 'S2 Teknik Sipil', 'sort_order' => 11, 'is_active' => true]);

        YudisiumParticipant::query()->create([
            'period_id' => $period->id, 'study_program_id' => $sipil->id, 'study_program' => 'Teknik Sipil',
            'sequence_number' => 1, 'nim' => '2209026002', 'name' => 'Jagad Ayu Suprayogi',
            'gpa' => '3.66', 'predicate' => 'Sangat Memuaskan',
            'rsvp_status' => 'attending', 'rsvp_signature' => 'data:image/png;base64,iVBORw0KGgo=',
        ]);
        YudisiumParticipant::query()->create([
            'period_id' => $period->id, 'study_program_id' => $s2->id, 'study_program' => 'S2 Teknik Sipil',
            'sequence_number' => 1, 'nim' => '2509018009', 'name' => 'Raisha Meydiana',
            'gpa' => '3.9', 'predicate' => 'Dengan Pujian', 'rsvp_signature' => 'javascript:alert(1)',
        ]);

        $this->actingAs($admin)
            ->get(route('monitoring.mahasiswa.attendance-sheet'))
            ->assertOk()
            ->assertSeeInOrder(['Daftar Hadir Yudisiawan/I', 'YUDISIUM ANGKATAN 84 PERIODE 4 DESEMBER 2026', 'SELASA, 01 DESEMBER 2026', 'Teknik Sipil', 'Jagad Ayu Suprayogi', 'S1 Teknik Sipil', '3.66', 'Sangat Memuaskan'])
            ->assertSee('S2 Teknik Sipil')
            ->assertSee('3.90')
            ->assertSee('src="data:image/png;base64,iVBORw0KGgo="', false)
            ->assertDontSee('javascript:alert', false);
    }
}
