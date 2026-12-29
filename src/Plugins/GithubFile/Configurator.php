<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink\Plugins\GithubFile;

use FoF\GitHubAutolink\Plugins\Github;

class Configurator extends Github
{
    protected ?string $tagName = 'GITHUBFILE';

    protected array $captures = ['repo', 'filepath', 'filename', 'query', 'lines', 'linestart', 'lineend', 'anchor'];

    protected function getRegexp(): string
    {
        $directory = '(?:'.$this->getPathRegexp('?#:', '{0,1000}').')?\/';
        // Without colons, for links joined by a comma, and apostrophes, for "README.md's".
        $name = $this->getPathRegexp('?#:\/\'', '{0,255}');

        return '/'.self::URL.self::REPO.'(\/(?:blob|blame)\/'.$directory.'('.$name.'))'
            .self::QUERY.'(#L([0-9]+)(?:C[0-9]+)?(?:-L?([0-9]+)(?:C[0-9]+)?)?)?'.self::ANCHOR.self::REF_END.'/iu';
    }

    protected function getClassName(): string
    {
        return 'github-file-link';
    }

    protected function getTemplateHref(): string
    {
        return 'https://github.com/{@repo}{@filepath}{@query}{@lines}{@anchor}';
    }

    protected function getTemplateContent(): string
    {
        return $this->getRepoNameTemplate()
            .$this->getIconTemplate('fas fa-file-code', 'file')
            .'<code class="github-file-link--name" title="{substring(@filepath, 2)}"><xsl:value-of select="@filename"/>'
            .'<xsl:if test="string-length(@linestart) > 0">:<xsl:value-of select="@linestart"/></xsl:if>'
            .'<xsl:if test="string-length(@lineend) > 0">-<xsl:value-of select="@lineend"/></xsl:if></code>';
    }
}
