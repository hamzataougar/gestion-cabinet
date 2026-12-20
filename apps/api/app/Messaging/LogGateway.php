<?php

namespace App\Messaging;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Développement et démo : n'envoie rien, écrit le message dans le journal. */
class LogGateway implements Gateway
{
    public function name(): string
    {
        return 'log';
    }

    public function sendTemplate(string $toIntl, string $templateName, string $locale, array $params, string $renderedBody): string
    {
        Log::channel('stack')->info("[whatsapp:$templateName/$locale] → +$toIntl : $renderedBody");

        return 'log.'.Str::ulid();
    }

    public function sendCode(string $toIntl, string $templateName, string $locale, string $code, string $renderedBody): string
    {
        return $this->sendTemplate($toIntl, $templateName, $locale, [$code], $renderedBody);
    }

    public function sendText(string $toIntl, string $body): string
    {
        Log::channel('stack')->info("[whatsapp:texte] → +$toIntl : $body");

        return 'log.'.Str::ulid();
    }
}
