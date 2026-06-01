<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class TransactionDocDateValidationTest extends TestCase
{
    public function test_doc_date_rejects_yesterday(): void
    {
        $validator = Validator::make(
            ['doc_date' => now()->subDay()->toDateString()],
            ['doc_date' => 'required|date|after_or_equal:today']
        );

        $this->assertTrue($validator->fails());
    }

    public function test_doc_date_accepts_today(): void
    {
        $validator = Validator::make(
            ['doc_date' => now()->toDateString()],
            ['doc_date' => 'required|date|after_or_equal:today']
        );

        $this->assertFalse($validator->fails());
    }

    public function test_doc_date_accepts_future(): void
    {
        $validator = Validator::make(
            ['doc_date' => now()->addDay()->toDateString()],
            ['doc_date' => 'required|date|after_or_equal:today']
        );

        $this->assertFalse($validator->fails());
    }
}
