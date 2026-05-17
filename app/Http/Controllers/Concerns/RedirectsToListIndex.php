<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

trait RedirectsToListIndex
{
    protected function rememberListQuery(Request $request, string $sessionKey): void
    {
        session([$sessionKey => $request->query()]);
    }

    protected function respondAfterListMutation(
        Request $request,
        string $routeName,
        string $sessionKey,
        array $allowedQueryKeys,
        string $flashKey,
        string $message
    ): RedirectResponse|JsonResponse {
        $redirectUrl = $this->buildListIndexRedirectUrl($request, $routeName, $sessionKey, $allowedQueryKeys);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => $flashKey === 'success',
                'message' => $message,
                'redirect' => $redirectUrl,
            ], $flashKey === 'success' ? 200 : 422);
        }

        return redirect()->to($redirectUrl)->with($flashKey, $message);
    }

    /**
     * @return array<string, mixed>
     */
    protected function listIndexParams(Request $request, string $sessionKey, array $allowedQueryKeys): array
    {
        $params = array_filter(
            $request->only($allowedQueryKeys),
            static fn ($value) => $value !== null && $value !== ''
        );

        if ($params === []) {
            $saved = session($sessionKey, []);
            if (is_array($saved)) {
                $params = array_filter(
                    array_intersect_key($saved, array_flip($allowedQueryKeys)),
                    static fn ($value) => $value !== null && $value !== ''
                );
            }
        }

        return $params;
    }

    protected function buildListIndexRedirectUrl(
        Request $request,
        string $routeName,
        string $sessionKey,
        array $allowedQueryKeys
    ): string {
        $returnTo = $request->input('return_to');
        if (is_string($returnTo) && $returnTo !== '' && $this->isSafeListIndexReturnUrl($returnTo, $routeName)) {
            return $returnTo;
        }

        return route($routeName, $this->listIndexParams($request, $sessionKey, $allowedQueryKeys));
    }

    /**
     * @param  string|array<int, string>  $routeName
     */
    protected function isSafeListIndexReturnUrl(string $url, string|array $routeName): bool
    {
        $parsed = parse_url($url);
        if ($parsed === false) {
            return false;
        }

        if (isset($parsed['host'])) {
            $allowedHosts = array_filter([
                parse_url((string) config('app.url'), PHP_URL_HOST),
                request()->getHost(),
            ]);
            if (! in_array($parsed['host'], $allowedHosts, true)) {
                return false;
            }
        }

        $path = rtrim($parsed['path'] ?? '', '/') ?: '/';
        $routeNames = is_array($routeName) ? $routeName : [$routeName];

        foreach ($routeNames as $name) {
            $indexPath = rtrim(parse_url(route($name, [], false), PHP_URL_PATH) ?: '/', '/');
            if ($path === $indexPath) {
                return true;
            }
        }

        return false;
    }

    protected function redirectIfListPageEmpty(
        LengthAwarePaginator $paginator,
        Request $request,
        string $routeName
    ): ?RedirectResponse {
        if ($paginator->isEmpty() && $paginator->currentPage() > 1) {
            return redirect()->route($routeName, array_merge(
                $request->except('page'),
                ['page' => max(1, $paginator->lastPage())]
            ));
        }

        return null;
    }
}
