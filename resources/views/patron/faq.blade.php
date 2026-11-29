@extends('layouts.patron')

@section('title', 'FAQs | Villa Salud Catering')
@section('meta_description', 'Answers about Villa I and Villa II capacity, booking, payments, LED walls, pets and venue rental at Villa Salud Catering in Taguig.')

@push('styles')
    @vite('resources/css/patron/faq.css')
@endpush

@section('content')
@php
    $faqs = [
        [
            'question' => 'What is the difference between Villa I and Villa II?',
            'answer' => 'The only difference between the two venues is capacity. Villa I can accommodate up to 200 guests, while Villa II can accommodate up to 300 guests.',
        ],
        [
            'question' => 'Our theme is mostly white and pastel, and we want it simple but elegant. Which venue do you recommend?',
            'answer' => 'We highly recommend Villa II if your theme is elegant white and crystal, since this venue has a built-in crystal chandelier and mirror carpet. Book this villa and we can upgrade your chairs to ghost chairs at no extra charge!',
        ],
        [
            'question' => 'Do you have a private swimming pool for rent?',
            'answer' => 'Yes! Our private pool is good for 50 guests. Send us an email at villasaludcateringservices@gmail.com for a quotation and packages.',
        ],
        [
            'question' => 'Do you have an accredited coordinator?',
            'answer' => 'Yes! Our accredited coordinator team is The Events by Design (TED), owned by Ms. Rhose and Sir Cris. You can send them an email for packages and more details.',
        ],
        [
            'question' => 'Do you offer venue rental only, with a caterer from a different supplier?',
            'answer' => 'Yes! We also offer venue rental only, except for the whole month of December.',
        ],
        [
            'question' => 'How do we book your catering services and events place?',
            'answer' => 'You can email us at villasaludcateringservices@gmail.com and our reservation team will assist you. We highly suggest dropping by our office so our account executive can discuss the package and show you the venue before you book.',
        ],
        [
            'question' => 'What are your office hours?',
            'answer' => 'Our office is open daily except holidays from 9:00 AM to 6:00 PM. For an ocular visit, please contact us first to check whether the venue is available.',
        ],
        [
            'question' => 'Do you have an in-house LED wall supplier?',
            'answer' => 'Yes! Our LED wall is Php 15,000.00 for a 9 x 12 ft setup. This rate is exclusive to Villa Salud Events Place.',
        ],
        [
            'question' => 'Are pets allowed in your venue?',
            'answer' => 'Yes! Just make sure to inform your account executive that you will bring your fur babies so they can give you the waiver covering the rules and regulations for pets in our facility.',
        ],
        [
            'question' => 'Do you accept wedding ceremonies, including Christian weddings, inside Villa Salud Events Place?',
            'answer' => 'Yes! Our clients have two options. Option 1: the ceremony is held at Villa I while the reception is at Villa II. Option 2: the ceremony and reception are held in one venue, either Villa I or Villa II.',
        ],
        [
            'question' => 'Where are your office and events place located?',
            'answer' => 'We are located at 229 Manuel L. Quezon St., Purok 3, New Lower Bicutan, Taguig City. Our Waze and Google Maps pin is Villa Salud Catering.',
        ],
        [
            'question' => 'Do you offer floral arrangements for the wedding entourage?',
            'answer' => 'Yes! Send us an email at villasaludcateringservices@gmail.com for a quotation.',
        ],
        [
            'question' => 'What occasions and events do you cater?',
            'answer' => 'We cater all occasions, including weddings, debuts, anniversaries, gender reveal parties, kiddie parties, adult parties, seminars, conferences and corporate events.',
        ],
        [
            'question' => 'Do you have mobile bar services?',
            'answer' => 'Yes! Send us an email at villasaludcateringservices@gmail.com for a quotation and packages.',
        ],
    ];
@endphp

<div class="faq-container">
    <h1 class="faq-container__title">Frequently Asked Questions</h1>

    @foreach ($faqs as $index => $faq)
        @php
            $answerId = 'faq-answer-' . ($index + 1);
            $questionId = 'faq-question-' . ($index + 1);
        @endphp
        <div class="faq">
            <button class="faq-question" type="button" id="{{ $questionId }}"
                    aria-expanded="false" aria-controls="{{ $answerId }}">
                <span>{{ $faq['question'] }}</span>
                <span class="arrow" aria-hidden="true">&#9660;</span>
            </button>
            <div class="faq-answer" id="{{ $answerId }}" role="region" aria-labelledby="{{ $questionId }}">
                {{ $faq['answer'] }}
            </div>
        </div>
    @endforeach
</div>
@endsection

@push('scripts')
    @vite('resources/js/patron/faq.js')
@endpush