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

use Flarum\Foundation\AbstractServiceProvider;
use FoF\GitHubAutolink\Plugins\Labels;

/**
 * Extensions can add to or change both lists with `$container->extend()`.
 */
class GithubServiceProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->singleton('fof-github-autolink.plugins', fn (): array => [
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
        ]);

        $this->container->singleton('fof-github-autolink.labels', fn (): array => [
            'advisory'     => 'fof-github-autolink.forum.labels.advisory',
            'branch'       => 'fof-github-autolink.forum.labels.branch',
            'comment'      => 'fof-github-autolink.forum.labels.comment',
            'commit'       => 'fof-github-autolink.forum.labels.commit',
            'compare'      => 'fof-github-autolink.forum.labels.compare',
            'diff'         => 'fof-github-autolink.forum.labels.diff',
            'discussion'   => 'fof-github-autolink.forum.labels.discussion',
            'file'         => 'fof-github-autolink.forum.labels.file',
            'gist'         => 'fof-github-autolink.forum.labels.gist',
            'issue'        => 'fof-github-autolink.forum.labels.issue',
            'pull_request' => 'fof-github-autolink.forum.labels.pull_request',
            'release'      => 'fof-github-autolink.forum.labels.release',
            'workflow_run' => 'fof-github-autolink.forum.labels.workflow_run',
        ]);

        // Resolved for every post that is rendered.
        $this->container->singleton(Labels::class);

        $this->container->when(ConfigureGithub::class)->needs('$plugins')->give(fn (): array => $this->container->make('fof-github-autolink.plugins'));
        $this->container->when(Labels::class)->needs('$labels')->give(fn (): array => $this->container->make('fof-github-autolink.labels'));
    }
}
