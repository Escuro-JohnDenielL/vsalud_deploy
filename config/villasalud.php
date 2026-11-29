<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Villa Salud public contact details
    |--------------------------------------------------------------------------
    |
    | Single source of truth for the shared site footer and the contact
    | sections, so the details are not repeated in views. Edit the values
    | here. Any line left empty is omitted by the footer and the sections.
    |
    */

    'contact' => [
        'email' => 'villasaludcateringservices@gmail.com',
        'phone' => '8837-68-01 / 8776-68-67',
        'mobile' => '0928-492-5493 / 0906-223-6120',
        'fax' => '8856-21-81',
        'address' => '#229 MLQ St., Purok 3, New Lower Bicutan, Taguig City, Metro Manila',
        'hours' => 'Open daily except holidays, 9:00 AM to 6:00 PM',
    ],

    'social' => [
        'facebook' => 'https://www.facebook.com/villasaludcatering',
        'instagram' => 'https://www.instagram.com/villasaludcatering',
    ],

    /*
    | Version recorded with every patron consent as proof of which notice was
    | agreed to. Bump this whenever the text on /privacy changes: a page that
    | still posts the old version is refused, so the patron re-consents.
    */
    'privacy_notice_version' => 'dpa-2026-12',

    /* Date the current notice took effect, shown next to the version. */
    'privacy_notice_effective_date' => '2026-12-01',

    /*
    | How long a consent record is kept before it can be pruned. Consent is the
    | evidence that the processing was lawful, so it is kept for the life of the
    | booking records it covers. Run `php artisan consent:prune` (or schedule it)
    | to delete rows whose retention period has ended.
    */
    'consent_retention_months' => (int) env('CONSENT_RETENTION_MONTHS', 60),

    /*
    |--------------------------------------------------------------------------
    | Admin idle timeout
    |--------------------------------------------------------------------------
    |
    | Minutes of inactivity after which a signed-in admin is logged out. Kept
    | separate from config/session.php so the patron-facing session can stay
    | longer than the admin one. 0 disables the extra check.
    |
    */

    'admin_idle_minutes' => (int) env('ADMIN_IDLE_MINUTES', 30),

    /*
    |--------------------------------------------------------------------------
    | Framing allow-list (CSP frame-ancestors)
    |--------------------------------------------------------------------------
    |
    | Public read-only pages may be embedded in an iframe; admin pages and any
    | POST stay same-origin only. List the origins allowed to host the embed.
    | Google Sites is included because the capstone demo page embeds the landing
    | page. Override with a comma-separated EMBED_ALLOWED_ANCESTORS.
    |
    | Set EMBED_ALLOWED_ANCESTORS to * when Google Sites still refuses the frame:
    | its embed wrapper runs in an about:blank / sandboxed frame whose ancestor
    | origin never matches a host list, so the only way to load it is to omit the
    | directive. * affects public pages only — /admin keeps frame-ancestors 'self'
    | and X-Frame-Options: SAMEORIGIN.
    |
    */

    'embed' => [
        'allowed_ancestors' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env(
                'EMBED_ALLOWED_ANCESTORS',
                'https://sites.google.com,https://*.google.com,https://*.googleusercontent.com'
            ))
        ))),
    ],

    /*
    |--------------------------------------------------------------------------
    | Bookable venues
    |--------------------------------------------------------------------------
    |
    | Fallback list only. The reservation form field ("venue") is the source of
    | truth for the venue dropdown and the availability panel; these names are
    | used when that field is missing (for example before the form is seeded).
    |
    */

    'venues' => [
        'Villa I',
        'Villa II',
        'Elizabeth Hall',
        'Private Pool',
        'Sabrina Hall',
    ],

];
