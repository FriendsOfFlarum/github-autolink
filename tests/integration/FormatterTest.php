<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink\Tests\integration;

use Carbon\Carbon;
use Flarum\Discussion\Discussion;
use Flarum\Locale\LocaleManager;
use Flarum\Post\Post;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

class FormatterTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    public function setUp(): void
    {
        parent::setUp();

        $this->prepareDatabase([
            Discussion::class => [
                ['id' => 1, 'title' => __CLASS__, 'created_at' => Carbon::now()->toDateTimeString(), 'user_id' => 2, 'first_post_id' => 1],
            ],
            Post::class => [
                ['id' => 1, 'discussion_id' => 1, 'number' => 1, 'created_at' => Carbon::now()->subDay()->toDateTimeString(), 'user_id' => 2, 'type' => 'comment', 'content' => '<t></t>'],
            ],
            User::class => [
                $this->normalUser(),
            ],
        ]);

        $this->extension('fof-github-autolink');
    }

    protected function postContent(string $content): ResponseInterface
    {
        return $this->send(
            $this->request(
                'POST',
                '/api/posts',
                [
                    'authenticatedAs' => 2,
                    'json'            => [
                        'data' => [
                            'attributes' => [
                                'content' => $content,
                            ],
                            'relationships' => [
                                'discussion' => ['data' => ['id' => 1]],
                            ],
                        ],
                    ],
                ]
            )
        );
    }

    /**
     * Every rendered GitHub link must open in a new tab, with a safe rel.
     */
    protected function assertOpensInNewTab(string $html, int $expectedLinks = 1): void
    {
        $this->assertSame($expectedLinks, substr_count($html, 'Github-embed'));
        $this->assertSame($expectedLinks, substr_count($html, 'target="_blank"'));
        $this->assertSame($expectedLinks, substr_count($html, 'rel="ugc noopener noreferrer"'));
    }

    #[Test]
    public function it_renders_a_github_pr_link()
    {
        $response = $this->postContent("Here's a PR https://github.com/flarum/framework/pull/3876");

        $this->assertEquals(201, $response->getStatusCode());

        $post = json_decode($response->getBody()->getContents(), true)['data'];

        $this->assertStringContainsString('Github-embed', $post['attributes']['contentHtml']);
        $this->assertOpensInNewTab($post['attributes']['contentHtml']);
        $this->assertStringContainsString('github-pr-link', $post['attributes']['contentHtml']);
        $this->assertStringContainsString('href="https://github.com/flarum/framework/pull/3876"', $post['attributes']['contentHtml']);
    }

    #[Test]
    public function it_renders_a_github_pr_comment()
    {
        $response = $this->postContent('PR Comment: https://github.com/flarum/framework/pull/3872#pullrequestreview-1585769864');

        $this->assertEquals(201, $response->getStatusCode());

        $post = json_decode($response->getBody()->getContents(), true)['data'];

        $this->assertStringContainsString('Github-embed', $post['attributes']['contentHtml']);
        $this->assertOpensInNewTab($post['attributes']['contentHtml']);
        $this->assertStringContainsString('github-pr-link', $post['attributes']['contentHtml']);
        $this->assertStringContainsString('href="https://github.com/flarum/framework/pull/3872#pullrequestreview-1585769864"', $post['attributes']['contentHtml']);
    }

    #[Test]
    public function it_renders_a_commit_inside_a_pr()
    {
        $response = $this->postContent('Commit inside a PR: https://github.com/flarum/framework/pull/3877/commits/7a94f011df1a3c3f9f32f72c11b1efa9ca17acd2');

        $this->assertEquals(201, $response->getStatusCode());

        $post = json_decode($response->getBody()->getContents(), true)['data'];

        $this->assertStringContainsString('Github-embed', $post['attributes']['contentHtml']);
        $this->assertOpensInNewTab($post['attributes']['contentHtml']);
        $this->assertStringContainsString('github-pr-link', $post['attributes']['contentHtml']);
        $this->assertStringContainsString('href="https://github.com/flarum/framework/pull/3877/changes/7a94f011df1a3c3f9f32f72c11b1efa9ca17acd2"', $post['attributes']['contentHtml']);
    }

    #[Test]
    public function it_renders_a_normal_commit()
    {
        $response = $this->postContent('Normal commit: https://github.com/FriendsOfFlarum/default-group/commit/ca783dee209fe126b677ec73a18d1ed4ccc4e76c');

        $this->assertEquals(201, $response->getStatusCode());

        $post = json_decode($response->getBody()->getContents(), true)['data'];

        $this->assertStringContainsString('Github-embed', $post['attributes']['contentHtml']);
        $this->assertOpensInNewTab($post['attributes']['contentHtml']);
        $this->assertStringContainsString('github-commit-link', $post['attributes']['contentHtml']);
        $this->assertStringContainsString('href="https://github.com/FriendsOfFlarum/default-group/commit/ca783dee209fe126b677ec73a18d1ed4ccc4e76c"', $post['attributes']['contentHtml']);
    }

    #[Test]
    public function it_renders_a_commit_comment()
    {
        $response = $this->postContent('Commit comment: https://github.com/FriendsOfFlarum/default-group/commit/ca783dee209fe126b677ec73a18d1ed4ccc4e76c#commitcomment-129448475');

        $this->assertEquals(201, $response->getStatusCode());

        $post = json_decode($response->getBody()->getContents(), true)['data'];

        $this->assertStringContainsString('Github-embed', $post['attributes']['contentHtml']);
        $this->assertOpensInNewTab($post['attributes']['contentHtml']);
        $this->assertStringContainsString('github-commit-link', $post['attributes']['contentHtml']);
        $this->assertStringContainsString('href="https://github.com/FriendsOfFlarum/default-group/commit/ca783dee209fe126b677ec73a18d1ed4ccc4e76c#commitcomment-129448475"', $post['attributes']['contentHtml']);
    }

    #[Test]
    public function it_renders_an_issue()
    {
        $response = $this->postContent('Issue: https://github.com/flarum/framework/issues/3895');

        $this->assertEquals(201, $response->getStatusCode());

        $post = json_decode($response->getBody()->getContents(), true)['data'];

        $this->assertStringContainsString('Github-embed', $post['attributes']['contentHtml']);
        $this->assertOpensInNewTab($post['attributes']['contentHtml']);
        $this->assertStringContainsString('github-issue-link', $post['attributes']['contentHtml']);
        $this->assertStringContainsString('href="https://github.com/flarum/framework/issues/3895"', $post['attributes']['contentHtml']);
    }

    #[Test]
    public function it_renders_a_repository()
    {
        $response = $this->postContent('Repo: https://github.com/imorland/flarum-ext-twofactor');

        $this->assertEquals(201, $response->getStatusCode());

        $post = json_decode($response->getBody()->getContents(), true)['data'];

        $this->assertStringContainsString('Github-embed', $post['attributes']['contentHtml']);
        $this->assertOpensInNewTab($post['attributes']['contentHtml']);
        $this->assertStringContainsString('github-repo-link', $post['attributes']['contentHtml']);
        $this->assertStringContainsString('href="https://github.com/imorland/flarum-ext-twofactor"', $post['attributes']['contentHtml']);
    }

    #[Test]
    public function it_renders_a_compare_link()
    {
        $response = $this->postContent('Compare: https://github.com/flarum/framework/compare/v1.8.2...v1.8.3');

        $this->assertEquals(201, $response->getStatusCode());

        $post = json_decode($response->getBody()->getContents(), true)['data'];

        $this->assertStringContainsString('Github-embed', $post['attributes']['contentHtml']);
        $this->assertOpensInNewTab($post['attributes']['contentHtml']);
        $this->assertStringContainsString('github-compare-link', $post['attributes']['contentHtml']);
        $this->assertStringContainsString('href="https://github.com/flarum/framework/compare/v1.8.2...v1.8.3"', $post['attributes']['contentHtml']);
    }

    #[Test]
    public function it_renders_a_release_link()
    {
        $link = 'https://github.com/flarum/framework/releases/tag/v1.8.3';
        $response = $this->postContent("Release: $link");

        $this->assertEquals(201, $response->getStatusCode());

        $post = json_decode($response->getBody()->getContents(), true)['data'];

        $this->assertStringContainsString('Github-embed', $post['attributes']['contentHtml']);
        $this->assertOpensInNewTab($post['attributes']['contentHtml']);
        $this->assertStringContainsString('github-release-link', $post['attributes']['contentHtml']);
        $this->assertStringContainsString("href=\"$link\"", $post['attributes']['contentHtml']);
    }

    #[Test]
    public function it_renders_all_links_together()
    {
        $content = <<<'EOT'
Here's a PR https://github.com/flarum/framework/pull/3876
PR Comment: https://github.com/flarum/framework/pull/3872#pullrequestreview-1585769864
Commit inside a PR: https://github.com/flarum/framework/pull/3877/commits/7a94f011df1a3c3f9f32f72c11b1efa9ca17acd2
Commit inside a PR (new link): https://github.com/flarum/framework/pull/3877/changes/7a94f011df1a3c3f9f32f72c11b1efa9ca17acd2
Normal commit: https://github.com/FriendsOfFlarum/default-group/commit/ca783dee209fe126b677ec73a18d1ed4ccc4e76c
Commit comment: https://github.com/FriendsOfFlarum/default-group/commit/ca783dee209fe126b677ec73a18d1ed4ccc4e76c#commitcomment-129448475
Issue: https://github.com/flarum/framework/issues/3895
Repo: https://github.com/imorland/flarum-ext-twofactor
Compare: https://github.com/flarum/framework/compare/v1.8.2...v1.8.3
Release: https://github.com/flarum/framework/releases/tag/v1.8.3
EOT;

        $response = $this->postContent($content);

        $this->assertEquals(201, $response->getStatusCode());

        $post = json_decode($response->getBody()->getContents(), true)['data'];

        $this->assertStringContainsString('Github-embed', $post['attributes']['contentHtml']);
        $this->assertOpensInNewTab($post['attributes']['contentHtml'], 10);

        // Assert all the strings for each link type
        $this->assertStringContainsString('github-pr-link', $post['attributes']['contentHtml']);
        $this->assertStringContainsString('href="https://github.com/flarum/framework/pull/3876"', $post['attributes']['contentHtml']);

        $this->assertStringContainsString('href="https://github.com/flarum/framework/pull/3872#pullrequestreview-1585769864"', $post['attributes']['contentHtml']);

        $this->assertStringNotContainsString('href="https://github.com/flarum/framework/pull/3877/commits/7a94f011df1a3c3f9f32f72c11b1efa9ca17acd2"', $post['attributes']['contentHtml']);

        $this->assertStringContainsString('href="https://github.com/flarum/framework/pull/3877/changes/7a94f011df1a3c3f9f32f72c11b1efa9ca17acd2"', $post['attributes']['contentHtml']);

        $this->assertStringContainsString('github-commit-link', $post['attributes']['contentHtml']);
        $this->assertStringContainsString('href="https://github.com/FriendsOfFlarum/default-group/commit/ca783dee209fe126b677ec73a18d1ed4ccc4e76c"', $post['attributes']['contentHtml']);

        $this->assertStringContainsString('href="https://github.com/FriendsOfFlarum/default-group/commit/ca783dee209fe126b677ec73a18d1ed4ccc4e76c#commitcomment-129448475"', $post['attributes']['contentHtml']);

        $this->assertStringContainsString('github-issue-link', $post['attributes']['contentHtml']);
        $this->assertStringContainsString('href="https://github.com/flarum/framework/issues/3895"', $post['attributes']['contentHtml']);

        $this->assertStringContainsString('github-repo-link', $post['attributes']['contentHtml']);
        $this->assertStringContainsString('href="https://github.com/imorland/flarum-ext-twofactor"', $post['attributes']['contentHtml']);

        $this->assertStringContainsString('github-compare-link', $post['attributes']['contentHtml']);
        $this->assertStringContainsString('href="https://github.com/flarum/framework/compare/v1.8.2...v1.8.3"', $post['attributes']['contentHtml']);

        $this->assertStringContainsString('github-release-link', $post['attributes']['contentHtml']);
        $this->assertStringContainsString('href="https://github.com/flarum/framework/releases/tag/v1.8.3"', $post['attributes']['contentHtml']);
    }

    #[Test]
    public function it_renders_undefined_github_links()
    {
        $url = 'https://github.com/EsotericSoftware/spine-runtimes/tree/4.1/spine-sdl#spine-version';
        $response = $this->postContent($url);

        $this->assertEquals(201, $response->getStatusCode());

        $post = json_decode($response->getBody()->getContents(), true)['data'];

        // Should render the normal repo link, with the full href supplied in the content

        $this->assertStringContainsString('Github-embed', $post['attributes']['contentHtml']);
        $this->assertOpensInNewTab($post['attributes']['contentHtml']);
        $this->assertStringContainsString('github-repo-link', $post['attributes']['contentHtml']);
        $this->assertStringContainsString('href="'.$url.'"', $post['attributes']['contentHtml']);
    }

    #[Test]
    public function icons_are_labelled_in_the_language_of_the_reader(): void
    {
        $formatter = $this->app()->getContainer()->make('flarum.formatter');
        $xml = $formatter->parse('flarum/framework#1');

        $this->assertStringContainsString('role="img" aria-label="Issue"', $formatter->render($xml));

        $locales = $this->app()->getContainer()->make(LocaleManager::class);
        $locales->addTranslations('de', __DIR__.'/../fixtures/de.yml');
        $locales->setLocale('de');

        $this->assertStringContainsString('role="img" aria-label="Ticket"', $formatter->render($xml));
    }
}
