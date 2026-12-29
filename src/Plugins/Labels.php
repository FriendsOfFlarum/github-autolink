<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink\Plugins;

use Flarum\Locale\TranslatorInterface;
use s9e\TextFormatter\Configurator;
use s9e\TextFormatter\Renderer;

/**
 * What the icons in a link mean, for screen readers.
 */
class Labels
{
    /**
     * @param array<string, string> $labels Translation keys, by the name templates know them by.
     */
    public function __construct(
        protected TranslatorInterface $translator,
        protected array $labels
    ) {
    }

    public static function parameter(string $label): string
    {
        return 'L_GITHUB_'.strtoupper($label);
    }

    /**
     * The compiled formatter is shared by every visitor, so its defaults, which the composer
     * preview uses, can't follow the locale of whoever happens to build it.
     */
    public function configure(Configurator $configurator): void
    {
        foreach ($this->labels as $label => $key) {
            $configurator->rendering->parameters[self::parameter($label)] = $this->translator->trans($key, [], null, 'en');
        }
    }

    public function __invoke(Renderer $renderer, mixed $context, string $xml): string
    {
        if (! str_contains($xml, '<GITHUB')) {
            return $xml;
        }

        foreach ($this->labels as $label => $key) {
            $renderer->setParameter(self::parameter($label), $this->translator->trans($key));
        }

        return $xml;
    }
}
