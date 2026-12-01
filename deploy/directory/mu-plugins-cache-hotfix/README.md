# Directory cache compatibility hotfix

These files were downloaded from the live Directory installation on 2026-12-01
and minimally patched in place. They must replace only the same two files under
`wp-content/mu-plugins/`:

- `aaa-bd-eco-early-html.php` 1.1.62
- `bd-ecosystem-perf-mu.php` 1.1.66

The release adds the current custom homepage marker, `/all-categories/`, and
`/all-locations/` to the existing anonymous HTML cache. Writer 1.1.66 also treats
the exact `/` path as the homepage when the custom template does not set the
WordPress front-page conditional. The shared generation
stamp is `prod1201dir06816`, which invalidates only this HTML-cache generation;
it does not purge unrelated WordPress or CDN data.

Rollback: restore the two immediately preceding live files. No database schema,
customer, subscription, order, or listing data is changed.
