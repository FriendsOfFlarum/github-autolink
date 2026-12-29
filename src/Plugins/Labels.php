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
    public const KEYS = [
        'advisory', 'branch', 'comment', 'commit', 'compare', 'diff', 'discussion',
        'file', 'gist', 'issue', 'pull_request', 'release', 'workflow_run',
    ];

    public function __construct(
        protected TranslatorInterface $translator
    ) {
    }

    public static function parameter(string $key): string
    {
        return 'L_GITHUB_'.strtoupper($key);
    }

    /**
     * The compiled formatter is shared by every visitor, so its defaults, which the composer
     * preview uses, can't follow the locale of whoever happens to build it.
     */
    public function configure(Configurator $configurator): void
    {
        foreach (self::KEYS as $key) {
            $configurator->rendering->parameters[self::parameter($key)] = $this->translate($key, 'en');
        }
    }

    public function __invoke(Renderer $renderer, mixed $context, string $xml): string
    {
        foreach (self::KEYS as $key) {
            $renderer->setParameter(self::parameter($key), $this->translate($key));
        }

        return $xml;
    }

    protected function translate(string $key, ?string $locale = null): string
    {
        return $this->translator->trans('fof-github-autolink.forum.labels.'.$key, [], null, $locale);
    }
}
