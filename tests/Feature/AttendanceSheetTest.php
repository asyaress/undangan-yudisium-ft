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
            'checkin_status' => 'checked_in', 'checked_in_at' => now(),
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

    public function test_attendance_sheet_highlights_students_not_checked_in(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $period = YudisiumPeriod::query()->create([
            'name' => 'Yudisium Test', 'slug' => 'yudisium-test', 'event_year' => 2026,
            'event_date' => '2026-12-02', 'is_active' => true, 'is_published' => true,
        ]);
        $sipil = StudyProgram::query()->create(['code' => '01', 'name' => 'Teknik Sipil', 'sort_order' => 1, 'is_active' => true]);

        YudisiumParticipant::query()->create([
            'period_id' => $period->id, 'study_program_id' => $sipil->id, 'study_program' => 'Teknik Sipil',
            'sequence_number' => 1, 'nim' => '2209026001', 'name' => 'Sudah Hadir',
            'checkin_status' => 'checked_in', 'checked_in_at' => now(),
        ]);
        YudisiumParticipant::query()->create([
            'period_id' => $period->id, 'study_program_id' => $sipil->id, 'study_program' => 'Teknik Sipil',
            'sequence_number' => 2, 'nim' => '2209026002', 'name' => 'Belum Datang',
            'rsvp_status' => 'attending', 'rsvp_signature' => 'data:image/png;base64,QkVMVU0=',
        ]);
        YudisiumParticipant::query()->create([
            'period_id' => $period->id, 'study_program_id' => $sipil->id, 'study_program' => 'Teknik Sipil',
            'sequence_number' => 3, 'nim' => '2209026003', 'name' => 'Izin Berhalangan',
            'rsvp_status' => 'declined',
        ]);
        YudisiumParticipant::query()->create([
            'period_id' => $period->id, 'study_program_id' => $sipil->id, 'study_program' => 'Teknik Sipil',
            'sequence_number' => 4, 'nim' => '2209026004', 'name' => 'Berhalangan Tapi Datang',
            'rsvp_status' => 'declined', 'checkin_status' => 'checked_in', 'checked_in_at' => now(),
        ]);

        $html = $this->actingAs($admin)
            ->get(route('monitoring.mahasiswa.attendance-sheet', ['period_id' => $period->id]))
            ->assertOk()
            ->assertSee('belum check-in (1)')
            ->assertSee('berhalangan (1)')
            ->getContent();

        $this->assertSame(1, substr_count($html, '<tr class="not-checked-in">'));
        $this->assertSame(1, substr_count($html, '<tr class="declined">'));
        $this->assertMatchesRegularExpression('/<tr class="declined">\s*<td class="center">3<\/td>\s*<td>Izin Berhalangan<\/td>/', $html);
        // Berhalangan tapi ternyata check-in: tidak diwarnai.
        $this->assertMatchesRegularExpression('/<tr class="">\s*<td class="center">4<\/td>\s*<td>Berhalangan Tapi Datang<\/td>/', $html);
        // Sudah konfirmasi + tanda tangan, tapi belum check-in: tanda tangan tidak dicetak.
        $this->assertStringNotContainsString('data:image/png;base64,QkVMVU0=', $html);
        $this->assertMatchesRegularExpression('/<tr class="not-checked-in">\s*<td class="center">2<\/td>\s*<td>Belum Datang<\/td>/', $html);

        $plain = $this->actingAs($admin)
            ->get(route('monitoring.mahasiswa.attendance-sheet', ['period_id' => $period->id, 'kuning' => '0']))
            ->assertOk()
            ->getContent();

        $this->assertSame(0, substr_count($plain, '<tr class="not-checked-in">'));
        $this->assertSame(0, substr_count($plain, '<tr class="declined">'));

        // Keterangan jumlah di bawah tabel prodi: 4 peserta, 2 hadir (check-in), 2 tidak hadir (1 berhalangan).
        $this->assertMatchesRegularExpression('/<tr><td>Jumlah peserta<\/td><td>4<\/td><\/tr>/', $html);
        $this->assertMatchesRegularExpression('/<tr><td>Hadir<\/td><td>2<\/td><\/tr>/', $html);
        $this->assertMatchesRegularExpression('/<tr><td>Tidak hadir \(berhalangan: 1\)<\/td><td>2<\/td><\/tr>/', $html);
    }

    public function test_attendance_sheet_recap_totals_present_and_absent(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $period = YudisiumPeriod::query()->create([
            'name' => 'Yudisium Test', 'slug' => 'yudisium-test', 'event_year' => 2026,
            'event_date' => '2026-12-02', 'is_active' => true, 'is_published' => true,
        ]);
        $sipil = StudyProgram::query()->create(['code' => '01', 'name' => 'Teknik Sipil', 'sort_order' => 1, 'is_active' => true]);
        $mesin = StudyProgram::query()->create(['code' => '02', 'name' => 'Teknik Mesin', 'sort_order' => 2, 'is_active' => true]);

        foreach ([[$sipil, '1', true], [$sipil, '2', false], [$mesin, '3', true], [$mesin, '4', true], [$mesin, '5', false]] as [$program, $nim, $checkedIn]) {
            YudisiumParticipant::query()->create([
                'period_id' => $period->id, 'study_program_id' => $program->id, 'study_program' => $program->name,
                'nim' => '22090260'.$nim, 'name' => 'Mhs '.$nim,
                'checked_in_at' => $checkedIn ? now() : null,
            ]);
        }

        $html = $this->actingAs($admin)
            ->get(route('monitoring.mahasiswa.attendance-sheet', ['period_id' => $period->id]))
            ->assertOk()
            ->assertSeeInOrder(['JUMLAH', 'HADIR', 'TIDAK HADIR'])
            ->getContent();

        // Baris rekap: Teknik Sipil 2/1/1, Teknik Mesin 3/2/1, TOTAL 5/3/2.
        $this->assertMatchesRegularExpression('/Teknik Sipil<\/td>\s*<td class="center">2<\/td>\s*<td class="center">1<\/td>\s*<td class="center">1<\/td>/', $html);
        $this->assertMatchesRegularExpression('/Teknik Mesin<\/td>\s*<td class="center">3<\/td>\s*<td class="center">2<\/td>\s*<td class="center">1<\/td>/', $html);
        $this->assertMatchesRegularExpression('/TOTAL<\/td>\s*<td class="center">5<\/td>\s*<td class="center">3<\/td>\s*<td class="center">2<\/td>/', $html);
    }
}
