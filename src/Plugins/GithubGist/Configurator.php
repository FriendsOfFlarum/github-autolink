<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink\Plugins\GithubGist;

use FoF\GitHubAutolink\Plugins\Github;

class Configurator extends Github
{
    protected ?string $tagName = 'GITHUBGIST';

    protected array $captures = ['owner', 'gist', 'revision', 'query', 'anchor'];

    protected function getRequiredAttributes(): array
    {
        return ['gist'];
    }

    /** After MediaEmbed (-10), for forums that embed gists, and before Autolink (1). */
    protected int $priority = 0;

    protected function getRegexp(): string
    {
        return '/\bhttps?:\/\/gist\.github\.com\/(?:([\w-]{1,39})\/)?([0-9a-f]{20,32}|[0-9]{1,19})(\/[0-9a-f]{40})?\/?'
            .self::QUERY.self::ANCHOR.self::END.'/i';
    }

    protected function getClassName(): string
    {
        return 'github-gist-link';
    }

    protected function getTemplateHref(): string
    {
        return 'https://gist.github.com/<xsl:if test="string-length(@owner) > 0">{@owner}/</xsl:if>{@gist}{@revision}{@query}{@anchor}';
    }

    protected function getTemplateContent(): string
    {
        return '<xsl:if test="string-length(@owner) > 0"><span class="github-repo-name"><xsl:value-of select="@owner"/></span></xsl:if>'
            .$this->getIconTemplate('fas fa-code', 'gist')
            .'<code class="github-gist-link--id"><xsl:value-of select="substring(@gist, 1, 7)"/></code>';
    }
}
