<?php

namespace App\Console\Commands;

use App\Models\InvitationCategory;
use App\Models\StudyProgram;
use App\Models\YudisiumParticipant;
use App\Models\YudisiumPeriod;
use App\Services\CheckinDesk;
use Illuminate\Console\Command;

class SimulasiMahasiswaCommand extends Command
{
    protected $signature = 'simulasi:mahasiswa
        {--reset : Reset RSVP/check-in lalu jalankan ulang sampai check-in}
        {--stop-after=checkin : gate|rsvp|checkin}';

    protected $description = 'Siapkan mahasiswa dummy dan (opsional) jalankan alur sampai QR + check-in';

    public function handle(): int
    {
        $period = YudisiumPeriod::query()
            ->where('is_active', true)
            ->where('is_published', true)
            ->first()
            ?: YudisiumPeriod::query()->where('is_published', true)->first();

        if (! $period) {
            $this->error('Tidak ada event published.');

            return self::FAILURE;
        }

        $category = InvitationCategory::query()
            ->where('period_id', $period->id)
            ->where('slug', 'yudisiawan')
            ->first();

        if (! $category) {
            $this->error('Kategori yudisiawan belum ada di event ini.');

            return self::FAILURE;
        }

        $prodi = StudyProgram::query()->where('is_active', true)->orderBy('sort_order')->first()
            ?: StudyProgram::query()->first();

        $nim = '9999000126';
        $participant = YudisiumParticipant::query()->updateOrCreate(
            ['nim' => $nim],
            [
                'period_id' => $period->id,
                'study_program_id' => $prodi?->id,
                'sequence_number' => 999,
                'name' => 'Alya Putri Simulasi',
                'study_program' => $prodi?->name ?? 'Informatika',
                'faculty' => 'Fakultas Teknik',
                'email' => 'alya.simulasi@example.com',
                'phone' => '081234567890',
            ]
        );

        if ($this->option('reset')) {
            $participant->forceFill([
                'rsvp_status' => 'pending',
                'rsvp_responded_at' => null,
                'rsvp_signature' => null,
                'rsvp_note' => null,
                'checkin_status' => 'pending',
                'checked_in_at' => null,
                'checkin_source' => null,
            ])->save();
            $participant->refresh();
        }

        $period->update([
            'checkin_opens_at' => now()->subHour(),
            'checkin_closes_at' => now()->addDays(2),
            'checkin_location_required' => false,
        ]);

        $stopAfter = (string) $this->option('stop-after');

        if (in_array($stopAfter, ['rsvp', 'checkin'], true) && $participant->rsvp_status !== 'attending') {
            $tiny = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
            $participant->submitRsvp('attending', null, null, null, $tiny);
            $participant->refresh();
        }

        $qr = "YFT|{$period->id}|{$participant->id}|{$participant->invitation_token}";

        if ($stopAfter === 'checkin' && ! $participant->checked_in_at) {
            [$found, $source, $error] = app(CheckinDesk::class)->resolve($period, $qr);
            if (! $found) {
                $this->error('QR tidak bisa di-resolve: '.($error ?? 'unknown'));

                return self::FAILURE;
            }
            $found->claimCheckin('scanner');
            $participant->refresh();
        }

        $payload = [
            'period_id' => $period->id,
            'period_slug' => $period->slug,
            'period_name' => $period->name,
            'participant_id' => $participant->id,
            'nim' => $participant->nim,
            'name' => $participant->name,
            'token' => $participant->invitation_token,
            'prodi' => $participant->study_program,
            'rsvp_status' => $participant->rsvp_status,
            'checkin_status' => $participant->checkin_status,
            'checked_in_at' => optional($participant->checked_in_at)?->toDateTimeString(),
            'gate' => url('/?event='.$period->slug.'&to=yudisiawan'),
            'personal' => url('/?event='.$period->slug.'&to=yudisiawan&ref='.$participant->invitation_token),
            'qr_card' => url('/?event='.$period->slug.'&to=yudisiawan&ref='.$participant->invitation_token.'#letterStudentQr'),
            'checkin_admin' => url('/admin/checkin/manual?period_id='.$period->id),
            'rekap' => url('/monitoring/mahasiswa?period_id='.$period->id.'&q=Alya&status=checked_in'),
            'simulasi_ui' => url('/simulasi-mahasiswa/'),
            'qr' => $qr,
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        file_put_contents(storage_path('app/simulasi-mahasiswa.json'), $json.PHP_EOL);
        file_put_contents(public_path('simulasi-mahasiswa/data.json'), $json.PHP_EOL);

        $this->info('Mahasiswa dummy siap.');
        $this->line($json);

        return self::SUCCESS;
    }
}
