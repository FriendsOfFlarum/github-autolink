<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink\Plugins\GithubIssue;

use FoF\GitHubAutolink\Plugins\Github;

class Configurator extends Github
{
    protected ?string $tagName = 'GITHUBISSUE';

    protected array $captures = ['repo', 'issue', 'query', 'comment', 'anchor', 'repo', 'issue'];

    /** The short form has no scheme. */
    protected $quickMatch = '/';

    protected function getRegexp(): string
    {
        return '/\b(?:'.self::URL.self::REPO.'\/issues\/(\d+)\/?'.self::QUERY.'(#issuecomment-\d+)?'.self::ANCHOR.self::END
            .'|'.self::SHORT_REPO.'#(\d+)(?!\w))/i';
    }

    protected function getClassName(): string
    {
        return 'github-issue-link';
    }

    /**
     * Posts from before pull requests had a plugin of their own have `pull` as the type.
     */
    protected function getTemplateHref(): string
    {
        return 'https://github.com/{@repo}/<xsl:choose><xsl:when test="string-length(@type) > 0">{@type}</xsl:when><xsl:otherwise>issues</xsl:otherwise></xsl:choose>/{@issue}{@query}{@comment}{@anchor}';
    }

    protected function getTemplateContent(): string
    {
        return $this->getRepoNameTemplate()
            .$this->getIconTemplate('fas fa-exclamation-circle', 'issue')
            .'<span class="github-issue-link--number"><xsl:value-of select="@issue"/></span>'
            .$this->getCommentTemplate();
    }
}
