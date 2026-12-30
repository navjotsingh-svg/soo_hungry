<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

use App\Support\PhoneNumber;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class MetaEmbeddedSignup
{
    /**
     * @return array{access_token:string, phone_number_id:string, display_number:string, verified_name:?string, waba_id:?string, business_id:?string}
     */
    public function exchange(string $appId, string $appSecret, string $code, ?string $wabaId, ?string $phoneNumberId, ?string $fallbackDisplay, ?string $redirectUri = null, ?string $businessId = null): array
    {
        $version = (string) config('services.whatsapp.graph_version', 'v21.0');
        $body = [
            'client_id' => $appId,
            'client_secret' => $appSecret,
            'code' => $code,
        ];
        if ($redirectUri !== null && $redirectUri !== '') {
            $body['redirect_uri'] = $redirectUri;
        }
        $tokenResponse = Http::asForm()->timeout(15)->post("https://graph.facebook.com/{$version}/oauth/access_token", $body);
        $token = $tokenResponse->json('access_token');
        if ($tokenResponse->failed() || ! is_string($token) || $token === '') {
            throw new RuntimeException($this->reason($tokenResponse) ?? 'Meta did not return a token. Try Connect with Meta again.');
        }

        if ($wabaId === null || $wabaId === '') {
            $wabaId = $this->wabaFromToken($version, $appId, $appSecret, $token)
                ?? $this->wabaFromBusinesses($version, $token);
        }

        $number = $this->phone($version, $token, $wabaId, $phoneNumberId);
        $display = PhoneNumber::normalize($number['display'] ?? $fallbackDisplay);
        if ($display === null || $number['id'] === '') {
            throw new RuntimeException('Meta signed in, but did not return a WhatsApp number. Add the number in the popup, then try again.');
        }

        $resolvedWaba = $wabaId !== null && $wabaId !== '' ? $wabaId : null;

        return [
            'access_token' => $token,
            'phone_number_id' => $number['id'],
            'display_number' => $display,
            'verified_name' => $number['verified_name'],
            'waba_id' => $resolvedWaba,
            'business_id' => $businessId !== null && $businessId !== ''
                ? $businessId
                : $this->businessFromWaba($version, $token, $resolvedWaba),
        ];
    }

    /**
     * @return array{id:string, display:?string, verified_name:?string}
     */
    private function phone(string $version, string $token, ?string $wabaId, ?string $phoneNumberId): array
    {
        if ($phoneNumberId !== null && $phoneNumberId !== '') {
            $one = Http::withToken($token)->timeout(15)->get("https://graph.facebook.com/{$version}/{$phoneNumberId}", [
                'fields' => 'display_phone_number,verified_name',
            ]);
            if ($one->successful()) {
                return [
                    'id' => $phoneNumberId,
                    'display' => is_string($one->json('display_phone_number')) ? $one->json('display_phone_number') : null,
                    'verified_name' => is_string($one->json('verified_name')) ? $one->json('verified_name') : null,
                ];
            }
        }

        if ($wabaId === null || $wabaId === '') {
            throw new RuntimeException('Meta signed in, but did not return a WhatsApp number. Choose the number on Meta’s page, then try again.');
        }

        $list = Http::withToken($token)->timeout(15)->get("https://graph.facebook.com/{$version}/{$wabaId}/phone_numbers", [
            'fields' => 'id,display_phone_number,verified_name',
        ]);
        if ($list->failed()) {
            throw new RuntimeException($this->reason($list) ?? 'Meta did not return the WhatsApp numbers for this business.');
        }

        $numbers = $list->json('data');
        if (! is_array($numbers) || $numbers === []) {
            throw new RuntimeException('Meta signed in, but this business has no WhatsApp number yet.');
        }

        $chosen = $numbers[0];
        foreach ($numbers as $number) {
            if (($number['id'] ?? null) === $phoneNumberId) {
                $chosen = $number;
                break;
            }
        }

        return [
            'id' => (string) ($chosen['id'] ?? ''),
            'display' => is_string($chosen['display_phone_number'] ?? null) ? $chosen['display_phone_number'] : null,
            'verified_name' => is_string($chosen['verified_name'] ?? null) ? $chosen['verified_name'] : null,
        ];
    }

    private function businessFromWaba(string $version, string $token, ?string $wabaId): ?string
    {
        if ($wabaId === null || $wabaId === '') {
            return null;
        }

        $waba = Http::withToken($token)->timeout(15)->get("https://graph.facebook.com/{$version}/{$wabaId}", [
            'fields' => 'owner_business_info',
        ]);
        $id = $waba->json('owner_business_info.id');
        if (is_string($id) && $id !== '') {
            return $id;
        }
        if (is_numeric($id)) {
            return (string) $id;
        }

        return null;
    }

    public function authorizationUrl(string $appId, string $configId, string $redirectUri, string $state, string $mode): string
    {
        $version = (string) config('services.whatsapp.graph_version', 'v21.0');
        $query = http_build_query([
            'client_id' => $appId,
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'response_type' => 'code',
            'config_id' => $configId,
            'override_default_response_type' => 'true',
            'display' => 'page',
            'extras' => json_encode([
                'setup' => new \stdClass(),
                'featureType' => $mode === 'coexistence' ? 'whatsapp_business_app_onboarding' : '',
                'sessionInfoVersion' => '3',
            ], JSON_THROW_ON_ERROR),
        ]);

        return "https://www.facebook.com/{$version}/dialog/oauth?{$query}";
    }

    private function wabaFromToken(string $version, string $appId, string $appSecret, string $token): ?string
    {
        $debug = Http::timeout(15)->get("https://graph.facebook.com/{$version}/debug_token", [
            'input_token' => $token,
            'access_token' => $appId.'|'.$appSecret,
        ]);
        $scopes = $debug->json('data.granular_scopes');
        if (! is_array($scopes)) {
            return null;
        }

        foreach ($scopes as $scope) {
            if (! in_array($scope['scope'] ?? '', ['whatsapp_business_management', 'whatsapp_business_messaging'], true)) {
                continue;
            }
            $ids = $scope['target_ids'] ?? [];
            if (! is_array($ids)) {
                continue;
            }
            foreach ($ids as $id) {
                if ($id !== null && $id !== '') {
                    return (string) $id;
                }
            }
        }

        return null;
    }

    private function wabaFromBusinesses(string $version, string $token): ?string
    {
        $businesses = Http::withToken($token)->timeout(15)->get("https://graph.facebook.com/{$version}/me/businesses", [
            'fields' => 'id',
        ]);
        $rows = $businesses->json('data');
        if (! is_array($rows)) {
            return null;
        }

        foreach ($rows as $business) {
            $businessId = (string) ($business['id'] ?? '');
            if ($businessId === '') {
                continue;
            }
            foreach (['owned_whatsapp_business_accounts', 'client_whatsapp_business_accounts'] as $edge) {
                $accounts = Http::withToken($token)->timeout(15)->get("https://graph.facebook.com/{$version}/{$businessId}/{$edge}", [
                    'fields' => 'id',
                ]);
                $found = $accounts->json('data.0.id');
                if (is_string($found) && $found !== '') {
                    return $found;
                }
                if (is_numeric($found)) {
                    return (string) $found;
                }
            }
        }

        return null;
    }

    private function reason(Response $response): ?string
    {
        $message = $response->json('error.message');

        return is_string($message) && $message !== '' ? $message : null;
    }
}
