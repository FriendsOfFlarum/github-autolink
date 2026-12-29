<?php

/*
 * This file is part of fof/github-autolink.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\GitHubAutolink\Plugins;

use s9e\TextFormatter\Plugins\ConfiguratorBase;

/**
 * A kind of GitHub link: what its URL looks like, and how it is shown.
 *
 * A pattern has to match the whole URL, so it ends in one of the `END`s. A URL that goes on in a
 * way it doesn't know is left to the repository plugin, which keeps the path, rather than cut short.
 *
 * Patterns run in PHP and, for the composer preview, in the browser, with the `iu` modifiers:
 *  - `\s`, `\w`, `\d` and `\b` mean different things there, so characters are spelled out;
 *  - browsers don't limit backtracking, so everything that can be followed by a mismatch is bounded.
 *
 * Tag names start with `GITHUB`: `Labels` looks for that.
 */
abstract class Github extends ConfiguratorBase
{
    protected const URL = 'https?:\/\/(?:www\.)?github\.com\/';

    protected const REPO = '([0-9A-Za-z_-]{1,39}\/[0-9A-Za-z_.-]{0,99}[0-9A-Za-z-])';

    /** Without dots: `example.com/page.html#12` and `src/Post.php#12` are not issues. */
    protected const SHORT_REPO = '([0-9A-Za-z][0-9A-Za-z_-]{0,38}\/[0-9A-Za-z_-]{1,100})';

    protected const SHORT_END = '(?!_{0,8}[0-9A-Za-z])';

    protected const SHA = '([0-9a-f]{7,40})';

    protected const NAME = '[0-9A-Za-z_%+@-]{0,254}[0-9A-Za-z%+@-]';

    /** A branch or tag, which may contain slashes, but never two dots in a row. */
    protected const REF = '((?:[0-9A-Za-z_%+@-]{1,255}[.:\/~]){0,30}'.self::NAME.')';

    protected const QUERY = '(\?[0-9A-Za-z_=&%.+:;~\/@-]{0,1000}[0-9A-Za-z=&%+\/-])?';

    protected const ANCHOR = '(#[0-9A-Za-z_%.:~=+-]{0,1000}[0-9A-Za-z%=+-])?';

    /** After a number or a hash: nothing that would make it part of something longer. */
    protected const NUMBER_END = '(?![._?#-]{0,8}[0-9A-Za-z\/%=&+@$\\\\]|[._?#-]{9})';

    /** Whitespace and punctuation outside ASCII. */
    protected const UNICODE_BREAKS = '\x{00A0}\x{00A1}\x{00AB}\x{00BB}\x{00BF}\x{060C}\x{061B}\x{061F}\x{06D4}\x{0964}\x{0965}\x{1680}\x{2000}-\x{206F}'
        .'\x{3000}-\x{3002}\x{3008}-\x{3011}\x{FEFF}\x{FF01}-\x{FF0F}\x{FF1A}-\x{FF20}\x{FF3B}-\x{FF40}\x{FF5B}-\x{FF65}';

    /** After anything that could have gone on: a break, or punctuation before one. */
    protected const END = '(?=(?:\'s)?[.,:;!?\'*_~`]{0,8}(?:[)\]<>"|{}\x{0000}-\x{0020}'.self::UNICODE_BREAKS.']|$)|,https?:)';

    protected ?string $tagName = null;

    /**
     * The attribute each of the pattern's groups is stored in, in order.
     *
     * @var list<string>
     */
    protected array $captures = [];

    /** Lower goes first when several plugins match at the same position. */
    protected int $priority = -100;

    /** @var string|false */
    protected $quickMatch = '://';

    abstract protected function getRegexp(): string;

    abstract protected function getClassName(): string;

    /**
     * The link's address as XSL, where `{@name}` stands for an attribute's value.
     */
    abstract protected function getTemplateHref(): string;

    abstract protected function getTemplateContent(): string;

    protected function setUp(): void
    {
        if (isset($this->configurator->tags[$this->tagName])) {
            return;
        }

        $tag = $this->configurator->tags->add($this->tagName);

        foreach (array_unique($this->captures) as $name) {
            $tag->attributes->add($name)->required = in_array($name, $this->getRequiredAttributes(), true);
        }

        $tag->setTemplate($this->makeTemplate());
    }

    /**
     * @return list<string>
     */
    protected function getRequiredAttributes(): array
    {
        return ['repo'];
    }

    protected function makeTemplate(): string
    {
        return sprintf(
            '<a class="Github-embed %s" target="_blank" rel="ugc nofollow noopener noreferrer"><xsl:attribute name="href">%s</xsl:attribute><i class="fab fa-github" aria-hidden="true"/>%s</a>',
            $this->getClassName(),
            preg_replace('/\{(@[\w-]+)\}/', '<xsl:value-of select="$1"/>', $this->getTemplateHref()),
            $this->getTemplateContent()
        );
    }

    /**
     * What can follow a number or a hash: a query, one of the given anchors, or another one.
     */
    protected function getTailRegexp(string $anchors = ''): string
    {
        return '(?:'.self::QUERY.($anchors === '' ? '' : "($anchors)?").self::ANCHOR.self::END.'|'.self::NUMBER_END.')';
    }

    /**
     * The pattern for a path of any characters but these.
     *
     * Brackets that are closed again belong to it: directories can be named `(group)`, `[slug]` or
     * `[[...slug]]`. They are matched in a bounded group, around runs of plain characters, as
     * repeating an alternation for every character exhausts PCRE's JIT stack on long URLs.
     */
    protected function getPathRegexp(string $except = ''): string
    {
        $not = '()\[\]<>"|{},\\\\\x{0000}-\x{0020}'.self::UNICODE_BREAKS.$except;
        $chars = "[^$not]{0,2000}";
        $end = "[^$not.:;!?'*_~`]";
        $brackets = "(?:\\([^$not]{0,100}\\)|\\[[^$not]{0,100}(?:\\[[^$not]{0,100}\\][^$not]{0,100})?\\])";

        return "(?:(?:$chars$brackets){1,20}(?:$chars$end)?|$chars$end)";
    }

    protected function getRepoNameTemplate(): string
    {
        return '<span class="github-repo-name"><xsl:value-of select="@repo"/></span>';
    }

    /**
     * Emails have neither the icons nor the stylesheet, so there are spaces to tell the parts by.
     *
     * @param string $label One of the keys in the `fof-github-autolink.labels` binding.
     */
    protected function getIconTemplate(string $icon, string $label): string
    {
        return sprintf('<xsl:text> </xsl:text><i class="%s" role="img" aria-label="{$%s}"/><xsl:text> </xsl:text>', $icon, Labels::parameter($label));
    }

    protected function getCommentTemplate(): string
    {
        return '<xsl:if test="string-length(@comment) > 0">'.$this->getIconTemplate('fas fa-comment', 'comment').'</xsl:if>';
    }

    /**
     * @return array<string, mixed>
     */
    public function asConfig(): array
    {
        return [
            'className'  => Parser::class,
            'captures'   => $this->captures,
            'priority'   => $this->priority,
            'regexp'     => $this->getRegexp(),
            'tagName'    => $this->tagName,
        ];
    }

    public function getJSParser(): string
    {
        return (string) file_get_contents(__DIR__.'/Parser.js');
    }
}
