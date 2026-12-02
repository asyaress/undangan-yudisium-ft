<?php

namespace App\Http\Controllers;

use App\Models\YudisiumParticipant;
use App\Models\YudisiumPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Printable "Daftar Hadir Yudisiawan/i" in the academic office's Excel layout:
 * one page per prodi, zigzag signature column filled with the RSVP signatures.
 * Saved as PDF through the browser's print dialog.
 */
class AttendanceSheetController extends Controller
{
    public function __invoke(Request $request): View
    {
        $period = YudisiumPeriod::query()->find($request->integer('period_id'))
            ?? YudisiumPeriod::query()->where('is_active', true)->first()
            ?? YudisiumPeriod::query()->latest('id')->firstOrFail();

        $participants = YudisiumParticipant::query()
            ->select('yudisium_participants.*')
            ->with('studyProgram:id,code,name,sort_order')
            ->leftJoin('study_programs', 'study_programs.id', '=', 'yudisium_participants.study_program_id')
            ->where('yudisium_participants.period_id', $period->id)
            ->when($request->integer('prodi'), fn ($query, $prodiId) => $query->where('yudisium_participants.study_program_id', $prodiId))
            ->orderByRaw('study_programs.sort_order is null')
            ->orderBy('study_programs.sort_order')
            ->orderBy('yudisium_participants.study_program')
            ->orderByRaw('yudisium_participants.sequence_number is null')
            ->orderBy('yudisium_participants.sequence_number')
            ->orderBy('yudisium_participants.name')
            ->get();

        $sections = $participants
            ->groupBy(fn (YudisiumParticipant $participant) => $participant->study_program_id ?: 'manual-'.$participant->study_program)
            ->map(fn ($items) => [
                'name' => $items->first()->studyProgram?->name ?: ($items->first()->study_program ?: 'Tanpa Program Studi'),
                // Hadir = sudah check-in. Tidak hadir = belum check-in (termasuk yang berhalangan).
                'present' => $items->whereNotNull('checked_in_at')->count(),
                'absent' => $items->whereNull('checked_in_at')->count(),
                'absentDeclined' => $items->whereNull('checked_in_at')->where('rsvp_status', 'declined')->count(),
                'participants' => $items->values()->map(fn (YudisiumParticipant $participant) => [
                    'name' => $participant->name,
                    'nim' => $participant->nim,
                    'program' => $this->programLabel($participant->studyProgram?->name ?: $participant->study_program),
                    'gpa' => $this->formatGpa($participant->gpa),
                    'predicate' => $participant->predicate,
                    // Tanda tangan konfirmasi hanya dicetak bila mahasiswa benar-benar sudah check-in.
                    'signature' => $participant->checked_in_at !== null
                        ? $this->signatureDataUri($participant->rsvp_signature)
                        : null,
                    'checked_in' => $participant->checked_in_at !== null,
                    'declined' => $participant->rsvp_status === 'declined',
                ]),
            ])
            ->values();

        return view('monitoring.attendance-sheet', [
            'period' => $period,
            'sections' => $sections,
            'heading' => trim($request->string('judul')->toString()) ?: $this->defaultHeading($period),
            'dateLine' => trim($request->string('tanggal')->toString()) ?: $this->defaultDateLine($period),
            'studyPrograms' => $participants->pluck('studyProgram')->filter()->unique('id')->values(),
            'selectedProdi' => $request->integer('prodi') ?: null,
            // Baris yang belum check-in diberi latar kuning; ?kuning=0 untuk cetak polos.
            'highlightMissing' => $request->query('kuning', '1') !== '0',
            // Belum check-in: merah bila konfirmasinya berhalangan, kuning untuk sisanya.
            'missingCount' => $participants->whereNull('checked_in_at')->where('rsvp_status', '!==', 'declined')->count(),
            'declinedCount' => $participants->whereNull('checked_in_at')->where('rsvp_status', 'declined')->count(),
        ]);
    }

    private function defaultHeading(YudisiumPeriod $period): string
    {
        $cohort = trim(preg_replace('/^angkatan\s*/i', '', (string) $period->cohort_label) ?? '');
        $month = $period->event_date?->locale('id')->translatedFormat('F Y');

        return Str::upper(trim(implode(' ', array_filter([
            'Yudisium',
            $cohort !== '' ? 'Angkatan '.$cohort : null,
            $period->period_label,
            $month,
        ]))));
    }

    private function defaultDateLine(YudisiumPeriod $period): string
    {
        return Str::upper($period->event_date?->locale('id')->translatedFormat('l, d F Y') ?? '');
    }

    /** "Teknik Sipil" → "S1 Teknik Sipil"; graduate programs already carry their S2/S3 prefix. */
    private function programLabel(?string $name): string
    {
        $name = trim((string) $name);

        return $name === '' || preg_match('/^(S[1-9]|D[1-9])\s/i', $name) ? $name : 'S1 '.$name;
    }

    private function formatGpa(?string $gpa): string
    {
        $gpa = trim((string) $gpa);

        return is_numeric($gpa) ? number_format((float) $gpa, 2, '.', '') : $gpa;
    }

    private function signatureDataUri(?string $signature): ?string
    {
        $signature = trim((string) $signature);

        return preg_match('/^data:image\/(png|jpeg|jpg);base64,[A-Za-z0-9+\/=\s]+$/', $signature) ? $signature : null;
    }
}
