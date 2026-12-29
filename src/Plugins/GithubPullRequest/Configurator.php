<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink\Plugins\GithubPullRequest;

use FoF\GitHubAutolink\Plugins\Github;

class Configurator extends Github
{
    protected ?string $tagName = 'GITHUBPR';

    protected array $captures = ['repo', 'pr', 'commit', 'tab', 'query', 'comment', 'anchor'];

    protected function getRegexp(): string
    {
        return '/\b'.self::URL.self::REPO.'\/pull\/(\d+)(?:\/(?:commits|changes)\/'.self::SHA.'|(\/(?:files|changes|commits|checks)))?\/?'
            .self::QUERY.'(#(?:pullrequestreview-|issuecomment-|discussion_r|r)\d+)?'.self::ANCHOR.self::END.'/i';
    }

    protected function getClassName(): string
    {
        return 'github-pr-link';
    }

    protected function getTemplateHref(): string
    {
        return 'https://github.com/{@repo}/pull/{@pr}<xsl:if test="string-length(@commit) > 0">/changes/{@commit}</xsl:if>{@tab}{@query}{@comment}{@anchor}';
    }

    protected function getTemplateContent(): string
    {
        return $this->getRepoNameTemplate()
            .$this->getIconTemplate('fas fa-code-pull-request', 'pull_request')
            .'<span class="github-pr-link--number"><xsl:value-of select="@pr"/></span>'
            .'<xsl:if test="string-length(@commit) > 0">'
            .$this->getIconTemplate('fas fa-hashtag', 'commit')
            .'<code class="github-pr-link--commit"><xsl:value-of select="substring(@commit, 1, 7)"/></code></xsl:if>'
            .'<xsl:if test="string-length(@tab) > 0"><span class="github-pr-link--tab"><xsl:value-of select="@tab"/></span></xsl:if>'
            .$this->getCommentTemplate();
    }
}
