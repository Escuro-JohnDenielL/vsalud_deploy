<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Villa Salud Catering is an events venue in Taguig City for weddings, birthdays, christenings and corporate celebrations. Browse venues and packages, then book online.">
    <title>Villa Salud Catering | Events Venue and Online Booking in Taguig</title>
    <link rel="canonical" href="{{ url('/') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/vs_logo.png') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Villa Salud Catering">
    <meta property="og:title" content="Villa Salud Catering | Events Venue and Online Booking">
    <meta property="og:description" content="Weddings, birthdays, christenings and corporate events in Taguig City. Browse venues and packages, then book online.">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ asset('images/background_picture.jpeg') }}">
    <meta property="og:image:alt" content="A decorated reception setup at Villa Salud Catering">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Villa Salud Catering | Events Venue and Online Booking">
    <meta name="twitter:description" content="Weddings, birthdays, christenings and corporate events in Taguig City. Browse venues and packages, then book online.">
    <meta name="twitter:image" content="{{ asset('images/background_picture.jpeg') }}">
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'EventVenue',
            'name' => 'Villa Salud Catering Services',
            'url' => url('/'),
            'image' => asset('images/background_picture.jpeg'),
            'description' => 'Events venue and caterer in Taguig City for weddings, birthdays, christenings and corporate celebrations.',
            'email' => config('villasalud.contact.email'),
            'telephone' => config('villasalud.contact.phone'),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => '#229 MLQ St., Purok 3, New Lower Bicutan',
                'addressLocality' => 'Taguig City',
                'addressRegion' => 'Metro Manila',
                'addressCountry' => 'PH',
            ],
            'openingHours' => 'Mo-Su 09:00-18:00',
            'sameAs' => array_values(array_filter([
                config('villasalud.social.facebook'),
                config('villasalud.social.instagram'),
            ])),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">
    @vite(['resources/css/index.css', 'resources/css/notify.css', 'resources/js/index.js', 'resources/js/notify.js'])
</head>
<body class="landing-page">
    @php
        // A page opened inside an iframe (the Google Sites embed) must hand the
        // portal links to a new tab: the session cookie is SameSite=Lax, so the
        // patron/admin flow cannot post a form back from a cross-site frame.
        // Sec-Fetch-Dest is sent by Chrome, Edge, Safari 16.4+ and Firefox.
        $frameTarget = in_array(request()->header('Sec-Fetch-Dest'), ['iframe', 'frame', 'embed'], true)
            ? 'target="_blank" rel="noopener"'
            : '';
    @endphp
    <nav class="landing-nav" aria-label="Main navigation">
        <a href="#home" class="landing-logo" aria-label="Villa Salud home">
            <img src="{{ asset('images/vs_logo_nav.png') }}" alt="" class="landing-logo__logo" width="46" height="46" decoding="async">
            <span class="landing-logo__name"><small>VILLA</small><strong>SALUD</strong></span>
        </a>
        <div class="landing-nav__links" id="navMenu">
            <a class="active" href="#home">Home</a>
            <a href="#venues">Venues</a>
            <a href="#reviews">Reviews</a>
            <a href="#about">About us</a>
            <a href="#contact">Contact us</a>
        </div>
        <button class="landing-menu-button" id="menuButton" type="button" aria-label="Open navigation menu" aria-controls="navMenu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
    </nav>
    <main>
        <section id="home" class="landing-hero" aria-label="Villa Salud Catering home">
            <img class="landing-hero__background" src="{{ asset('images/background_picture.jpeg') }}" alt="" fetchpriority="high">
            <div class="landing-hero__overlay"></div>
            <div class="landing-hero__content">
                <p class="landing-eyebrow">Welcome to</p>
                <h1>Villa Salud<br><em>Catering</em></h1>
                <p class="landing-hero__subtitle">Booking and Reservation</p>
                <div class="landing-ornament" aria-hidden="true"><span></span><span></span></div>
            </div>

            <div class="portal-card container">
                <div class="portal-card__intro">
                    <span class="portal-card__eyebrow">Welcome</span>
                    <h2>Choose your portal</h2>
                    <p>Start your Villa Salud experience.</p>
                </div>
                <div class="portal-card__divider" aria-hidden="true"></div>
                <div class="portal-card__actions">
                    <a class="portal-action portal-action--patron" href="{{ route('patron.home') }}" {!! $frameTarget !!}>
                        <span class="portal-action__icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span>
                        <span class="portal-action__copy"><strong>Patrons</strong><small>Book your event</small></span>
                        <span class="portal-action__arrow" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                    </a>
                </div>
            </div>
        </section>

        <section id="venues" class="landing-venues">
            <div class="landing-venues__backdrop" aria-hidden="true">
                <img class="landing-venues__backdrop-image" alt="">
                <img class="landing-venues__backdrop-image" alt="">
            </div>
            <div class="container">
                <div class="landing-section-heading">
                    <span class="section-eyebrow">Find your setting</span>
                    <h2>Explore our <em>venues.</em></h2>
                    <p>Browse venue photos, capacities, and verified guest ratings before you book.</p>
                </div>

                @if ($venues->isNotEmpty())
                    @if ($venues->count() > 1)
                        <p class="vs-hscroll__hint">
                            <span aria-hidden="true">&larr;</span>
                            Swipe right to see more venues
                            <span aria-hidden="true">&rarr;</span>
                        </p>
                    @endif
                    <div class="landing-venue-grid vs-hscroll" data-scroll-label="Venues, scroll horizontally">
                        @foreach ($venues as $venue)
                            @php
                                $cover = $venue->photos->first(fn ($photo) => \App\Support\PublicImage::exists($photo->path));
                                $hasCover = (bool) $cover;
                                $venueRating = $venueRatings->get($venue->name);
                                $ratingValue = $venueRating ? (float) $venueRating->average_rating : null;
                                $filledStars = $ratingValue !== null ? (int) floor($ratingValue) : 0;
                                $hasHalfStar = false;

                                // A 4.8 average should not look like a perfect 5.0:
                                // round only at .75 and up, otherwise show a half star.
                                if ($ratingValue !== null) {
                                    $fraction = $ratingValue - $filledStars;

                                    if ($fraction >= 0.75) {
                                        $filledStars++;
                                    } elseif ($fraction >= 0.25) {
                                        $hasHalfStar = true;
                                    }
                                }
                            @endphp
                            <article class="landing-venue-card" @if ($hasCover) data-venue-image="{{ $cover->url() }}" @endif>
                                <div class="landing-venue-card__image">
                                    @if ($hasCover)
                                        <img src="{{ $cover->url() }}"
                                             alt="{{ $cover->alt_text ?: $venue->name }}"
                                             loading="lazy">
                                    @else
                                        <div class="landing-venue-card__placeholder" role="img" aria-label="Photo coming soon for {{ $venue->name }}">
                                            <span aria-hidden="true">VS</span>
                                            <small>Villa Salud venue</small>
                                        </div>
                                    @endif
                                </div>
                                <div class="landing-venue-card__body">
                                    <div class="landing-venue-card__heading">
                                        <h3>{{ $venue->name }}</h3>
                                        @if ($venue->capacity)
                                            <span>Up to {{ number_format($venue->capacity) }} guests</span>
                                        @endif
                                    </div>
                                    <div class="landing-venue-card__rating" role="img" aria-label="{{ $ratingValue !== null ? number_format($ratingValue, 1) . ' out of 5 stars from ' . $venueRating->review_count . ' ' . \Illuminate\Support\Str::plural('review', $venueRating->review_count) : 'No reviews yet' }}">
                                        <span class="landing-venue-card__stars" aria-hidden="true">
                                            @for ($star = 1; $star <= 5; $star++)
                                                @if ($star <= $filledStars)
                                                    <span class="is-filled">★</span>
                                                @elseif ($hasHalfStar && $star === $filledStars + 1)
                                                    <span class="is-half">★</span>
                                                @else
                                                    <span class="is-empty">☆</span>
                                                @endif
                                            @endfor
                                        </span>
                                        @if ($ratingValue !== null)
                                            <span class="landing-venue-card__rating-count">{{ number_format($ratingValue, 1) }} ({{ $venueRating->review_count }} {{ \Illuminate\Support\Str::plural('review', $venueRating->review_count) }})</span>
                                        @else
                                            <span class="landing-venue-card__rating-count">No reviews yet</span>
                                        @endif
                                    </div>
                                    <p class="landing-venue-card__description">{{ $venue->description ?: 'A welcoming setting for your next celebration.' }}</p>
                                    <a class="landing-venue-card__cta" href="{{ route('patron.mreserve', ['venue' => $venue->name]) }}">Make a reservation</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <p class="landing-empty-state">Venue information is being updated. Please check back soon.</p>
                @endif
            </div>
        </section>

        <section id="reviews" class="landing-reviews">
            <div class="container">
                <div class="landing-section-heading">
                    <span class="section-eyebrow">Guest experiences</span>
                    <h2>Reviews from <em>verified patrons.</em></h2>
                    @if ($reviewCount > 0)
                        <p>{{ number_format($averageRating, 1) }} out of 5 from {{ $reviewCount }} verified {{ \Illuminate\Support\Str::plural('review', $reviewCount) }}.</p>
                    @else
                        <p>Reviews are accepted only from patrons with a completed booking.</p>
                    @endif
                </div>

                @if ($reviews->isNotEmpty())
                    @if ($reviews->count() > 1)
                        <p class="vs-hscroll__hint">
                            <span aria-hidden="true">&larr;</span>
                            Swipe right to see more reviews
                            <span aria-hidden="true">&rarr;</span>
                        </p>
                    @endif
                    <div class="landing-review-grid vs-hscroll" data-scroll-label="Reviews, scroll horizontally">
                        @foreach ($reviews as $review)
                            @php
                                $reviewInquiry = $review->inquiry;

                                // "Others" stores the typed-in value in a separate
                                // column, so fall back to it before hiding the label.
                                $reviewVenue = $reviewInquiry?->venue === 'Others'
                                    ? $reviewInquiry?->other_venue
                                    : $reviewInquiry?->venue;
                                $reviewEvent = $reviewInquiry?->event_type === 'Others'
                                    ? $reviewInquiry?->other_event_type
                                    : $reviewInquiry?->event_type;

                                $reviewMeta = collect([
                                    $reviewVenue,
                                    $reviewEvent,
                                    $reviewInquiry?->date?->format('F Y'),
                                ])->filter()->implode(' · ');
                            @endphp
                            <article class="landing-review-card">
                                <p class="landing-review-card__rating" aria-label="{{ $review->rating }} out of 5 stars">{{ $review->rating }} / 5</p>
                                <blockquote>{{ $review->message }}</blockquote>
                                <p class="landing-review-card__byline">
                                    <strong>{{ $review->display_name ?: 'Verified patron' }}</strong>
                                    <span>Completed booking</span>
                                </p>
                                {{-- Always rendered: the reserved height keeps the byline
                                     row level across cards, even without meta text. --}}
                                <p class="landing-review-card__meta">{{ $reviewMeta }}</p>
                            </article>
                        @endforeach
                    </div>
                @else
                    <p class="landing-empty-state">Our first verified reviews are on the way. Every review here comes from a patron whose event we completed &mdash; no anonymous or incentivized reviews.</p>
                @endif
                <a class="landing-outline-link" href="{{ route('patron.feedback') }}#reviewForm">Had your event with us? Write a review</a>
            </div>
        </section>

        <section id="about" class="landing-about">
            <div class="container">
                <div class="row align-items-center g-5">
                    <div class="col-lg-6">
                        <div class="landing-about__image">
                            <img src="{{ asset('images/background_picture.jpeg') }}" alt="Villa Salud Catering event venue" loading="lazy">
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="landing-about__copy">
                            <span class="section-eyebrow">About Villa Salud</span>
                            <h2>Creating moments <em>worth celebrating.</em></h2>
                            <p>Villa Salud is an events venue in Taguig for weddings, birthdays, christenings, and other celebrations.</p>
                            <p>Our digital booking system makes event reservations easier and more convenient for our customers.</p>
                            <a class="landing-outline-link" href="#home">Back to Home</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="contact" class="landing-contact">
            <div class="container">
                <div class="landing-contact__heading">
                    <span class="section-eyebrow">Get in touch</span>
                    <h2>We'd love to hear <em>from you.</em></h2>
                    <p>Have questions about your event or reservation? Contact Villa Salud and we'll be happy to assist you.</p>
                </div>
                <a class="landing-outline-link landing-outline-link--light" href="#home">Back to Home</a>
            </div>
        </section>
    </main>
    <x-site-footer class="landing-footer">
        <a class="landing-admin-link" href="{{ route('admin.login') }}" {!! $frameTarget !!}>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                 aria-hidden="true" focusable="false">
                <rect x="4" y="10" width="16" height="11" rx="2"></rect>
                <path d="M8 10V7a4 4 0 0 1 8 0v3"></path>
            </svg>
            <span>Admin Login</span>
        </a>
    </x-site-footer>

    <x-ui.notification-modal />
</body>
</html>
