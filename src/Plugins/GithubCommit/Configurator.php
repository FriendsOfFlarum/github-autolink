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

    protected array $captures = ['repo', 'commit', 'query', 'comment', 'diff', 'anchor', 'repo', 'commit'];

    /** The short form has no scheme. */
    protected $quickMatch = '/';

    protected function getRegexp(): string
    {
        return '/(?:'.self::URL.self::REPO.'\/commit\/'.self::SHA.$this->getTailRegexp('#(?:commitcomment-|r)[0-9]+)?(#diff-[0-9A-Za-z_-]{0,254}[0-9A-Za-z-]')
            .'|'.self::SHORT_REPO.'@'.self::SHA.self::SHORT_END.')/iu';
    }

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
