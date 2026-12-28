# Laravel SEO

This repository is a Laravel package: page tags, structured data, Google Analytics and IndexNow. Keep it focused, and leave each site's own wording, images and rules in that site.

## This repository is public

Everything committed here can be read by anyone, and stays in the history even if it's removed later. That covers code, comments, tests, docs, commit messages, issues and pull requests.

- Don't name the sites that use the package, or their owners, clients, people or content. Say "a site" and give the general reason for a change, not the site that prompted it.
- Never commit a real key, token, measurement ID, email address, server name, IP address or path from someone's machine. Examples use `example.com`, `example.test`, `G-XXXXXXXXXX` and made-up names.
- Tests use made-up pages and data, never markup or records copied from a real site.
- Read the staged diff for all of this before each commit.
- Security problems go through [`.github/SECURITY.md`](.github/SECURITY.md), not a public issue or a commit message describing an unfixed hole.

## Conventions

- Coding standards are in [`.github/CONTRIBUTING.md`](.github/CONTRIBUTING.md), and usage is in [`README.md`](README.md). Update those rather than repeating them here.
- Every option in `config/seo.php` has a comment and a default. A feature does nothing until a site switches it on or adds its component to a layout.
- Components in `resources/views/components` print; the decisions behind them live in a class in `src`, where they can be tested.
- Escape everything printed. Inline scripts take the Content-Security-Policy nonce, and JSON inside a script tag has its angle brackets escaped.
- Analytics stays statistics only by default, and always respects the opt-out and Global Privacy Control. Loosening a privacy default is a breaking change: ask first.

## Changes that resubmit every page

IndexNow submits a page when the hash of its HTML changes. These change the hash on every page of every site using them, so avoid them unless they're needed, and say so in the changelog:

- the hashing rules in `ContentHasher`
- the wording, order or set of tags printed by `<x-seo::meta />`, or the encoding used by `<x-seo::json-ld />`

A new kind of tag that search engines read also needs adding to the list `ContentHasher` keeps.

## Testing and releasing

- `composer test` runs everything: static analysis, formatting, type coverage and tests. All of it must pass.
- Add a line under "Unreleased" in `CHANGELOG.md` for anything a site would notice.
- While the version is below 1.0, a breaking change raises the middle number and anything else the last one. To release, give the "Unreleased" entries a version and date, commit that as "Release vX.Y.Z", and tag it.
