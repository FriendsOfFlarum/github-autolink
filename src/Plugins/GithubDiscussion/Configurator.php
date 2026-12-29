<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink\Plugins\GithubDiscussion;

use FoF\GitHubAutolink\Plugins\Github;

class Configurator extends Github
{
    protected ?string $tagName = 'GITHUBDISCUSSION';

    protected array $captures = ['repo', 'discussion', 'query', 'comment', 'anchor'];

    protected function getRegexp(): string
    {
        return '/\b'.self::URL.self::REPO.'\/discussions\/(\d+)\/?'
            .self::QUERY.'(#discussioncomment-\d+)?'.self::ANCHOR.self::END.'/i';
    }

    protected function getClassName(): string
    {
        return 'github-discussion-link';
    }

    protected function getTemplateHref(): string
    {
        return 'https://github.com/{@repo}/discussions/{@discussion}{@query}{@comment}{@anchor}';
    }

    protected function getTemplateContent(): string
    {
        return $this->getRepoNameTemplate()
            .$this->getIconTemplate('fas fa-comments', 'discussion')
            .'<span class="github-discussion-link--number"><xsl:value-of select="@discussion"/></span>'
            .$this->getCommentTemplate();
    }
}
