@extends('layouts.admin')

@section('title', 'Reservations')

@push('styles')
    @vite('resources/css/admin/reservations.css')
@endpush

@section('content')
    @php
        $canManage = $capabilities['manage'];
        $canInquiry = $capabilities['inquiry'];
    @endphp

    <div class="vs-page vs-admin-reservations">
        <x-ui.page-header title="Reservations" subtitle="Every booking request, from the first inquiry to the completed event.">
            <x-slot:action>
                <x-ui.page-info id="reservationsInfo" title="How the reservations panel works">
                    <ol>
                        <li>One row is one booking request. The stage is worked out from the request, its reservation and its approved payments; nothing is stored twice.</li>
                        <li>Inquiry → In Progress → Confirmed → Pencil Booked → Booked → Completed. Cancelled and Refunded close the record.</li>
                        <li>Confirm reservation creates the reservation and checks the venue slot and the daily cap first. A missing AM/PM period is asked for before confirming.</li>
                        <li>Pencil Booked means a down payment was received and approved but the agreed total is not covered yet. Booked means the approved payments cover the agreed total in full. A down payment never lands in Confirmed.</li>
                        <li>Cancelling a reservation also cancels its inquiry. Deleting a reservation leaves the inquiry behind and the row shows Reservation removed.</li>
                        <li>View opens the record: details, payments, cancellation, consent and the full activity history.</li>
                        <li>Export CSV downloads the current filter. The export is written to the audit trail.</li>
                    </ol>
                </x-ui.page-info>
            </x-slot:action>
        </x-ui.page-header>

        <form class="vs-reservations-filters" method="GET" action="{{ route('admin.reservations.index') }}" role="search">
            <div class="vs-reservations-filters__field vs-reservations-filters__field--wide">
                <label for="reservationSearch">Search</label>
                <input type="search" id="reservationSearch" name="search" value="{{ $filters['search'] }}"
                    placeholder="Name, email, contact, code, venue or event type">
            </div>
            <div class="vs-reservations-filters__field">
                <label for="reservationStage">Stage</label>
                <select id="reservationStage" name="stage">
                    <option value="">All stages</option>
                    @foreach (\App\Support\ReservationStage::LABELS as $value => $label)
                        <option value="{{ $value }}" @selected($filters['stage'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="vs-reservations-filters__field">
                <label for="reservationFrom">Event from</label>
                <input type="date" id="reservationFrom" name="from" value="{{ $filters['from'] }}">
            </div>
            <div class="vs-reservations-filters__field">
                <label for="reservationTo">Event to</label>
                <input type="date" id="reservationTo" name="to" value="{{ $filters['to'] }}">
            </div>
            <div class="vs-reservations-filters__actions">
                <button type="submit" class="admin-btn admin-btn-primary">Apply</button>
                <a href="{{ route('admin.reservations.index') }}" class="admin-btn admin-btn-ghost">Reset</a>
                @if ($canManage)
                    <a href="{{ route('admin.reservations.export', array_filter($filters, fn ($value) => $value !== '')) }}"
                        class="admin-btn admin-btn-ghost">Export CSV</a>
                @endif
            </div>
        </form>

        <div class="vs-table-frame">
            <div class="vs-table-wrap" role="region" tabindex="0" aria-label="Reservations table">
                <table class="vs-table vs-reservations-table">
                    <thead>
                        <tr>
                            <th>Patron</th>
                            <th>Code</th>
                            <th>Event</th>
                            <th>Venue</th>
                            <th>Stage</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th class="vs-cell-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $record)
                            @php
                                $reservation = $record->reservation;
                                $stage = (string) $record->stage;
                                $stageLabel = \App\Support\ReservationStage::label($stage);
                                $stageVariant = \App\Support\ReservationStage::variant($stage);
                                $paid = bcadd((string) $record->approved_paid, '0', 2);
                                $total = $reservation?->total_amount;
                                $name = $record->patron->name ?? 'None';
                                $email = $record->patron->email ?? 'None';
                                $contact = $record->patron->contact_number ?? 'None';
                                $venue = $record->venue === 'Others' ? ($record->other_venue ?: 'Others') : $record->venue;
                                $eventType = $record->event_type === 'Others' ? ($record->other_event_type ?: 'Others') : $record->event_type;
                                $confirmLabel = $stage === \App\Support\ReservationStage::RESERVATION_REMOVED
                                    ? 'Completed (no reservation)'
                                    : 'Confirm reservation';
                            @endphp
                            <tr class="vs-table__row" data-inquiry-id="{{ $record->inquiry_id }}">
                                <td>
                                    <strong>{{ $name }}</strong>
                                    <br><span class="vs-cell-truncate vs-none" title="{{ $email }}">{{ $email }}</span>
                                    <br><span class="vs-none">{{ $contact }}</span>
                                </td>
                                <td class="vs-cell-nowrap"><strong>{{ $record->tracking_code ?? 'None' }}</strong></td>
                                <td class="vs-cell-nowrap">
                                    {{ $record->date ? vs_date($record->date) : 'None' }}
                                    <br><span class="vs-none">{{ $record->time ? vs_time($record->time) : 'None' }}</span>
                                </td>
                                <td>
                                    {{ $venue ?: 'None' }}
                                    <br><span class="vs-none">{{ $eventType ?: 'None' }}</span>
                                </td>
                                <td>
                                    <x-ui.badge :variant="$stageVariant">{{ $stageLabel }}</x-ui.badge>
                                </td>
                                <td class="vs-cell-nowrap">
                                    @if ($reservation)
                                        ₱{{ number_format((float) $paid, 2) }}
                                        <span class="vs-none">/ {{ $total === null ? 'no total' : '₱' . number_format((float) $total, 2) }}</span>
                                    @else
                                        <span class="vs-none">None</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($reservation && $canManage)
                                        <select class="vs-form-control vs-reservations-status" data-mode="reservation"
                                            data-reserve-id="{{ $reservation->reserve_id }}"
                                            data-inquiry-id="{{ $record->inquiry_id }}"
                                            aria-label="Status for {{ $name }}">
                                            <option value="active" @selected($reservation->status === 'active')>Active</option>
                                            <option value="completed" @selected($reservation->status === 'completed')>Completed</option>
                                            <option value="cancelled" @selected($reservation->status === 'cancelled')>Cancelled</option>
                                        </select>
                                    @elseif (! $reservation && $canInquiry)
                                        <select class="vs-form-control vs-reservations-status" data-mode="inquiry"
                                            data-inquiry-id="{{ $record->inquiry_id }}"
                                            aria-label="Status for {{ $name }}">
                                            <option value="Pending" @selected($record->status === 'Pending')>Inquiry</option>
                                            <option value="In Progress" @selected($record->status === 'In Progress')>In Progress</option>
                                            <option value="Completed" @selected($record->status === 'Completed')>{{ $confirmLabel }}</option>
                                            <option value="Cancelled" @selected($record->status === 'Cancelled')>Cancelled</option>
                                        </select>
                                    @else
                                        <span class="vs-none">{{ $reservation ? ucfirst($reservation->status) : $record->status }}</span>
                                    @endif
                                </td>
                                <td class="vs-cell-actions">
                                    <x-ui.row-actions>
                                        <x-slot:view>
                                            <button type="button" class="vs-row-actions__view js-open-record"
                                                data-inquiry-id="{{ $record->inquiry_id }}">View</button>
                                        </x-slot:view>
                                        <x-slot:menu>
                                            @if ($canInquiry && $email !== 'None')
                                                <button type="button" class="vs-overflow__item js-reply-record"
                                                    data-inquiry-id="{{ $record->inquiry_id }}"
                                                    data-email="{{ $email }}">Reply</button>
                                            @endif
                                            @if ($canManage && $reservation)
                                                <button type="button" class="vs-overflow__item js-ai-brief"
                                                    data-reserve-id="{{ $reservation->reserve_id }}">AI Event Brief</button>
                                                <div class="vs-overflow__separator"></div>
                                                <button type="button" class="vs-overflow__item vs-overflow__item--danger js-delete-reservation"
                                                    data-reserve-id="{{ $reservation->reserve_id }}"
                                                    data-code="{{ $record->tracking_code ?? 'None' }}">Delete reservation</button>
                                            @endif
                                        </x-slot:menu>
                                    </x-ui.row-actions>
                                </td>
                            </tr>
                        @empty
                            <x-ui.empty-row :colspan="8" message="No reservations match these filters." />
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $records->links() }}
    </div>

    {{-- Record drawer: details + the per-record history that replaces the old log view --}}
    <div id="recordDrawer" class="modal vs-record-drawer" role="dialog" aria-modal="true" aria-labelledby="recordDrawerTitle">
        <div class="modal-content vs-record-drawer__dialog">
            <button type="button" class="close-btn vs-modal__close" id="recordDrawerClose" aria-label="Close record">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
            <h2 id="recordDrawerTitle">Reservation record</h2>
            <div id="recordDrawerBody" class="vs-record-drawer__body">Loading…</div>
        </div>
    </div>

    {{-- Reply modal (inquiry action) --}}
    <div id="recordReplyModal" class="modal vs-modal">
        <div class="modal-content modal-lg vs-modal__dialog">
            <button type="button" class="close-btn vs-modal__close" id="recordReplyClose" aria-label="Close reply dialog">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
            <h2>Reply to Inquiry</h2>
            <p class="vs-reservations-copy">Send a response to the patron's inquiry.</p>

            <div class="vs-reservations-field">
                <label for="recordReplyMessage">Your message</label>
                <textarea id="recordReplyMessage" class="vs-form-control" rows="6" placeholder="Type your reply..."></textarea>
                <p id="recordReplyStatus" class="vs-reservations-note"></p>
            </div>

            <div class="modal-footer">
                <button type="button" id="recordReplyCancel" class="admin-btn admin-btn-ghost">Cancel</button>
                @if ($canInquiry)
                    <button id="recordDraftBtn" class="admin-btn admin-btn-ghost" type="button">
                        <span id="recordDraftLabel">AI Draft Reply</span>
                    </button>
                @endif
                <button id="recordReplySend" class="admin-btn admin-btn-primary">Send Reply</button>
            </div>
        </div>
    </div>

    {{-- Period picker: only when a confirmation has no AM/PM period to lock --}}
    <div id="recordPeriodModal" class="modal vs-modal" role="dialog" aria-modal="true" aria-labelledby="recordPeriodTitle">
        <div class="modal-content vs-modal__dialog">
            <h2 id="recordPeriodTitle">Select a Period</h2>
            <p class="vs-reservations-copy">This inquiry has no AM or PM period, so the venue cannot be reserved yet. Choose the period for this booking.</p>
            <div class="vs-reservations-field">
                <label for="recordPeriodSelect">Period</label>
                <select id="recordPeriodSelect" class="vs-form-control">
                    <option value="AM">AM</option>
                    <option value="PM">PM</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" id="recordPeriodCancel" class="admin-btn admin-btn-ghost">Cancel</button>
                <button type="button" id="recordPeriodConfirm" class="admin-btn admin-btn-primary">Confirm Reservation</button>
            </div>
        </div>
    </div>

    {{-- Delete confirmation --}}
    <div id="recordDeleteModal" class="modal vs-modal" role="dialog" aria-modal="true" aria-labelledby="recordDeleteTitle">
        <div class="modal-content modal-sm vs-modal__dialog">
            <button type="button" class="close-btn vs-modal__close" id="recordDeleteClose" aria-label="Close delete dialog">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
            <h2 id="recordDeleteTitle">Delete reservation</h2>
            <p id="recordDeleteMessage" class="vs-reservations-copy">Are you sure you want to delete this reservation?</p>
            <div class="modal-footer">
                <button type="button" id="recordDeleteCancel" class="admin-btn admin-btn-ghost">Cancel</button>
                <button type="button" id="recordDeleteConfirm" class="admin-btn admin-btn-danger">Delete</button>
            </div>
        </div>
    </div>

    @push('scripts')
        @vite('resources/js/admin/reservations.js')
    @endpush
@endsection
