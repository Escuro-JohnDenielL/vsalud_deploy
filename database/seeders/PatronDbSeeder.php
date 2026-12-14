<?php

namespace Database\Seeders;

use App\Models\Inquiry;
use App\Models\Patron;
use App\Models\Reservation;
use App\Services\VenuePricingService;
use App\Support\BookingRules;
use App\Support\VenueSlot;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Patron bookings transcribed from "Copy of VS - Patron DB.pdf".
 *
 * Each entry writes the same three rows a real booking writes:
 * patron -> inquiry -> reservation, with the venue price estimate carried
 * inside form_data the way the reservation form stores it.
 *
 * The PDF only carries patron details, so far-future "Other Request" text goes
 * to message and the free-text event/theme values are stored the way the form
 * stores them: event_type/theme_motif = "Others" plus the other_* column.
 *
 * Re-running is safe: a booking is skipped when the same patron already has an
 * inquiry for that venue and date.
 */
class PatronDbSeeder extends Seeder
{
    /**
     * One array entry is one booking from the PDF.
     *
     * time must be a slot from config('booking.time_slots'); rate_label points
     * at the venue rate used for the estimate and falls back to the first rate
     * for the period. status defaults to "completed" for past dates and
     * "active" otherwise, so the history stays truthful.
     */
    private const BOOKINGS = [
        [
            'name' => 'Perpetua Lepi',
            'email' => 'perpetualp@gmail.com',
            'contact_number' => '09687410145',
            'date' => '2027-02-14',
            'time' => '5pm-9pm',
            'venue' => 'Villa II',
            'rate_label' => 'Air-conditioned',
            'event_type' => 'Wedding Package',
            'theme_motif' => 'Elegant',
            'message' => 'Wedding reception. Theme motif: Elegant White and Gold with Floral Centerpieces. '
                .'Additional sound system for a live band and a dedicated bridal room setup for touch-ups.',
        ],
        [
            'name' => 'Andrea Dacanay',
            'email' => 'dreada2@gmail.com',
            'contact_number' => '09206290139',
            'date' => '2027-04-15',
            'time' => '11am-3pm',
            'venue' => 'Private Pool',
            'rate_label' => null,
            'event_type' => 'Baptismal Package',
            'theme_motif' => 'Others',
            'other_theme_motif' => 'Race Theme (complete with themed stage backdrop and styled guest tables)',
            'message' => 'Christening / Baptismal. High chairs for toddlers, a kid-friendly buffet setup.',
        ],
        [
            'name' => 'Denise Santos',
            'email' => 'santos_den@gmail.com',
            'contact_number' => '09498731261',
            'date' => '2027-03-20',
            'time' => '6pm-10pm',
            'venue' => 'Elizabeth Hall',
            'rate_label' => '4-hour venue rental',
            'event_type' => 'Debut Package',
            'theme_motif' => 'Others',
            'other_theme_motif' => 'Dreamy Enchanted Forest with pastel pink and gold accents',
            'message' => '18th Birthday (Debut). Themed stage backdrop for the 18 roses/candles ceremony, '
                .'vegetarian meal options for 5 guests, and a photo booth with props.',
        ],
        [
            'name' => 'Jean Garcellano',
            'email' => 'jeangarcellano_1@gmail.com',
            'contact_number' => '09496724437',
            'date' => '2027-01-29',
            'time' => '5pm-9pm',
            'venue' => 'Sabrina Hall',
            'rate_label' => 'Base venue rental',
            'event_type' => 'Others',
            'other_event_type' => 'Corporate Thanksgiving Party',
            'theme_motif' => 'Others',
            'other_theme_motif' => 'Denim Theme',
            'message' => 'Projector and screen for a short awards presentation, specific dietary '
                .'accommodations (2 halal meals, 1 gluten-free).',
        ],
        [
            'name' => 'Joy Placente',
            'email' => 'Joyplacente@gmail.com',
            'contact_number' => '09630310373',
            'date' => '2027-04-10',
            'time' => '10am-2pm',
            'venue' => 'Villa I',
            'rate_label' => 'Air-conditioned',
            'event_type' => 'Others',
            'other_event_type' => '50th Wedding Anniversary',
            'theme_motif' => 'Others',
            'other_theme_motif' => 'Classic Garden Party with green and ivory draping',
            'message' => 'A dedicated dessert table, and a wireless microphone for family speeches.',
        ],
        [
            'name' => 'Rhea Castro',
            'email' => 'rhea.castro@gmail.com',
            'contact_number' => '09272766002',
            'date' => '2027-01-23',
            'time' => '6pm-10pm',
            'venue' => 'Elizabeth Hall',
            'rate_label' => '4-hour venue rental',
            'event_type' => 'Standard Package',
            'theme_motif' => 'Rustic',
            'message' => 'Wooden centerpieces and warm lighting.',
        ],
        [
            'name' => 'Mark Flores',
            'email' => 'mark.flores@gmail.com',
            'contact_number' => '09938193827',
            'date' => '2027-01-16',
            'time' => '10am-2pm',
            'venue' => 'Private Pool',
            'rate_label' => null,
            'event_type' => 'Kiddie Package',
            'theme_motif' => 'Beach',
            'message' => '',
        ],
        [
            'name' => 'Grace Villanueva',
            'email' => 'grace.villanueva@gmail.com',
            'contact_number' => '09174500512',
            'date' => '2027-01-09',
            'time' => '4pm-8pm',
            'venue' => 'Villa II',
            'rate_label' => 'Air-conditioned',
            'event_type' => 'Debut Package',
            'theme_motif' => 'Modern',
            'message' => 'Photo booth area.',
        ],
        [
            'name' => 'Liza Mendoza',
            'email' => 'liza.mendoza@gmail.com',
            'contact_number' => '09450025912',
            'date' => '2026-12-26',
            'time' => '5pm-9pm',
            'venue' => 'Villa I',
            'rate_label' => 'Air-conditioned',
            'event_type' => 'Wedding Package',
            'theme_motif' => 'Floral',
            'message' => 'Flower arch at the entrance.',
        ],
        [
            'name' => 'Jose Reyes',
            'email' => 'jose.reyes@gmail.com',
            'contact_number' => '0909541255',
            'date' => '2026-12-14',
            'time' => '10am-2pm',
            'venue' => 'Private Pool',
            'rate_label' => null,
            'event_type' => 'Standard Package',
            'theme_motif' => 'Beach',
            'message' => 'Early setup access.',
        ],
        [
            'name' => 'Yana Solibel',
            'email' => 'yanaslbl22@gmail.com',
            'contact_number' => '(0969) 372 6224',
            'date' => '2026-11-30',
            'time' => '11am-3pm',
            'venue' => 'Private Pool',
            'rate_label' => null,
            'event_type' => 'Baptismal Package',
            'theme_motif' => 'Others',
            'other_theme_motif' => 'Pastel Pink and White',
            'message' => 'Baptismal. Poolside decorations, customized backdrop, and buffet-style catering for guests.',
        ],
        [
            'name' => 'Shem Obligacion',
            'email' => 'shemobligacion@gmail.com',
            'contact_number' => '(0968) 408 5312',
            'date' => '2026-12-03',
            'time' => '6pm-10pm',
            'venue' => 'Elizabeth Hall',
            'rate_label' => '4-hour venue rental',
            'event_type' => 'Birthday Package',
            'theme_motif' => 'Others',
            'other_theme_motif' => 'Black and Gold',
            'message' => 'Customized birthday cake table, and additional tables for gifts.',
        ],
        [
            'name' => 'John Paul Cleofas',
            'email' => 'cleofasjohnpaul3@gmail.com',
            'contact_number' => '09951369697',
            'date' => '2026-12-19',
            'time' => '9am-1pm',
            'venue' => 'Private Pool',
            'rate_label' => null,
            'event_type' => 'Kiddie Package',
            'theme_motif' => 'Others',
            'other_theme_motif' => 'Basketball Themed',
            'message' => 'Specific NBA Miami Heat themed design sa motif, then buffet-style catering.',
        ],
        [
            'name' => 'Abby Caldozo',
            'email' => 'caldozo.abby.25@gmail.com',
            'contact_number' => '09502850240',
            'date' => '2026-12-30',
            'time' => '6pm-10pm',
            'venue' => 'Elizabeth Hall',
            'rate_label' => '4-hour venue rental',
            'event_type' => 'Debut Package',
            'theme_motif' => 'Others',
            'other_theme_motif' => 'Dusty Rose and Champagne',
            'message' => '18th Birthday (Debut). Stage for the celebrant, photo wall, LED lights, and space '
                .'for the 18 Roses and 18 Candles ceremony.',
        ],
        [
            'name' => 'Marc Rivera',
            'email' => 'rivera.given@gmail.com',
            'contact_number' => '+63 954 250 3355',
            'date' => '2026-01-02',
            'time' => '11am-3pm',
            'venue' => 'Villa I',
            'rate_label' => 'Air-conditioned',
            'event_type' => 'Others',
            'other_event_type' => 'Family Reunion',
            'theme_motif' => 'Others',
            'other_theme_motif' => 'Royal Blue and Silver',
            'message' => 'Long buffet table, family photo backdrop, and microphone para sa program/activities.',
        ],
    ];

    public function run(): void
    {
        foreach (self::BOOKINGS as $booking) {
            DB::transaction(fn () => $this->seedBooking($booking));
        }
    }

    /**
     * @param  array<string, mixed>  $booking
     */
    private function seedBooking(array $booking): void
    {
        $date = BookingRules::parse($booking['date'] ?? null);

        if ($date === null) {
            $this->command?->warn("Skipped {$booking['name']}: date could not be read.");

            return;
        }

        $period = VenueSlot::normalizePeriod($booking['period'] ?? null)
            ?? VenueSlot::periodFromTimeText($booking['time'] ?? null);

        $patron = Patron::firstOrCreate(
            ['email' => $booking['email']],
            [
                'name' => $booking['name'],
                'contact_number' => $booking['contact_number'],
            ]
        );

        $existing = Inquiry::query()
            ->where('patron_id', $patron->patron_id)
            ->whereDate('date', $date)
            ->where('venue', $booking['venue'])
            ->first();

        if ($existing) {
            $this->command?->info("Skipped {$booking['name']} ({$booking['venue']}, {$date}): already seeded.");

            return;
        }

        $estimate = $this->priceEstimate($booking['venue'], $period, $booking['rate_label'] ?? null);
        $message = (string) ($booking['message'] ?? '');

        $formData = [
            'name' => $booking['name'],
            'email' => $booking['email'],
            'contact_number' => $booking['contact_number'],
            'date' => $date,
            'period' => $period,
            'time' => $booking['time'],
            'venue' => $booking['venue'],
            'event_type' => $booking['event_type'],
            'theme_motif' => $booking['theme_motif'],
            'message' => $message,
        ];

        if ($estimate !== null) {
            $formData['venue_price_estimate'] = $estimate;
        }

        foreach (['venue', 'event_type', 'theme_motif'] as $field) {
            $other = $booking['other_'.$field] ?? null;

            if ($other !== null && $other !== '') {
                $formData[$field.'_other'] = $other;
            }
        }

        $status = BookingRules::isPastDate($date) ? 'completed' : 'active';

        $inquiry = Inquiry::create([
            'patron_id' => $patron->patron_id,
            'created_by_type' => 'patron',
            'venue' => $booking['venue'],
            'event_type' => $booking['event_type'],
            'other_event_type' => $booking['other_event_type'] ?? null,
            'theme_motif' => $booking['theme_motif'],
            'other_theme_motif' => $booking['other_theme_motif'] ?? null,
            'date' => $date,
            'time' => $booking['time'],
            'message' => $message,
            'status' => 'Completed',
            'form_data' => $formData,
        ]);

        Reservation::create([
            'inquiry_id' => $inquiry->inquiry_id,
            'patron_id' => $patron->patron_id,
            'date' => $date,
            'time' => $booking['time'],
            'venue' => $booking['venue'],
            'event_type' => $booking['event_type'],
            'theme_motif' => $booking['theme_motif'],
            'message' => $message,
            'status' => $status,
            'total_amount' => $estimate['amount'] ?? null,
            'form_data' => $formData,
        ]);

        $this->backdate($inquiry, $date);

        $this->command?->info(
            "Seeded {$booking['name']} — {$booking['venue']}, {$date} {$booking['time']} ({$inquiry->tracking_code})."
        );
    }

    /**
     * The PDF has no submission timestamps, so the booking is dated one month
     * before the event, capped at yesterday so a 2027 event is not "placed" in
     * the future. Both admin lists sort by created_at, so this keeps the rows
     * in a believable order instead of stacking them all at the top.
     */
    private function backdate(Inquiry $inquiry, string $date): void
    {
        $latest = Carbon::now()->subDay()->setTime(10, 0);
        $timestamp = Carbon::parse($date)->subDays(30)->setTime(10, 0);

        if ($timestamp->greaterThan($latest)) {
            $timestamp = $latest;
        }

        DB::table('inquiry')
            ->where('inquiry_id', $inquiry->inquiry_id)
            ->update(['created_at' => $timestamp]);

        DB::table('reservation')
            ->where('inquiry_id', $inquiry->inquiry_id)
            ->update(['created_at' => $timestamp]);

        $inquiry->created_at = $timestamp;
    }

    /**
     * The same estimate the reservation form would have stored, or null when
     * the venue has no configured pricing yet.
     *
     * @return array{rate_id: int, venue: string, label: string, period: ?string, amount: string}|null
     */
    private function priceEstimate(string $venue, ?string $period, ?string $rateLabel): ?array
    {
        $pricing = app(VenuePricingService::class);
        $options = $pricing->options($venue, $period);

        if ($options->isEmpty()) {
            return null;
        }

        $rate = $rateLabel !== null
            ? $options->first(
                fn ($option) => mb_strtolower(trim((string) $option->label)) === mb_strtolower(trim($rateLabel))
            )
            : null;

        $rate ??= $options->first();

        try {
            return $pricing->estimate($venue, $period, $rate->id);
        } catch (\Throwable $e) {
            $this->command?->warn("No price estimate for {$venue}: {$e->getMessage()}");

            return null;
        }
    }
}
