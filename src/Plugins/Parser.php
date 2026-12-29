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

use s9e\TextFormatter\Plugins\ParserBase;

/**
 * Parses every kind of GitHub link. `Parser.js` does the same for the composer preview.
 */
class Parser extends ParserBase
{
    public function parse($text, array $matches)
    {
        foreach ($matches as $m) {
            $tag = $this->parser->addSelfClosingTag(
                $this->config['tagName'],
                $m[0][1],
                \strlen($m[0][0]),
                $this->config['priority']
            );

            foreach ($this->config['captures'] as $i => $name) {
                $value = $m[$i + 1][0] ?? '';

                if ($value !== '') {
                    $tag->setAttribute($name, $value);
                }
            }
        }
    }
}
