@props([
    'settings' => [],
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $breadcrumbs = [
        ['title' => __('common.sidebar.settings'), 'href' => url("/{$adminDir}/settings")],
        ['title' => __('slider::slider.settings.title'), 'href' => '#'],
    ];

    $autoplay = (bool) old('autoplay', $settings['autoplay'] ?? true);
    $speed = (int) old('speed', $settings['speed'] ?? 4000);
    $animationEffect = old('animation_effect', $settings['animation_effect'] ?? 'slide');
    $pauseOnHover = (bool) old('pause_on_hover', $settings['pause_on_hover'] ?? true);
    $showArrows = (bool) old('show_arrows', $settings['show_arrows'] ?? true);
    $showDots = (bool) old('show_dots', $settings['show_dots'] ?? true);
@endphp

<x-layouts.system-settings
    :breadcrumbs="$breadcrumbs"
    :title="__('slider::slider.settings.title')"
    :description="__('slider::slider.settings.description')"
>


    <div
        class="space-y-6"
        x-data="{
            autoplay: {{ $autoplay ? 'true' : 'false' }},
            speed: {{ $speed }},
            animationEffect: '{{ $animationEffect }}',
            pauseOnHover: {{ $pauseOnHover ? 'true' : 'false' }},
            showArrows: {{ $showArrows ? 'true' : 'false' }},
            showDots: {{ $showDots ? 'true' : 'false' }},

            // Live Preview State
            currentSlide: 0,
            isHovered: false,
            timer: null,
            slides: [
                {
                    id: 1,
                    title: 'Mecânica de Alta Precisão & Performance',
                    description: 'Diagnósticos avançados e manutenção especializada para veículos nacionais e importados.',
                    tag: 'Destaque',
                    bg: 'from-blue-900/90 via-slate-900/90 to-black/90',
                    image: 'https://images.unsplash.com/photo-1619642751034-765dfdf7c58e?auto=format&fit=crop&w=800&q=80'
                },
                {
                    id: 2,
                    title: 'Revisão Preventiva Completa',
                    description: 'Checagem minuciosa de mais de 50 itens para garantir total segurança e economia.',
                    tag: 'Serviço Premium',
                    bg: 'from-amber-950/90 via-stone-900/90 to-black/90',
                    image: 'https://images.unsplash.com/photo-1486006920555-c77dce18193b?auto=format&fit=crop&w=800&q=80'
                },
                {
                    id: 3,
                    title: 'Troca de Óleo & Lubrificação Express',
                    description: 'Atendimento ágil com lubrificantes originais e filtros de máxima eficiência.',
                    tag: 'Rápido & Confiável',
                    bg: 'from-emerald-950/90 via-zinc-900/90 to-black/90',
                    image: 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=800&q=80'
                }
            ],

            init() {
                this.startTimer();
                this.$watch('autoplay', () => this.restartTimer());
                this.$watch('speed', () => this.restartTimer());
                this.$watch('pauseOnHover', () => this.restartTimer());
            },

            startTimer() {
                if (this.timer) clearInterval(this.timer);
                if (!this.autoplay) return;

                this.timer = setInterval(() => {
                    if (this.pauseOnHover && this.isHovered) return;
                    this.nextSlide();
                }, Math.max(1000, Number(this.speed)));
            },

            restartTimer() {
                this.startTimer();
            },

            nextSlide() {
                this.currentSlide = (this.currentSlide + 1) % this.slides.length;
            },

            prevSlide() {
                this.currentSlide = (this.currentSlide - 1 + this.slides.length) % this.slides.length;
            },

            resetDefaults() {
                this.autoplay = true;
                this.speed = 4000;
                this.animationEffect = 'slide';
                this.pauseOnHover = true;
                this.showArrows = true;
                this.showDots = true;
                this.restartTimer();
            }
        }"
    >
        <form method="POST" action="{{ url("/{$adminDir}/settings/slider") }}" class="space-y-6">
            @csrf
            @method('PUT')

            <input type="hidden" name="animation_effect" :value="animationEffect">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- Left Column: Form Settings Cards (7 cols) --}}
                <div class="lg:col-span-7 space-y-6">
                    {{-- 1. General Behavior Card --}}
                    <x-ui.card>
                        <x-card-head
                            icon="sliders-horizontal"
                            :title="__('slider::slider.settings.general_title')"
                            :description="__('slider::slider.settings.general_description')" />

                        <x-ui.card-content class="space-y-6">
                            {{-- Autoplay Switch --}}
                            <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                                <div class="space-y-0.5">
                                    <div class="flex items-center gap-2">
                                        <label for="autoplay" class="text-sm font-medium cursor-pointer text-foreground">
                                            {{ __('slider::slider.settings.fields.autoplay') }}
                                        </label>
                                        <x-ui.badge variant="neutral" x-bind:data-variant="autoplay ? 'success' : 'neutral'" x-text="autoplay ? 'Ativado' : 'Manual'"></x-ui.badge>
                                    </div>
                                    <p class="text-xs text-muted-foreground">
                                        {{ __('slider::slider.settings.fields.autoplay_help') }}
                                    </p>
                                </div>
                                <x-ui.switch id="autoplay" name="autoplay" x-model="autoplay" />
                            </div>

                            {{-- Transition Speed / Interval --}}
                            <div class="p-3.5 rounded-xl border bg-card/60 space-y-3">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <x-hugeicons-clock-01 class="h-4 w-4 text-primary opacity-80" />
                                        <label for="speed" class="text-sm font-medium text-foreground">
                                            {{ __('slider::slider.settings.fields.speed') }}
                                        </label>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <x-ui.badge variant="primary" class="font-mono">
                                            <span x-text="(speed / 1000).toFixed(1)"></span>s (<span x-text="speed"></span>ms)
                                        </x-ui.badge>
                                    </div>
                                </div>

                                <div class="pt-2 px-1">
                                    <input
                                        type="range"
                                        id="speed"
                                        name="speed"
                                        min="1000"
                                        max="10000"
                                        step="500"
                                        x-model="speed"
                                        class="w-full h-2 bg-muted rounded-lg appearance-none cursor-pointer accent-primary" />
                                </div>

                                {{-- Quick Presets --}}
                                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                    <span class="text-[11px] text-muted-foreground mr-1">{{ __('slider::views.settings.shortcuts') }}</span>
                                    <template x-for="preset in [
                                        { label: '2.5s Rápido', val: 2500 },
                                        { label: '4.0s Padrão', val: 4000 },
                                        { label: '6.0s Calmo', val: 6000 },
                                        { label: '8.0s Longo', val: 8000 }
                                    ]" :key="preset.val">
                                        <button
                                            type="button"
                                            @click="speed = preset.val"
                                            class="text-[11px] font-medium px-2 py-0.5 rounded-md border transition-all cursor-pointer"
                                            :class="Number(speed) === preset.val
                                                ? 'bg-primary text-primary-foreground border-primary'
                                                : 'bg-muted/40 hover:bg-muted text-muted-foreground hover:text-foreground border-border'"
                                            x-text="preset.label"
                                        ></button>
                                    </template>
                                </div>
                                <p class="text-xs text-muted-foreground pt-1">
                                    {{ __('slider::slider.settings.fields.speed_help') }}
                                </p>
                            </div>

                            {{-- Animation Effect Selection --}}
                            <div class="space-y-3">
                                <div class="flex items-center gap-2">
                                    <x-hugeicons-sparkles class="h-4 w-4 text-primary opacity-80" />
                                    <label class="text-sm font-medium text-foreground">
                                        {{ __('slider::slider.settings.fields.animation_effect') }}
                                    </label>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div
                                        @click="animationEffect = 'slide'"
                                        class="relative flex flex-col items-center justify-center p-3 rounded-xl border text-center transition-all cursor-pointer hover:bg-accent/40"
                                        :class="animationEffect === 'slide' ? 'bg-primary/5 border-primary ring-1 ring-primary/20 text-foreground font-semibold shadow-xs' : 'bg-card border-border/80 text-muted-foreground hover:text-foreground'"
                                    >
                                        <x-hugeicons-arrow-left-right class="h-5 w-5 mx-auto mb-1.5 opacity-80" />
                                        <span class="text-xs font-medium">{{ __('slider::slider.settings.effects.slide') }}</span>
                                        <span class="text-[10px] text-muted-foreground mt-0.5">{{ __('slider::views.settings.smooth_side_transition') }}</span>
                                    </div>

                                    <div
                                        @click="animationEffect = 'fade'"
                                        class="relative flex flex-col items-center justify-center p-3 rounded-xl border text-center transition-all cursor-pointer hover:bg-accent/40"
                                        :class="animationEffect === 'fade' ? 'bg-primary/5 border-primary ring-1 ring-primary/20 text-foreground font-semibold shadow-xs' : 'bg-card border-border/80 text-muted-foreground hover:text-foreground'"
                                    >
                                        <x-hugeicons-view class="h-5 w-5 mx-auto mb-1.5 opacity-80" />
                                        <span class="text-xs font-medium">{{ __('slider::slider.settings.effects.fade') }}</span>
                                        <span class="text-[10px] text-muted-foreground mt-0.5">{{ __('slider::views.settings.soft_dissolve') }}</span>
                                    </div>

                                    <div
                                        @click="animationEffect = 'zoom'"
                                        class="relative flex flex-col items-center justify-center p-3 rounded-xl border text-center transition-all cursor-pointer hover:bg-accent/40"
                                        :class="animationEffect === 'zoom' ? 'bg-primary/5 border-primary ring-1 ring-primary/20 text-foreground font-semibold shadow-xs' : 'bg-card border-border/80 text-muted-foreground hover:text-foreground'"
                                    >
                                        <x-hugeicons-zoom-in-area class="h-5 w-5 mx-auto mb-1.5 opacity-80" />
                                        <span class="text-xs font-medium">{{ __('slider::slider.settings.effects.zoom') }}</span>
                                        <span class="text-[10px] text-muted-foreground mt-0.5">{{ __('slider::views.settings.subtle_zoom') }}</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Pause on Hover Switch --}}
                            <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                                <div class="space-y-0.5">
                                    <label for="pause_on_hover" class="text-sm font-semibold cursor-pointer text-foreground">
                                        {{ __('slider::slider.settings.fields.pause_on_hover') }}
                                    </label>
                                    <p class="text-xs text-muted-foreground">
                                        {{ __('slider::slider.settings.fields.pause_on_hover_help') }}
                                    </p>
                                </div>
                                <x-ui.switch id="pause_on_hover" name="pause_on_hover" x-model="pauseOnHover" />
                            </div>
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- 2. Controls and Navigation Card --}}
                    <x-ui.card>
                        <x-card-head
                            icon="layers-01"
                            :title="__('slider::slider.settings.controls_title')"
                            :description="__('slider::slider.settings.controls_description')" />

                        <x-ui.card-content class="space-y-4">
                            {{-- Show Arrows Switch --}}
                            <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                                <div class="space-y-0.5">
                                    <label for="show_arrows" class="text-sm font-semibold cursor-pointer text-foreground">
                                        {{ __('slider::slider.settings.fields.show_arrows') }}
                                    </label>
                                    <p class="text-xs text-muted-foreground">
                                        {{ __('slider::slider.settings.fields.show_arrows_help') }}
                                    </p>
                                </div>
                                <x-ui.switch id="show_arrows" name="show_arrows" x-model="showArrows" />
                            </div>

                            {{-- Show Dots Switch --}}
                            <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                                <div class="space-y-0.5">
                                    <label for="show_dots" class="text-sm font-semibold cursor-pointer text-foreground">
                                        {{ __('slider::slider.settings.fields.show_dots') }}
                                    </label>
                                    <p class="text-xs text-muted-foreground">
                                        {{ __('slider::slider.settings.fields.show_dots_help') }}
                                    </p>
                                </div>
                                <x-ui.switch id="show_dots" name="show_dots" x-model="showDots" />
                            </div>
                        </x-ui.card-content>
                    </x-ui.card>
                </div>

                {{-- Right Column: Interactive Simulator Preview (5 cols, sticky) --}}
                <div class="lg:col-span-5 lg:sticky lg:top-6 space-y-6">
                    <x-ui.card class="overflow-hidden">
                        <x-card-head
                            icon="play"
                            :title="__('slider::slider.settings.preview_title')"
                            :description="__('slider::slider.settings.preview_description')" />

                        <x-ui.card-content class="p-4 sm:p-5">
                            <div
                                class="relative w-full h-72 sm:h-80 rounded-2xl overflow-hidden border border-border select-none"
                                @mouseenter="isHovered = true"
                                @mouseleave="isHovered = false"
                            >
                                {{-- Slides Container --}}
                                <template x-for="(slide, sIndex) in slides" :key="slide.id">
                                    <div
                                        x-show="currentSlide === sIndex"
                                        x-transition:enter="transition ease-out duration-700"
                                        x-transition:enter-start="opacity-0 transform scale-95"
                                        x-transition:enter-end="opacity-100 transform scale-100"
                                        x-transition:leave="transition ease-in duration-300"
                                        x-transition:leave-start="opacity-100"
                                        x-transition:leave-end="opacity-0"
                                        class="absolute inset-0 flex flex-col justify-end p-6 sm:p-8 text-white bg-cover bg-center"
                                        :style="'background-image: linear-gradient(to top, rgba(0,0,0,0.85), rgba(0,0,0,0.3)), url(' + slide.image + ')'"
                                    >
                                        <div class="max-w-md space-y-2 relative z-10">
                                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-white/20 backdrop-blur-md text-white border border-white/20" x-text="slide.tag"></span>
                                            <h3 class="text-xl sm:text-2xl font-bold tracking-tight text-white leading-tight" x-text="slide.title"></h3>
                                            <p class="text-xs sm:text-sm text-zinc-300 leading-relaxed" x-text="slide.description"></p>
                                        </div>
                                    </div>
                                </template>

                                {{-- Nav Arrows --}}
                                <div x-show="showArrows" class="absolute inset-y-0 inset-x-3 flex items-center justify-between pointer-events-none z-20">
                                    <x-ui.button variant="ghost" size="icon"
                                        type="button"
                                        @click="prevSlide()">
                                        <x-hugeicons-chevron-left class="h-4 w-4" />
                                    </x-ui.button>
                                    <x-ui.button variant="ghost" size="icon"
                                        type="button"
                                        @click="nextSlide()">
                                        <x-hugeicons-chevron-right class="h-4 w-4" />
                                    </x-ui.button>
                                </div>

                                {{-- Dots Indicators --}}
                                <div x-show="showDots" class="absolute bottom-3 inset-x-0 flex items-center justify-center gap-1.5 z-20 pointer-events-auto">
                                    <template x-for="(slide, sIndex) in slides" :key="slide.id">
                                        <button
                                            type="button"
                                            @click="currentSlide = sIndex"
                                            class="h-2 rounded-full transition-all cursor-pointer"
                                            :class="currentSlide === sIndex ? 'w-6 bg-white shadow-sm' : 'w-2 bg-white/40 hover:bg-white/70'"
                                        ></button>
                                    </template>
                                </div>

                                {{-- Hover indicator badge --}}
                                <div x-show="isHovered && pauseOnHover && autoplay" class="absolute top-3 right-3 z-20 px-2 py-1 rounded bg-black/60 backdrop-blur-md text-[10px] text-zinc-300 flex items-center gap-1">
                                    <x-hugeicons-clock-01 class="h-3 w-3" />
                                    <span>{{ __('slider::views.settings.paused_on_hover') }}</span>
                                </div>
                            </div>
                        </x-ui.card-content>
                    </x-ui.card>
                </div>
            </div>

            {{-- Submit Row --}}
            <div class="flex items-center justify-between pt-2">
                <x-ui.button type="submit">
                    <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                    <span>{{ __('slider::slider.settings.save_changes') }}</span>
                </x-ui.button>

                <x-ui.button variant="outline" size="sm" class="text-foreground"
                    type="button"
                    @click="resetDefaults()">
                    <x-hugeicons-refresh class="mr-1.5 h-3.5 w-3.5" />
                    <span>{{ __('slider::slider.settings.reset_defaults') }}</span>
                </x-ui.button>
            </div>
        </form>
    </div>
</x-layouts.system-settings>
