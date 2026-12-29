<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink\Plugins\GithubBranch;

use FoF\GitHubAutolink\Plugins\Github;

class Configurator extends Github
{
    protected ?string $tagName = 'GITHUBBRANCH';

    protected array $captures = ['repo', 'branch', 'query', 'anchor'];

    protected function getRegexp(): string
    {
        // Without slashes: `tree/a/b` can be the branch `a/b`, or the directory `b` on the branch `a`.
        return '/'.self::URL.self::REPO.'\/tree\/([0-9A-Za-z_%+@-]{1,255}(?:[.~][0-9A-Za-z_%+@-]{1,255}){0,30})\/?'
            .self::QUERY.self::ANCHOR.self::REF_END.'/iu';
    }

    protected function getClassName(): string
    {
        return 'github-branch-link';
    }

    protected function getTemplateHref(): string
    {
        return 'https://github.com/{@repo}/tree/{@branch}{@query}{@anchor}';
    }

    protected function getTemplateContent(): string
    {
        return $this->getRepoNameTemplate()
            .$this->getIconTemplate('fas fa-code-branch', 'branch')
            .'<code class="github-branch-link--name"><xsl:value-of select="@branch"/></code>';
    }
}
