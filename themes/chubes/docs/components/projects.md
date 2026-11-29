# Projects

`/projects` lists what I build. Project documentation lives with the code on GitHub; chubes.net no longer mirrors it.

## Editing the list

`chubes_projects()` in `inc/projects/projects.php` returns the curated list in display order. Each entry has `name`, `description`, `url` and an optional `repo` (shown as a "Code" link when it differs from `url`). The first `CHUBES_HOMEPAGE_PROJECTS` (4) entries also appear in the homepage Projects column.

## The page

The page with slug `projects` renders through `inc/core/templates/page-projects.php`: the page's own content is an intro, followed by the list.

## Legacy /docs URLs

The old DocSync docs mirror is retired. `inc/projects/legacy-docs-redirects.php` sends a 301 for every `/docs` request:

- `/docs/<project>/...` goes to the project's current home from `chubes_legacy_docs_map()`. Repos that were archived into a monorepo point at their new location.
- `/docs` and unknown projects go to `/projects`.

Run `php tests/projects-smoke.php` after editing either map.
