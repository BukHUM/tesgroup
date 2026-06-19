<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserLoginIdentifierTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropAllTables();

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('user_code', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });
    }

    public function test_finds_active_user_by_user_code_case_insensitive(): void
    {
        User::create([
            'uname' => 'EPM025',
            'user_code' => 'EPM025',
            'password' => Hash::make('secret'),
            'inactive' => 0,
        ]);

        $found = User::findActiveByLoginIdentifier('epm025');

        $this->assertNotNull($found);
        $this->assertSame('EPM025', $found->user_code);
    }

    public function test_finds_active_user_by_email(): void
    {
        User::create([
            'uname' => 'STAFF01',
            'user_code' => 'STAFF01',
            'email' => 'staff@example.com',
            'password' => Hash::make('secret'),
            'inactive' => 0,
        ]);

        $found = User::findActiveByLoginIdentifier('staff@example.com');

        $this->assertNotNull($found);
        $this->assertSame('staff@example.com', $found->email);
    }

    public function test_legacy_uname_still_resolves_for_login(): void
    {
        User::create([
            'uname' => 'LEGACY01',
            'user_code' => null,
            'password' => Hash::make('secret'),
            'inactive' => 0,
        ]);

        $found = User::findActiveByLoginIdentifier('legacy01');

        $this->assertNotNull($found);
        $this->assertSame('LEGACY01', $found->uname);
    }

    public function test_inactive_user_not_found(): void
    {
        User::create([
            'uname' => 'OFF01',
            'user_code' => 'OFF01',
            'password' => Hash::make('secret'),
            'inactive' => 1,
        ]);

        $this->assertNull(User::findActiveByLoginIdentifier('OFF01'));
    }
}
