# Homepage System

The theme provides a dynamic homepage with hero section, content columns, and optional custom content blocks.

## Front Page Template

- Location: `inc/core/templates/front-page.php`
- Displays hero section with site description
- Renders flexible column grid via the `chubes_homepage_columns` action hook

## Homepage Columns

The homepage displays content in a responsive grid using the `chubes_homepage_columns` action hook.

### Projects Column

- Displays the first 4 entries of `chubes_projects()` (`inc/projects/projects.php`)
- Includes "View all Projects" link to `/projects`
- Hook priority: 5

### Blog Column

- Displays latest 3 posts, including journal entries (posts in the `journal` category)
- Shows post title, date, and link to full post
- Includes "View all Posts" link to blog archive page
- Hook priority: 10

### Implementation

- Locations: `inc/projects/projects.php` (Projects), `inc/homepage/columns.php` (Blog)
- Uses `WP_Query` to fetch recent posts
- Applies `wp_reset_postdata()` after queries
- Links use `get_permalink()` and archive link functions

## Asset Loading

- CSS loaded from `assets/css/home.css` on front page
- Conditional loading via `inc/core/assets.php`
- Cache busting with `filemtime()`

## Customization

The homepage system is extensible via the `chubes_homepage_columns` action hook. Additional columns can be added by hooking into this action with appropriate priorities.