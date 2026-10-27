# Major event microsite and registration

The public frontend opens `/major-events/{id}` in a new tab from major-event cards.
The site has a separate header and footer, using the navigation and visual style
of `https://samarindahash.com/`. Event content comes from the local API, not the
reference website. The existing Home and regular-event layouts remain separate.

## Registration

- A logged-in participant registers using the existing participant profile.
- A guest completes the public form without creating a user account.
- The server stores `hash_number` and `community` on the event registration.
  Authenticated participants use their existing `hash_id` and `SH3`. Guests use
  `Umum` and the community entered in the form (optional).
- Price and membership benefits come from `EventService`, not submitted prices.
- Paid registrations require an image proof of payment, create a pending payment,
  and wait for admin confirmation. Free registrations are confirmed immediately.
- Quota, registration dates, duplicate registrations, and public event status
  are checked on the server. An event-row lock serializes registration writes.
- The public Entry List at `/major-events/{id}/entries` shows pending and confirmed
  registrations: number, No. Hash, name, run category, jersey size, community, city,
  and status. Contact details, street addresses, payment proofs, and ticket codes
  are not included. The legacy API entries endpoint remains confirmed-only.
- Admin event detail shows all registrations including pending payment status.

## Guest access

A new guest receives a random access token stored in the browser. Only its SHA-256
hash is stored on the participant. New forms submit `contact_email` separately from
participant identity. Multiple guests can share a contact email/phone; each has
their own participant record, secret token, payment, and ticket. Identity `email`
is nullable for these guests; `contact_email` stores the organizer's contact address.
An email address alone never grants access to a participant. Existing registrations
using `email` and the original browser token remain supported.

The frontend saves a history per event, keyed by registration ID rather than email.
The previous single receipt is imported without overwriting other receipts.
"Daftarkan Peserta Lain" clears participant fields and offers a checkbox to reuse
the previous contact. Logged-in members can choose self-registration or register
another person as Umum; member identity/benefits are never inherited by that person.
Each registration has its own proof of payment. Status checks use the selected
receipt's token, even when its contact email matches another receipt.
Guests who lose browser storage should contact the organizer and keep downloaded
receipts. Shared-device history is visible to users of that browser.

## API

- `GET /api/v1/major-events/{id}`: public detail for Major Events only.
- `GET /api/v1/major-events/{id}/entries`: paginated confirmed Entry List; pagination
  is under `pagination` because API middleware reserves `meta` for request metadata.
- `POST /api/v1/major-events/{id}/register`: authenticated registration.
- `POST /api/v1/major-events/{id}/guest-register`: rate-limited guest registration.
- `POST /api/v1/major-events/{id}/guest-status`: email + guest token verification.

## Setup and checks

Run `php artisan migrate` for the `2026_10_25`, `2026_10_26`, and `2026_10_27` migrations before starting the
updated frontend. No existing event or participant data is removed.

The registration tests are in `tests/Feature/MajorEventRegistrationTest.php`.
Use `phpunit.host.xml` with the dedicated `db_sh3server_test` database, never a live
database: these tests use RefreshDatabase.

Frontend checks: `node --test tests/majorEvents.test.mjs tests/majorEventContent.test.mjs` and `npm run build`.
Typography is served from `frontend/public/assets/fonts`; SIL OFL license files
are included beside the fonts.

## Admin workflow: content per event

1. Organizer / Admin Full Access opens Events > Create or Edit and chooses
   `Major Events`. The extra content panel appears automatically.
2. Upload an event logo (PNG/JPG/WebP, 5 MB maximum), separate from the banner.
   The public hero prefers this logo, then falls back to banner/image/SH3 logo.
3. Add run categories such as Short, Medium, and SuperLong with subtitle and
   one description point per line. Both members and guests must select an available
   category when categories are configured. The server validates the selection and
   stores the ID/name on registration; later content edits do not rename past entries.
   The event price applies to all run categories.
4. Upload a rundown PDF (10 MB maximum). The page displays a link that opens the PDF in a new tab only when clicked.
   No PDF iframe or automatic PDF request is used on the event page. No PDF-to-text extraction is performed. Existing structured
   schedules are shown only when there is no PDF. Uploading a new PDF replaces the old one.
5. Enter public Participant & Committee notes as plain text.
6. Enter route title, description, elevation, water stations, surface, and GPX
   availability note. For the map, paste a Google Maps HTTPS share/embed URL;
   coordinates specify the preview point. Copy coordinates by right-clicking a point
   in Google Maps. Short share links alone do not reveal coordinates, so supply
   latitude/longitude or a Google embed URL for an exact preview.
7. Publish the event. The public frontend reads these fields from the event API.

Sponsor / Admin Laman / Admin Full Access manages Sponsors > Create or Edit:

- Reuse a sponsor record, and add one or more event assignments.
- Select Major Event or Regular Event, then the specific event, its tier, and status.
- Tiers for the major microsite are Platinum, Gold, Silver, and Mitra. Existing
  Bronze/Media Partner links are displayed under Mitra.
- A sponsor can have a different tier per event. Tier/status are stored on
  `event_sponsors`; the sponsor's master tier remains the main website tier.
- Only active sponsors with an Approved/Tampil event assignment are public.
- Leave "Tampilkan juga pada halaman sponsor website utama" unchecked for an
  event-only sponsor. Existing sponsors retain their previous main-site visibility.
- Removing an event assignment does not delete the sponsor master record.

The registration form stays on the event landing page. Bendahara / Admin Full Access
checks paid registrations using the existing payment module. Organizer can see
the saved run category alongside hash number/community in event participant details.

Additional backend tests: `tests/Feature/MajorEventContentTest.php` covers role access,
form rendering, file uploads/removal, map validation, sponsor isolation and visibility.

## Participant administration

The profile list defaults to linked SH3 accounts, with separate tabs for profiles
without accounts and all profiles. `/admin/major-registrations` lists registration
rows rather than profile rows, with event, member/guest, and payment-status filters.
Full admins, member admins, organizers, and treasurers can view this page. Only
full admins and treasurers receive links to payment management.

Deleting a profile with event, payment, membership, or order history is rejected
with an explanation. Unused profiles can still be deleted. Remaining foreign-key
references return an explanatory message rather than an unhandled SQL error.
This change does not delete existing participants, registrations, or transactions.
Rejection/refund of paid registrations remains in the existing treasurer workflow;
there is no automatic refund or hard deletion of financial records.


## Livewire Entry List

The Next.js Entry List hosts an auto-sized same-origin frame from Laravel.
Livewire 4 provides debounced search (350 ms), category filters, and pagination
(25 rows). Statistics always reflect the whole event, not the search results.
Only pending/confirmed entries are counted; Lunas counts confirmed paid entries.
No Urut WAG is intentionally omitted. Cities are separate from private addresses;
old registrations without a city show a dash. Jersey size is saved on registration
with a fallback to the participant for older registrations.

Next.js proxies /event-entry/:id, /entry-livewire/*, and /entry-assets/* to Laravel.
LARAVEL_BACKEND_URL can override the backend origin; otherwise NEXT_PUBLIC_API_URL
is used without /api/v1. Livewire script/update URLs are relative to preserve cookies
and CSRF checks on both localhost and LAN hosts. The Laravel page loads Livewire's
own Alpine instance and does not load the admin JavaScript bundle.

Run composer install, php artisan migrate, and restart Next.js after changing rewrites.
Tests: tests/Feature/MajorEventEntryListTest.php.
