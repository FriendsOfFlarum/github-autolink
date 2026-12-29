<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink;

use FoF\GitHubAutolink\Plugins\Labels;
use s9e\TextFormatter\Configurator;

class ConfigureGithub
{
    /**
     * @param array<string, class-string<Plugins\Github>> $plugins
     */
    public function __construct(
        protected Labels $labels,
        protected array $plugins
    ) {
    }

    public function __invoke(Configurator $configurator): void
    {
        $this->labels->configure($configurator);

        foreach ($this->plugins as $name => $class) {
            $configurator->plugins->set($name, $class);
        }
    }
}
