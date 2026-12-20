<?php

namespace App\Messaging;

/** Fournisseur d'envoi. Lève une exception en cas d'échec : la file réessaie, puis rembourse le crédit. */
interface Gateway
{
    public function name(): string;

    /** Message modèle (hors fenêtre de 24 h). Retourne l'identifiant du fournisseur. */
    public function sendTemplate(string $toIntl, string $templateName, string $locale, array $params, string $renderedBody): string;

    /** Code de vérification (catégorie « authentification » chez Meta : modèle imposé, avec bouton Copier). */
    public function sendCode(string $toIntl, string $templateName, string $locale, string $code, string $renderedBody): string;

    /** Texte libre, autorisé seulement dans les 24 h qui suivent un message du patient. */
    public function sendText(string $toIntl, string $body): string;
}
