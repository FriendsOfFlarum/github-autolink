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

    protected string $regexp = '/\b(?:'.self::URL.self::REPO.'\/issues\/(\d+)\/?'.self::QUERY.'(#issuecomment-\d+)?'.self::ANCHOR.self::END
        .'|'.self::SHORT_REPO.'#(\d+)(?!\w))/si';

    protected array $captures = ['repo', 'issue', 'query', 'comment', 'anchor', 'repo', 'issue'];

    /** The short form has no scheme. */
    protected $quickMatch = '/';

    protected function getClassName(): string
    {
        return 'github-issue-link';
    }

    protected function getTemplateHref(): string
    {
        return 'https://github.com/{@repo}/issues/{@issue}{@query}{@comment}{@anchor}';
    }

    protected function getTemplateContent(): string
    {
        return $this->getRepoNameTemplate()
            .$this->getIconTemplate('fas fa-exclamation-circle', 'issue')
            .'<span class="github-issue-link--number"><xsl:value-of select="@issue"/></span>'
            .$this->getCommentTemplate();
    }
}
