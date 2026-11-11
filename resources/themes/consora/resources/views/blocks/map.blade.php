@use('Themes\Consora\Support\Consora')

@php
    $address = trim((string) ($props['address'] ?? ''));
    $customUrl = trim((string) ($props['mapUrl'] ?? ''));
    // Only Google Maps embeds are allowed in the iframe; anything else falls back to the address search.
    $embedUrl = preg_match('#^https://(www\.)?google\.[a-z.]+/maps/embed#i', $customUrl)
        ? $customUrl
        : ($address !== '' ? 'https://www.google.com/maps?q='.urlencode($address).'&output=embed' : null);
    $openUrl = $address !== '' ? 'https://www.google.com/maps/search/?api=1&query='.urlencode($address) : 'https://www.google.com/maps';
@endphp

@if($embedUrl)
    <div class="tp-contact-map-area">
        <div class="tp-contact-map-content p-relative">
            <iframe src="{{ $embedUrl }}" width="600" height="450" style="border:0;" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="{{ $address }}"></iframe>
            <div class="tp-contact-map-icon">
                <a target="_blank" rel="noopener" href="{{ $openUrl }}" aria-label="{{ $address }}">
                    <span>{!! Consora::icon('location', 26) !!}</span>
                </a>
            </div>
        </div>
    </div>
@endif
