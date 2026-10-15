<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\DeleteTransactionRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class DeleteTransactionRequestTest extends TestCase
{
    public function test_delete_scope_allows_series_values(): void
    {
        $request = new DeleteTransactionRequest;
        $rules = $request->rules();

        $this->assertContains('nullable', $rules['delete_scope']);
        $this->assertContains('in:single,this_and_following,entire_series', $rules['delete_scope']);
    }

    public function test_rejects_invalid_delete_scope(): void
    {
        $request = DeleteTransactionRequest::create('/transactions/1', 'DELETE', [
            'delete_scope' => 'everything',
        ]);
        $request->setContainer($this->app);

        $validator = Validator::make($request->all(), $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('delete_scope', $validator->errors()->toArray());
    }
}
