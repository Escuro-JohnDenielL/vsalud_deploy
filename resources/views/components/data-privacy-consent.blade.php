{{--
    Data Privacy Act consent block for a patron form that collects personal data.

    Renders the notice summary and an UNCHECKED-BY-DEFAULT checkbox. The
    `required` attribute stops a browser submission until it is ticked, and the
    server checks the same flag again (App\Support\ConsentGate::accepted*), so a
    disabled client cannot bypass it.

    `$form` is one of App\Support\ConsentNotice::FORM_*; `$id` is only used to
    give multiple checkboxes on one page their own DOM id.
--}}
@props(['form', 'id' => 'dataPrivacyConsent'])

@php
    $noticeKey = (string) $form;
    $noticeVersion = \App\Support\ConsentNotice::version();
    $noticeEffective = \App\Support\ConsentNotice::effectiveDate();
    $consentField = \App\Support\ConsentGate::FIELD;
@endphp

<div class="vs-consent">
    <details class="vs-consent__notice">
        <summary class="vs-consent__toggle">Data Privacy Act notice — read before you submit</summary>
        <div class="vs-consent__body">
            <p class="vs-consent__heading">Why we need it</p>
            <p>{{ \App\Support\ConsentNotice::purpose($noticeKey) }}</p>

            <p class="vs-consent__heading">What we collect</p>
            <ul>
                @foreach (\App\Support\ConsentNotice::dataCollected() as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>

            <p><strong>How it is stored and used:</strong> {{ \App\Support\ConsentNotice::storage() }}</p>
            <p><strong>Who can access it:</strong> {{ \App\Support\ConsentNotice::access() }}</p>
            <p><strong>How long we keep it:</strong> {{ \App\Support\ConsentNotice::retention() }}</p>

            <p class="vs-consent__meta">
                <a href="{{ route('patron.privacy') }}" target="_blank" rel="noopener noreferrer">Read the full Data Privacy Notice</a>
                · Version {{ $noticeVersion }}@if ($noticeEffective !== '') · effective {{ $noticeEffective }}@endif
            </p>
        </div>
    </details>

    <label class="vs-consent__check" for="{{ $id }}">
        <input type="checkbox" id="{{ $id }}" name="{{ $consentField }}" value="1" required>
        <span>I have read and agree to the Data Privacy Notice (version {{ $noticeVersion }}): what data is collected, why, how it is stored and used, who can access it, and how long it is kept.</span>
    </label>

    <input type="hidden" name="{{ \App\Support\ConsentGate::VERSION_FIELD }}" value="{{ $noticeVersion }}">

    @error($consentField)
        <p class="vs-consent__error" role="alert">{{ $message }}</p>
    @enderror
</div>

@once
    @push('styles')
        <style>
            .vs-consent { margin: 18px 0; padding: 14px 16px; border: 1px solid var(--color-border, #d6d6d6); border-radius: var(--radius-sm, 8px); background: #f8faf9; font-size: 13px; line-height: 1.5; text-align: left; }
            .vs-consent__toggle { cursor: pointer; font-weight: 600; color: var(--color-text, #1f2933); }
            .vs-consent__body { margin-top: 10px; }
            .vs-consent__body p { margin: 0 0 8px; }
            .vs-consent__body ul { margin: 0 0 8px; padding-left: 20px; }
            .vs-consent__heading { font-weight: 600; margin-top: 10px !important; }
            .vs-consent__meta { color: #4b5563; }
            .vs-consent__check { display: flex; align-items: flex-start; gap: 10px; margin-top: 12px; font-weight: 400 !important; cursor: pointer; }
            .vs-consent__check input { margin-top: 3px; flex: 0 0 auto; width: 16px; height: 16px; }
            .vs-consent__error { color: #dc3545; margin: 8px 0 0; font-weight: 600; }
        </style>
    @endpush
@endonce
