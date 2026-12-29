<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink\Plugins\GithubAdvisory;

use FoF\GitHubAutolink\Plugins\Github;

class Configurator extends Github
{
    protected ?string $tagName = 'GITHUBADVISORY';

    protected array $captures = ['repo', 'advisory', 'query', 'anchor'];

    protected function getRequiredAttributes(): array
    {
        return ['advisory'];
    }

    protected function getRegexp(): string
    {
        return '/\b'.self::URL.'(?:'.self::REPO.'\/security\/)?advisories\/(GHSA(?:-\w{4}){3})\/?'
            .self::QUERY.self::ANCHOR.self::END.'/i';
    }

    protected function getClassName(): string
    {
        return 'github-advisory-link';
    }

    protected function getTemplateHref(): string
    {
        return 'https://github.com/<xsl:if test="string-length(@repo) > 0">{@repo}/security/</xsl:if>advisories/{@advisory}{@query}{@anchor}';
    }

    protected function getTemplateContent(): string
    {
        return '<xsl:if test="string-length(@repo) > 0">'.$this->getRepoNameTemplate().'</xsl:if>'
            .$this->getIconTemplate('fas fa-shield-halved', 'advisory')
            .'<span class="github-advisory-link--id"><xsl:value-of select="@advisory"/></span>';
    }
}
