# BrandDad Directory Experience

Version 0.44.0 combines four larger batches: a safer structured retrieval layer, a unified owner Listing Studio, inquiry/quote drafting foundations, and a verified service-scope model. Location-first category discovery and the single Directory-only FormWise experience remain intact.

Reversible WordPress homepage/navigation foundation for the BrandDad Directory redesign.

## Safety model

- Installing or activating the plugin does **not** replace the homepage.
- The redesigned full-page template activates only when staging defines:

```php
define('BRANDDAD_DIRECTORY_REDESIGN_ENABLED', true);
```

- Without that constant, the `[branddad_directory_home]` shortcode can be previewed on a private staging page.
- No listings, users, claims, orders, prices, entitlements, or SEO URLs are migrated or deleted.
- No external API keys are embedded.
- Empty featured/blog sections do not render.
- Business categories are read from the existing Directorist taxonomy when available; otherwise a non-destructive visual fallback is used.

## Required staging integration

Before enabling the full template, wire the filters to confirmed live routes and Directorist configuration:

- `branddad_directory_search_url`
- `branddad_directory_businesses_url`
- `branddad_directory_events_url`
- `branddad_directory_jobs_url`
- `branddad_directory_classifieds_url`
- `branddad_directory_owner_url`
- `branddad_directory_account_url`
- `branddad_directory_claim_url`
- `branddad_directory_locations_url`
- `branddad_directory_categories_url`
- `branddad_directory_ai_url`
- `branddad_directory_category_taxonomy`
- `branddad_directory_featured_discoveries`
- `branddad_directory_home_articles`

The v0.1 defaults were verified against the live public WordPress schema on 2026-11-10. The Directory uses `/search-result/`, `q`, `in_loc`, and the `directory_type` slugs `events`, `jobs-careers`, and `classifieds`. The AI URL intentionally defaults to empty, so an incomplete AI action is not exposed; provide the filter only after a working Directory-specific assistant exists.

## Responsive targets

CSS is defined for desktop, tablet, and mobile with explicit behavior below 1024, 820, and 560 px. Acceptance tests remain required at 320, 375, 390, 430, 768, 1024, 1280, 1440, and 1920 px.

# 0.28.0 grounded specialized search

- Replaces free-text location fields on Businesses, Events, Jobs, and Classifieds pages with verified Directorist location IDs.
- Requires a keyword and location before public search submission, preventing accidental worldwide result dumps.
- Preserves content-type routing and updates Events and Classifieds headings to the master baseline.

# 0.27.0 cleaner location-first homepage

- Removes the obsolete category-first hero questionnaire so the homepage no longer contradicts the approved location-first flow.
- Keeps the primary keyword, location, and content-type search as the hero action and retains location-required category pages.
- Standardizes owner calls to action as Add Your Business and Claim Your Business.

# 0.26.0 complete directory footer

- Organizes the footer into Explore, For Businesses, Company, and Support using verified live routes.
- Adds Categories, Locations, About, Blog, Plans & Features, Dashboard, and Report a Listing without exposing gift-card links.
- Keeps the expanded footer responsive across desktop, tablet, and phone layouts.

# 0.25.1 mobile navigation containment

- Limits the expanded mobile drawer to the available viewport height and adds internal scrolling for long navigation groups.

# 0.25.0 navigation architecture

- Adds the specified Businesses and For Businesses desktop dropdowns using existing same-origin workflows.
- Adds compact expandable mobile navigation groups plus direct Sign In and all four submission paths.
- Keeps Search, Sign In, and Add Listing as the compact right-side desktop actions.

# 0.24.2 single AI entry point and location cleanup

- Removes the duplicate inline homepage AI button so the floating Directory Concierge is the only visible AI control.
- Consolidates identically labelled location choices in the homepage selector without deleting taxonomy records.

# 0.24.1 mobile search correction

- Forces the primary homepage search to two columns on tablet and one column on phones, overriding its higher-specificity desktop grid.
- Makes the mobile AI search action full-width and removes its desktop offset.

# 0.24.0 master homepage search baseline

The homepage now leads with the master-prompt headline and a visible search form. Keyword, real Directorist location ID, and content type are preserved in the destination URL; Businesses is the default type. The proven location-first category questionnaire remains immediately below the primary search.

# 0.23.5 location-first public browsing

The All Categories page is now a guided country → state/region → city → category flow. It exposes only categories with published matches in the selected location. Individual category pages also require a location before showing results and no longer render a mixed worldwide listing grid.

The legacy “Ask BrandDad” launcher and panel are removed after page parsing so the FormWise Directory Concierge remains the only chat control, including on mobile.

- 0.28.3 makes category pages strictly sequential: visitors choose location, then an available business type, and only then open Directorist's authoritative matching results for that category and area.
- 0.28.4 prevents the legacy theme body hook from duplicating old headers and category content around the replacement Categories, Locations, and single-category pages.
- 0.28.5 suppresses late site-wide AI, geolocation, and SEO modules that otherwise inject themselves inside the replacement single-category hero.
- 0.29.0 clarifies filtered results with the exact selected business type and location, adds change-location/category actions, removes unrelated promotional strips, and permits FormWise voice input inside the Directory Concierge iframe when the visitor grants microphone access.
- The same release consolidates duplicate region and city labels in single-category selectors while retaining cities mapped under duplicate legacy taxonomy records.
- 0.30.0 keeps the business dashboard grounded in real account data, hides legacy gift-card/growth promotions around owner tools, and shows shortcut buttons only for Directorist tabs the account actually exposes.
- 0.31.0 makes section discovery location-first, removes global browse-everything shortcuts, and cleans legacy promotions and duplicate information from business profiles while preserving real contact, map, claim, and listing data.
- 0.32.0 replaces legacy marketing navigation and footer chrome on profiles, results, dashboard, sign-in, claiming, and submission screens with the focused BrandDad Directory navigation and verified same-origin workflows.
- 0.33.0 removes a large legacy critical-CSS block and obsolete AI, browse, gift-card, and promotional bundles only from fully replaced custom templates, while leaving Directorist forms and profiles untouched.
- 0.34.0 grounds the public retrieval endpoint by an allowlisted content type, separating ordinary businesses from Events, Jobs, and Classifieds without exposing arbitrary taxonomy or query controls. Unverified Online/Worldwide and Featured menu destinations are visibly disabled instead of sending visitors to misleading keyword searches.
- 0.35.0 adds bounded CollectionPage/WebPage structured data to custom Categories, Locations, specialized landing, and business-owner pages while preserving existing category/profile schema and canonicals.
- 0.36.0 adds a clear View Business action to every filtered result card and exposes WhatsApp only when the card already contains a verified WhatsApp destination.
- The same release removes in-profile affiliate notices and hides the broken embedded Google map while preserving the address and working Get Directions link.
