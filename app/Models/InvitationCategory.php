<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class InvitationCategory extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(function (self $category): void {
            Cache::forget('yudisium.invitation.categories.'.$category->period_id);
            Cache::forget('yudisium.invitation.student_category.'.$category->period_id);
            \App\Support\AdminDashboardCache::forgetLists();
        });

        static::deleted(function (self $category): void {
            Cache::forget('yudisium.invitation.categories.'.$category->period_id);
            Cache::forget('yudisium.invitation.student_category.'.$category->period_id);
            \App\Support\AdminDashboardCache::forgetLists();
        });
    }

    public const ACCESS_NIM = 'nim';

    public const ACCESS_PRIVATE = 'private';

    public const ACCESS_NIP = 'nip';

    public const ACCESS_NAME = 'name';

    public const ACCESS_PUBLIC = 'public';

    protected $fillable = [
        'period_id',
        'slug',
        'title',
        'recipient_label',
        'cover_text',
        'invitation_text',
        'closing_text',
        'sort_order',
        'access_mode',
        'rsvp_enabled',
    ];

    protected function casts(): array
    {
        return [
            'rsvp_enabled' => 'boolean',
        ];
    }

    public function recipients()
    {
        return $this->hasMany(InvitationRecipient::class, 'category_id');
    }

    public function period()
    {
        return $this->belongsTo(YudisiumPeriod::class, 'period_id');
    }

    public function usesNimAccess(): bool
    {
        return $this->access_mode === self::ACCESS_NIM;
    }

    public function usesPrivateAccess(): bool
    {
        return $this->access_mode === self::ACCESS_PRIVATE;
    }

    public function usesNipAccess(): bool
    {
        return $this->access_mode === self::ACCESS_NIP;
    }

    public function usesNameAccess(): bool
    {
        return $this->access_mode === self::ACCESS_NAME;
    }

    public function usesRecipientLookupAccess(): bool
    {
        return in_array($this->access_mode, [self::ACCESS_NIP, self::ACCESS_NAME], true);
    }

    public function usesRecipientDataAccess(): bool
    {
        return $this->usesPrivateAccess() || $this->usesRecipientLookupAccess();
    }

    public function usesPublicAccess(): bool
    {
        return $this->access_mode === self::ACCESS_PUBLIC;
    }

    public function requiresRsvp(): bool
    {
        return (bool) $this->rsvp_enabled;
    }

    /**
     * Fills {nama} and {jabatan} in the opening/closing text with the recipient's data.
     * {sapaan} = only Bapak/Ibu; {nama} = sapaan (stored, else from NIP, else "Bapak/Ibu") + full name; {jabatan} = position for this category.
     */
    public function personalize(?string $text, ?InvitationRecipient $recipient = null): string
    {
        $text = (string) $text;

        if (! str_contains($text, '{')) {
            return $text;
        }

        $name = trim((string) $recipient?->name);
        $salutation = $recipient?->effectiveSalutation() ?: 'Bapak/Ibu';
        $position = trim((string) $recipient?->positionFor($this));

        return strtr($text, [
            '{sapaan}' => $recipient ? $salutation : 'Bapak/Ibu/Saudara(i)',
            '{nama}' => $name !== '' ? $salutation.' '.$name : 'Bapak/Ibu/Saudara(i)',
            '{jabatan}' => $position !== '' ? $position : (string) $this->recipient_label,
        ]);
    }

    public function getAccessModeLabelAttribute(): string
    {
        return match ($this->access_mode) {
            self::ACCESS_NIM => 'Verifikasi NIM',
            self::ACCESS_NIP => 'Verifikasi NIP',
            self::ACCESS_NAME => 'Verifikasi Nama',
            self::ACCESS_PUBLIC => 'Umum (tanpa token)',
            default => 'Private (token)',
        };
    }
}
