# FriendsOfFlarum GitHub Autolink

![License](https://img.shields.io/badge/license-MIT-blue.svg) [![Latest Stable Version](https://img.shields.io/packagist/v/fof/github-autolink.svg)](https://packagist.org/packages/fof/github-autolink) [![OpenCollective](https://img.shields.io/badge/opencollective-fof-blue.svg)](https://opencollective.com/fof/donate) [![Donate](https://img.shields.io/badge/donate-datitisev-important.svg)](https://datitisev.me/donate)

A [Flarum](https://flarum.org) extension. Shows GitHub links in posts as short, readable labels. Original by @sijad.

![img](https://user-images.githubusercontent.com/16573496/273462969-a32579ae-af47-4676-aadc-a9e9089388bd.png)

### Supported links

| Link | Examples |
|---|---|
| Repository | `https://github.com/flarum/framework`, and any page in it that isn't listed below |
| Issue | `…/issues/1`, with or without a comment, or `flarum/framework#1` |
| Pull request | `…/pull/1`, its comments, commits, files and checks |
| Discussion | `…/discussions/1`, with or without a comment |
| Commit | `…/commit/3640ee8`, its comments and diffs, or `flarum/framework@3640ee8` |
| Comparison | `…/compare/v1.8.2...v1.8.3` |
| Release | `…/releases/tag/v1.8.3` |
| File | `…/blob/2.x/README.md`, with or without line numbers |
| Branch | `…/tree/2.x` |
| Workflow run | `…/actions/runs/123`, and its jobs |
| Security advisory | `…/security/advisories/GHSA-…` and `https://github.com/advisories/GHSA-…` |
| Gist | `https://gist.github.com/imorland/…` |

The short forms don't work for repositories with a dot in their name, where `src/Post.php#12` would become an issue: paste the full link instead.

Links with a text of their own, such as `[this issue](https://github.com/…)`, stay as they are. Posts keep the links they were saved with until they are edited.

### Installation

Install manually with composer:

```sh
composer require fof/github-autolink:"*"
```

### Updating

```sh
composer update fof/github-autolink
php flarum cache:clear
```

### Links

[<img src="https://opencollective.com/fof/donate/button@2x.png?color=blue" height="25" />](https://opencollective.com/fof/donate)
[<img src="https://c5.patreon.com/external/logo/become_a_patron_button.png" height="25" />](https://patreon.com/datitisev)

- [Packagist](https://packagist.org/packages/fof/github-autolink)
- [GitHub](https://github.com/packages/FriendsOfFlarum/github-autolink)
- [Original by Sijad](https://packagist.org/packages/sijad/flarum-ext-github-autolink)

An extension by [FriendsOfFlarum](https://github.com/FriendsOfFlarum).
