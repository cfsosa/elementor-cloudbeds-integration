# Cloudbeds Authentication Release State

## Scope

This document reflects the final code state for the completed refactor release after the staged Cloudbeds authentication migration.

It supersedes the legacy inventory for day-to-day engineering decisions while keeping that inventory available as historical migration context.

## Primary Runtime Path

- `cloudbeds_connection` is the primary owner of Cloudbeds property credentials.
- Booking runtime resolution prefers the assigned `cloudbeds_connection`.
- Frontend booking requests resolve connections server-side through booking identifiers.
- All Cloudbeds endpoint execution paths run through the shared client, auth providers, and service layer.

## Legacy Compatibility Boundary

- Legacy booking-owned Cloudbeds metadata is still preserved for temporary fallback compatibility.
- Legacy booking fallback is only used when no `cloudbeds_connection` is assigned.
- New admin configuration should use reusable Cloudbeds connections only.
- Booking editors no longer expose legacy credential entry fields.

## Deprecated Legacy Paths

The following helpers remain only as compatibility shims and should not be used for new work:

- `cb_codes_handler()`
- `cb_get_token()`
- `api_access_token()`
- `cbint_execute_booking_api_request()`
- `cbint_get_booking_api_headers()`
- `cbint_request_cloudbeds_booking_endpoint()`

These helpers now delegate to the refactored architecture or return explicit deprecation errors instead of containing standalone business logic.

## Removed Legacy Side Effects

- Booking `save_post` no longer performs Cloudbeds authentication or token refresh.
- Frontend JavaScript no longer receives Cloudbeds API keys, access tokens, refresh tokens, or client secrets.
- Browser requests no longer submit Cloudbeds credentials back to WordPress.

## Admin Surfaces

- Global settings: `Settings -> Cloudbeds Integration`
- Connection management: `Bookings -> Cloudbeds Connections`
- Diagnostics: `Bookings -> Cloudbeds Diagnostics`
- Migration tools: `Bookings -> Cloudbeds Migration`

## Engineering Guidance

- Build all new Cloudbeds features against the connection service, auth providers, shared client, and domain services.
- Treat legacy booking credentials as preserved compatibility data only.
- Do not add new UI, request handling, or services that depend on booking-owned Cloudbeds secrets.
