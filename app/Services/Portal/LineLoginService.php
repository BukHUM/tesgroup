<?php

namespace App\Services\Portal;

use App\Services\ChannelSettingsService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LineLoginService
{
    public function __construct(
        private readonly ChannelSettingsService $channelSettings,
    ) {}

    public function isConfigured(): bool
    {
        return $this->channelSettings->isPortalLineLoginConfigured();
    }

    public function liffId(): ?string
    {
        return $this->channelSettings->getPortalLiffId();
    }

    public function authorizeUrl(string $state): string
    {
        $params = http_build_query([
            'response_type' => 'code',
            'client_id' => $this->loginChannelId(),
            'redirect_uri' => $this->callbackUrl(),
            'state' => $state,
            'scope' => 'profile openid',
            'bot_prompt' => 'normal',
        ]);

        return config('portal.line_login.authorize_url').'?'.$params;
    }

    public function callbackUrl(): string
    {
        return url(config('portal.line_login.callback_path'));
    }

    /**
     * @return array{line_user_id: string, display_name: ?string, picture_url: ?string}|null
     */
    public function exchangeCode(string $code): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::asForm()
                ->timeout(15)
                ->post(config('portal.line_login.token_url'), [
                    'grant_type' => 'authorization_code',
                    'code' => $code,
                    'redirect_uri' => $this->callbackUrl(),
                    'client_id' => $this->loginChannelId(),
                    'client_secret' => $this->loginChannelSecret(),
                ]);

            if (! $response->successful()) {
                Log::warning('LINE login token exchange failed', ['body' => $response->body()]);

                return null;
            }

            $data = $response->json();
            $idToken = $data['id_token'] ?? null;

            if (is_string($idToken) && $idToken !== '') {
                return $this->verifyIdToken($idToken);
            }

            $accessToken = $data['access_token'] ?? null;
            if (is_string($accessToken) && $accessToken !== '') {
                return $this->fetchProfile($accessToken);
            }
        } catch (\Throwable $e) {
            Log::error('LINE login exchange exception', ['message' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * @return array{line_user_id: string, display_name: ?string, picture_url: ?string}|null
     */
    public function verifyIdToken(string $idToken): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::asForm()
                ->timeout(15)
                ->post(config('portal.line_login.verify_url'), [
                    'id_token' => $idToken,
                    'client_id' => $this->loginChannelId(),
                ]);

            if (! $response->successful()) {
                Log::warning('LINE id_token verify failed', ['body' => $response->body()]);

                return null;
            }

            $payload = $response->json();

            return [
                'line_user_id' => (string) ($payload['sub'] ?? ''),
                'display_name' => $payload['name'] ?? null,
                'picture_url' => $payload['picture'] ?? null,
            ];
        } catch (\Throwable $e) {
            Log::error('LINE id_token verify exception', ['message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * @return array{line_user_id: string, display_name: ?string, picture_url: ?string}|null
     */
    public function fetchProfile(string $accessToken): ?array
    {
        try {
            $response = Http::withToken($accessToken)
                ->timeout(15)
                ->get(config('portal.line_login.profile_url'));

            if (! $response->successful()) {
                return null;
            }

            $payload = $response->json();

            return [
                'line_user_id' => (string) ($payload['userId'] ?? ''),
                'display_name' => $payload['displayName'] ?? null,
                'picture_url' => $payload['pictureUrl'] ?? null,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    public function generateState(): string
    {
        return Str::random(40);
    }

    private function loginChannelId(): string
    {
        return (string) ($this->channelSettings->getString('portal', 'login_channel_id') ?? '');
    }

    private function loginChannelSecret(): string
    {
        return (string) ($this->channelSettings->getString('portal', 'login_channel_secret') ?? '');
    }
}
