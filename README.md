# Wood Shop Studio

A self-contained homepage builder and customizer for the **Wood Shop** theme. No ACF, Elementor or page-builder dependency.

## Features

- 17 settings tabs covering every homepage section.
- Repeaters for slides, features, services, showcase cards, gallery items, service areas, sectors, logos, testimonials, social profiles and Instagram images.
- Native WordPress media picker for every image.
- Dynamic menu selectors for the header and both footer columns.
- Section visibility switches.
- Quote requests stored under **Wood Shop → Requests**, with email delivery as a bonus.
- A three-field request form on every page: full name, phone number and message. Labels and placeholders are editable in the **Request Form** tab.
- Reset to demo content.
- Capability and nonce checks on every save.
- Sanitisation by field type: text, textarea, URL, email, number, select, media, category list and repeater rows.

## GitHub updates

The plugin is published at [github.com/mahdione/woodshop-studio](https://github.com/mahdione/woodshop-studio).

WordPress checks the latest GitHub release through `includes/class-github-updater.php` and shows it in **Dashboard → Updates**. The plugin is also opted into WordPress automatic updates. Releases must include a `woodshop-studio.zip` asset containing a top-level `woodshop-studio/` folder.

To publish a release:

1. Update the `Version:` header and `WOODSHOP_STUDIO_VERSION` constant in `woodshop-studio.php`.
2. Commit and push the change.
3. Run `./scripts/release.sh`.

The release script builds `woodshop-studio.zip`, creates a matching tag such as `v1.1.0`, pushes it and publishes the GitHub release with the zip asset. It uses `GITHUB_TOKEN` when set, or the configured git credential helper for github.com.

For a private repository, define `WOODSHOP_STUDIO_GITHUB_TOKEN` in `wp-config.php` or return a token from the `woodshop_studio_github_token` filter.

## Usage

1. Activate the plugin.
2. Open **Wood Shop** in the admin sidebar.
3. Pick a tab, edit the fields, press **Save changes**.

Changes are applied to the live homepage immediately. Settings from other tabs are preserved because each tab is saved independently.

## Hooks

```php
// Read any setting with dot notation.
$phone = woodshop_studio_get( 'brand.phone' );

// Filter the demo defaults.
add_filter( 'woodshop_studio_defaults', function ( $defaults ) {
    $defaults['hero']['title_before'] = 'Master';
    return $defaults;
} );
```

## Storage

All settings live in one option, `woodshop_studio`, as a nested array. Requests are a private `woodshop_request` post type and contain a `_woodshop_request` meta array with the submitted fields.

## Uninstall

Deleting the plugin leaves the saved settings and requests in place so the site keeps its content if the plugin is reinstalled. Remove the `woodshop_studio` option and the `woodshop_request` posts manually to start over.
