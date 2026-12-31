<?php

declare(strict_types=1);

namespace Imamx95\Galbe;

use Imamx95\Galbe\Render\Messages;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Texts of the bundle in the current language.
 *
 * @internal
 */
final readonly class MessagesFactory
{
    public function __construct(private ?TranslatorInterface $translator = null)
    {
    }

    public function create(): Messages
    {
        $translator = $this->translator;

        return null === $translator
            ? new Messages()
            : Messages::translated(static fn (string $text): string => $translator->trans($text, [], 'galbe'));
    }
}
