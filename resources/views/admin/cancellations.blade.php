@extends('layouts.admin')

@section('title', 'Cancellation Requests')

@push('styles')
    @vite('resources/css/admin/cancellations.css')
@endpush

@section('content')
    <div class="vs-page vs-admin-cancellations">
        <x-ui.page-header title="Cancellation Requests" subtitle="Review and manage patron cancellation requests.">
            <x-slot:action>
                <x-ui.page-info id="cancellationsInfo" title="How cancellation requests are reviewed">
                    <ol>
                        <li>Each row is one patron request and the booking it belongs to.</li>
                        <li>Approve needs a reason. The reservation and its inquiry are marked Cancelled, and the patron gets an email.</li>
                        <li>Deny needs a reason. The booking stays as it is, and the patron gets an email.</li>
                        <li>Approving can offer the freed date to the next person on the waitlist automatically.</li>
                        <li>A request that was already approved or denied cannot be processed again.</li>
                    </ol>
                </x-ui.page-info>
            </x-slot:action>
        </x-ui.page-header>

        <x-ui.table-search
            :action="route('admin.cancellations')"
            :value="$search"
            label="Search requests"
            placeholder="Name, email, or reservation code"
            input-id="cancellationSearch" />

        <div class="vs-table-frame">
            <div class="vs-table-wrap" role="region" tabindex="0" aria-label="Cancellation requests table">
                <table class="vs-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Patron</th>
                            <th>Reservation Code</th>
                            <th>Date</th>
                            <th>Venue</th>
                            <th>Reason</th>
                            <th>Refund</th>
                            <th>Status</th>
                            <th>Requested</th>
                            <th>Processed by</th>
                            <th class="vs-cell-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requests as $req)
                            <tr class="vs-table__row">
                                <td class="vs-cell-nowrap">#{{ $req->id }}</td>
                                <td>
                                    {{ $req->reservation->patron->name ?? 'None' }}
                                    <br><small class="vs-none">{{ $req->patron_email ?? 'None' }}</small>
                                </td>
                                <td class="vs-cell-nowrap">{{ $req->reservation->inquiry->tracking_code ?? $req->reservation->reserve_id ?? 'None' }}</td>
                                <td class="vs-cell-nowrap">{{ vs_datetime($req->reservation->date ?? null) }}</td>
                                <td>{{ $req->reservation->venue ?? 'None' }}</td>
                                <td>
                                    @php($reason = $req->reason)
                                    @if ($reason && \Illuminate\Support\Str::length($reason) > 60)
                                        <details class="vs-reason">
                                            <summary class="vs-reason__summary">{{ \Illuminate\Support\Str::limit($reason, 60) }}</summary>
                                            <p class="vs-reason__full">{{ $reason }}</p>
                                        </details>
                                    @else
                                        {{ $reason ?: 'None' }}
                                    @endif
                                </td>
                                <td class="vs-cell-nowrap">
                                    @php($refundDecision = $req->status === 'approved'
                                        ? ($req->refund_decision ?? $req->refund_eligible)
                                        : $req->refund_eligible)
                                    @if ($refundDecision === null)
                                        <span class="vs-none">Not evaluated</span>
                                    @else
                                        <x-ui.badge :variant="$refundDecision ? 'success' : 'danger'">
                                            {{ $refundDecision ? 'Refundable' : 'Non-refundable' }}
                                        </x-ui.badge>
                                        @if ($refundDecision && $req->refund_amount)
                                            <br><small>₱{{ number_format((float) $req->refund_amount, 2) }}</small>
                                        @endif
                                        @if ($req->refund_override)
                                            <br><small class="vs-none">Overridden by admin</small>
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    @if($req->status === 'pending')
                                        <x-ui.badge variant="warning">Pending</x-ui.badge>
                                    @elseif($req->status === 'approved')
                                        <x-ui.badge variant="success">Approved</x-ui.badge>
                                    @elseif($req->status === 'denied')
                                        <x-ui.badge variant="danger">Denied</x-ui.badge>
                                    @else
                                        <span class="vs-none">None</span>
                                    @endif
                                </td>
                                <td class="vs-cell-nowrap">{{ vs_datetime($req->created_at) }}</td>
                                <td>
                                    @if($req->status === 'pending')
                                        <span class="vs-none">None</span>
                                    @else
                                        {{ $req->admin?->name ?? 'None' }}
                                        @if($req->admin_note)
                                            <br><small class="vs-none">{{ \Illuminate\Support\Str::limit($req->admin_note, 60) }}</small>
                                        @endif
                                    @endif
                                </td>
                                <td class="vs-cell-actions">
                                    @if($req->status === 'pending')
                                        <x-ui.row-actions>
                                            <x-slot:view>
                                                <button type="button" class="vs-row-actions__view btn-approve"
                                                    data-request-id="{{ $req->id }}"
                                                    data-refund-eligible="{{ $req->refund_eligible === null ? '' : ($req->refund_eligible ? '1' : '0') }}"
                                                    data-refund-amount="{{ $req->refund_amount !== null ? number_format((float) $req->refund_amount, 2) : '' }}"
                                                    data-refund-version="{{ $req->refund_policy_version ?? '' }}">Approve</button>
                                            </x-slot:view>
                                            <x-slot:menu>
                                                <button type="button" class="vs-overflow__item vs-overflow__item--danger btn-deny"
                                                    data-request-id="{{ $req->id }}">Deny</button>
                                            </x-slot:menu>
                                        </x-ui.row-actions>
                                    @else
                                        <span class="vs-none">None</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <x-ui.empty-row :colspan="11" message="No cancellation requests found." />
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $requests->links() }}
    </div>

    {{-- Approve Modal --}}
    <div id="approveModal" class="modal">
        <div class="modal-content">
            <button type="button" class="close-btn" aria-label="Close" onclick="closeModal('approveModal')"><span aria-hidden="true">&times;</span></button>
            <h3>Approve Cancellation</h3>
            <p style="font-size: 14px; margin: 12px 0;">The reservation will be cancelled and the patron will be notified.</p>
            <form id="approveForm">
                @csrf
                <input type="hidden" id="approveRequestId" name="request_id" />

                <div class="form-group">
                    <label for="approveRefundDecision">Refund decision</label>
                    <p id="approveRefundSummary" class="vs-none" style="margin: 4px 0 8px; font-size: 13px;">Not evaluated.</p>
                    <select id="approveRefundDecision" name="refund_decision" class="vs-form-control">
                        <option value="policy">Follow the policy determination</option>
                        <option value="refund">Refund the payment</option>
                        <option value="no_refund">Do not refund</option>
                    </select>
                </div>

                <div class="form-group" id="approvePaymentsWrapper" hidden>
                    <label>Pending payments</label>
                    <p class="vs-none" style="margin: 4px 0 8px; font-size: 13px;">
                        This booking still has receipts waiting for review. Choose what happens to each one.
                        Nothing is voided unless you choose it.
                    </p>
                    <div id="approvePayments"></div>
                </div>

                <div class="form-group">
                    <label for="approveNote">Admin Note (required, included in email):</label>
                    <textarea id="approveNote" name="admin_note" rows="3" placeholder="Why is this cancellation being approved?" required minlength="5"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="admin-btn admin-btn-ghost" onclick="closeModal('approveModal')">Cancel</button>
                    <button type="submit" class="admin-btn admin-btn-primary">Confirm Approve</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Deny Modal --}}
    <div id="denyModal" class="modal">
        <div class="modal-content">
            <button type="button" class="close-btn" aria-label="Close" onclick="closeModal('denyModal')"><span aria-hidden="true">&times;</span></button>
            <h3>Deny Cancellation</h3>
            <p style="font-size: 14px; margin: 12px 0;">The patron will be notified that their request was denied.</p>
            <form id="denyForm">
                @csrf
                <input type="hidden" id="denyRequestId" name="request_id" />
                <div class="form-group">
                    <label for="denyNote">Reason for Denial (required, included in email):</label>
                    <textarea id="denyNote" name="admin_note" rows="3" placeholder="Explain why the request was denied..." required minlength="5"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="admin-btn admin-btn-ghost" onclick="closeModal('denyModal')">Cancel</button>
                    <button type="submit" class="admin-btn admin-btn-danger">Confirm Deny</button>
                </div>
            </form>
        </div>
    </div>

@endsection

@push('scripts')
    @vite('resources/js/admin/cancellations.js')
@endpush
