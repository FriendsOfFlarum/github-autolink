<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink\Plugins\GithubRelease;

use FoF\GitHubAutolink\Plugins\Github;

class Configurator extends Github
{
    protected ?string $tagName = 'GITHUBRELEASE';

    protected array $captures = ['repo', 'tag', 'query', 'anchor'];

    protected function getRegexp(): string
    {
        return '/'.self::URL.self::REPO.'\/releases\/tag\/'.self::REF
            .self::QUERY.self::ANCHOR.self::REF_END.'/iu';
    }

    protected function getClassName(): string
    {
        return 'github-release-link';
    }

    protected function getTemplateHref(): string
    {
        return 'https://github.com/{@repo}/releases/tag/{@tag}{@query}{@anchor}';
    }

    protected function getTemplateContent(): string
    {
        return $this->getRepoNameTemplate()
            .$this->getIconTemplate('fas fa-tag', 'release')
            .'<span class="github-release-link--tag"><xsl:value-of select="@tag"/></span>';
    }
}
