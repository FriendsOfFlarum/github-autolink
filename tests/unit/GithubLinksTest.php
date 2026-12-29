<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink\Tests\unit;

use Flarum\Foundation\Application;
use Flarum\Foundation\Paths;
use Flarum\Locale\TranslatorInterface;
use FoF\GitHubAutolink\ConfigureGithub;
use FoF\GitHubAutolink\GithubServiceProvider;
use FoF\GitHubAutolink\Plugins\Github;
use FoF\GitHubAutolink\Plugins\Labels;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use s9e\TextFormatter\Configurator;
use s9e\TextFormatter\Configurator\JavaScript\RegexpConvertor;
use s9e\TextFormatter\Unparser;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class GithubLinksTest extends TestCase
{
    private const SHA = '7a94f011df1a3c3f9f32f72c11b1efa9ca17acd2';

    /** @var array<string, mixed>|null */
    private static ?array $formatter = null;

    public static function tearDownAfterClass(): void
    {
        self::$formatter = null;
    }

    private static function container(): Application
    {
        $container = new Application(new Paths(['base' => __DIR__, 'public' => __DIR__, 'storage' => __DIR__]));
        (new GithubServiceProvider($container))->register();

        return $container;
    }

    /**
     * @return array<string, class-string<Github>>
     */
    private static function plugins(): array
    {
        return self::container()->make('fof-github-autolink.plugins');
    }

    /**
     * @return array<string, mixed>
     */
    private function formatter(): array
    {
        if (self::$formatter !== null) {
            return self::$formatter;
        }

        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $configurator = new Configurator();
        $configurator->rendering->setEngine('PHP');
        $configurator->rootRules->enableAutoLineBreaks();
        $configurator->plugins->load('Escaper');
        $configurator->plugins->load('Autolink');
        $configurator->plugins->load('Litedown');

        (new ConfigureGithub(new Labels($translator, self::container()->make('fof-github-autolink.labels')), self::plugins()))($configurator);

        $configurator->enableJavaScript();
        $configurator->javascript->exports = ['parse'];

        return self::$formatter = $configurator->finalize();
    }

    private function render(string $text): string
    {
        return $this->formatter()['renderer']->render($this->formatter()['parser']->parse($text));
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2: string, 3?: string}>
     */
    public static function links(): iterable
    {
        $repo = 'https://github.com/flarum/framework';
        $sha = self::SHA;

        // URL, class, visible text, and the address if it isn't the URL.
        yield 'repository' => [$repo, 'repo', 'flarum/framework'];
        yield 'repository with a dot' => ['https://github.com/vercel/next.js', 'repo', 'vercel/next.js'];
        yield 'repository starting with a dot' => ['https://github.com/github/.github', 'repo', 'github/.github'];
        yield 'repository with a trailing slash' => ["$repo/", 'repo', 'flarum/framework'];
        yield 'repository with a query' => ["$repo?tab=readme-ov-file#readme", 'repo', 'flarum/framework?tab=readme-ov-file#readme'];
        yield 'repository on www' => ['https://www.github.com/flarum/framework', 'repo', 'flarum/framework', $repo];
        yield 'other page' => ["$repo/labels/bug", 'repo', 'flarum/frameworklabels/bug'];
        yield 'directory' => ["$repo/tree/2.x/extensions/tags", 'repo', 'flarum/frameworktree/2.x/extensions/tags'];
        yield 'new issue form' => ["$repo/issues/new?title=a_b_c&body=x_y_z", 'repo', 'flarum/frameworkissues/new?title=a_b_c&body=x_y_z'];
        yield 'not an issue number' => ["$repo/issues/12abc", 'repo', 'flarum/frameworkissues/12abc'];
        yield 'patch' => ["$repo/commit/$sha.patch", 'repo', "flarum/frameworkcommit/$sha.patch"];

        yield 'issue' => ["$repo/issues/1", 'issue', 'flarum/framework1'];
        yield 'issue in a repository with a dot' => ['https://github.com/vercel/next.js/issues/123', 'issue', 'vercel/next.js123'];
        yield 'issue in capitals' => ['HTTPS://GitHub.com/flarum/framework/issues/1', 'issue', 'flarum/framework1', "$repo/issues/1"];
        yield 'issue comment' => ["$repo/issues/1#issuecomment-55", 'issue', 'flarum/framework1'];
        yield 'issue with a query' => ["$repo/issues/1?foo=bar#issuecomment-55", 'issue', 'flarum/framework1'];
        yield 'issue with a query in Japanese' => ["$repo/issues/1?q=日本", 'repo', 'flarum/frameworkissues/1?q=日本'];
        yield 'issue with an anchor in French' => ["$repo/issues/1#résumé", 'repo', 'flarum/frameworkissues/1#résumé'];
        yield 'issue with another anchor' => ["$repo/issues/1#issue-55", 'issue', 'flarum/framework1'];

        yield 'pull request' => ["$repo/pull/2", 'pr', 'flarum/framework2'];
        yield 'pull request comment' => ["$repo/pull/2#issuecomment-55", 'pr', 'flarum/framework2'];
        yield 'pull request review' => ["$repo/pull/2#pullrequestreview-55", 'pr', 'flarum/framework2'];
        yield 'pull request review comment' => ["$repo/pull/2#discussion_r55", 'pr', 'flarum/framework2'];
        yield 'pull request files' => ["$repo/pull/2/files", 'pr', 'flarum/framework2/files'];
        yield 'pull request diff' => ["$repo/pull/2/files?w=1#diff-abcR10-R12", 'pr', 'flarum/framework2/files'];
        yield 'pull request files, filtered' => ["$repo/pull/2/files?file-filters[]=.php", 'repo', 'flarum/frameworkpull/2/files?file-filters[]=.php'];
        yield 'pull request changes' => ["$repo/pull/2/changes", 'pr', 'flarum/framework2/changes'];
        yield 'pull request commit' => ["$repo/pull/2/changes/$sha", 'pr', 'flarum/framework27a94f01'];
        yield 'pull request commit, old address' => ["$repo/pull/2/commits/$sha", 'pr', 'flarum/framework27a94f01', "$repo/pull/2/changes/$sha"];

        yield 'discussion' => ["$repo/discussions/12", 'discussion', 'flarum/framework12'];
        yield 'discussion comment' => ["$repo/discussions/12#discussioncomment-9", 'discussion', 'flarum/framework12'];

        yield 'commit' => ["$repo/commit/$sha", 'commit', 'flarum/framework7a94f01'];
        yield 'commit comment' => ["$repo/commit/$sha#commitcomment-129448475", 'commit', 'flarum/framework7a94f01'];
        yield 'commit diff' => ["$repo/commit/$sha#diff-abcL1", 'commit', 'flarum/framework7a94f01'];

        yield 'compare tags' => ["$repo/compare/v1.8.2...v1.8.3", 'compare', 'flarum/frameworkv1.8.2→v1.8.3'];
        yield 'compare a branch with a slash' => ["$repo/compare/2.x...im/foo", 'compare', 'flarum/framework2.x→im/foo'];
        yield 'compare a fork' => ["$repo/compare/2.x...user:branch?expand=1", 'compare', 'flarum/framework2.x→user:branch'];
        yield 'compare with two dots' => ["$repo/compare/2.x..main", 'repo', 'flarum/frameworkcompare/2.x..main'];

        yield 'compare a branch in Japanese' => ["$repo/compare/main...fix-日本語", 'repo', 'flarum/frameworkcompare/main...fix-日本語'];

        yield 'release' => ["$repo/releases/tag/v1.8.3", 'release', 'flarum/frameworkv1.8.3'];
        yield 'release with build metadata' => ["$repo/releases/tag/v1.0+build", 'release', 'flarum/frameworkv1.0+build'];
        yield 'release of a scoped package' => ["$repo/releases/tag/%40foo%2Fbar%401.0", 'release', 'flarum/framework%40foo%2Fbar%401.0'];
        yield 'release with @ and a slash' => ["$repo/releases/tag/@foo/bar@1.0", 'release', 'flarum/framework@foo/bar@1.0'];

        yield 'file' => ["$repo/blob/2.x/README.md", 'file', 'flarum/frameworkREADME.md'];
        yield 'file on a branch with a slash' => ["$repo/blob/im/foo/src/Post.php", 'file', 'flarum/frameworkPost.php'];
        yield 'file line' => ["$repo/blob/2.x/README.md#L10", 'file', 'flarum/frameworkREADME.md:10'];
        yield 'file lines' => ["$repo/blob/2.x/README.md?plain=1#L10-L20", 'file', 'flarum/frameworkREADME.md:10-20'];
        yield 'file lines with columns' => ["$repo/blob/2.x/README.md#L10C3-L20C5", 'file', 'flarum/frameworkREADME.md:10-20'];
        yield 'file heading' => ["$repo/blob/2.x/README.md#installation", 'file', 'flarum/frameworkREADME.md'];
        yield 'file in a route group' => ["$repo/blob/main/app/(shop)/[slug]/page.tsx", 'file', 'flarum/frameworkpage.tsx'];
        yield 'file with brackets in its name' => ["$repo/blob/main/app/[id].tsx", 'file', 'flarum/framework[id].tsx'];
        yield 'file in an optional catch-all route' => ["$repo/blob/main/pages/[[...slug]].tsx", 'file', 'flarum/framework[[...slug]].tsx'];
        yield 'file with an apostrophe' => ["$repo/blob/main/It's.md", 'repo', "flarum/frameworkblob/main/It's.md"];
        yield 'file in another repository' => ["$repo/blob/../../../a/b/README.md", 'repo', 'flarum/frameworkblob/../../../a/b/README.md'];
        yield 'file next to its branch' => ["$repo/blob/../x/README.md", 'repo', 'flarum/frameworkblob/../x/README.md'];
        yield 'file in another repository, encoded' => ["$repo/blob/%2E%2e/%2e./x/README.md", 'repo', 'flarum/frameworkblob/%2E%2e/%2e./x/README.md'];
        yield 'hidden file' => ["$repo/blob/2.x/.gitignore", 'file', 'flarum/framework.gitignore'];
        yield 'directory with brackets' => ["$repo/tree/main/app/(shop)", 'repo', 'flarum/frameworktree/main/app/(shop)'];
        yield 'blame' => ["$repo/blame/2.x/README.md#L1", 'file', 'flarum/frameworkREADME.md:1'];

        yield 'branch' => ["$repo/tree/2.x", 'branch', 'flarum/framework2.x'];

        yield 'branch in Chinese' => ["$repo/tree/feature-功能", 'repo', 'flarum/frameworktree/feature-功能'];
        yield 'branch with parentheses' => ["$repo/tree/fix(123)", 'repo', 'flarum/frameworktree/fix(123)'];

        yield 'workflow run' => ["$repo/actions/runs/123", 'run', 'flarum/framework123'];
        yield 'workflow job' => ["$repo/actions/runs/123/job/456?pr=2#step:3:1", 'run', 'flarum/framework123'];

        yield 'repository advisory' => ["$repo/security/advisories/GHSA-aaaa-bbbb-cccc", 'advisory', 'flarum/frameworkGHSA-aaaa-bbbb-cccc'];
        yield 'global advisory' => ['https://github.com/advisories/GHSA-aaaa-bbbb-cccc', 'advisory', 'GHSA-aaaa-bbbb-cccc'];

        yield 'gist' => ['https://gist.github.com/imorland/0123456789abcdef0123456789abcdef', 'gist', 'imorland0123456'];
        yield 'gist file' => ['https://gist.github.com/imorland/0123456789abcdef0123#file-a-php-L3', 'gist', 'imorland0123456'];
        yield 'old gist' => ['https://gist.github.com/6806305', 'gist', '6806305'];
        yield 'gist without an owner' => ['https://gist.github.com/0123456789abcdef0123', 'gist', '0123456'];

        yield 'short issue' => ['flarum/framework#3895', 'issue', 'flarum/framework3895', "$repo/issues/3895"];
        yield 'short commit' => ['flarum/framework@ca783dee', 'commit', 'flarum/frameworkca783de', "$repo/commit/ca783dee"];
    }

    #[Test]
    #[DataProvider('links')]
    public function it_links_the_whole_url(string $url, string $type, string $text, ?string $href = null): void
    {
        foreach (['%s', 'See %s.', 'See %s, and', '(%s)', '**%s**', '%s!', '"%s"', "%s\nnext", "%s\u{A0}: next", "%s\u{3000}next", '请看：%s。谢谢', '{%s}', '|%s|', '_%s_', '%s— see', 'انظر %s، ثم', '%s؟', "%s\u{200F}"] as $sentence) {
            $html = $this->render(sprintf($sentence, $url));

            $this->assertSame(1, preg_match('~<a class="Github-embed github-([\w-]+)-link" target="_blank" rel="ugc nofollow noopener noreferrer" href="([^"]*)">(.*?)</a>~s', $html, $m), $html);
            $this->assertSame($type, $m[1], $html);
            $this->assertSame($href ?? $url, html_entity_decode($m[2]), $html);
            $this->assertSame($text, preg_replace('/\s+/', '', html_entity_decode(strip_tags($m[3]))), $html);

            $around = trim(html_entity_decode(strip_tags(str_replace($m[0], '%s', $html))));
            $this->assertSame(str_replace(['*', '_'], '', $sentence), $around, $html);
        }
    }

    #[Test]
    public function it_stops_at_text_without_spaces(): void
    {
        foreach (['issues/1', 'pull/2', 'compare/1...2', 'releases/tag/v1', 'blob/2.x/README.md', 'tree/2.x'] as $path) {
            $url = "https://github.com/flarum/framework/$path";

            foreach (['请看%s。谢谢', "%s's diff", '%s,https://github.com/flarum/framework/pull/13'] as $sentence) {
                $this->assertStringContainsString("href=\"$url\"", $this->render(sprintf($sentence, $url)));
            }
        }

        $this->assertStringContainsString('/pull/2">', $this->render('https://github.com/a/b/pull/2- fixed'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function urls(): iterable
    {
        foreach (self::links() as $name => $link) {
            yield $name => [$link[0]];
        }
    }

    #[Test]
    #[DataProvider('urls')]
    public function it_keeps_what_was_written(string $url): void
    {
        $this->assertSame("See $url.", Unparser::unparse($this->formatter()['parser']->parse("See $url.")));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notLinks(): iterable
    {
        yield 'path with more brackets than it can follow' => ['https://github.com/a/b/blob/main/foo(bar(baz)).js'];
        yield 'path with a backslash' => ['https://github.com/a/b/blob/main\\..\\README.md'];
        yield 'another host' => ['https://notgithub.com/flarum/framework'];
        yield 'another forge' => ['https://gitlab.com/foo/bar@abcdef1'];
        yield 'inside another URL' => ['https://example.com/?u=https://github.com/flarum/framework'];
        yield 'fragment of another URL' => ['https://example.com/foo/bar#123'];
        yield 'user' => ['https://github.com/flarum'];
        yield 'named link' => ['[an issue](https://github.com/flarum/framework/issues/1)'];
        yield 'code' => ['`https://github.com/flarum/framework/issues/1`'];
        yield 'short issue in code' => ['`flarum/framework#1`'];
        yield 'image' => ['![](https://github.com/flarum/framework/raw/2.x/a.png)'];
        yield 'file in a sentence' => ['src/Post.php#12'];
        yield 'web page without a scheme' => ['example.com/page.html#12'];
        yield 'commit that goes on' => ['flarum/framework@abcdef1xyz'];
        yield 'number that goes on' => ['flarum/framework#12abc'];
    }

    #[Test]
    #[DataProvider('notLinks')]
    public function it_leaves_everything_else_alone(string $text): void
    {
        $this->assertStringNotContainsString('Github-embed', $this->render($text));
    }

    #[Test]
    public function it_separates_links_joined_by_a_comma(): void
    {
        foreach (['issues/1', 'issues/1?foo=bar', 'wiki/Home', 'blob/2.x/README.md', 'releases/tag/v1'] as $path) {
            $url = "https://github.com/a/b/$path";
            $html = $this->render("$url,$url");

            $this->assertSame(2, substr_count($html, "href=\"$url\""), $html);
            $this->assertStringContainsString('</a>,<a', $html);
        }
    }

    #[Test]
    public function the_parts_of_a_link_are_apart_without_the_stylesheet(): void
    {
        $text = fn (string $url): string => trim(preg_replace('/\s+/', ' ', strip_tags($this->render($url))));

        $this->assertSame('flarum/framework 12', $text('https://github.com/flarum/framework/discussions/12'));
        $this->assertSame('flarum/framework 2 /files', $text('https://github.com/flarum/framework/pull/2/files'));
        $this->assertSame('flarum/framework wiki/Home', $text('https://github.com/flarum/framework/wiki/Home'));
    }

    #[Test]
    public function a_long_path_cannot_hide_where_a_file_link_goes(): void
    {
        $html = $this->render('https://github.com/flarum/framework/blob/'.str_repeat('a', 2100).'/../../../../a/b/README.md');

        $this->assertStringNotContainsString('github-file-link', $html);
    }

    #[Test]
    public function old_pull_requests_are_labelled_as_such(): void
    {
        $html = $this->formatter()['renderer']->render('<r><GITHUBISSUE issue="1" repo="a/b" type="pull">x</GITHUBISSUE></r>');

        $this->assertStringContainsString('labels.pull_request', $html);
        $this->assertStringNotContainsString('labels.issue', $html);
    }

    #[Test]
    public function it_links_every_url_in_a_post(): void
    {
        $urls = array_column(iterator_to_array(self::urls()), 0);

        $this->assertSame(count($urls), substr_count($this->render(implode(' ', $urls)), 'class="Github-embed '));
    }

    /**
     * Posts keep the attributes they were saved with, and those of 2.0.0-rc.1 were different.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function savedPosts(): iterable
    {
        yield 'issue' => ['<GITHUBISSUE comment="" issue="1" repo="a/b" type="issues">x</GITHUBISSUE>', 'https://github.com/a/b/issues/1'];
        yield 'pull request, before it had a tag of its own' => ['<GITHUBISSUE issue="1" repo="a/b" type="pull">x</GITHUBISSUE>', 'https://github.com/a/b/pull/1'];
        yield 'issue comment' => ['<GITHUBISSUE comment="#issuecomment-5" issue="1" repo="a/b" type="issues">x</GITHUBISSUE>', 'https://github.com/a/b/issues/1#issuecomment-5'];
        yield 'pull request commit' => ['<GITHUBPR comment="" commit="'.self::SHA.'" pr="2" repo="a/b">x</GITHUBPR>', 'https://github.com/a/b/pull/2/changes/'.self::SHA];
        yield 'commit' => ['<GITHUBCOMMIT comment="" commit="abcdef1" diff="" repo="a/b">x</GITHUBCOMMIT>', 'https://github.com/a/b/commit/abcdef1'];
        yield 'compare' => ['<GITHUBCOMPARE base="1" head="2" repo="a/b">x</GITHUBCOMPARE>', 'https://github.com/a/b/compare/1...2'];
        yield 'release' => ['<GITHUBRELEASE repo="a/b" tag="v1">x</GITHUBRELEASE>', 'https://github.com/a/b/releases/tag/v1'];
        yield 'repository' => ['<GITHUBREPO repo="a/b" repopath="/x/y">x</GITHUBREPO>', 'https://github.com/a/b/x/y'];
    }

    #[Test]
    #[DataProvider('savedPosts')]
    public function it_renders_posts_saved_by_earlier_versions(string $tag, string $href): void
    {
        $html = $this->formatter()['renderer']->render("<r>$tag</r>");

        $this->assertStringContainsString("href=\"$href\"", $html);
        $this->assertSame(str_contains($href, 'comment'), str_contains($html, 'labels.comment'));
    }

    #[Test]
    public function gists_are_left_to_media_embed_where_it_is_used(): void
    {
        $configurator = new Configurator();
        $configurator->rendering->setEngine('PHP');
        $configurator->plugins->load('MediaEmbed')->add('gist');
        $configurator->plugins->set('GithubGistAutolink', self::plugins()['GithubGistAutolink']);

        $this->assertStringContainsString('<GIST ', $configurator->finalize()['parser']->parse('https://gist.github.com/imorland/0123456789abcdef0123456789abcdef'));
    }

    #[Test]
    public function the_composer_preview_parses_links_the_same_way(): void
    {
        $texts = [];

        foreach ([...self::urls(), ...self::notLinks()] as [$text]) {
            array_push($texts, $text, "($text)", "**$text**", "See $text, and $text.", "$text\u{A0}: next", "$text\u{3000}next", "请看：{$text}。谢谢", "$text's", "$text,$text", "$text$", "{$text}谢谢", "{{$text}}", "_{$text}_");
        }

        $expected = array_map(fn (string $text): string => $this->formatter()['parser']->parse($text), $texts);
        $actual = $this->runNode(
            'globalThis.window = globalThis;'."\n".$this->formatter()['js']."\n"
            .'console.log(JSON.stringify('.json_encode($texts).'.map((text) => window.s9e.TextFormatter.parse(text))));'
        );

        $this->assertSame(array_combine($texts, $expected), array_combine($texts, $actual));
    }

    /**
     * @return list<mixed>
     */
    private function runNode(string $js): array
    {
        $node = (new ExecutableFinder())->find('node') ?? $this->markTestSkipped('Node.js is not installed.');

        $process = new Process([$node], input: $js, timeout: 60);
        $process->mustRun();

        return json_decode($process->getOutput(), true);
    }

    /**
     * About as long as a post can be, in shapes that could make a pattern go back over what it has read.
     *
     * @return list<string>
     */
    private static function longTexts(): array
    {
        $base = 'https://github.com/a/b/';
        $texts = [];

        foreach (['.', '_', '_.', '_...', '(', '(a)', '[', '[[a]]', 'a', 'a-', 'a/', '/', '%2F', '#', '?a', "'s", $base.'blob/a/b', $base.'issues/1?', $base.'(x'] as $part) {
            foreach (['', 'gist.github.com/', $base, $base.'blob/a/', $base.'compare/', $base.'compare/a...', $base.'releases/tag/', $base.'tree/', $base.'actions/runs/1/job/', $base.'issues/1?', $base.'pull/1#', $base.'commit/abcdef1#diff-'] as $prefix) {
                foreach (['$', '\\', ' / #1 @abcdef1 https://github.com/a/b'] as $end) {
                    $texts[] = $prefix.str_repeat($part, intdiv(63000, strlen($part))).$end;
                }
            }
        }

        return $texts;
    }

    #[Test]
    public function patterns_can_handle_the_longest_posts(): void
    {
        foreach (self::plugins() as $name => $class) {
            $pattern = (new $class(new Configurator()))->asConfig()['regexp'];

            foreach (self::longTexts() as $text) {
                $start = hrtime(true);
                $result = @preg_match_all($pattern, $text);
                $time = (hrtime(true) - $start) / 1e9;

                $this->assertNotFalse($result, $name.': '.preg_last_error_msg().' for '.substr($text, 0, 60));
                $this->assertLessThan(3, $time, "$name took too long for ".substr($text, 0, 60));
            }
        }
    }

    #[Test]
    public function patterns_can_handle_the_longest_posts_in_the_browser(): void
    {
        $patterns = array_map(fn (string $class): string => RegexpConvertor::toJS((new $class(new Configurator()))->asConfig()['regexp'], true), self::plugins());

        $slow = $this->runNode(
            'const patterns = {'.implode(',', array_map(fn (string $name, string $js): string => "$name: $js", array_keys($patterns), $patterns)).'};'
            .'const slow = [];'
            .'for (const text of '.json_encode(self::longTexts()).') for (const name in patterns) {'
            .'const start = performance.now(); [...text.matchAll(patterns[name])]; const time = performance.now() - start;'
            .'if (time > 3000) slow.push([name, text.slice(0, 60), time]); }'
            .'console.log(JSON.stringify(slow));'
        );

        $this->assertSame([], $slow);
    }
}
