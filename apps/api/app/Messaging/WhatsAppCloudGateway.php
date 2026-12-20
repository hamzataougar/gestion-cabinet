<?php

namespace App\Messaging;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** WhatsApp Business Cloud API (Meta). Les modèles doivent être approuvés dans le gestionnaire WhatsApp. */
class WhatsAppCloudGateway implements Gateway
{
    public function __construct(private array $config) {}

    public function name(): string
    {
        return 'whatsapp_cloud';
    }

    public function sendTemplate(string $toIntl, string $templateName, string $locale, array $params, string $renderedBody): string
    {
        return $this->post([
            'to' => $toIntl, 'type' => 'template',
            'template' => [
                'name' => $templateName, 'language' => ['code' => $locale],
                'components' => [['type' => 'body', 'parameters' => array_map(fn ($p) => ['type' => 'text', 'text' => (string) $p], array_values($params))]],
            ],
        ]);
    }

    public function sendCode(string $toIntl, string $templateName, string $locale, string $code, string $renderedBody): string
    {
        $param = [['type' => 'text', 'text' => $code]];

        return $this->post([
            'to' => $toIntl, 'type' => 'template',
            'template' => ['name' => $templateName, 'language' => ['code' => $locale], 'components' => [
                ['type' => 'body', 'parameters' => $param],
                ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => $param],
            ]],
        ]);
    }

    public function sendText(string $toIntl, string $body): string
    {
        return $this->post(['to' => $toIntl, 'type' => 'text', 'text' => ['body' => $body, 'preview_url' => false]]);
    }

    private function post(array $payload): string
    {
        $url = sprintf('https://graph.facebook.com/%s/%s/messages', $this->config['api_version'], $this->config['phone_number_id']);
        $res = Http::withToken($this->config['token'])->timeout(15)->acceptJson()
            ->post($url, ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual'] + $payload);
        if ($res->failed() || ! $res->json('messages.0.id')) {
            throw new RuntimeException('WhatsApp '.$res->status().' : '.mb_substr((string) $res->json('error.message', $res->body()), 0, 200));
        }

        return $res->json('messages.0.id');
    }
}
