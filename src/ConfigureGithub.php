<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink;

use FoF\GitHubAutolink\Plugins\Labels;
use s9e\TextFormatter\Configurator;

class ConfigureGithub
{
    /** @var array<string, class-string<Plugins\Github>> */
    public const PLUGINS = [
        'GithubPullRequestAutolink' => Plugins\GithubPullRequest\Configurator::class,
        'GithubIssueAutolink'       => Plugins\GithubIssue\Configurator::class,
        'GithubDiscussionAutolink'  => Plugins\GithubDiscussion\Configurator::class,
        'GithubCommitAutolink'      => Plugins\GithubCommit\Configurator::class,
        'GithubCompareAutolink'     => Plugins\GithubCompare\Configurator::class,
        'GithubReleaseAutolink'     => Plugins\GithubRelease\Configurator::class,
        'GithubFileAutolink'        => Plugins\GithubFile\Configurator::class,
        'GithubBranchAutolink'      => Plugins\GithubBranch\Configurator::class,
        'GithubWorkflowRunAutolink' => Plugins\GithubWorkflowRun\Configurator::class,
        'GithubAdvisoryAutolink'    => Plugins\GithubAdvisory\Configurator::class,
        'GithubGistAutolink'        => Plugins\GithubGist\Configurator::class,
        'GithubRepositoryAutolink'  => Plugins\GithubRepository\Configurator::class,
    ];

    public function __construct(
        protected Labels $labels
    ) {
    }

    public function __invoke(Configurator $configurator): void
    {
        $this->labels->configure($configurator);

        foreach (self::PLUGINS as $name => $class) {
            $configurator->plugins->set($name, $class);
        }
    }
}
