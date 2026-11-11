@props([
    'color' => 'currentColor',
    'class' => '',
    'animated' => true,
    'isOn' => false,
])

@php
$rootClasses = trim('app-logo-fx ' . ($isOn ? 'is-on ' : '') . (!$animated ? 'is-static ' : '') . $class);
@endphp

<svg
    viewBox="0 0 321 294"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    {{ $attributes->merge(['class' => $rootClasses]) }}
>
    <defs>
        <path id="app-logo-l1" d="M0.000221093 0H256.8C279.272 0 290.508 0 299.091 4.36965C306.641 8.2133 312.78 14.3464 316.627 21.89C321 30.4659 321 41.6924 321 64.1455V80.1818H64.2002C41.7281 80.1818 30.492 80.1818 21.9088 75.8122C14.3588 71.9685 8.2205 65.8354 4.37358 58.2918C0.000220828 49.7159 0.000221093 38.4894 0.000221093 16.0364V0Z" />
        <path id="app-logo-l2" d="M0.000221093 187.091H256.8C279.272 187.091 290.508 187.091 299.091 182.721C306.641 178.878 312.78 172.744 316.627 165.201C321 156.625 321 145.398 321 122.945V106.909H64.2002C41.7281 106.909 30.492 106.909 21.9088 111.279C14.3588 115.122 8.2205 121.256 4.37358 128.799C0.000220828 137.375 0.000221093 148.602 0.000221093 171.055V187.091Z" />
        <path id="app-logo-l3" d="M0 213.818H131.967C154.439 213.818 165.675 213.818 174.258 218.188C181.808 222.031 187.946 228.165 191.793 235.708C196.167 244.284 196.167 255.511 196.167 277.964V294H64.2C41.7279 294 30.4918 294 21.9086 289.63C14.3586 285.787 8.22028 279.654 4.37336 272.11C1.86016e-06 263.534 0 252.308 0 229.855V213.818Z" />
        <clipPath id="app-logo-wide">
            <rect width="321" height="294" />
        </clipPath>
        <clipPath id="app-logo-short">
            <rect y="213" width="196.167" height="81" />
        </clipPath>
    </defs>
    <g fill="{{ $color }}">
        <g clip-path="url(#app-logo-wide)">
            <g class="app-logo-rail app-logo-rail--1">
                <use href="#app-logo-l1" />
                @if($animated)
                    <use class="app-logo-ghost" href="#app-logo-l1" />
                @endif
            </g>
            <g class="app-logo-rail app-logo-rail--2">
                <use href="#app-logo-l2" />
                @if($animated)
                    <use class="app-logo-ghost" href="#app-logo-l2" />
                @endif
            </g>
        </g>
        <g clip-path="url(#app-logo-short)">
            <g class="app-logo-rail app-logo-rail--3">
                <use href="#app-logo-l3" />
                @if($animated)
                    <use class="app-logo-ghost" href="#app-logo-l3" />
                @endif
            </g>
        </g>
    </g>
</svg>
