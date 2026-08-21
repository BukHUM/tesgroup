<?php

namespace Tests\Feature;

use App\Models\Car;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class TransactionIndexTableStaffColumnTest extends TestCase
{
    public function test_staff_column_shows_plate_then_driver_then_workers(): void
    {
        $car = new Car(['car_no' => 'กข-1234']);
        $car->id = 7;

        $transaction = (object) [
            'id' => 1,
            'ref_no' => 'TN-TEST',
            'display_ref_no' => 'TN-TEST',
            'doc_date' => '2026-08-21',
            'trip_no' => 1,
            'time_in' => null,
            'time_out' => null,
            'tankcar' => 'Y',
            'status' => 'pending',
            'inactive' => 0,
            'is_archived' => false,
            'recurrence_series_id' => null,
            'recurrence_index' => 0,
            'cancel_request' => null,
            'factory_weighing_complete' => false,
            'route_display_label' => null,
            'hospital' => (object) ['hospital_name' => 'รพ.ทดสอบ'],
            'factory' => (object) ['full_name' => 'โรงงานทดสอบ'],
            'car' => $car,
            'driver' => (object) ['full_name' => 'คนขับรถ A', 'uname' => 'driver_a'],
            'collection_workers' => collect([
                (object) ['full_name' => 'พนักงานเก็บขน B', 'uname' => 'worker_b'],
            ]),
            'collectionSatisfaction' => null,
        ];

        $transactions = new LengthAwarePaginator([$transaction], 1, 15);

        $html = view('transactions.partials.index-table', [
            'transactions' => $transactions,
            'showBulkSelect' => false,
        ])->render();

        $this->assertMatchesRegularExpression(
            '/ทะเบียน:[\s\S]*?กข-1234[\s\S]*?ขับรถ:[\s\S]*?คนขับรถ A[\s\S]*?เก็บขน:[\s\S]*?พนักงานเก็บขน B/u',
            $html
        );
        $this->assertStringContainsString('flex flex-nowrap items-center gap-x-2 whitespace-nowrap', $html);
        $this->assertStringNotContainsString('flex flex-wrap items-center gap-x-2 gap-y-1', $html);
    }

    public function test_staff_column_hides_sentinel_plate(): void
    {
        $car = new Car(['car_no' => Car::SENTINEL_CAR_NO]);
        $car->id = 1;

        $transaction = (object) [
            'id' => 2,
            'ref_no' => 'TN-NONE',
            'display_ref_no' => 'TN-NONE',
            'doc_date' => '2026-08-21',
            'trip_no' => 1,
            'time_in' => null,
            'time_out' => null,
            'tankcar' => null,
            'status' => 'pending',
            'inactive' => 0,
            'is_archived' => false,
            'recurrence_series_id' => null,
            'recurrence_index' => 0,
            'cancel_request' => null,
            'factory_weighing_complete' => false,
            'route_display_label' => null,
            'hospital' => (object) ['hospital_name' => 'รพ.ทดสอบ'],
            'factory' => (object) ['full_name' => 'โรงงานทดสอบ'],
            'car' => $car,
            'driver' => null,
            'collection_workers' => collect(),
            'collectionSatisfaction' => null,
        ];

        $transactions = new LengthAwarePaginator([$transaction], 1, 15);

        $html = view('transactions.partials.index-table', [
            'transactions' => $transactions,
        ])->render();

        $this->assertStringContainsString('ทะเบียน:', $html);
        $this->assertStringContainsString('ไม่ระบุ', $html);
        $this->assertStringNotContainsString(Car::SENTINEL_CAR_NO, $html);
    }
}
