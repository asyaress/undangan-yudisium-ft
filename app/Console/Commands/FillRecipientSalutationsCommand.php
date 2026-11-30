<?php

namespace App\Console\Commands;

use App\Models\InvitationRecipient;
use App\Models\YudisiumPeriod;
use Illuminate\Console\Command;

class FillRecipientSalutationsCommand extends Command
{
    protected $signature = 'yudisium:fill-salutations
        {--period= : Slug periode (default: periode aktif)}
        {--dry-run : Tampilkan hasil tanpa menyimpan}';

    protected $description = 'Isi sapaan Bapak/Ibu penerima yang masih kosong dari periode sebelumnya atau dari NIP.';

    public function handle(): int
    {
        $period = $this->option('period')
            ? YudisiumPeriod::query()->where('slug', (string) $this->option('period'))->first()
            : YudisiumPeriod::query()->where('is_active', true)->first();

        if (! $period) {
            $this->error('Periode tidak ditemukan.');

            return self::FAILURE;
        }

        // Sapaan someone already set by hand in an earlier period wins over the NIP guess.
        $known = InvitationRecipient::query()
            ->where('period_id', '!=', $period->id)
            ->whereNotNull('salutation')
            ->where('salutation', '!=', '')
            ->get(['name', 'salutation'])
            ->mapWithKeys(fn (InvitationRecipient $recipient) => [
                InvitationRecipient::normalizeLookupName((string) $recipient->name) => $recipient->salutation,
            ]);

        $filled = 0;
        $unknown = [];

        InvitationRecipient::query()
            ->where('period_id', $period->id)
            ->where(fn ($query) => $query->whereNull('salutation')->orWhere('salutation', ''))
            ->orderBy('id')
            ->get()
            ->each(function (InvitationRecipient $recipient) use ($known, &$filled, &$unknown): void {
                $salutation = $known[InvitationRecipient::normalizeLookupName((string) $recipient->name)]
                    ?? InvitationRecipient::salutationFromNip($recipient->identifier);

                if (! $salutation) {
                    $unknown[] = $recipient->name;

                    return;
                }

                if (! $this->option('dry-run')) {
                    $recipient->forceFill(['salutation' => $salutation])->save();
                }
                $filled++;
            });

        $this->info(sprintf(
            '%s: %d sapaan %s, %d belum diketahui (isi manual di Admin → Penerima).',
            $period->name,
            $filled,
            $this->option('dry-run') ? 'akan diisi' : 'diisi',
            count($unknown),
        ));

        return self::SUCCESS;
    }
}
