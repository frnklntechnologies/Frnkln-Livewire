<?php

use Plugins\MediaManager\Services\SvgSanitizerService;

test('svg sanitizer strips script tags and nested payloads', function () {
    $sanitizer = new SvgSanitizerService;

    $payload = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert("xss")</script><rect width="100" height="100"/></svg>';
    $sanitized = $sanitizer->sanitizeString($payload);

    expect($sanitized)->not->toContain('<script>')
        ->and($sanitized)->not->toContain('alert(')
        ->and($sanitized)->toContain('<rect');
});

test('svg sanitizer strips inline on-event handlers including compact syntax', function () {
    $sanitizer = new SvgSanitizerService;

    $payload1 = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><circle r="10"/></svg>';
    $sanitized1 = $sanitizer->sanitizeString($payload1);
    expect($sanitized1)->not->toContain('onload')
        ->and($sanitized1)->not->toContain('alert(1)');

    $payload2 = '<svg xmlns="http://www.w3.org/2000/svg"><svg/onload=alert(document.domain)></svg></svg>';
    $sanitized2 = $sanitizer->sanitizeString($payload2);
    expect($sanitized2)->not->toContain('onload')
        ->and($sanitized2)->not->toContain('alert(');
});

test('svg sanitizer strips javascript href schemes and encoded entities', function () {
    $sanitizer = new SvgSanitizerService;

    $payload = '<svg xmlns="http://www.w3.org/2000/svg"><a href="javascript:alert(1)"><text>Click</text></a></svg>';
    $sanitized = $sanitizer->sanitizeString($payload);

    expect($sanitized)->not->toContain('javascript:');
});

test('svg sanitizer strips foreignObject and external entities', function () {
    $sanitizer = new SvgSanitizerService;

    $payload = '<!DOCTYPE svg [ <!ENTITY xxe SYSTEM "file:///etc/passwd"> ]><svg xmlns="http://www.w3.org/2000/svg"><foreignObject><body><script>alert(1)</script></body></foreignObject></svg>';
    $sanitized = $sanitizer->sanitizeString($payload);

    expect($sanitized)->not->toContain('<!DOCTYPE')
        ->and($sanitized)->not->toContain('<!ENTITY')
        ->and($sanitized)->not->toContain('foreignObject')
        ->and($sanitized)->not->toContain('<script>');
});
