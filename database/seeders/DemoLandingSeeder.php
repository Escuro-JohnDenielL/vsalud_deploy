<?php

namespace Database\Seeders;

use App\Models\Inquiry;
use App\Models\Patron;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\Venue;
use App\Models\VenuePhoto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo content for the landing page: a gallery for the halls that have no
 * photos yet, ten published reviews per venue (each backed by a completed
 * booking, so the "verified" chain is real), and a few confirmed bookings.
 *
 * Every record it creates is tagged "@villasalud.test" so it can be removed
 * again without touching real data:
 *
 *     php artisan db:seed --class=DemoLandingSeeder
 *     php artisan tinker --execute="\App\Models\Patron::where('email','like','demo.%@villasalud.test')->delete();"
 *
 * Photos are cropped from public/images/bg3.jpg so no binary files need to be
 * committed. Re-running it is safe: it skips venues that already have photos
 * and stops before creating a second set of demo reviews.
 */
class DemoLandingSeeder extends Seeder
{
    private const EMAIL_DOMAIN = 'villasalud.test';

    /**
     * Photos for the three halls that are still empty.
     *
     * "sources" borrows existing gallery photos already on the public disk so
     * the halls immediately look like real rooms (and no single photo becomes
     * the cover of two venues). "fallback_crops" slices public/images/bg3.jpg
     * when a borrowed file is missing, which keeps the seeder portable.
     *
     * @var array<string, array{sources: array<int, string>, fallback_crops: array<int, array{0:int,1:int,2:int,3:int}>}>
     */
    private const PHOTO_PLAN = [
        'Elizabeth Hall' => [
            'sources' => [
                'venues/1/ILL3ShqCzp511gkZFmcfFlCpo05xSux1BnkhRN7L.jpg',
                'venues/1/s1z7e3y1rQ5HpQr1ehuJB7vHSVMSetQNteIPYsI7.jpg',
                'venues/1/Ct3TtPfI6vZqouyoqf5Y33lLkxy4PYsQVJaHRmr6.jpg',
            ],
            'fallback_crops' => [
                [0, 0, 4480, 2800],
                [0, 1960, 4480, 2800],
                [0, 3920, 4480, 2800],
            ],
        ],
        'Private Pool' => [
            'sources' => [
                'venues/1/VoGe4d76gi8OtTDa4VXbpAdjJSDp347Lo0QaGULY.jpg',
                'venues/1/2D5Co9iYtCDPDwQyeeZnytDJ1bEfXi5h7HrNAKh3.jpg',
                'venues/1/odvgaRYYlIISP0o4aYTuziAqu63P7OEdPUkMp9af.jpg',
            ],
            'fallback_crops' => [
                [700, 400, 3200, 2000],
                [1100, 2400, 3200, 2000],
                [400, 4300, 3200, 2000],
            ],
        ],
        'Sabrina Hall' => [
            'sources' => [
                'venues/2/IfOR38YkD3YJMd2D6IRpe9G1gNxcuab2mKfl3TOk.jpg',
                'venues/2/nZ9zrsjLY6r80J0XPkXOzE2orvRboQxv3CMzNieM.jpg',
                'venues/2/0NwEeeIQCHnZgt1P9A7GdRXx97e1SloRXspsCeQg.jpg',
            ],
            'fallback_crops' => [
                [0, 900, 3600, 2250],
                [880, 3300, 3600, 2250],
                [300, 4600, 3600, 2000],
            ],
        ],
    ];

    /**
     * Ten ratings per venue, arranged so the averages look human (4.3 - 4.7)
     * instead of a flat five.
     *
     * @var array<string, array{ratings: array<int, int>, events: array<int, string>}>
     */
    private const REVIEW_PLAN = [
        'Villa I' => [
            'ratings' => [5, 5, 5, 4, 5, 4, 5, 5, 4, 5],
            'events' => ['Wedding Package', 'Debut Package', 'Birthday Package', 'Baptismal Package'],
        ],
        'Villa II' => [
            'ratings' => [5, 4, 5, 4, 5, 3, 5, 4, 5, 5],
            'events' => ['Wedding Package', 'Debut Package', 'Kiddie Package'],
        ],
        'Elizabeth Hall' => [
            'ratings' => [4, 5, 4, 4, 5, 5, 3, 4, 5, 4],
            'events' => ['Birthday Package', 'Baptismal Package', 'Standard Package'],
        ],
        'Private Pool' => [
            'ratings' => [5, 4, 5, 5, 4, 5, 4, 5, 4, 5],
            'events' => ['Birthday Package', 'Kiddie Package', 'Standard Package'],
        ],
        'Sabrina Hall' => [
            'ratings' => [4, 5, 5, 4, 4, 5, 3, 5, 4, 5],
            'events' => ['Baptismal Package', 'Birthday Package', 'Standard Package'],
        ],
    ];

    /**
     * Confirmed (active) bookings, dated far enough ahead that they do not
     * collide with a quick manual test of the reservation form.
     *
     * @var array<string, array<int, int>>
     */
    private const CONFIRMED_OFFSETS = [
        'Villa I' => [60, 150],
        'Villa II' => [75, 180],
        'Elizabeth Hall' => [90, 210],
        'Private Pool' => [105, 240],
        'Sabrina Hall' => [120, 270],
    ];

    private const FIRST_NAMES = [
        'Maria', 'Jerome', 'Angela', 'Miguel', 'Patricia', 'Rafael', 'Camille', 'Jose',
        'Andrea', 'Mark', 'Kristine', 'Paolo', 'Bea', 'Dennis', 'Liza', 'Carlo',
        'Joanna', 'Rico', 'Michelle', 'Alvin', 'Grace', 'Nico', 'Hannah', 'Andrei',
        'Trisha', 'Gabriel', 'Erika', 'Vincent', 'Alyssa', 'Marco', 'Kathleen', 'Enrico',
        'Diana', 'Lester', 'Mika', 'Jomar', 'Rhea', 'Aldrin', 'Chesca', 'Ferdie',
        'Nadine', 'Kevin', 'Sofia', 'Emmanuel', 'Jasmine', 'Rogelio', 'Abigail', 'Ben',
        'Clarisse', 'Dominic',
    ];

    private const LAST_NAMES = [
        'Santos', 'Reyes', 'Cruz', 'Bautista', 'Ocampo', 'Garcia', 'Mendoza', 'Torres',
        'Villanueva', 'Aquino', 'Ramos', 'Del Rosario', 'Navarro', 'Domingo', 'Salazar',
        'Fernandez', 'Castillo', 'Gonzales', 'Roxas', 'Lim', 'Tan', 'Pascual', 'Aguilar',
        'Mercado', 'Velasco',
    ];

    private const REVIEW_TEMPLATES = [
        'We held our :event at :venue and the whole team made it effortless. The setup was ready before our guests arrived.',
        ':venue looked even better in person. Our coordinator kept the programme on schedule without rushing anyone.',
        'The food was the talk of the night. Guests kept asking who catered, and :venue was spotless from start to finish.',
        'Booking online was straightforward and the staff answered every question we sent. :venue fit our :event perfectly.',
        'Beautiful lighting and a comfortable layout at :venue. The air conditioning held up even with a full room.',
        'Our :event at :venue went smoothly, and the team checked in with us throughout the evening.',
        'The team handled our last-minute guest count change without any fuss. :venue was elegant and well maintained.',
        'From the ocular visit to the actual :event, everyone was accommodating. :venue exceeded what we expected.',
        'Guests loved the buffet selection. Service at :venue was quick and the tables were cleared promptly.',
        'We booked :venue for our :event and would do it again. The staff were patient with all our theme requests.',
        'The sound system and LED wall worked perfectly for our programme. :venue felt spacious even at full capacity.',
        'Clean comfort rooms, attentive staff, and a lovely entrance at :venue. Our :event ran late but nobody rushed us.',
        'Reservation and payment steps were clear, and the reminders helped. :venue was decorated exactly as we discussed.',
        'Our :event felt intimate despite the guest count. The team at :venue knew exactly how to use the space.',
        'Every corner of :venue photographed beautifully. Our suppliers had enough time to set up before guests arrived.',
        'Staff were courteous from ingress to egress. :venue was ready early, which took a lot of stress off us.',
        'Good value for the package we chose. :venue handled our :event with care and the food portions were generous.',
        'The programme ran on time and the staff kept everything moving. A memorable :event at :venue.',
        'We held our :event at :venue and the room looked stunning. Several guests asked for your contact details.',
        'Guests kept complimenting the venue and the service. Thank you for making our :event at :venue special.',
    ];

    /**
     * A three-star review needs a reason, so low ratings get one of these
     * instead of a glowing template.
     */
    private const CRITICAL_TEMPLATES = [
        'The room felt warm before the air conditioning caught up, and one course arrived late. The team apologised and fixed it quickly.',
        'Parking was tight and the buffet line was long at the start. The staff managed it, but a little more planning would help.',
        'The air conditioning struggled while the hall filled up, and refills at the buffet were slow at first. Staff were responsive when we raised it.',
    ];

    private const EVENT_LABELS = [
        'Wedding Package' => 'wedding',
        'Debut Package' => 'debut',
        'Birthday Package' => 'birthday celebration',
        'Baptismal Package' => 'baptism',
        'Kiddie Package' => 'kiddie party',
        'Standard Package' => 'event',
    ];

    private const THEMES = ['Floral', 'Rustic', 'Modern', 'Elegant'];

    public function run(): void
    {
        $this->seedVenuePhotos();
        $this->seedReviewsWithCompletedBookings();
        $this->seedConfirmedBookings();
    }

    private function seedVenuePhotos(): void
    {
        $fallbackSource = public_path('images/bg3.jpg');

        foreach (self::PHOTO_PLAN as $venueName => $plan) {
            $venue = Venue::where('name', $venueName)->first();

            if (! $venue) {
                continue;
            }

            if ($venue->photos()->exists()) {
                $this->command?->info("{$venueName} already has photos, skipped.");

                continue;
            }

            foreach ($plan['sources'] as $index => $source) {
                $order = $index + 1;

                if ($this->copyExistingPhoto($venue, $source, $order)) {
                    continue;
                }

                if (is_file($fallbackSource) && function_exists('imagecreatefromjpeg')) {
                    // bg3.jpg is 4480x6720; decoding it needs more than 128M.
                    @ini_set('memory_limit', '512M');
                    $this->createVenuePhoto($venue, $fallbackSource, $plan['fallback_crops'][$index], $order);
                }
            }

            $this->command?->info('Added ' . count($plan['sources']) . " demo photos to {$venueName}.");
        }
    }

    /**
     * Reuse a gallery photo that is already on the public disk instead of
     * generating one, so the halls show real rooms.
     */
    private function copyExistingPhoto(Venue $venue, string $source, int $order): bool
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($source)) {
            return false;
        }

        $target = "venues/{$venue->id}/demo-photo-{$order}.jpg";

        if (! $disk->copy($source, $target)) {
            return false;
        }

        VenuePhoto::create([
            'venue_id' => $venue->id,
            'path' => "/storage/{$target}",
            'alt_text' => $venue->name,
            'sort_order' => $order - 1,
        ]);

        return true;
    }

    /**
     * @param  array{0:int,1:int,2:int,3:int}  $crop  [x, y, width, height]
     */
    private function createVenuePhoto(Venue $venue, string $source, array $crop, int $order): void
    {
        [$x, $y, $width, $height] = $crop;

        $original = @imagecreatefromjpeg($source);

        if (! $original) {
            return;
        }

        $cropped = imagecrop($original, ['x' => $x, 'y' => $y, 'width' => $width, 'height' => $height]);
        imagedestroy($original);

        if (! $cropped) {
            return;
        }

        $targetWidth = 1600;
        $targetHeight = (int) round($height * $targetWidth / $width);
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagecopyresampled($canvas, $cropped, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        imagedestroy($cropped);

        ob_start();
        imagejpeg($canvas, null, 82);
        $binary = (string) ob_get_clean();
        imagedestroy($canvas);

        $relative = "venues/{$venue->id}/demo-photo-{$order}.jpg";

        if (! Storage::disk('public')->put($relative, $binary)) {
            return;
        }

        VenuePhoto::create([
            'venue_id' => $venue->id,
            'path' => "/storage/{$relative}",
            'alt_text' => $venue->name,
            'sort_order' => $order - 1,
        ]);
    }

    private function seedReviewsWithCompletedBookings(): void
    {
        if (Patron::where('email', 'like', 'demo.review.%@' . self::EMAIL_DOMAIN)->exists()) {
            $this->command?->info('Demo reviews already exist, skipped.');

            return;
        }

        $nameIndex = 0;
        $venueIndex = 0;

        foreach (self::REVIEW_PLAN as $venueName => $plan) {
            $venue = Venue::where('name', $venueName)->first();

            if (! $venue) {
                continue;
            }

            $templateOffset = $venueIndex * 4;
            $venueIndex++;

            foreach ($plan['ratings'] as $index => $rating) {
                $eventType = $plan['events'][$index % count($plan['events'])];
                $eventDate = Carbon::today()->subDays(random_int(40, 520));
                $bookedAt = $eventDate->copy()->subDays(random_int(20, 90));
                $reviewedAt = $eventDate->copy()->addDays(random_int(3, 21));

                if ($reviewedAt->greaterThan(now()->subDay())) {
                    $reviewedAt = now()->subDay();
                }

                $fullName = self::FIRST_NAMES[$nameIndex % count(self::FIRST_NAMES)]
                    . ' ' . self::LAST_NAMES[$nameIndex % count(self::LAST_NAMES)];
                $firstName = Str::before($fullName, ' ');
                $nameIndex++;

                $patron = Patron::create([
                    'name' => $fullName,
                    'email' => sprintf(
                        'demo.review.%s.%02d@%s',
                        Str::slug($venueName),
                        $index + 1,
                        self::EMAIL_DOMAIN
                    ),
                    'contact_number' => '0917' . str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT),
                ]);

                $template = $rating <= 3
                    ? self::CRITICAL_TEMPLATES[($templateOffset + $index) % count(self::CRITICAL_TEMPLATES)]
                    : self::REVIEW_TEMPLATES[($templateOffset + $index) % count(self::REVIEW_TEMPLATES)];

                $message = str_replace(
                    [':venue', ':event'],
                    [$venueName, self::EVENT_LABELS[$eventType] ?? 'event'],
                    $template
                );

                $inquiry = Inquiry::create([
                    'created_by_type' => 'patron',
                    'patron_id' => $patron->patron_id,
                    'date' => $eventDate->toDateString(),
                    'time' => ['10:00 AM', '12:00 PM', '3:00 PM', '6:00 PM'][$index % 4],
                    'venue' => $venueName,
                    'event_type' => $eventType,
                    'theme_motif' => self::THEMES[$index % count(self::THEMES)],
                    'message' => 'Demo booking seeded for the landing page.',
                    'status' => 'Completed',
                ]);

                $inquiry->forceFill(['created_at' => $bookedAt])->saveQuietly();

                $reservation = Reservation::create([
                    'inquiry_id' => $inquiry->inquiry_id,
                    'patron_id' => $patron->patron_id,
                    'date' => $eventDate->toDateString(),
                    'time' => $inquiry->time,
                    'venue' => $venueName,
                    'event_type' => $eventType,
                    'theme_motif' => $inquiry->theme_motif,
                    'message' => 'Demo booking seeded for the landing page.',
                    'status' => 'completed',
                    'total_amount' => random_int(25, 150) * 1000,
                ]);

                $reservation->forceFill(['created_at' => $bookedAt, 'updated_at' => $reviewedAt])->saveQuietly();

                $review = Review::create([
                    'inquiry_id' => $inquiry->inquiry_id,
                    'display_name' => $firstName,
                    'rating' => $rating,
                    'message' => $message,
                    'is_approved' => true,
                ]);

                $review->forceFill(['created_at' => $reviewedAt])->saveQuietly();
            }

            $this->command?->info("Added 10 reviews for {$venueName}.");
        }
    }

    private function seedConfirmedBookings(): void
    {
        if (Patron::where('email', 'like', 'demo.confirmed.%@' . self::EMAIL_DOMAIN)->exists()) {
            $this->command?->info('Demo confirmed bookings already exist, skipped.');

            return;
        }

        $nameIndex = 0;

        foreach (self::CONFIRMED_OFFSETS as $venueName => $offsets) {
            $venue = Venue::where('name', $venueName)->first();

            if (! $venue) {
                continue;
            }

            foreach ($offsets as $position => $offset) {
                $eventDate = Carbon::today()->addDays($offset);
                $eventType = self::REVIEW_PLAN[$venueName]['events'][$position % count(self::REVIEW_PLAN[$venueName]['events'])];

                $fullName = self::FIRST_NAMES[(intdiv($nameIndex, 5) + 7) % count(self::FIRST_NAMES)]
                    . ' ' . self::LAST_NAMES[(intdiv($nameIndex, 3) + 5) % count(self::LAST_NAMES)];
                $nameIndex++;

                $patron = Patron::create([
                    'name' => $fullName,
                    'email' => sprintf(
                        'demo.confirmed.%s.%02d@%s',
                        Str::slug($venueName),
                        $position + 1,
                        self::EMAIL_DOMAIN
                    ),
                    'contact_number' => '0918' . str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT),
                ]);

                $inquiry = Inquiry::create([
                    'created_by_type' => 'patron',
                    'patron_id' => $patron->patron_id,
                    'date' => $eventDate->toDateString(),
                    'time' => $position === 0 ? '10:00 AM' : '6:00 PM',
                    'venue' => $venueName,
                    'event_type' => $eventType,
                    'theme_motif' => self::THEMES[$position % count(self::THEMES)],
                    'message' => 'Demo confirmed booking.',
                    'status' => 'In Progress',
                ]);

                Reservation::create([
                    'inquiry_id' => $inquiry->inquiry_id,
                    'patron_id' => $patron->patron_id,
                    'date' => $eventDate->toDateString(),
                    'time' => $inquiry->time,
                    'venue' => $venueName,
                    'event_type' => $eventType,
                    'theme_motif' => $inquiry->theme_motif,
                    'message' => 'Demo confirmed booking.',
                    'status' => 'active',
                    'total_amount' => random_int(40, 160) * 1000,
                ]);
            }

            $this->command?->info('Added ' . count($offsets) . " confirmed bookings for {$venueName}.");
        }
    }
}
