<?php

declare(strict_types=1);

namespace Imamx95\Galbe\Render;

/**
 * Texts written by the bundle itself, already translated.
 *
 * @internal
 */
final readonly class Messages
{
    public function __construct(
        public string $empty = 'No data',
        public string $category = 'Category',
        public string $missing = 'Missing',
        public string $total = 'Total',
        public string $partial = 'Partial total: some values are missing',
        public string $share = 'Share',
        public string $others = 'Others',
        public string $value = 'Value',
        public string $target = 'Target',
    ) {
    }

    /**
     * @param callable(string): string $translate
     */
    public static function translated(callable $translate): self
    {
        $source = new self();

        return new self(
            $translate($source->empty),
            $translate($source->category),
            $translate($source->missing),
            $translate($source->total),
            $translate($source->partial),
            $translate($source->share),
            $translate($source->others),
            $translate($source->value),
            $translate($source->target),
        );
    }
}
