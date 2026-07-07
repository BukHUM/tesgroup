<?php

namespace Tests\Unit;

use App\Http\Controllers\Concerns\RedirectsToListIndex;
use Illuminate\Http\Request;
use Tests\TestCase;

class ListIndexRedirectAfterDeleteTest extends TestCase
{
    public function test_delete_redirect_ignores_return_to_for_transaction_show_page(): void
    {
        $helper = new class
        {
            use RedirectsToListIndex;

            public function redirectUrl(Request $request): string
            {
                return $this->buildListIndexRedirectUrl(
                    $request,
                    'transactions.index',
                    'transactions.index.last_query',
                    ['status', 'page']
                );
            }
        };

        $request = Request::create('/transactions/75893167', 'DELETE', [
            'return_to' => '/transactions/75893167',
        ]);

        $this->assertSame('/transactions', $helper->redirectUrl($request));
    }

    public function test_delete_redirect_honors_return_to_for_transaction_index(): void
    {
        $helper = new class
        {
            use RedirectsToListIndex;

            public function redirectUrl(Request $request): string
            {
                return $this->buildListIndexRedirectUrl(
                    $request,
                    'transactions.index',
                    'transactions.index.last_query',
                    ['status', 'page']
                );
            }
        };

        $request = Request::create('/transactions/1', 'DELETE', [
            'return_to' => '/transactions?status=overdue&page=2',
        ]);

        $this->assertSame('/transactions?status=overdue&page=2', $helper->redirectUrl($request));
    }
}
