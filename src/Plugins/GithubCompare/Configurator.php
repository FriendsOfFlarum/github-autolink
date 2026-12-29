<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink\Plugins\GithubCompare;

use FoF\GitHubAutolink\Plugins\Github;

class Configurator extends Github
{
    protected ?string $tagName = 'GITHUBCOMPARE';

    protected array $captures = ['repo', 'base', 'head', 'query', 'anchor'];

    protected function getRegexp(): string
    {
        return '/'.self::URL.self::REPO.'\/compare\/'.self::REF.'\.\.\.'.self::REF
            .self::QUERY.self::ANCHOR.self::REF_END.'/iu';
    }

    protected function getClassName(): string
    {
        return 'github-compare-link';
    }

    protected function getTemplateHref(): string
    {
        return 'https://github.com/{@repo}/compare/{@base}...{@head}{@query}{@anchor}';
    }

    protected function getTemplateContent(): string
    {
        return $this->getRepoNameTemplate()
            .$this->getIconTemplate('fas fa-code-compare', 'compare')
            .'<code class="github-compare-link--branches"><xsl:value-of select="@base"/> → <xsl:value-of select="@head"/></code>';
    }
}
