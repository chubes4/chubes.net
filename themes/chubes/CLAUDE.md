# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository. It documents the current implementation, coding conventions, and operational constraints. All statements are present-tense and reflect repository contents.

## Project Overview

Chubes Theme is a custom WordPress theme for https://chubes.net. It is a modular, performance-oriented theme with a curated Projects page and a lightweight templating organization.

## Agent Guidelines

- Verify every documented feature against the repository before making or asserting changes.
- Make minimal edits to documentation: change only what is inaccurate while preserving correct content.
- Preserve present-tense, verifiable descriptions only.
- Remove references to code or files that are not present in the repository.

## Development Commands

- The project uses a bash build script for packaging: `./build.sh`.
- There is no Node.js build pipeline or `package.json` in the repository; CSS and JS are edited directly.
- Asset cache-busting uses `filemtime()` at enqueue time in PHP.

### Build Process

- Run: `./build.sh`
- Output: `/build/chubes.zip` (production theme package)
- The build script copies repository files into a temporary build directory and packages them. The script excludes development files such as `.git*`, `dist/`, `build/`, `build.sh`, `CLAUDE.md`, and `README.md` during packaging (see `build.sh` for exact exclusions).

## Architecture Overview

### Core Structure
- Traditional WordPress theme with modular PHP organization under `/inc/core/` and templates under `/inc/core/templates/`.
- Journal is the `journal` category on regular posts (`/inc/journal/journal.php`), not a post type.
- Projects are a curated list in `/inc/projects/projects.php`, rendered on `/projects` (`page-projects.php`) and in the homepage Projects column. Project docs live on GitHub; `/inc/projects/legacy-docs-redirects.php` 301s old `/docs/*` URLs.
- Asset enqueuing and conditional loading are centralized in `/inc/core/assets.php`.
- Template hierarchy filters implemented in `/inc/core/filters.php` route templates to the flattened directory.

### Directory Notes (selected)
- `/inc/core/templates/` contains the theme template files (front-page, archive, single, page, etc.).
- `/assets/css/` and `/assets/js/` contain styles and scripts loaded conditionally by the theme.
- `/inc/core/` contains modular PHP: assets, breadcrumbs, custom post types, filters, and back navigation.
- `/inc/utils/` contains utility functions like Instagram embeds.
- `functions.php` wires up theme setup and includes `/inc/` modules.

## Template Hierarchy System

- Template lookups are routed to `/inc/core/templates/` via filters implemented in `/inc/core/filters.php`.

## Key Systems



## Asset Loading Patterns

- Assets are enqueued in `/inc/core/assets.php` with conditional checks:
  - Front page: `assets/css/home.css`
  - Archives and taxonomy pages: `assets/css/archives.css`
  - Global mobile navigation JS: `assets/js/navigation.js`
- Asset versions use `filemtime()` to bust caches.
- PHP-to-JS data is localized via `wp_localize_script()` using `*_params` or `*_vars` naming patterns.

## URLs and Routing

- `/projects` is a page using `inc/core/templates/page-projects.php`.
- `/docs` and `/docs/<project>/...` redirect (301) to the project's current home or to `/projects`.

## Development Guidelines

- Edit templates in `/inc/core/templates/` and functionality in `/inc/`.
- Standalone smoke tests live in `tests/*-smoke.php` (run with `php`).

## Special Rules & Constraints

- Preserve existing CLAUDE.md structure and formatting when updating agent-facing guidance.
- All changes to documentation must be verifiable against code before committing.

## Architectural Principles

- KISS: prefer simple, centralized solutions.
- Single responsibility: keep files focused on a single responsibility.
- Centralize complex transformations using WordPress filters and actions.
- Use the backend as the single source of truth and avoid duplicate data sources.

## Contact

- Owner: Chris Huber — https://chubes.net
