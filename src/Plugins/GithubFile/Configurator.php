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
    protected const DIRECTORY = '(?:[^\s()\[\]<>"?#]*'.self::BRACKETS.'){0,20}[^\s()\[\]<>"?#]*\/';

    protected const NAME_CHARS = '[^\s()\[\]<>"\/?#]*';

    protected const NAME_END = '[^\s()\[\]<>"\/?#.,:;!\'*~`|]';

    protected const NAME = '(?:(?:'.self::NAME_CHARS.self::BRACKETS.'){1,20}(?:'.self::NAME_CHARS.self::NAME_END.')?|'.self::NAME_CHARS.self::NAME_END.')';

    protected ?string $tagName = 'GITHUBFILE';

    protected string $regexp = '/\b'.self::URL.self::REPO.'(\/(?:blob|blame)\/'.self::DIRECTORY.'('.self::NAME.'))'
        .self::QUERY.'(#L(\d+)(?:C\d+)?(?:-L?(\d+)(?:C\d+)?)?)?'.self::ANCHOR.self::END.'/si';

    protected array $captures = ['repo', 'filepath', 'filename', 'query', 'lines', 'linestart', 'lineend', 'anchor'];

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
            .'<code class="github-file-link--name" dir="ltr" title="{substring(@filepath, 2)}"><xsl:value-of select="@filename"/>'
            .'<xsl:if test="string-length(@linestart) > 0">:<xsl:value-of select="@linestart"/></xsl:if>'
            .'<xsl:if test="string-length(@lineend) > 0">-<xsl:value-of select="@lineend"/></xsl:if></code>';
    }
}
