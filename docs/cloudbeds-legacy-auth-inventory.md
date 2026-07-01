# Cloudbeds Legacy Authentication Inventory

> Release note: this inventory captures the pre-refactor legacy state. The current release now uses the connection-based architecture as the primary runtime path, keeps legacy booking metadata only as a temporary fallback, removes legacy save-post auth side effects, removes frontend secret exposure, and hides legacy credential editing from the booking UI.

## Scope

This document inventories the current legacy Cloudbeds authentication and request implementation in `elementor-cloudbeds-integration` before any refactor work changes behavior.

It is intended to be the migration source of truth for:

- credential storage
- credential reads and writes
- admin display of credentials
- frontend exposure of credentials
- Cloudbeds request execution
- save hooks with authentication side effects
- AJAX and REST entrypoints that currently participate in Cloudbeds flows
- compatibility targets that must be wrapped before legacy behavior can be removed

## Current Architecture Summary

The current plugin uses the `booking` post type as both:

- the content entity used by Elementor/frontend booking flows
- the storage owner for Cloudbeds credentials and property identifiers

Three authentication/request patterns currently coexist:

1. OAuth refresh token exchange to obtain an access token
2. `Authorization: Bearer {access_token}` for `postReservation`
3. `x-api-key: {api_key}` for read-oriented Cloudbeds endpoints

Credentials are not isolated to a private connection entity. They are:

- stored in booking post meta
- copied into booking runtime arrays
- localized into frontend JavaScript
- accepted back from browser requests
- refreshed during `save_post`

## Credential Storage Inventory

### Booking post meta fields

Defined in `includes/cbint-posts.php`:

- `client_id` at `includes/cbint-posts.php:33`
- `client_secret` at `includes/cbint-posts.php:35`
- `cbint_x_api_key` at `includes/cbint-posts.php:37`
- `refresh_token` at `includes/cbint-posts.php:39`
- `access_token` at `includes/cbint-posts.php:41`
- `token_expires` at `includes/cbint-posts.php:43`
- `cbint_hotel_id` at `includes/cbint-posts.php:45`

These are stored as normal booking post meta and are currently editable from the booking admin UI, except for `access_token` and `token_expires`, which are read-only in the form but still stored on the booking record.

### Booking runtime source object

Legacy booking runtime objects are built in `includes/booking/cbint-booking-sources.php` and include:

- `client_id` at `includes/booking/cbint-booking-sources.php:21`
- `client_secret` at `includes/booking/cbint-booking-sources.php:22`
- `api_key` at `includes/booking/cbint-booking-sources.php:23`
- `refresh_token` at `includes/booking/cbint-booking-sources.php:24`
- `access_token` at `includes/booking/cbint-booking-sources.php:25`
- `token_expires` at `includes/booking/cbint-booking-sources.php:26`
- `property_id` at `includes/booking/cbint-booking-sources.php:27`

Those values are populated from booking post meta in `cbint_build_booking_source_from_post()` at `includes/booking/cbint-booking-sources.php:103-126`.

## Credential Read / Write / Display / Transmit Inventory

### Admin UI definition and display

`includes/cbint-posts.php`

- `Container::make( 'post_meta', __( 'Booking Details' ) )` at `includes/cbint-posts.php:30` defines the booking credential UI.
- `Field::make( 'text', 'client_id', 'Client ID' )` at `includes/cbint-posts.php:33` displays and edits `client_id`.
- `Field::make( 'text', 'client_secret', 'Client Select' )` at `includes/cbint-posts.php:35` displays and edits `client_secret`.
- `Field::make( 'text', 'cbint_x_api_key', 'X-API-KEY' )` at `includes/cbint-posts.php:37` displays and edits the API key.
- `Field::make( 'text', 'refresh_token', 'Refresh Token' )` at `includes/cbint-posts.php:39` displays and edits `refresh_token`.
- `Field::make( 'text', 'access_token', '' )` at `includes/cbint-posts.php:41` displays stored `access_token` in read-only form.
- `Field::make( 'text', 'token_expires', '' )` at `includes/cbint-posts.php:43` displays stored `token_expires` in read-only form.
- `Field::make( 'text', 'cbint_hotel_id', 'Hotel ID' )` at `includes/cbint-posts.php:45` displays property ID.

### Credential reads from booking meta

`includes/cbint-posts.php`

- `cb_get_token()` reads `token_expires` at `includes/cbint-posts.php:113`
- `cb_get_token()` reads `access_token` at `includes/cbint-posts.php:116`
- `api_access_token()` reads `refresh_token`, `client_secret`, `client_id` at `includes/cbint-posts.php:123-125`

`includes/booking/cbint-booking-sources.php`

- `cbint_build_booking_source_from_post()` reads all Cloudbeds booking meta at `includes/booking/cbint-booking-sources.php:116-122`
- `cbint_build_booking_source_from_values()` accepts overrides for `client_id`, `client_secret`, `refresh_token`, `access_token`, `token_expires`, `api_key`, `property_id` at `includes/booking/cbint-booking-sources.php:278-303`

`includes/booking/cbint-booking-rendering.php`

- `cbint_get_booking_property_name()` depends on `property_id` and `api_key` from the booking source at `includes/booking/cbint-booking-rendering.php:238-245`
- `cbint_get_booking_property_terms()` depends on `property_id` and `api_key` from the booking source at `includes/booking/cbint-booking-rendering.php:250-257`

### Credential writes

`includes/cbint-posts.php`

- `api_access_token()` writes `access_token` with `carbon_set_post_meta()` at `includes/cbint-posts.php:153`
- `api_access_token()` writes `token_expires` with `carbon_set_post_meta()` at `includes/cbint-posts.php:154`

No other Cloudbeds credential writes were found outside booking post meta.

### Token refresh / generation behavior

`includes/cbint-posts.php`

- `add_action( 'save_post', 'cb_codes_handler', 20, 3 )` at `includes/cbint-posts.php:102`
- `cb_codes_handler()` triggers `api_access_token( $post_id )` on booking save at `includes/cbint-posts.php:103-107`
- `cb_get_token()` refreshes by calling `api_access_token()` when the stored token is expired or near expiration at `includes/cbint-posts.php:111-119`

### Credential transmission to Cloudbeds

`includes/cbint-posts.php`

- `api_access_token()` sends `refresh_token`, `redirect_uri`, `client_id`, and `client_secret` to `https://api.cloudbeds.com/api/v1.3/access_token` using cURL at `includes/cbint-posts.php:131-145`

`includes/booking/cbint-booking-availability.php`

- `cbint_get_booking_api_headers()` sends `x-api-key: {api_key}` at `includes/booking/cbint-booking-availability.php:74-82`
- `cbint_fetch_booking_taxes_and_fees()` sends requests to `getTaxesAndFees` at `includes/booking/cbint-booking-availability.php:86-104`
- `cbint_fetch_booking_available_room_types()` sends requests to `getAvailableRoomTypes` at `includes/booking/cbint-booking-availability.php:107-128`
- `cbint_fetch_booking_hotel_details()` sends requests to `getHotelDetails` at `includes/booking/cbint-booking-availability.php:131-140`
- `cbint_fetch_booking_room_pricing()` sends requests to `getRatePlans` at `includes/booking/cbint-booking-availability.php:143-169`

`includes/booking/cbint-booking-checkout.php`

- `cbint_cloudbeds_post_reservation()` calls `cb_get_token()` and sends `authorization: Bearer {token}` to `postReservation` at `includes/booking/cbint-booking-checkout.php:7-18`

### Frontend exposure of secrets

`elementor-cloudbeds-integration.php`

- `wp_localize_script( 'cbint-scripts', 'ajax_cbint', cbint_get_booking_script_context( $post->ID ) )` at `elementor-cloudbeds-integration.php:59`

`includes/booking/cbint-booking-sources.php`

- `cbint_get_booking_script_context_from_source()` exposes:
  - `key` from `api_key` at `includes/booking/cbint-booking-sources.php:392`
  - `access_token` at `includes/booking/cbint-booking-sources.php:393`
  - `property` from `property_id` at `includes/booking/cbint-booking-sources.php:394`

`builder/scripts/booking/single-runtime.js`

- `loadFees()` requires `this.config.key` and `this.config.property` and sends both to AJAX at `builder/scripts/booking/single-runtime.js:160-171`
- `reloadRooms()` requires `this.config.key`, `this.config.property`, and `this.config.id` and sends `key` and `property` to AJAX at `builder/scripts/booking/single-runtime.js:223-241`
- guest pricing refresh sends `key` and `property` to AJAX at `builder/scripts/booking/single-runtime.js:426-431`
- the checkout form hidden `propertyID` field is filled from `this.config.property` at `builder/scripts/booking/single-runtime.js:654`

`includes/booking/cbint-booking-sources.php`

- `cbint_get_booking_source_from_request()` accepts browser-supplied `key`, `access_token`, `property`, and `propertyID` and merges them into a runtime source object at `includes/booking/cbint-booking-sources.php:401-410`

Important finding:

- `access_token` is currently localized to the browser but frontend source JS does not appear to use it directly in `builder/scripts/booking/single-runtime.js`. It is still exposed unnecessarily.

### Property ID display/exposure

While not a secret, property identifiers are part of the Cloudbeds connection footprint and are currently exposed in several places:

- booking admin field `cbint_hotel_id` at `includes/cbint-posts.php:45`
- localized script context as `property` at `includes/booking/cbint-booking-sources.php:394`
- hidden booking form field `propertyID` in `widgets/booking-main-widget.php:774`
- hidden rendered field in `includes/booking/cbint-booking-rendering.php:123`
- directory handoff URL params in `includes/booking/cbint-booking-elementor.php:168`
- directory UI display in `includes/booking/cbint-booking-elementor.php:206-209` and `includes/booking/cbint-booking-elementor.php:325-326`

## Authentication Function Inventory

### `cb_codes_handler()`

Defined at `includes/cbint-posts.php:103`.

Responsibilities:

- runs on `save_post`
- checks booking post type/autosave/revision
- triggers `api_access_token()`

Risk:

- ordinary editorial booking saves can trigger Cloudbeds authentication network traffic

### `cb_get_token()`

Defined at `includes/cbint-posts.php:111`.

Responsibilities:

- reads `token_expires`
- returns stored `access_token` if still valid
- refreshes the token by calling `api_access_token()` if near expiry

Current caller:

- `cbint_cloudbeds_post_reservation()` at `includes/booking/cbint-booking-checkout.php:9`

### `api_access_token()`

Defined at `includes/cbint-posts.php:122`.

Responsibilities:

- reads refresh-token and OAuth client credentials from booking post meta
- posts to Cloudbeds `access_token`
- writes returned `access_token` and `token_expires` back to booking post meta

Current callers:

- `cb_codes_handler()` at `includes/cbint-posts.php:107`
- `cb_get_token()` at `includes/cbint-posts.php:119`

## Cloudbeds Endpoint Inventory

### 1. `access_token`

- URL: `https://api.cloudbeds.com/api/v1.3/access_token`
- File: `includes/cbint-posts.php:131`
- Auth/request style: refresh-token exchange via form-urlencoded POST body
- Direct caller: `api_access_token()`
- Trigger paths:
  - booking `save_post` via `cb_codes_handler()`
  - reservation submission via `cb_get_token()` when token is expired

### 2. `getTaxesAndFees`

- URL: `https://api.cloudbeds.com/api/v1.3/getTaxesAndFees?propertyID=...`
- File: `includes/booking/cbint-booking-availability.php:94`
- Auth style: `x-api-key`
- Function: `cbint_fetch_booking_taxes_and_fees()`
- AJAX path: `cbint_ajax_tax_and_fee()` at `includes/booking/cbint-booking-availability.php:330`
- Frontend caller: `loadFees()` in `builder/scripts/booking/single-runtime.js:160-171`

### 3. `getAvailableRoomTypes`

- URL: `https://api.cloudbeds.com/api/v1.3/getAvailableRoomTypes?...`
- File: `includes/booking/cbint-booking-availability.php:114`
- Auth style: `x-api-key`
- Function: `cbint_fetch_booking_available_room_types()`
- Callers:
  - `cbint_ajax_get_available_room_types()` at `includes/booking/cbint-booking-availability.php:342`
  - `cbint_fetch_multi_source_available_room_types()` at `includes/booking/cbint-booking-availability.php:257-319`
  - directory AJAX wrapper `cbint_ajax_get_available_room_types_directory()` at `includes/booking/cbint-booking-availability.php:358`
- Frontend callers:
  - single booking `reloadRooms()` in `builder/scripts/booking/single-runtime.js:223-241`
  - booking directory search in `builder/scripts/booking/directory-runtime.js:60`

### 4. `getHotelDetails`

- URL: `https://api.cloudbeds.com/api/v1.3/getHotelDetails?propertyID=...`
- File: `includes/booking/cbint-booking-availability.php:138`
- Auth style: `x-api-key`
- Function: `cbint_fetch_booking_hotel_details()`
- Callers:
  - `cbint_ajax_get_hotel_details()` at `includes/booking/cbint-booking-availability.php:378`
  - `cbint_get_cloudbeds_property_details()` at `includes/booking/cbint-booking-rendering.php:212-229`
  - `get_cloudbeds_details()` adapter at `includes/cbint-booking.php:39-46`

### 5. `getRatePlans`

- URL: `https://api.cloudbeds.com/api/v1.3/getRatePlans?...`
- File: `includes/booking/cbint-booking-availability.php:152`
- Auth style: `x-api-key`
- Function: `cbint_fetch_booking_room_pricing()`
- AJAX path: `cbint_ajax_get_room_pricing()` at `includes/booking/cbint-booking-availability.php:389`
- Frontend caller: guest selection pricing update in `builder/scripts/booking/single-runtime.js:426-431`

### 6. `postReservation`

- URL: `https://api.cloudbeds.com/api/v1.3/postReservation`
- File: `includes/booking/cbint-booking-checkout.php:16`
- Auth style: `Authorization: Bearer {access_token}`
- Function: `cbint_cloudbeds_post_reservation()`
- Call chain:
  - `cloudbeds_post_reservation()` at `elementor-cloudbeds-integration.php:137-138`
  - `cbint_submit_reservation_for_transaction()` at `elementor-cloudbeds-integration.php:238`
- Frontend-adjacent trigger:
  - booking checkout uses `prepare_bold_checkout` first
  - reservation submission is completed server-side after payment flow

## Cloudbeds URL Inventory

Current hard-coded Cloudbeds URLs:

- `https://api.cloudbeds.com/api/v1.3/access_token` at `includes/cbint-posts.php:131`
- `https://api.cloudbeds.com/api/v1.3/getTaxesAndFees` at `includes/booking/cbint-booking-availability.php:94`
- `https://api.cloudbeds.com/api/v1.3/getAvailableRoomTypes` at `includes/booking/cbint-booking-availability.php:114`
- `https://api.cloudbeds.com/api/v1.3/getHotelDetails` at `includes/booking/cbint-booking-availability.php:138`
- `https://api.cloudbeds.com/api/v1.3/getRatePlans` at `includes/booking/cbint-booking-availability.php:152`
- `https://api.cloudbeds.com/api/v1.3/postReservation` at `includes/booking/cbint-booking-checkout.php:16`

## Header Inventory

### `x-api-key`

Defined in:

- `cbint_get_booking_api_headers()` at `includes/booking/cbint-booking-availability.php:74-82`

Used by:

- `getTaxesAndFees`
- `getAvailableRoomTypes`
- `getHotelDetails`
- `getRatePlans`

### `Authorization: Bearer`

Defined in:

- `cbint_cloudbeds_post_reservation()` at `includes/booking/cbint-booking-checkout.php:10-14`

Used by:

- `postReservation`

### Other `Authorization` header usage in plugin

- `elementor-cloudbeds-integration.php:1119` uses `Authorization: x-api-key {bold_api_key}` for Bold payments, not Cloudbeds

## Hook, AJAX, REST, and Script Inventory

### `save_post` authentication hooks

- `add_action( 'save_post', 'cb_codes_handler', 20, 3 )` at `includes/cbint-posts.php:102`

This is the only `save_post` hook found that triggers Cloudbeds authentication behavior.

### Cloudbeds-related AJAX handlers

Registered in `includes/cbint-booking.php:15-28`:

- `tax_and_fee`
- `get_available_room_types`
- `get_available_room_types_directory`
- `get_hotel_details`
- `get_room_pricing`
- `render_room_template`
- `prepare_bold_checkout`

Cloudbeds-specific implementations:

- `cbint_ajax_tax_and_fee()` at `includes/booking/cbint-booking-availability.php:330`
- `cbint_ajax_get_available_room_types()` at `includes/booking/cbint-booking-availability.php:342`
- `cbint_ajax_get_available_room_types_directory()` at `includes/booking/cbint-booking-availability.php:358`
- `cbint_ajax_get_hotel_details()` at `includes/booking/cbint-booking-availability.php:378`
- `cbint_ajax_get_room_pricing()` at `includes/booking/cbint-booking-availability.php:389`

Admin/payment AJAX actions also present in plugin but not primary credential owners:

- `cbint_get_transaction_details` at `includes/cbint-posts.php:821`
- `cbint_admin_retry_payment_sync` at `includes/cbint-posts.php:896`

### REST endpoints

- `register_rest_route('payments/v1', '/bold/webhook', ...)` at `elementor-cloudbeds-integration.php:983`

Finding:

- no Cloudbeds-specific REST route is currently implemented
- the only REST route found is for Bold payment webhooks

### `wp_localize_script()`

Frontend:

- `cbint_runtime` localized at `elementor-cloudbeds-integration.php:44-51`
- `ajax_cbint` localized for booking posts at `elementor-cloudbeds-integration.php:59`

Admin:

- `ajax_cbint` localized for `dist/back.js` with `ajax_url` and `nonce` at `elementor-cloudbeds-integration.php:95-102`

### `wp_add_inline_script()`

Finding:

- no occurrences of `wp_add_inline_script()` were found in the plugin

### `admin_post` callback handlers

Finding:

- no `admin_post_*` handler for a Cloudbeds callback currently exists

## Frontend Consumers Depending on Secrets

### Direct dependencies on exposed API key

`builder/scripts/booking/single-runtime.js`

- `loadFees()` needs `config.key` and `config.property`
- `reloadRooms()` needs `config.key`, `config.property`, `config.id`
- guest pricing refresh needs `config.key` and `config.property`

### Browser-to-server secret echo

The browser currently sends credential material back to WordPress:

- `key` query/data parameter
- `property` query/data parameter
- optionally `access_token`

That pattern is enabled by:

- `cbint_get_booking_script_context_from_source()` at `includes/booking/cbint-booking-sources.php:385-398`
- `cbint_get_booking_source_from_request()` at `includes/booking/cbint-booking-sources.php:401-410`
- AJAX handlers that build source objects from `$_GET` at `includes/booking/cbint-booking-availability.php:330-407`

### Frontend consumers not depending on secrets

`builder/scripts/booking/directory-runtime.js`

- directory search uses booking source IDs only and does not currently send `key`
- server-side directory flow still resolves to booking sources that contain credentials internally

## Booking Post Metadata Related to Credentials

Credential-bearing booking post meta:

- `client_id`
- `client_secret`
- `cbint_x_api_key`
- `refresh_token`
- `access_token`
- `token_expires`
- `cbint_hotel_id`

Related non-secret booking meta that is bundled with Cloudbeds runtime source construction:

- `cbint_redirect_type`
- `cbint_redirect_page`
- `cbint_redirect_url`
- `cbint_directory_enabled`
- `cbint_directory_label`
- `cbint_directory_group_label`
- `cbint_directory_sort_order`

Important coupling:

- `cbint_is_booking_source_broken()` at `includes/booking/cbint-booking-sources.php:74-85` treats `client_id`, `client_secret`, `api_key`, `refresh_token`, and `property_id` as required together, tightly coupling directory/searchability logic to legacy auth storage.

## Migration Dependency Map

### Legacy functions that must be wrapped first

Highest-priority wrappers:

1. `cbint_get_booking_source()` and `cbint_build_booking_source_from_post()` in `includes/booking/cbint-booking-sources.php`
   - they are the central legacy readers for booking-owned credentials
   - most later compatibility work can be routed through this boundary

2. `cbint_get_booking_source_from_request()` in `includes/booking/cbint-booking-sources.php`
   - it is the main browser-to-runtime credential injection point

3. `cbint_get_booking_script_context_from_source()` in `includes/booking/cbint-booking-sources.php`
   - it is the current frontend secret exposure point

4. `cbint_get_booking_api_headers()` and `cbint_execute_booking_api_request()` in `includes/booking/cbint-booking-availability.php`
   - they are the shared legacy request constructors for read endpoints

5. `cbint_cloudbeds_post_reservation()` in `includes/booking/cbint-booking-checkout.php`
   - it is the reservation write path and current Bearer-token caller

6. `cb_get_token()` and `api_access_token()` in `includes/cbint-posts.php`
   - they are the current OAuth token lifecycle implementation

7. `cb_codes_handler()` in `includes/cbint-posts.php`
   - it is the save hook causing authentication side effects

### Frontend consumers currently depending on secrets

Primary secret-dependent frontend consumer:

- `builder/scripts/booking/single-runtime.js`

Dependency chain:

- `elementor-cloudbeds-integration.php:59`
- `includes/booking/cbint-booking-sources.php:385-398`
- `builder/scripts/booking/single-runtime.js:160-171`
- `builder/scripts/booking/single-runtime.js:223-241`
- `builder/scripts/booking/single-runtime.js:426-431`

### Save flows currently causing network side effects

Only confirmed Cloudbeds auth save flow:

- booking save
  - `save_post`
  - `cb_codes_handler()`
  - `api_access_token()`
  - Cloudbeds `access_token` request

Secondary runtime refresh side effect outside save:

- reservation submission
  - `cbint_cloudbeds_post_reservation()`
  - `cb_get_token()`
  - `api_access_token()` when expired

### Files that should become compatibility layers

Recommended compatibility boundaries based on current coupling:

- `includes/cbint-posts.php`
  - legacy auth functions
  - save hook side effects
  - legacy booking admin credential UI

- `includes/booking/cbint-booking-sources.php`
  - legacy booking credential repository/runtime adapter
  - best location for temporary connection fallback resolution

- `includes/booking/cbint-booking-availability.php`
  - legacy read-endpoint wrappers
  - best location for delegating to future services without breaking AJAX response shapes

- `includes/booking/cbint-booking-checkout.php`
  - legacy reservation wrapper
  - best location for delegating to a future reservation service/client

- `includes/booking/cbint-booking-rendering.php`
  - legacy property-details wrapper for shortcode/rendered content

- `includes/cbint-booking.php`
  - legacy AJAX registration surface that can continue to point to wrapper functions during migration

- `elementor-cloudbeds-integration.php`
  - script localization entrypoint and reservation orchestration surface

## Key Findings

1. The booking post is the current owner of all Cloudbeds credentials and property identifiers.
2. OAuth refresh logic is mixed into booking admin save behavior and reservation execution.
3. Read endpoints and write endpoints use different authentication schemes.
4. The frontend receives `api_key`, `access_token`, and `property_id` through localized script data.
5. The browser can send credential material back to the server, and the server accepts it into runtime source objects.
6. There is no private connection entity, no global Cloudbeds settings screen, and no callback handler.
7. No `wp_add_inline_script()` or Cloudbeds-specific REST/admin-post callback currently exists.

## Refactor Constraints Derived From Inventory

- Do not remove `cbint_get_booking_source()`-based behavior before connection resolution fallback exists.
- Do not remove `cb_get_token()` / `api_access_token()` until reservation submission delegates to a new auth provider.
- Do not remove `wp_localize_script()` booking context until server-side controllers replace browser-supplied `key` and `property`.
- Do not remove booking credential fields in the first migration release because they are still the active source of truth.
- Do not change AJAX response shapes abruptly because current frontend flows are tied to existing handlers.
