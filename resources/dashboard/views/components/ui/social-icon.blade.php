@props([
    'provider' => '',
    'class' => 'h-4 w-4',
])

@php
    $key = strtolower(preg_replace('/[^a-z0-9]/', '', $provider));
@endphp

@if($key === 'google')
    <svg viewBox="0 0 268.152 273.883" xmlns:xlink="http://www.w3.org/1999/xlink" overflow="hidden" {{ $attributes->merge(['class' => $class]) }}>
        <defs>
            <linearGradient id="google-a"><stop offset="0" stop-color="#0fbc5c" /><stop offset="1" stop-color="#0cba65" /></linearGradient>
            <linearGradient id="google-g"><stop offset=".231" stop-color="#0fbc5f" /><stop offset=".312" stop-color="#0fbc5f" /><stop offset=".366" stop-color="#0fbc5e" /><stop offset=".458" stop-color="#0fbc5d" /><stop offset=".54" stop-color="#12bc58" /><stop offset=".699" stop-color="#28bf3c" /><stop offset=".771" stop-color="#38c02b" /><stop offset=".861" stop-color="#52c218" /><stop offset=".915" stop-color="#67c30f" /><stop offset="1" stop-color="#86c504" /></linearGradient>
            <linearGradient id="google-h"><stop offset=".142" stop-color="#1abd4d" /><stop offset=".248" stop-color="#6ec30d" /><stop offset=".312" stop-color="#8ac502" /><stop offset=".366" stop-color="#a2c600" /><stop offset=".446" stop-color="#c8c903" /><stop offset=".54" stop-color="#ebcb03" /><stop offset=".616" stop-color="#f7cd07" /><stop offset=".699" stop-color="#fdcd04" /><stop offset=".771" stop-color="#fdce05" /><stop offset=".861" stop-color="#ffce0a" /></linearGradient>
            <linearGradient id="google-f"><stop offset=".316" stop-color="#ff4c3c" /><stop offset=".604" stop-color="#ff692c" /><stop offset=".727" stop-color="#ff7825" /><stop offset=".885" stop-color="#ff8d1b" /><stop offset="1" stop-color="#ff9f13" /></linearGradient>
            <linearGradient id="google-b"><stop offset=".231" stop-color="#ff4541" /><stop offset=".312" stop-color="#ff4540" /><stop offset=".458" stop-color="#ff4640" /><stop offset=".54" stop-color="#ff473f" /><stop offset=".699" stop-color="#ff5138" /><stop offset=".771" stop-color="#ff5b33" /><stop offset=".861" stop-color="#ff6c29" /><stop offset="1" stop-color="#ff8c18" /></linearGradient>
            <linearGradient id="google-d"><stop offset=".408" stop-color="#fb4e5a" /><stop offset="1" stop-color="#ff4540" /></linearGradient>
            <linearGradient id="google-c"><stop offset=".132" stop-color="#0cba65" /><stop offset=".21" stop-color="#0bb86d" /><stop offset=".297" stop-color="#09b479" /><stop offset=".396" stop-color="#08ad93" /><stop offset=".477" stop-color="#0aa6a9" /><stop offset=".568" stop-color="#0d9cc6" /><stop offset=".667" stop-color="#1893dd" /><stop offset=".769" stop-color="#258bf1" /><stop offset=".859" stop-color="#3086ff" /></linearGradient>
            <linearGradient id="google-e"><stop offset=".366" stop-color="#ff4e3a" /><stop offset=".458" stop-color="#ff8a1b" /><stop offset=".54" stop-color="#ffa312" /><stop offset=".616" stop-color="#ffb60c" /><stop offset=".771" stop-color="#ffcd0a" /><stop offset=".861" stop-color="#fecf0a" /><stop offset=".915" stop-color="#fecf08" /><stop offset="1" stop-color="#fdcd01" /></linearGradient>
            <linearGradient xlink:href="#google-a" id="google-s" x1="219.7" x2="254.467" y1="329.535" y2="329.535" gradientUnits="userSpaceOnUse" />
            <radialGradient xlink:href="#google-b" id="google-m" cx="109.627" cy="135.862" r="71.46" fx="109.627" fy="135.862" gradientTransform="matrix(-1.93688 1.043 1.45573 2.55542 290.525 -400.634)" gradientUnits="userSpaceOnUse" />
            <radialGradient xlink:href="#google-c" id="google-n" cx="45.259" cy="279.274" r="71.46" fx="45.259" fy="279.274" gradientTransform="matrix(-3.5126 -4.45809 -1.69255 1.26062 870.8 191.554)" gradientUnits="userSpaceOnUse" />
            <radialGradient xlink:href="#google-d" id="google-l" cx="304.017" cy="118.009" r="47.854" fx="304.017" fy="118.009" gradientTransform="matrix(2.06435 0 0 2.59204 -297.679 -151.747)" gradientUnits="userSpaceOnUse" />
            <radialGradient xlink:href="#google-e" id="google-o" cx="181.001" cy="177.201" r="71.46" fx="181.001" fy="177.201" gradientTransform="matrix(-.24858 2.08314 2.96249 .33417 -255.146 -331.164)" gradientUnits="userSpaceOnUse" />
            <radialGradient xlink:href="#google-f" id="google-p" cx="207.673" cy="108.097" r="41.102" fx="207.673" fy="108.097" gradientTransform="matrix(-1.2492 1.34326 -3.89684 -3.4257 880.501 194.905)" gradientUnits="userSpaceOnUse" />
            <radialGradient xlink:href="#google-g" id="google-r" cx="109.627" cy="135.862" r="71.46" fx="109.627" fy="135.862" gradientTransform="matrix(-1.93688 -1.043 1.45573 -2.55542 290.525 838.683)" gradientUnits="userSpaceOnUse" />
            <radialGradient xlink:href="#google-h" id="google-j" cx="154.87" cy="145.969" r="71.46" fx="154.87" fy="145.969" gradientTransform="matrix(-.0814 -1.93722 2.92674 -.11625 -215.135 632.86)" gradientUnits="userSpaceOnUse" />
            <filter id="google-q" width="1.097" height="1.116" x="-.048" y="-.058" color-interpolation-filters="sRGB"><feGaussianBlur stdDeviation="1.701" /></filter>
            <filter id="google-k" width="1.033" height="1.02" x="-.017" y="-.01" color-interpolation-filters="sRGB"><feGaussianBlur stdDeviation=".242" /></filter>
            <clipPath id="google-i" clipPathUnits="userSpaceOnUse">
                <path d="M371.378 193.24H237.083v53.438h77.167c-1.241 7.563-4.026 15.003-8.105 21.786-4.674 7.773-10.451 13.69-16.373 18.196-17.74 13.498-38.42 16.258-52.783 16.258-36.283 0-67.283-23.286-79.285-54.928-.484-1.149-.805-2.335-1.197-3.507a81.115 81.115 0 0 1-4.101-25.448c0-9.226 1.569-18.057 4.43-26.398 11.285-32.897 42.985-57.467 80.179-57.467 7.481 0 14.685.884 21.517 2.648a77.668 77.668 0 0 1 33.425 18.25l40.834-39.712c-24.839-22.616-57.219-36.32-95.844-36.32-30.878 0-59.386 9.553-82.748 25.7-18.945 13.093-34.483 30.625-44.97 50.985-9.753 18.879-15.094 39.8-15.094 62.294 0 22.495 5.35 43.633 15.103 62.337v.126c10.302 19.857 25.368 36.954 43.678 49.988 15.997 11.386 44.68 26.551 84.031 26.551 22.63 0 42.687-4.051 60.375-11.644 12.76-5.478 24.065-12.622 34.301-21.804 13.525-12.132 24.117-27.139 31.347-44.404 7.23-17.265 11.097-36.79 11.097-57.957 0-9.858-.998-19.87-2.689-28.968Z" />
            </clipPath>
        </defs>
        <g clip-path="url(#google-i)" transform="matrix(.95792 0 0 .98525 -90.174 -78.856)">
            <path fill="url(#google-j)" d="M92.076 219.958c.148 22.14 6.501 44.983 16.117 63.424v.127c6.949 13.392 16.445 23.97 27.26 34.452l65.327-23.67c-12.36-6.235-14.246-10.055-23.105-17.026-9.054-9.066-15.802-19.473-20.004-31.677h-.17l.17-.127c-2.765-8.058-3.037-16.613-3.14-25.503Z" filter="url(#google-k)" />
            <path fill="url(#google-l)" d="M237.083 79.025c-6.456 22.526-3.988 44.421 0 57.161 7.457.006 14.64.888 21.45 2.647a77.662 77.662 0 0 1 33.424 18.25l41.88-40.726c-24.81-22.59-54.667-37.297-96.754-37.332Z" filter="url(#google-k)" />
            <path fill="url(#google-m)" d="M236.943 78.847c-31.67 0-60.91 9.798-84.871 26.359a145.533 145.533 0 0 0-24.332 21.15c-1.904 17.744 14.257 39.551 46.262 39.37 15.528-17.936 38.495-29.542 64.056-29.542l.07.002-1.044-57.335c-.048 0-.093-.004-.14-.004Z" filter="url(#google-k)" />
            <path fill="url(#google-n)" d="m341.475 226.379-28.268 19.285c-1.24 7.562-4.028 15.002-8.107 21.786-4.674 7.772-10.45 13.69-16.373 18.196-17.702 13.47-38.328 16.244-52.687 16.255-14.842 25.102-17.444 37.675 1.043 57.934 22.877-.016 43.157-4.117 61.046-11.796 12.931-5.551 24.388-12.792 34.761-22.097 13.706-12.295 24.442-27.503 31.769-45 7.327-17.497 11.245-37.282 11.245-58.734Z" filter="url(#google-k)" />
            <path fill="#3086ff" d="M234.996 191.21v57.498h136.006c1.196-7.874 5.152-18.064 5.152-26.5 0-9.858-.996-21.899-2.687-30.998Z" filter="url(#google-k)" />
            <path fill="url(#google-o)" d="M128.39 124.327c-8.394 9.119-15.564 19.326-21.249 30.364-9.753 18.879-15.094 41.83-15.094 64.324 0 .317.026.627.029.944 4.32 8.224 59.666 6.649 62.456 0-.004-.31-.039-.613-.039-.924 0-9.226 1.57-16.026 4.43-24.367 3.53-10.289 9.056-19.763 16.123-27.926 1.602-2.031 5.875-6.397 7.121-9.016.475-.997-.862-1.557-.937-1.908-.083-.393-1.876-.077-2.277-.37-1.275-.929-3.8-1.414-5.334-1.845-3.277-.921-8.708-2.953-11.725-5.06-9.536-6.658-24.417-14.612-33.505-24.216Z" filter="url(#google-k)" />
            <path fill="url(#google-p)" d="M162.099 155.857c22.112 13.301 28.471-6.714 43.173-12.977l-25.574-52.664a144.74 144.74 0 0 0-26.543 14.504c-12.316 8.512-23.192 18.9-32.176 30.72Z" filter="url(#google-q)" />
            <path fill="url(#google-r)" d="M171.099 290.222c-29.683 10.641-34.33 11.023-37.062 29.29a144.806 144.806 0 0 0 16.792 13.984c15.996 11.386 46.766 26.551 86.118 26.551.046 0 .09-.004.137-.004v-59.157l-.094.002c-14.736 0-26.512-3.843-38.585-10.527-2.977-1.648-8.378 2.777-11.123.799-3.786-2.729-12.9 2.35-16.183-.938Z" filter="url(#google-k)" />
            <path fill="url(#google-s)" d="M219.7 299.023v59.996c5.506.64 11.236 1.028 17.247 1.028 6.026 0 11.855-.307 17.52-.872v-59.748a105.119 105.119 0 0 1-17.477 1.461c-5.932 0-11.7-.686-17.29-1.865Z" filter="url(#google-k)" opacity=".5" />
        </g>
    </svg>
@elseif($key === 'facebook')
    <svg viewBox="0 0 666.667 666.667" {{ $attributes->merge(['class' => $class]) }}>
        <defs>
            <clipPath id="facebook-clip" clipPathUnits="userSpaceOnUse"><path d="M0 700h700V0H0Z" /></clipPath>
        </defs>
        <g clip-path="url(#facebook-clip)" transform="matrix(1.33333 0 0 -1.33333 -133.333 800)">
            <path d="M0 0c0 138.071-111.929 250-250 250S-500 138.071-500 0c0-117.245 80.715-215.622 189.606-242.638v166.242h-51.552V0h51.552v32.919c0 85.092 38.508 124.532 122.048 124.532 15.838 0 43.167-3.105 54.347-6.211V81.986c-5.901.621-16.149.932-28.882.932-40.993 0-56.832-15.528-56.832-55.9V0h81.659l-14.028-76.396h-67.631v-171.773C-95.927-233.218 0-127.818 0 0" fill="#0866ff" fill-opacity="1" fill-rule="nonzero" stroke="none" transform="translate(600 350)" />
            <path d="m0 0 14.029 76.396H-67.63v27.019c0 40.372 15.838 55.899 56.831 55.899 12.733 0 22.981-.31 28.882-.931v69.253c-11.18 3.106-38.509 6.212-54.347 6.212-83.539 0-122.048-39.441-122.048-124.533V76.396h-51.552V0h51.552v-166.242a250.559 250.559 0 0 1 60.394-7.362c10.254 0 20.358.632 30.288 1.831V0Z" fill="#fff" fill-opacity="1" fill-rule="nonzero" stroke="none" transform="translate(447.918 273.604)" />
        </g>
    </svg>
@elseif($key === 'twitter' || $key === 'x')
    <svg viewBox="0 0 1200 1227" fill="none" {{ $attributes->merge(['class' => $class]) }}>
        <path fill="currentColor" d="M714.163 519.284 1160.89 0h-105.86L667.137 450.887 357.328 0H0l468.492 681.821L0 1226.37h105.866l409.625-476.152 327.181 476.152H1200L714.137 519.284h.026ZM569.165 687.828l-47.468-67.894-377.686-540.24h162.604l304.797 435.991 47.468 67.894 396.2 566.721H892.476L569.165 687.854v-.026Z" />
    </svg>
@elseif($key === 'apple')
    <svg viewBox="0 0 814 1000" fill="currentColor" {{ $attributes->merge(['class' => $class]) }}>
        <path fill="currentColor" d="M788.1 340.9c-5.8 4.5-108.2 62.2-108.2 190.5 0 148.4 130.3 200.9 134.2 202.2-.6 3.2-20.7 71.9-68.7 141.9-42.8 61.6-87.5 123.1-155.5 123.1s-85.5-39.5-164-39.5c-76.5 0-103.7 40.8-165.9 40.8s-105.6-57-155.5-127C46.7 790.7 0 663 0 541.8c0-194.4 126.4-297.5 250.8-297.5 66.1 0 121.2 43.4 162.7 43.4 39.5 0 101.1-46 176.3-46 28.5 0 130.9 2.6 198.3 99.2zm-234-181.5c31.1-36.9 53.1-88.1 53.1-139.3 0-7.1-.6-14.3-1.9-20.1-50.6 1.9-110.8 33.7-147.1 75.8-28.5 32.4-55.1 83.6-55.1 135.5 0 7.8 1.3 15.6 1.9 18.1 3.2.6 8.4 1.3 13.6 1.3 45.4 0 102.5-30.4 135.5-71.3z" />
    </svg>
@elseif($key === 'github')
    <svg viewBox="0 0 24 24" fill="currentColor" {{ $attributes->merge(['class' => $class]) }}>
        <path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z" />
    </svg>
@elseif($key === 'discord')
    <svg viewBox="0 0 24 24" fill="currentColor" {{ $attributes->merge(['class' => $class]) }}>
        <path fill="#5865F2" d="M20.317 4.37a19.791 19.791 0 0 0-4.885-1.515.074.074 0 0 0-.079.037c-.21.375-.444.864-.608 1.25a18.27 18.27 0 0 0-5.487 0 12.64 12.64 0 0 0-.617-1.25.077.077 0 0 0-.079-.037A19.736 19.736 0 0 0 3.677 4.37a.07.07 0 0 0-.032.027C.533 9.046-.32 13.58.099 18.057a.082.082 0 0 0 .031.057 19.9 19.9 0 0 0 5.993 3.03.078.078 0 0 0 .084-.028c.462-.63.874-1.295 1.226-1.994.021-.041.001-.09-.041-.106a13.107 13.107 0 0 1-1.872-.892.077.077 0 0 1-.008-.128 10.2 10.2 0 0 0 .372-.292.074.074 0 0 1 .077-.01c3.929 1.793 8.18 1.793 12.061 0a.074.074 0 0 1 .078.01c.12.098.246.198.373.292a.077.077 0 0 1-.006.127 12.299 12.299 0 0 1-1.873.894.077.077 0 0 0-.041.107c.36.698.772 1.362 1.225 1.993a.076.076 0 0 0 .084.028 19.839 19.839 0 0 0 6.002-3.03.077.077 0 0 0 .032-.054c.5-5.177-.838-9.674-3.549-13.66a.061.061 0 0 0-.031-.028zM8.02 15.33c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.956-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.956 2.418-2.157 2.418zm7.975 0c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.955-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.946 2.418-2.157 2.418z" />
    </svg>
@else
    <x-hugeicons-globe-02 {{ $attributes->merge(['class' => 'text-muted-foreground ' . $class]) }} />
@endif
