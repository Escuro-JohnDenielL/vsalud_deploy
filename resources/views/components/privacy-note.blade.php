{{--
    Informational privacy line for read-only pages that do not store anything.

    Forms that collect personal data use <x-data-privacy-consent>, whose
    unchecked-by-default checkbox is enforced on the server. This component is
    only for places where nothing is stored (standalone notes, static pages), so
    it must never be used as the only consent mechanism on a form.
--}}
@props(['text' => 'We collect your personal data to process your request.'])

<p {{ $attributes->merge(['class' => 'vs-privacy-note']) }}>
    {{ $text }}
    <a href="{{ route('patron.privacy') }}" target="_blank" rel="noopener noreferrer">Read the full Data Privacy Notice</a>.
</p>
