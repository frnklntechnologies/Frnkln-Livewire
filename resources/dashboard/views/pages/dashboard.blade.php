@props([
    'pluginCards' => [],
    'pluginData' => [],
    'canCustomize' => false,
])

@php
    $user = auth()->user();
    // Filter visible and permitted cards
    $visibleCards = array_values(array_filter($pluginCards, function($c) use ($user) {
        if (($c['visible'] ?? true) === false) return false;
        if (!empty($c['permission']) && $user && !$user->can($c['permission'])) return false;
        return true;
    }));

    // Group blocks smart algorithm (12 full width, 8 + consecutive 4s side-by-side, or grid of others)
    $blocks = [];
    $i = 0;
    $count = count($visibleCards);

    while ($i < $count) {
        $card = $visibleCards[$i];
        $size = (string)($card['size'] ?? '12');

        if ($size === '12') {
            $blocks[] = [
                'type' => 'full',
                'card' => $card,
            ];
            $i++;
            continue;
        }

        if ($size === '8') {
            $leftCard = $card;
            $rightCards = [];
            $i++;
            while ($i < $count && (string)($visibleCards[$i]['size'] ?? '12') === '4') {
                $rightCards[] = $visibleCards[$i];
                $i++;
            }
            $blocks[] = [
                'type' => 'split_8_4',
                'left' => $leftCard,
                'right' => $rightCards,
            ];
            continue;
        }

        // Collect other cards that can sit together in a standard grid
        $gridCards = [];
        while ($i < $count && (string)($visibleCards[$i]['size'] ?? '12') !== '12' && (string)($visibleCards[$i]['size'] ?? '12') !== '8') {
            $gridCards[] = $visibleCards[$i];
            $i++;
        }
        if (!empty($gridCards)) {
            $blocks[] = [
                'type' => 'grid',
                'cards' => $gridCards,
            ];
        }
    }
@endphp

<x-layouts.app
    :title="__('common.dashboard')"
    :breadcrumbs="[
        ['title' => __('common.dashboard'), 'href' => '#'],
    ]"
>
    <div
        class="container py-6 px-4 mx-auto"
        x-data="{ customizeOpen: false }"
    >
        {{-- Header Bar --}}
        <div class="flex justify-between items-center mb-6">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-foreground">
                    {{ __('common.dashboard') }}
                </h2>
                <p class="text-xs text-muted-foreground mt-0.5">
                    {{ __('dashboard.welcome_subtitle') }}
                </p>
            </div>

            @if($canCustomize)
                <x-ui.button
                    variant="outline"
                    @click="customizeOpen = true"
                   
                >
                    <x-hugeicons-dashboard-square-edit class="mr-2 h-4 w-4 text-primary" />
                    <span>{{ __('dashboard.customizer.button') }}</span>
                </x-ui.button>
            @endif
        </div>

        @if(count($visibleCards) === 0)
            <div class="flex flex-col items-center justify-center p-12 border border-dashed rounded-2xl bg-card text-center my-6 shadow-2xs">
                <div class="p-3.5 rounded-2xl bg-primary/10 text-primary mb-3">
                    <x-hugeicons-dashboard-square-01 class="h-8 w-8" />
                </div>
                <h3 class="text-lg font-bold text-foreground">
                    {{ __('dashboard.customizer.no_cards') }}
                </h3>
                <p class="text-sm text-muted-foreground mt-1 max-w-sm">
                    @if($canCustomize)
                        {{ __('dashboard.customizer.no_cards_description_admin') }}
                    @else
                        {{ __('dashboard.customizer.no_cards_description_guest') }}
                    @endif
                </p>
                @if($canCustomize)
                    <x-ui.button
                        variant="outline"
                        @click="customizeOpen = true"
                        class="mt-4"
                    >
                        <x-hugeicons-dashboard-square-edit class="mr-2 h-4 w-4 text-primary" />
                        <span>{{ __('dashboard.customizer.button') }}</span>
                    </x-ui.button>
                @endif
            </div>
        @else
            <div class="space-y-6">
                @foreach($blocks as $block)
                    @if($block['type'] === 'full')
                        @php
                            $card = $block['card'];
                            $dataKey = $card['data_key'] ?? null;
                            $cardData = $dataKey ? ($pluginData[$dataKey] ?? []) : [];
                            $internalCards = $card['internal_cards'] ?? [];
                        @endphp
                        <div class="w-full transition-all duration-200">
                            @if(!empty($card['view']) && view()->exists($card['view']))
                                @include($card['view'], ['data' => $cardData, 'card' => $card, 'internalCards' => $internalCards])
                            @else
                                <x-ui.card class="shadow-2xs">
                                    <x-card-head
                                        :title="$card['title'] ?? 'Métricas'"
                                        :description="$card['description'] ?? null"
                                        :icon="$card['icon'] ?? 'dashboard-square-01'" />
                                    <x-ui.card-content>
                                        <div class="text-sm text-muted-foreground">{{ $card['title'] ?? 'Card' }}</div>
                                    </x-ui.card-content>
                                </x-ui.card>
                            @endif
                        </div>
                    @elseif($block['type'] === 'split_8_4')
                        @php
                            $leftCard = $block['left'];
                            $leftKey = $leftCard['data_key'] ?? null;
                            $leftData = $leftKey ? ($pluginData[$leftKey] ?? []) : [];
                            $leftInternal = $leftCard['internal_cards'] ?? [];
                        @endphp
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                            <div class="col-span-1 md:col-span-8 space-y-6">
                                @if(!empty($leftCard['view']) && view()->exists($leftCard['view']))
                                    @include($leftCard['view'], ['data' => $leftData, 'card' => $leftCard, 'internalCards' => $leftInternal])
                                @else
                                    <x-ui.card class="shadow-2xs">
                                        <x-card-head
                                            :title="$leftCard['title'] ?? 'Métricas'"
                                            :description="$leftCard['description'] ?? null"
                                            :icon="$leftCard['icon'] ?? 'dashboard-square-01'" />
                                        <x-ui.card-content>
                                            <div class="text-sm text-muted-foreground">{{ $leftCard['title'] ?? 'Card' }}</div>
                                        </x-ui.card-content>
                                    </x-ui.card>
                                @endif
                            </div>

                            @if(!empty($block['right']))
                                <div class="col-span-1 md:col-span-4 space-y-6">
                                    @foreach($block['right'] as $rc)
                                        @php
                                            $rKey = $rc['data_key'] ?? null;
                                            $rData = $rKey ? ($pluginData[$rKey] ?? []) : [];
                                            $rInternal = $rc['internal_cards'] ?? [];
                                        @endphp
                                        <div class="w-full transition-all duration-200">
                                            @if(!empty($rc['view']) && view()->exists($rc['view']))
                                                @include($rc['view'], ['data' => $rData, 'card' => $rc, 'internalCards' => $rInternal])
                                            @else
                                                <x-ui.card class="shadow-2xs">
                                                    <x-card-head
                                                        :title="$rc['title'] ?? 'Métricas'"
                                                        :description="$rc['description'] ?? null"
                                                        :icon="$rc['icon'] ?? 'dashboard-square-01'" />
                                                    <x-ui.card-content>
                                                        <div class="text-sm text-muted-foreground">{{ $rc['title'] ?? 'Card' }}</div>
                                                    </x-ui.card-content>
                                                </x-ui.card>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @elseif($block['type'] === 'grid')
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                            @foreach($block['cards'] as $gc)
                                @php
                                    $colSpan = match((string)($gc['size'] ?? '12')) {
                                        '4' => 'col-span-1 md:col-span-4',
                                        '6' => 'col-span-1 md:col-span-6',
                                        '8' => 'col-span-1 md:col-span-8',
                                        default => 'col-span-1 md:col-span-12',
                                    };
                                    $gKey = $gc['data_key'] ?? null;
                                    $gData = $gKey ? ($pluginData[$gKey] ?? []) : [];
                                    $gInternal = $gc['internal_cards'] ?? [];
                                @endphp
                                <div class="{{ $colSpan }} transition-all duration-200">
                                    @if(!empty($gc['view']) && view()->exists($gc['view']))
                                        @include($gc['view'], ['data' => $gData, 'card' => $gc, 'internalCards' => $gInternal])
                                    @else
                                        <x-ui.card class="shadow-2xs">
                                            <x-card-head
                                                :title="$gc['title'] ?? 'Métricas'"
                                                :description="$gc['description'] ?? null"
                                                :icon="$gc['icon'] ?? 'dashboard-square-01'" />
                                            <x-ui.card-content>
                                                <div class="text-sm text-muted-foreground">{{ $gc['title'] ?? 'Card' }}</div>
                                            </x-ui.card-content>
                                        </x-ui.card>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </div>
        @endif

        {{-- Customizer Dialog --}}
        @if($canCustomize)
            <x-dashboard.customizer-dialog :cards="$pluginCards" />
        @endif
    </div>
</x-layouts.app>
