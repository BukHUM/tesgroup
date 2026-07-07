<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;

trait RedirectsToListIndex
{
    /**
     * สร้าง path สัมพันธ์จากชื่อ route (ไม่ผูก APP_URL — คงโฮสต์ที่ผู้ใช้เปิดอยู่)
     */
    protected function relativeRoute(string $routeName, mixed $parameters = []): string
    {
        return $this->ensureApplicationBasePath(route($routeName, $parameters, false));
    }

    /**
     * Base path ของแอปบนเว็บเซิร์ฟเวอร์ (เช่น /tesgroup/public) — ว่างถ้ารันที่ root
     */
    protected function applicationBasePath(): string
    {
        $base = request()->getBasePath();
        if (! is_string($base) || $base === '' || $base === '/') {
            return '';
        }

        return rtrim($base, '/');
    }

    protected function stripApplicationBasePath(string $path): string
    {
        $base = $this->applicationBasePath();
        if ($base === '') {
            return $path;
        }

        if ($path === $base) {
            return '/';
        }

        if (str_starts_with($path, $base.'/')) {
            return substr($path, strlen($base));
        }

        return $path;
    }

    protected function ensureApplicationBasePath(string $path): string
    {
        $base = $this->applicationBasePath();
        if ($base === '') {
            return $path;
        }

        if (str_starts_with($path, $base.'/') || $path === $base) {
            return $path;
        }

        if (str_starts_with($path, '/')) {
            return $base.$path;
        }

        return $path;
    }

    /**
     * Redirect ไป route ในแอปด้วย path สัมพันธ์ + flash (แทน redirect()->route())
     */
    protected function redirectToRoute(
        string $routeName,
        mixed $parameters = [],
        string $flashKey = 'success',
        ?string $message = null
    ): RedirectResponse {
        $path = $this->relativeRoute($routeName, $parameters);

        if ($message === null) {
            return redirect()->to($path);
        }

        return $this->redirectToRelative($path, $flashKey, $message);
    }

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
        if (
            is_string($returnTo)
            && $returnTo !== ''
            && $this->isSafeModuleReturnUrl($returnTo, $routeName)
            && ! $this->isModuleResourceShowPath($returnTo, $routeName)
        ) {
            return $this->relativeApplicationUrl($returnTo);
        }

        return $this->relativeRoute(
            $routeName,
            $this->listIndexParams($request, $sessionKey, $allowedQueryKeys)
        );
    }

    /**
     * หลังบันทึกฟอร์ม — กลับ return_to ถ้าปลอดภัย ไม่งั้นใช้ fallback (เช่น หน้าแก้ไข/รายละเอียด)
     *
     * @param  string|array<int, string>  $moduleRouteNames
     */
    protected function redirectAfterFormSave(
        Request $request,
        string|array $moduleRouteNames,
        string $fallbackUrl,
        string $message,
        string $flashKey = 'success'
    ): RedirectResponse|Response {
        $returnTo = $request->input('return_to');
        $targetUrl = (is_string($returnTo) && $returnTo !== '' && $this->isSafeModuleReturnUrl($returnTo, $moduleRouteNames))
            ? $this->relativeApplicationUrl($returnTo)
            : $this->relativeApplicationUrl($fallbackUrl);

        if ($request->boolean('embed')) {
            return response()->view('partials.embed-form-saved', [
                'redirectUrl' => $targetUrl,
                'message' => $message,
                'flashKey' => $flashKey,
            ]);
        }

        return redirect()->to($targetUrl)->with($flashKey, $message);
    }

    /**
     * กลับหน้าเดิมหลัง action สั้น ๆ — ไม่ใช้ redirect()->back() เพราะอาจไป "/" → dashboard
     *
     * @param  string|array<int, string>  $moduleRouteNames
     */
    protected function redirectBackOrTo(
        Request $request,
        string|array $moduleRouteNames,
        string $fallbackUrl,
        string $message,
        string $flashKey = 'success'
    ): RedirectResponse {
        $returnTo = $request->input('return_to');
        if (is_string($returnTo) && $returnTo !== '' && $this->isSafeModuleReturnUrl($returnTo, $moduleRouteNames)) {
            return redirect()->to($this->relativeApplicationUrl($returnTo))->with($flashKey, $message);
        }

        // ไม่ใช้ url()->previous() — มักชี้ dashboard เมื่อเปิดเมนูจาก sidebar

        return redirect()->to($this->relativeApplicationUrl($fallbackUrl))->with($flashKey, $message);
    }

    /**
     * Redirect ด้วย Location แบบ path สัมพันธ์ (เช่น /transactions/1) — เบราว์เซอร์คงโฮสต์เดิม ไม่ยึด APP_URL
     */
    protected function redirectToRelative(string $path, string $flashKey, string $message): RedirectResponse
    {
        $response = redirect()->to($path)->with($flashKey, $message);
        $response->headers->set('Location', $path);

        return $response;
    }

    protected function relativeApplicationUrl(string $url): string
    {
        if (str_starts_with($url, '/')) {
            return $this->ensureApplicationBasePath($url);
        }

        $parsed = parse_url($url);
        if ($parsed === false) {
            return $this->ensureApplicationBasePath('/');
        }

        $path = $parsed['path'] ?? '/';
        $query = isset($parsed['query']) && $parsed['query'] !== '' ? '?'.$parsed['query'] : '';

        return $this->ensureApplicationBasePath($path.$query);
    }

    /**
     * @param  string|array<int, string>  $routeNames
     */
    protected function isModuleResourceShowPath(string $url, string|array $routeNames): bool
    {
        $parsed = parse_url($url);
        if ($parsed === false) {
            return false;
        }

        $path = $this->stripApplicationBasePath(rtrim($parsed['path'] ?? '', '/') ?: '/');

        foreach ($this->modulePathPrefixesForRoutes($routeNames) as $prefix) {
            if (preg_match('#^'.preg_quote($prefix, '#').'/\d+$#', $path) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  string|array<int, string>  $routeName
     */
    protected function isSafeListIndexReturnUrl(string $url, string|array $routeName): bool
    {
        return $this->isSafeModuleReturnUrl($url, $routeName);
    }

    /**
     * อนุญาต URL ภายในโมดูลเดียวกัน (รายการ / แก้ไข / รายละเอียด) — ห้าม dashboard และหน้าแรก
     *
     * @param  string|array<int, string>  $routeNames
     */
    protected function isSafeModuleReturnUrl(string $url, string|array $routeNames): bool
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
        if ($this->isDashboardOrRootPath($path)) {
            return false;
        }

        $path = $this->stripApplicationBasePath($path);

        foreach ($this->modulePathPrefixesForRoutes($routeNames) as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }

    protected function isDashboardOrRootPath(string $path): bool
    {
        $path = $this->stripApplicationBasePath(rtrim($path, '/') ?: '/');

        return $path === '/' || $path === '/dashboard';
    }

    /**
     * @param  string|array<int, string>  $routeNames
     * @return list<string>
     */
    protected function modulePathPrefixesForRoutes(string|array $routeNames): array
    {
        $prefixes = [];
        foreach ((array) $routeNames as $name) {
            $route = Route::getRoutes()->getByName($name);
            if ($route === null) {
                continue;
            }
            $firstSegment = explode('/', $route->uri())[0] ?? null;
            if (is_string($firstSegment) && $firstSegment !== '') {
                $prefixes[] = '/'.$firstSegment;
            }
        }

        return array_values(array_unique($prefixes));
    }

    protected function redirectIfListPageEmpty(
        LengthAwarePaginator $paginator,
        Request $request,
        string $routeName
    ): ?RedirectResponse {
        if ($paginator->isEmpty() && $paginator->currentPage() > 1) {
            return redirect()->to($this->relativeRoute(
                $routeName,
                array_merge(
                    $request->except('page'),
                    ['page' => max(1, $paginator->lastPage())]
                )
            ));
        }

        return null;
    }
}
