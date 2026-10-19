<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\StoreTransactionRequest;
use App\Support\TransactionTimeRules;
use Illuminate\Http\Request;
use ReflectionMethod;
use Tests\TestCase;

final class TransactionTimeRulesTest extends TestCase
{
    public function test_time_in_required_when_checkbox_strict(): void
    {
        $request = Request::create('/transactions', 'POST', [
            'collection_schedule_strict' => '1',
        ]);

        $this->assertTrue(TransactionTimeRules::isTimeInRequired($request));
        $this->assertContains('required', TransactionTimeRules::timeIn($request));
    }

    public function test_time_in_nullable_when_not_strict(): void
    {
        $request = Request::create('/transactions', 'POST', [
            'hospital_id' => 0,
        ]);

        $this->assertFalse(TransactionTimeRules::isTimeInRequired($request));
        $this->assertContains('nullable', TransactionTimeRules::timeIn($request));
    }

    public function test_store_request_normalizes_digit_time_in(): void
    {
        $request = StoreTransactionRequest::create('/transactions', 'POST', [
            'time_in' => '0900',
            'time_out' => '1730',
        ]);
        $request->setContainer($this->app);

        $method = new ReflectionMethod(StoreTransactionRequest::class, 'prepareForValidation');
        $method->invoke($request);

        $this->assertSame('09:00', $request->input('time_in'));
        $this->assertSame('17:30', $request->input('time_out'));
    }
}
