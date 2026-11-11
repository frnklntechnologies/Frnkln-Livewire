@php
    $uniqueId = uniqid('slider-');
    $autoplay = filter_var(\App\Models\Setting::getValue('slider.autoplay', true), FILTER_VALIDATE_BOOLEAN);
    $speed = (int) \App\Models\Setting::getValue('slider.speed', 4000);
    if ($speed < 500) {
        $speed = 4000;
    }
    $showArrows = filter_var(\App\Models\Setting::getValue('slider.show_arrows', true), FILTER_VALIDATE_BOOLEAN);
    $showDots = filter_var(\App\Models\Setting::getValue('slider.show_dots', true), FILTER_VALIDATE_BOOLEAN);
    $pauseOnHover = filter_var(\App\Models\Setting::getValue('slider.pause_on_hover', true), FILTER_VALIDATE_BOOLEAN);
@endphp

<div id="{{ $uniqueId }}" class="shortcode-slider" style="width:100%;overflow:hidden;border-radius:12px;position:relative;margin:1.5rem 0;box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);">
    <div class="shortcode-slider-track" style="display:flex;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none;-ms-overflow-style:none;gap:0;scroll-behavior:auto;">
        @foreach($slider->items as $item)
        @php
            $imageSrc = $item->image;
            if ($imageSrc && !str_starts_with($imageSrc, 'http') && !str_starts_with($imageSrc, '/')) {
                $imageSrc = \Illuminate\Support\Facades\Storage::url($imageSrc);
            }
            $safeUrl = $item->url;
            if ($safeUrl && !preg_match('#^(https?://|/|mailto:|tel:)#i', $safeUrl)) {
                $safeUrl = null;
            }
        @endphp
        <div class="shortcode-slider-slide" style="min-width:100%;scroll-snap-align:start;position:relative;aspect-ratio:16/7;flex-shrink:0;">
            @if($imageSrc)
            <img src="{{ $imageSrc }}" alt="{{ $item->title }}" style="width:100%;height:100%;object-fit:cover;display:block;" />
            @else
            <div style="width:100%;height:100%;background:#e5e7eb;display:flex;align-items:center;justify-content:center;">
                <span style="color:#9ca3af;font-size:1.25rem;font-weight:500;">{{ $item->title }}</span>
            </div>
            @endif
            @if($item->title || $item->description)
            <div style="position:absolute;bottom:0;left:0;right:0;padding:2rem 1.5rem 1.5rem;background:linear-gradient(transparent, rgba(0,0,0,0.75));color:#fff;">
                @if($item->title)<h3 style="margin:0 0 .5rem;font-size:1.5rem;font-weight:700;color:#fff;text-shadow: 0 2px 4px rgba(0,0,0,0.5);">{{ $item->title }}</h3>@endif
                @if($item->description)<p style="margin:0;font-size:.95rem;opacity:.9;color:#fff;line-height:1.4;text-shadow: 0 1px 2px rgba(0,0,0,0.5);">{{ $item->description }}</p>@endif
                @if($safeUrl)
                <a href="{{ $safeUrl }}" @if($item->target === '_blank') target="_blank" rel="noopener noreferrer" @endif style="display:inline-block;margin-top:.75rem;padding:.5rem 1rem;background:#fff;color:#111;font-size:.875rem;font-weight:600;border-radius:6px;text-decoration:none;transition: background-color 0.2s;box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    {{ __('slider::slider.read_more') }}
                </a>
                @endif
            </div>
            @endif
        </div>
        @endforeach
    </div>

    @if($slider->items->count() > 1)
        @if($showArrows)
        <!-- Arrow Navigation Buttons -->
        <x-ui.button variant="ghost" size="icon-sm" type="button" aria-label="Previous slide" style="position:absolute;top:50%;transform:translateY(-50%);left:1rem;border:none;background:rgba(255,255,255,0.25);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);color:white;width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all 0.3s ease;z-index:10;box-shadow:0 4px 6px rgba(0,0,0,0.15);">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6" /></svg>
        </x-ui.button>
        <x-ui.button variant="ghost" size="icon-sm" type="button" aria-label="Next slide" style="position:absolute;top:50%;transform:translateY(-50%);right:1rem;border:none;background:rgba(255,255,255,0.25);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);color:white;width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all 0.3s ease;z-index:10;box-shadow:0 4px 6px rgba(0,0,0,0.15);">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6" /></svg>
        </x-ui.button>
        @endif

        @if($showDots)
        <!-- Pagination Dots -->
        <div class="slider-dots-container" style="position:absolute;bottom:1rem;left:50%;transform:translateX(-50%);display:flex;gap:0.5rem;z-index:10;background:rgba(0,0,0,0.2);padding:6px 12px;border-radius:20px;backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px);">
            @foreach($slider->items as $index => $item)
                <x-ui.button variant="ghost" size="icon-sm" type="button" data-index="{{ $index }}" aria-label="Go to slide {{ $index + 1 }}" style="width:8px;height:8px;border-radius:50%;border:none;background:rgba(255,255,255,0.4);cursor:pointer;transition:all 0.3s ease;padding:0;"></x-ui.button>
            @endforeach
        </div>
        @endif

        <style>
            #{{ $uniqueId }} .slider-btn:hover {
                background: rgba(255, 255, 255, 0.45) !important;
                transform: translateY(-50%) scale(1.1) !important;
            }
            #{{ $uniqueId }} .slider-btn:active {
                transform: translateY(-50%) scale(0.95) !important;
            }
            #{{ $uniqueId }} .shortcode-slider-track::-webkit-scrollbar {
                display: none;
            }
            #{{ $uniqueId }} .shortcode-slider-slide img {
                transition: transform 0.5s ease;
            }
            #{{ $uniqueId }}:hover .shortcode-slider-slide img {
                transform: scale(1.02);
            }
        </style>

        <script>
            (function() {
                const sliderId = '{{ $uniqueId }}';
                const container = document.getElementById(sliderId);
                if (!container) return;

                const track = container.querySelector('.shortcode-slider-track');
                const slides = container.querySelectorAll('.shortcode-slider-slide');
                const prevBtn = container.querySelector('.slider-prev');
                const nextBtn = container.querySelector('.slider-next');
                const dots = container.querySelectorAll('.slider-dot');

                if (!track || slides.length <= 1) return;

                const config = {
                    autoplay: {{ $autoplay ? 'true' : 'false' }},
                    speed: {{ (int) $speed }},
                    pauseOnHover: {{ $pauseOnHover ? 'true' : 'false' }}
                };

                let currentIndex = 0;
                let autoplayInterval = null;

                function updateActiveStates(index) {
                    currentIndex = index;
                    dots.forEach((dot, idx) => {
                        if (idx === index) {
                            dot.style.background = '#ffffff';
                            dot.style.width = '20px';
                            dot.style.borderRadius = '4px';
                        } else {
                            dot.style.background = 'rgba(255, 255, 255, 0.4)';
                            dot.style.width = '8px';
                            dot.style.borderRadius = '50%';
                        }
                    });
                }

                function scrollToSlide(index) {
                    if (index < 0) index = slides.length - 1;
                    if (index >= slides.length) index = 0;

                    const slideWidth = slides[0].offsetWidth;
                    track.scrollTo({
                        left: index * slideWidth,
                        behavior: 'smooth'
                    });
                    updateActiveStates(index);
                }

                function startAutoplay() {
                    if (!config.autoplay) return;
                    stopAutoplay();
                    autoplayInterval = setInterval(() => {
                        scrollToSlide(currentIndex + 1);
                    }, config.speed);
                }

                function stopAutoplay() {
                    if (autoplayInterval) {
                        clearInterval(autoplayInterval);
                    }
                }

                if (prevBtn) {
                    prevBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        scrollToSlide(currentIndex - 1);
                        startAutoplay();
                    });
                }

                if (nextBtn) {
                    nextBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        scrollToSlide(currentIndex + 1);
                        startAutoplay();
                    });
                }

                dots.forEach((dot) => {
                    dot.addEventListener('click', (e) => {
                        e.preventDefault();
                        const index = parseInt(dot.getAttribute('data-index'));
                        scrollToSlide(index);
                        startAutoplay();
                    });
                });

                // Sync index if user scrolls/swipes manually
                let isScrolling;
                track.addEventListener('scroll', () => {
                    window.clearTimeout(isScrolling);
                    isScrolling = setTimeout(() => {
                        const slideWidth = slides[0].offsetWidth;
                        if (slideWidth > 0) {
                            const scrolledIndex = Math.round(track.scrollLeft / slideWidth);
                            if (scrolledIndex !== currentIndex && scrolledIndex >= 0 && scrolledIndex < slides.length) {
                                updateActiveStates(scrolledIndex);
                            }
                        }
                    }, 100);
                });

                if (config.pauseOnHover) {
                    container.addEventListener('mouseenter', stopAutoplay);
                    container.addEventListener('mouseleave', startAutoplay);
                }

                window.addEventListener('resize', () => {
                    const slideWidth = slides[0].offsetWidth;
                    track.scrollLeft = currentIndex * slideWidth;
                });

                updateActiveStates(0);
                if (config.autoplay) {
                    startAutoplay();
                }
            })();
        </script>
    @endif
</div>

