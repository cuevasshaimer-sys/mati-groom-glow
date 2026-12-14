# Project documentation

## Project overview

Mati Groom & Glow is a PHP/MySQL application for discovering verified barbershops and salons in Mati City, Davao Oriental. Customers can search approved listings, view services and prices, browse shop photos, inspect map locations, maintain a profile, and submit reviews. Owners manage their own listings and wait for admin approval. Administrators manage accounts and shop moderation.

## Data model / ERD description

- `users` stores customer, owner, and admin accounts. Each account has a unique email and a password hash.
- `categories` contains the Barbershop and Salon categories.
- `shops.owner_id` references `users.id`; `shops.category_id` references `categories.id`. One owner can submit multiple shops.
- `services.shop_id` references `shops.id`. A shop can list multiple services with prices and durations.
- `shop_images.shop_id` references `shops.id`. A shop can have multiple uploaded photos.
- `reviews.shop_id` references `shops.id` and `reviews.user_id` references `users.id`. A customer can review an approved shop.
- `notifications.user_id` references `users.id` and stores moderation results for the account owner.

The application’s database schema is in `database/schema.sql`. `database/migrate.php` adds the newer optional columns to databases created with the earlier project schema. Older unused tables such as `shop_locations`, `shop_reviews`, and `api_keys` are intentionally left in place during upgrade.

## Mati City map boundary

`resources/geography/mati-city-boundary.geojson` contains the City of Mati ADM3 MultiPolygon from the 2020 geoBoundaries dataset. geoBoundaries lists NAMRIA, the Philippines Statistics Authority, and OCHA Philippines as the source, under CC BY 3.0 IGO. The API checks shops with coordinates against this polygon before returning map results; coordinate-less shops are included only when both their barangay is a Mati barangay and their address explicitly identifies Mati City. The Leaflet `maxBounds` rectangle is derived from the polygon extent, while the actual polygon is used for point inclusion. The initial map center, 6.9521657, 126.2166758, comes from OpenStreetMap relation 1507186. Both source attributions are shown with the maps.

## Design patterns

- **Factory — `app/Patterns/Creational/ShopFactory.php`:** validates and normalizes shop form data and maps the selected shop type to its seeded category.
- **Adapter — `app/Patterns/Structural/MapAdapter.php`:** validates raw latitude/longitude values and adapts them to the map’s `lat`/`lng` representation.
- **Observer — `app/Patterns/Behavioral/ShopObserver.php` and `ShopStatusLogger.php`:** the shop model notifies observers when moderation changes status; the logger appends the change to `storage/logs/shop.log`.

## Routes and API

The public entry pages are under `public/`. Role-specific pages are under `resources/views/customer/`, `resources/views/owner/`, and `resources/views/admin/`. API endpoints return JSON and use prepared statements. Public reads expose approved shop information; writes require session authentication, role authorization, input validation, and CSRF protection.

## Screenshot checklist

Use a browser at `http://localhost/mati-groom-glow/public/`. Save screenshots in `docs/screenshots/`. Capture one screenshot at desktop width and, if required, another at a narrow/mobile width for:

1. Landing page, login page, and registration page.
2. Customer dashboard with approved shop cards and search/filter controls.
3. Shop locator map with verified submitted locations.
4. Shop detail page showing available verified photos, services/prices, and reviews.
5. Customer profile.
6. Owner dashboard, add-shop form, edit-shop form, services manager, and photo manager.
7. Admin dashboard, account manager, shop manager, service manager, pending approvals, and reports.

Use only verified shop records when capturing listing/map screenshots. If the database has no approved shops yet, capture the clear empty state rather than inventing businesses.

## Operational checks

- Import `database/schema.sql` and `database/seeders.sql` into the `mati_groom_glow` database.
- Run `database/migrate.php` with the XAMPP PHP CLI for an existing database.
- Run `database/database-test.php` locally to confirm the PDO/MySQL connection.
- Create the first administrator with `database/create-admin.php`; the script is CLI-only and accepts no built-in credentials.
- Keep `storage/logs/` and `public/uploads/shops/` writable by the PHP process.
