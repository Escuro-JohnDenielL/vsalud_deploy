@extends('layouts.patron')

@section('title', 'Data Privacy Notice | Villa Salud Catering')
@section('meta_description', 'How Villa Salud Catering collects, uses, protects and retains your personal information under the Data Privacy Act of 2012.')

@push('styles')
    @vite('resources/css/patron/privacy.css')
@endpush

@section('content')
    @php
        $contactEmail = config('villasalud.contact.email');
        $contactPhone = config('villasalud.contact.phone');
    @endphp

    <div class="vs-page privacy-page">
        <x-ui.page-header
            title="Data Privacy Notice"
            subtitle="Republic Act No. 10173 · Data Privacy Act of 2012" />

        {{-- Informational page. The notice is shown next to, and linked from, the
             forms that collect personal data; browsing pages stay unobstructed. --}}
        <article class="privacy-document">
            <p>
                Welcome to <strong>Villa Salud Catering</strong>. We value your privacy and are
                committed to protecting your personal information in accordance with the
                <strong>Data Privacy Act of 2012 (Republic Act No. 10173)</strong> and its
                Implementing Rules and Regulations.
            </p>
            <p class="privacy-document__meta">
                Notice version <strong>{{ \App\Support\ConsentNotice::version() }}</strong>
                @php($noticeEffective = \App\Support\ConsentNotice::effectiveDate())
                @if ($noticeEffective !== '')
                    &middot; effective {{ $noticeEffective }}
                @endif
            </p>

            <h2>When this notice applies</h2>
            <p>
                This notice covers the personal information you enter in the forms of this system:
                making a reservation, joining a waitlist, submitting a payment receipt, requesting a
                cancellation, sending feedback, and looking up a booking. Simply browsing packages,
                venue photos, rates, and guidelines does not collect personal information.
            </p>

            <h2>What we collect</h2>
            <p>
                When you submit a form on this system, we collect only what that form asks for:
            </p>
            <ul>
                @foreach (\App\Support\ConsentNotice::dataCollected() as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>

            <h2>Why we collect it</h2>
            <p>Every form states its purpose next to the consent checkbox. In summary:</p>
            <ul>
                @foreach (\App\Support\ConsentNotice::knownForms() as $formKey)
                    <li>
                        <strong>{{ \App\Support\ConsentNotice::label($formKey) }}:</strong>
                        {{ lcfirst(\App\Support\ConsentNotice::purpose($formKey)) }}
                    </li>
                @endforeach
            </ul>

            <h2>How it is stored and used</h2>
            <p>{{ \App\Support\ConsentNotice::storage() }}</p>

            <h2>Who can access it</h2>
            <p>{{ \App\Support\ConsentNotice::access() }}</p>

            <h2>How long we keep it</h2>
            <p>{{ \App\Support\ConsentNotice::retention() }}</p>
            <p>
                Each consent is recorded with the date and time it was given, the notice version
                shown, and the IP address and browser user-agent of the device that gave it. After
                the retention period the consent record is deleted.
            </p>

            <h2>Your rights</h2>
            <p>Under the Data Privacy Act, you have the right to:</p>
            <ul>
                <li>be informed of how your personal data is collected and used;</li>
                <li>access the personal data we hold about you;</li>
                <li>object to its processing or withdraw your consent;</li>
                <li>correct inaccurate or incomplete personal data;</li>
                <li>request the deletion or blocking of your personal data; and</li>
                <li>file a complaint with the National Privacy Commission.</li>
            </ul>
            <p>
                For any privacy-related concern, you may contact our office or data protection officer.
            </p>

            <div class="privacy-document__contact">
                <h2 class="privacy-document__contact-title">Contact us</h2>
                <p class="privacy-document__meta">
                    Villa Salud Catering Services
                    @if ($contactEmail)
                        &middot; <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                    @endif
                    @if ($contactPhone)
                        &middot; {{ $contactPhone }}
                    @endif
                </p>
                <p class="privacy-document__meta">
                    Full office details are listed in our
                    <a href="{{ route('patron.guidelines') }}">Guidelines</a> page.
                </p>
            </div>
        </article>
    </div>
@endsection
