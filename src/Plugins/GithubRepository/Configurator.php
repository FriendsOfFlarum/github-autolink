<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink\Plugins\GithubRepository;

use FoF\GitHubAutolink\Plugins\Github;

class Configurator extends Github
{
    protected ?string $tagName = 'GITHUBREPO';

    protected array $captures = ['repo', 'repopath'];

    /** Any other plugin that matches knows more about the link. */
    protected int $priority = -10;

    protected function getRegexp(): string
    {
        $path = $this->getPathRegexp();

        return '/'.self::URL.self::REPO.'(?:(\/'.$path.'?|[?#]'.$path.')'.self::END.'|\/?'.self::NUMBER_END.')/iu';
    }

    protected function getClassName(): string
    {
        return 'github-repo-link';
    }

    protected function getTemplateHref(): string
    {
        return 'https://github.com/{@repo}{@repopath}';
    }

    protected function getTemplateContent(): string
    {
        return $this->getRepoNameTemplate()
            .'<xsl:if test="string-length(@repopath) > 1"><xsl:text> </xsl:text><span class="github-repo-link--path"><xsl:choose>'
            .'<xsl:when test="starts-with(@repopath, \'/\')"><xsl:value-of select="substring(@repopath, 2)"/></xsl:when>'
            .'<xsl:otherwise><xsl:value-of select="@repopath"/></xsl:otherwise>'
            .'</xsl:choose></span></xsl:if>';
    }
}
