<?php

namespace Tests\Feature;

use App\Models\Hospital;
use App\Support\PortalSession;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PortalPinUpdateTest extends TestCase
{
    private int $hospitalId;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_hospital');
        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->string('customer_confirm_pin_hash', 255)->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        $this->hospitalId = (int) Hospital::query()->create([
            'hospital_name' => 'รพ.ทดสอบ PIN',
            'inactive' => 0,
            'customer_confirm_pin_hash' => null,
        ])->id;

        config(['portal.enabled' => true]);
    }

    #[Test]
    public function can_set_pin_when_hospital_has_none(): void
    {
        $this->withPortalSession()
            ->post(route('portal.pin.update'), [
                'pin' => '654321',
                'pin_confirmation' => '654321',
            ])
            ->assertRedirect(route('portal.pin.edit'));

        $hospital = Hospital::query()->findOrFail($this->hospitalId);
        $this->assertTrue($hospital->hasCustomerConfirmPin());
        $this->assertTrue(Hash::check('654321', (string) $hospital->customer_confirm_pin_hash));
    }

    #[Test]
    public function can_change_pin_with_correct_current(): void
    {
        Hospital::query()->whereKey($this->hospitalId)->update([
            'customer_confirm_pin_hash' => Hash::make('111111'),
        ]);

        $this->withPortalSession()
            ->post(route('portal.pin.update'), [
                'current_pin' => '111111',
                'pin' => '222222',
                'pin_confirmation' => '222222',
            ])
            ->assertRedirect(route('portal.pin.edit'));

        $hospital = Hospital::query()->findOrFail($this->hospitalId);
        $this->assertTrue(Hash::check('222222', (string) $hospital->customer_confirm_pin_hash));
        $this->assertFalse(Hash::check('111111', (string) $hospital->customer_confirm_pin_hash));
    }

    #[Test]
    public function rejects_wrong_current_pin(): void
    {
        Hospital::query()->whereKey($this->hospitalId)->update([
            'customer_confirm_pin_hash' => Hash::make('111111'),
        ]);

        $this->withPortalSession()
            ->from(route('portal.pin.edit'))
            ->post(route('portal.pin.update'), [
                'current_pin' => '000000',
                'pin' => '222222',
                'pin_confirmation' => '222222',
            ])
            ->assertRedirect(route('portal.pin.edit'))
            ->assertSessionHasErrors('current_pin');

        $hospital = Hospital::query()->findOrFail($this->hospitalId);
        $this->assertTrue(Hash::check('111111', (string) $hospital->customer_confirm_pin_hash));
    }

    #[Test]
    public function rejects_non_six_digit_pin(): void
    {
        $this->withPortalSession()
            ->from(route('portal.pin.edit'))
            ->post(route('portal.pin.update'), [
                'pin' => '12345',
                'pin_confirmation' => '12345',
            ])
            ->assertRedirect(route('portal.pin.edit'))
            ->assertSessionHasErrors('pin');
    }

    #[Test]
    public function edit_page_loads_for_portal_user(): void
    {
        $this->withPortalSession()
            ->get(route('portal.pin.edit'))
            ->assertOk()
            ->assertSee('ตั้ง PIN ยืนยัน', false);
    }

    private function withPortalSession(): static
    {
        $this->withoutMiddleware([
            \App\Http\Middleware\EnsurePortalPdpaConsented::class,
            \App\Http\Middleware\LogPortalAccess::class,
        ]);

        return $this->withSession([
            PortalSession::KEY_AUTHENTICATED => true,
            PortalSession::KEY_AUTH_TYPE => 'web',
            PortalSession::KEY_DISPLAY_NAME => 'ทดสอบ',
            PortalSession::KEY_HOSPITAL_ID => $this->hospitalId,
            PortalSession::KEY_HOSPITAL_IDS => [$this->hospitalId],
        ]);
    }
}
