<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionSeriesUpdateService;
use App\Support\TransactionEditEligibility;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class TransactionSeriesBulkDeleteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'tb_audit_logs',
            'tb_transaction_emp',
            'tb_transaction_recurrence_series',
            'tb_transaction_dtl',
            'tb_transaction',
            'tb_user',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('full_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action')->nullable();
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->date('doc_date')->nullable();
            $table->string('ref_no', 25)->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->string('time_in', 6)->nullable();
            $table->string('time_out', 6)->nullable();
            $table->char('tankcar', 1)->default('Y');
            $table->unsignedInteger('qty')->default(0);
            $table->char('recurrence_series_id', 36)->nullable();
            $table->unsignedInteger('recurrence_index')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->string('qrcode')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_recurrence_series', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->unsignedBigInteger('anchor_transaction_id')->nullable();
            $table->string('frequency', 20)->nullable();
            $table->date('doc_date_start')->nullable();
            $table->date('repeat_until')->nullable();
            $table->unsignedInteger('occurrence_count')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_emp', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedBigInteger('tn_id');
            $table->unsignedBigInteger('qr_id')->default(0);
            $table->string('qr', 50)->default('');
            $table->string('dt_group', 15)->default('');
            $table->unsignedBigInteger('update_by')->default(0);
            $table->timestamps();
        });
    }

    public function test_bulk_delete_uses_batch_transaction_delete(): void
    {
        $user = User::query()->create([
            'uname' => 'bulk_delete_tester',
            'full_name' => 'Bulk Delete Tester',
            'inactive' => 0,
        ]);
        $this->actingAs($user);

        $seriesId = (string) Str::uuid();
        $rows = [];
        foreach (['2026-06-01', '2026-06-08', '2026-06-15'] as $index => $date) {
            $rows[] = Transaction::withoutEvents(function () use ($date, $seriesId, $index) {
                return Transaction::query()->create([
                    'inactive' => 0,
                    'doc_date' => $date,
                    'ref_no' => 'TN-BULK'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                    'hospital_id' => 1,
                    'factory_id' => 1,
                    'driver_id' => 1,
                    'car_id' => 1,
                    'waste_type_id' => 1,
                    'time_in' => '080000',
                    'time_out' => '090000',
                    'tankcar' => 'Y',
                    'qty' => 0,
                    'recurrence_series_id' => $seriesId,
                    'recurrence_index' => $index,
                ]);
            });
        }

        DB::table('tb_transaction_recurrence_series')->insert([
            'id' => $seriesId,
            'hospital_id' => 1,
            'factory_id' => 1,
            'anchor_transaction_id' => $rows[0]->id,
            'frequency' => 'weekly',
            'doc_date_start' => '2026-06-01',
            'repeat_until' => '2026-06-15',
            'occurrence_count' => 3,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction_emp')->insert([
            'inactive' => 0,
            'tn_id' => $rows[0]->id,
            'qr_id' => 1,
            'qr' => '01-0000001',
            'dt_group' => 'worker',
            'update_by' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $headerDeleteQueries = 0;
        DB::listen(function ($query) use (&$headerDeleteQueries): void {
            if (preg_match('/delete from [`"]?tb_transaction[`"]? /i', $query->sql) === 1) {
                $headerDeleteQueries++;
            }
        });

        $result = app(TransactionSeriesUpdateService::class)->deleteTargets(
            TransactionEditEligibility::seriesCandidates($rows[0], 'entire_series')
        );

        $this->assertSame(3, $result['deleted_count']);
        $this->assertSame(0, Transaction::query()->count());
        $this->assertSame(0, DB::table('tb_transaction_emp')->count());
        $this->assertSame(1, $headerDeleteQueries);
        $this->assertNull(DB::table('tb_transaction_recurrence_series')->where('id', $seriesId)->first());
    }

    public function test_single_delete_removes_one_transaction(): void
    {
        $user = User::query()->create([
            'uname' => 'single_delete_tester',
            'full_name' => 'Single Delete Tester',
            'inactive' => 0,
        ]);
        $this->actingAs($user);

        $transaction = Transaction::withoutEvents(function () {
            return Transaction::query()->create([
                'inactive' => 0,
                'doc_date' => '2026-06-01',
                'ref_no' => 'TN-SINGLE01',
                'hospital_id' => 1,
                'factory_id' => 1,
                'driver_id' => 1,
                'car_id' => 1,
                'waste_type_id' => 1,
                'time_in' => '080000',
                'time_out' => '090000',
                'tankcar' => 'Y',
                'qty' => 0,
            ]);
        });

        $result = app(TransactionSeriesUpdateService::class)->deleteTargets([$transaction]);

        $this->assertSame(1, $result['deleted_count']);
        $this->assertNull(Transaction::query()->find($transaction->id));
    }
}
