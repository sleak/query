# Changelog

## Unreleased

## 1.1.1 - 2026-12-02

- The release skill lives in `.agents/skills`. Claude Code reads it through `.claude/skills`.

## 1.1.0 - 2026-12-02

- PHP 8.4 is the only supported version.
- Tests run on Pest 5.3. The WordPress suite installs PHPUnit polyfills 4.0.0 beside Composer, because that release rejects PHPUnit 13.

## 1.0.2 - 2026-11-30

- Requires PHP 8.3 and Laravel 13, which Acorn 6 already requires. `sleak/support` is installed from Packagist, with no path repository.
- Shared bug and feature-request templates, Dependabot, and a release workflow on `v*` tags.
- The WordPress integration suite boots WordPress before Laravel's translation helper.

## 1.0.1 - 2026-11-30

- `PostEntity` and `TermEntity`, query builders, factories, and `#[Entity]` discovery.
- `make:posttype` and `make:taxonomy` generate a plural folder. Built-in entities stay in the theme.
- Excerpts, fields, and meta load on first read. The entity registry is cached for the request.
