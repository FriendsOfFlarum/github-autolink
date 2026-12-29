<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink\Plugins\GithubCommit;

use FoF\GitHubAutolink\Plugins\Github;

class Configurator extends Github
{
    protected ?string $tagName = 'GITHUBCOMMIT';

    protected string $regexp = '/\b(?:'.self::URL.self::REPO.'\/commit\/'.self::SHA.self::QUERY
        .'(#(?:commitcomment-\w+|r\d+))?(#diff-[\w-]+)?'.self::ANCHOR.self::END
        .'|'.self::SHORT_REPO.'@'.self::SHA.'(?!\w))/si';

    protected array $captures = ['repo', 'commit', 'query', 'comment', 'diff', 'anchor', 'repo', 'commit'];

    /** The short form has no scheme. */
    protected $quickMatch = '/';

    protected function getClassName(): string
    {
        return 'github-commit-link';
    }

    protected function getTemplateHref(): string
    {
        return 'https://github.com/{@repo}/commit/{@commit}{@query}{@comment}{@diff}{@anchor}';
    }

    protected function getTemplateContent(): string
    {
        return $this->getRepoNameTemplate()
            .$this->getIconTemplate('fas fa-hashtag', 'commit')
            .'<code class="github-commit-link--commit"><xsl:value-of select="substring(@commit, 1, 7)"/></code>'
            .$this->getCommentTemplate()
            .'<xsl:if test="string-length(@diff) > 0">'.$this->getIconTemplate('fas fa-file-code', 'diff').'</xsl:if>';
    }
}
