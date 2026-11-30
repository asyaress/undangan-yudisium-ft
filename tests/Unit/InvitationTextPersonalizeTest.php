<?php

namespace Tests\Unit;

use App\Models\InvitationCategory;
use App\Models\InvitationRecipient;
use Tests\TestCase;

class InvitationTextPersonalizeTest extends TestCase
{
    private function category(): InvitationCategory
    {
        return new InvitationCategory(['recipient_label' => 'Pejabat Fakultas dan Universitas']);
    }

    public function test_fills_name_with_default_salutation_and_position(): void
    {
        $recipient = new InvitationRecipient(['name' => 'Prof. Dr. Ir. Tamrin', 'position' => 'Dekan']);
        $recipient->setRelation('roles', collect());

        $this->assertSame(
            'mengundang Bapak/Ibu Prof. Dr. Ir. Tamrin, Dekan Fakultas Teknik',
            $this->category()->personalize('mengundang {nama}, {jabatan} Fakultas Teknik', $recipient)
        );
    }

    public function test_uses_recipient_salutation_when_set(): void
    {
        $recipient = new InvitationRecipient(['salutation' => 'Ibu', 'name' => 'Dr. Retno', 'position' => 'Ketua GJM']);
        $recipient->setRelation('roles', collect());

        $this->assertSame('Ibu Dr. Retno', $this->category()->personalize('{nama}', $recipient));
    }

    public function test_derives_salutation_from_nip_gender_digit(): void
    {
        $male = new InvitationRecipient(['name' => 'Abdul Rajab Dei', 'identifier' => '19830430 2009101003']);
        $male->setRelation('roles', collect());
        $female = new InvitationRecipient(['name' => 'Dini Mariani', 'identifier' => '198103172009102002']);
        $female->setRelation('roles', collect());
        $noNip = new InvitationRecipient(['name' => 'La Hadi']);
        $noNip->setRelation('roles', collect());

        $category = $this->category();
        $this->assertSame('Bapak Abdul Rajab Dei', $category->personalize('{nama}', $male));
        $this->assertSame('Ibu Dini Mariani', $category->personalize('{nama}', $female));
        $this->assertSame('Bapak/Ibu La Hadi', $category->personalize('{nama}', $noNip));
        $this->assertSame('mengundang Bapak untuk', $category->personalize('mengundang {sapaan} untuk', $male));
        $this->assertSame('mengundang Ibu untuk', $category->personalize('mengundang {sapaan} untuk', $female));
    }

    public function test_falls_back_without_recipient_and_leaves_plain_text_alone(): void
    {
        $category = $this->category();

        $this->assertSame('Bapak/Ibu/Saudara(i), Pejabat Fakultas dan Universitas', $category->personalize('{nama}, {jabatan}'));
        $this->assertSame('Teks biasa.', $category->personalize('Teks biasa.'));
    }
}
