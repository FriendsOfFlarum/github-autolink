<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink\Plugins\GithubWorkflowRun;

use FoF\GitHubAutolink\Plugins\Github;

class Configurator extends Github
{
    protected ?string $tagName = 'GITHUBRUN';

    protected array $captures = ['repo', 'run', 'runpath', 'query', 'anchor'];

    protected function getRegexp(): string
    {
        return '/'.self::URL.self::REPO.'\/actions\/runs\/([0-9]+)((?:\/(?:job|attempts)\/[0-9]+){1,4})?\/?'.$this->getTailRegexp().'/iu';
    }

    protected function getClassName(): string
    {
        return 'github-run-link';
    }

    protected function getTemplateHref(): string
    {
        return 'https://github.com/{@repo}/actions/runs/{@run}{@runpath}{@query}{@anchor}';
    }

    protected function getTemplateContent(): string
    {
        return $this->getRepoNameTemplate()
            .$this->getIconTemplate('fas fa-circle-play', 'workflow_run')
            .'<span class="github-run-link--number"><xsl:value-of select="@run"/></span>';
    }
}
