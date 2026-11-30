<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class InvitationRecipient extends Model
{
    use HasFactory;

    protected $fillable = [
        'period_id',
        'category_id',
        'participant_id',
        'salutation',
        'name',
        'display_name',
        'name_lookup_key',
        'email',
        'phone',
        'context_note',
        'identifier',
        'position',
        'token',
        'rsvp_status',
        'rsvp_note',
        'rsvp_signature',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $recipient): void {
            if (! $recipient->token) {
                $recipient->token = static::newToken();
            }
        });

        static::saving(function (self $recipient): void {
            $recipient->display_name = $recipient->name;
            $recipient->name_lookup_key = self::normalizeLookupName((string) $recipient->name);
        });

        static::created(function (self $recipient): void {
            if ($recipient->roles()->exists()) {
                return;
            }

            $recipient->roles()->create([
                'category_id' => $recipient->category_id,
                'position' => $recipient->position,
                'show_on_invitation' => true,
            ]);
        });
    }

    public function period()
    {
        return $this->belongsTo(YudisiumPeriod::class, 'period_id');
    }

    public function category()
    {
        return $this->belongsTo(InvitationCategory::class, 'category_id');
    }

    public function participant()
    {
        return $this->belongsTo(YudisiumParticipant::class, 'participant_id');
    }

    public function roles()
    {
        return $this->hasMany(InvitationRecipientRole::class, 'recipient_id')->orderBy('id');
    }

    public function invitationCategory(): ?InvitationCategory
    {
        $this->loadMissing(['roles.category', 'category']);

        $ranked = app(\App\Services\RecipientDirectory::class)->rankedRoles($this->roles)
            ->first();

        return $ranked?->category ?? $this->category;
    }

    public function displayPosition(): ?string
    {
        return $this->listedPositions()[0] ?? $this->position;
    }

    /**
     * @return array<int, string>
     */
    public function listedPositions(): array
    {
        $this->loadMissing('roles.category');

        $directory = app(\App\Services\RecipientDirectory::class);

        $fromRoles = $directory->collapseListedPositions(
            $directory->rankedRoles($this->roles)
                ->map(fn (InvitationRecipientRole $role) => trim((string) $role->position))
                ->filter()
                ->unique()
                ->values()
                ->all(),
        );

        if ($fromRoles !== []) {
            return $fromRoles;
        }

        $fallback = trim((string) $this->position);

        return $fallback !== '' ? [$fallback] : [];
    }

    public function positionFor(?InvitationCategory $category = null): ?string
    {
        if (! $category) {
            return $this->displayPosition();
        }

        $this->loadMissing('roles');

        return $this->roles->firstWhere('category_id', $category->id)?->position
            ?: $this->displayPosition();
    }

    public function extraPositionCount(): int
    {
        $this->loadMissing('roles');

        return max(0, $this->roles->count() - 1);
    }

    public function belongsToCategory(int $categoryId): bool
    {
        $this->loadMissing('roles');

        return (int) $this->category_id === $categoryId
            || $this->roles->contains(fn (InvitationRecipientRole $role) => (int) $role->category_id === $categoryId);
    }

    public function invitationUrl(): string
    {
        return app(\App\Services\RecipientDirectory::class)->invitationUrl($this);
    }

    public function submitRsvp(string $status, ?string $note = null, ?string $signature = null): void
    {
        $this->forceFill([
            'rsvp_status' => $status,
            'rsvp_note' => $note,
            'rsvp_signature' => $signature,
            'responded_at' => now(),
        ])->save();
    }

    public function getInvitationNameAttribute(): string
    {
        return trim(collect([$this->salutation, $this->name])
            ->filter()
            ->implode(' '));
    }

    /**
     * Bapak/Ibu from an 18-digit PNS/PPPK/BLU NIP: digit 15 is the gender code (1 = laki-laki, 2 = perempuan).
     */
    public static function salutationFromNip(?string $nip): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $nip) ?? '';

        if (strlen($digits) !== 18) {
            return null;
        }

        return ['1' => 'Bapak', '2' => 'Ibu'][$digits[14]] ?? null;
    }

    /** Stored sapaan, else one derived from the NIP; null when neither is known. */
    public function effectiveSalutation(): ?string
    {
        $salutation = trim((string) $this->salutation);

        return $salutation !== '' ? $salutation : static::salutationFromNip($this->identifier);
    }

    /** Sapaan untuk teks undangan/panduan (bukan label kategori seperti "Pejabat"). */
    public function politeAddress(): string
    {
        $salutation = trim((string) $this->salutation);

        if ($salutation !== '') {
            return $salutation;
        }

        $name = trim((string) $this->name);

        if ($name !== '') {
            return $name;
        }

        return 'Bapak/Ibu/Saudara(i)';
    }

    private static function newToken(): string
    {
        do {
            $token = Str::lower(Str::random(24));
        } while (static::query()->where('token', $token)->exists());

        return $token;
    }

    public static function normalizeLookupName(string $value): ?string
    {
        $normalized = Str::lower(trim(preg_replace('/\s+/', ' ', $value)));

        return $normalized === '' ? null : $normalized;
    }
}
