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
 * A pattern that ends in `self::END` only matches a whole URL. One it doesn't fully understand is
 * left to the repository plugin, which keeps the complete path, rather than being cut short.
 */
abstract class Github extends ConfiguratorBase
{
    protected const URL = 'https?:\/\/(?:www\.)?github\.com\/';

    protected const REPO = '([\w-]+\/[\w.-]*[\w-])';

    /** Without dots: `example.com/page.html#12` and `src/Post.php#12` are not issues. */
    protected const SHORT_REPO = '([\w-]+\/[\w-]+)';

    protected const SHA = '([0-9a-f]{7,40})';

    /** A branch or tag, which may contain slashes. */
    protected const REF = '([\w.\/:%+@~-]*[\w%+-])';

    protected const QUERY = '(\?[\w=&%.+:;,~\/@-]*[\w=&%+\/-])?';

    protected const ANCHOR = '(#[\w%.:,~=+-]*[\w%=+-])?';

    /** The end of the URL, leaving out punctuation and Markdown that belong to the sentence around it. */
    protected const END = '(?=[.,:;!?\'"*_~`|]*(?:[()\[\]<>]|[^!-~]|$))';

    /**
     * Brackets that are closed again belong to the URL: directories can be named `(group)` or `[slug]`.
     *
     * Used in a bounded group, around runs of plain characters: repeating an alternation for every
     * character exhausts PCRE's JIT stack on long URLs.
     */
    protected const BRACKETS = '(?:\([^\s()<>"]*\)|\[[^\s\[\]<>"]*\])';

    protected ?string $tagName = null;

    protected string $regexp = '';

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
            '<a class="Github-embed %s" target="_blank" rel="ugc noopener noreferrer"><xsl:attribute name="href">%s</xsl:attribute><i class="fab fa-github" aria-hidden="true"/>%s</a>',
            $this->getClassName(),
            preg_replace('/\{(@\w+)\}/', '<xsl:value-of select="$1"/>', $this->getTemplateHref()),
            $this->getTemplateContent()
        );
    }

    protected function getRepoNameTemplate(): string
    {
        return '<span class="github-repo-name"><xsl:value-of select="@repo"/></span>';
    }

    /**
     * @param string $label One of the keys in `Labels::KEYS`.
     */
    protected function getIconTemplate(string $icon, string $label): string
    {
        return sprintf('<i class="%s" role="img" aria-label="{$%s}"/>', $icon, Labels::parameter($label));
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
            'quickMatch' => $this->quickMatch,
            'regexp'     => $this->regexp,
            'tagName'    => $this->tagName,
        ];
    }

    public function getJSParser(): string
    {
        return (string) file_get_contents(__DIR__.'/Parser.js');
    }
}
