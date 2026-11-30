<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

use App\Models\WhatsAppAccount;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class WhatsAppTemplateClient
{
    /**
     * @return array{id:?string, status:string}
     */
    public function submit(WhatsAppAccount $account, string $name, string $language, string $category, string $body): array
    {
        $component = ['type' => 'BODY', 'text' => $body];
        if (str_contains($body, '{{1}}')) {
            $component['example'] = ['body_text' => [['Message from the kitchen.']]];
        }

        $response = $this->graph($account)->post($this->url($account), [
            'name' => $name,
            'language' => $language,
            'category' => $category,
            'components' => [$component],
        ]);

        if ($response->failed()) {
            throw new RuntimeException($this->reason($response) ?? 'Meta did not accept this template.');
        }

        $status = strtolower((string) $response->json('status', 'PENDING'));

        return [
            'id' => is_string($response->json('id')) ? $response->json('id') : null,
            'status' => in_array($status, ['approved', 'rejected', 'pending'], true) ? $status : 'pending',
        ];
    }

    /**
     * @return array{status:string, reason:?string}|null
     */
    public function status(WhatsAppAccount $account, string $name, string $language): ?array
    {
        $response = $this->graph($account)->get($this->url($account), ['name' => $name]);
        if ($response->failed()) {
            throw new RuntimeException($this->reason($response) ?? 'Meta did not return the template status.');
        }

        $rows = $response->json('data');
        if (! is_array($rows)) {
            return null;
        }

        foreach ($rows as $row) {
            if (! is_array($row) || ($row['name'] ?? null) !== $name) {
                continue;
            }
            if (($row['language'] ?? null) !== $language) {
                continue;
            }
            $status = strtolower((string) ($row['status'] ?? 'pending'));

            return [
                'status' => in_array($status, ['approved', 'rejected', 'pending'], true) ? $status : 'pending',
                'reason' => is_string($row['rejected_reason'] ?? null) ? $row['rejected_reason'] : null,
            ];
        }

        return null;
    }

    private function graph(WhatsAppAccount $account): PendingRequest
    {
        if ($account->access_token === null || $account->access_token === '' || $account->waba_id === null || $account->waba_id === '') {
            throw new RuntimeException('Connect the WhatsApp number before submitting a template.');
        }

        return Http::withToken($account->access_token)->timeout(15);
    }

    private function url(WhatsAppAccount $account): string
    {
        $version = (string) config('services.whatsapp.graph_version', 'v21.0');

        return "https://graph.facebook.com/{$version}/{$account->waba_id}/message_templates";
    }

    private function reason(Response $response): ?string
    {
        $message = $response->json('error.error_user_msg') ?: $response->json('error.message');

        return is_string($message) && $message !== '' ? $message : null;
    }
}
