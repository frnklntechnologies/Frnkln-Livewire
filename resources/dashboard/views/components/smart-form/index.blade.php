@props([
    'form' => null,
    'payload' => null,
    'schema' => null,
    'action' => '',
    'method' => 'POST',
    'submitText' => null,
    'cancelUrl' => null,
])

@php
    if ($form instanceof \Frnkln\Forms\FormAbstract) {
        $data = $form->toArray();
    } elseif (is_array($form)) {
        $data = $form;
    } elseif (is_array($payload)) {
        $data = $payload;
    } elseif (is_array($schema)) {
        $data = $schema;
    } else {
        $data = [
            'schema' => ['sections' => []],
            'values' => [],
            'errors' => [],
        ];
    }

    $schema = $data['schema'] ?? [];
    $sections = $schema['sections'] ?? [];
    $values = $data['values'] ?? [];

    $mainSections = array_values(array_filter($sections, fn($s) => ($s['placement'] ?? 'main') === 'main'));
    $sidebarSections = array_values(array_filter($sections, fn($s) => ($s['placement'] ?? '') === 'sidebar'));
    $hasSidebar = count($sidebarSections) > 0;

    $httpMethod = strtoupper($method);
    $realMethod = in_array($httpMethod, ['GET', 'POST']) ? $httpMethod : 'POST';
    $spoofedMethod = in_array($httpMethod, ['PUT', 'PATCH', 'DELETE']) ? $httpMethod : null;
@endphp

<form
    action="{{ $action }}"
    method="{{ $realMethod }}"
    x-data="{ isSubmitting: false }"
    @submit="isSubmitting = true"
    {{ $attributes->whereDoesntStartWith(['form', 'payload', 'action', 'method', 'submitText', 'cancelUrl']) }}
>
    @if($realMethod === 'POST')
        @csrf
    @endif
    @if($spoofedMethod)
        @method($spoofedMethod)
    @endif

    @hook('smart_form.before', ['form' => $data])

    <div class="{{ $hasSidebar ? 'grid gap-6 lg:grid-cols-3' : 'grid gap-6' }}">
        {{-- Main Content Column --}}
        <div class="{{ $hasSidebar ? 'lg:col-span-2 space-y-6' : 'space-y-6' }}">
            @foreach($mainSections as $section)
                <x-smart-form.section
                    :section="$section"
                    :values="$values"
                    :errors="$errors ?? null" />
            @endforeach

            {{-- Fallback Submit Row if no sidebar submit exists --}}
            @if(!$hasSidebar)
                <div class="flex items-center justify-end gap-3 pt-4">
                    @if($cancelUrl)
                        <x-ui.button variant="outline" size="default" class="hover:text-accent-foreground"
                            href="{{ $cancelUrl }}"
                            wire:navigate>
                            {{ __('common.cancel') }}
                        </x-ui.button>
                    @endif
                    <x-ui.button
                        type="submit"
                        ::loading="isSubmitting"
                        loading-text="{{ __('common.saving') }}"
                    >
                        <x-hugeicons-floppy-disk class="h-4 w-4 mr-2" />
                        <span>{{ $submitText ?? __('common.save') }}</span>
                    </x-ui.button>
                </div>
            @endif
        </div>

        {{-- Sidebar Column --}}
        @if($hasSidebar)
            <div class="space-y-6">
                @foreach($sidebarSections as $section)
                    <x-smart-form.section
                        :section="$section"
                        :values="$values"
                        :errors="$errors ?? null" />
                @endforeach

                {{-- Submit Action Card in Sidebar --}}
                <x-ui.card>
                    <x-ui.card-content class="pt-6 space-y-3">
                        <x-ui.button
                            type="submit"
                            class="w-full"
                            ::loading="isSubmitting"
                            loading-text="{{ __('common.saving') }}"
                        >
                            <x-hugeicons-floppy-disk class="h-4 w-4 mr-2" />
                            <span>{{ $submitText ?? __('common.save') }}</span>
                        </x-ui.button>

                        @if($cancelUrl)
                            <x-ui.button variant="outline" size="default" class="w-full hover:text-accent-foreground"
                                href="{{ $cancelUrl }}"
                                wire:navigate>
                                {{ __('common.cancel') }}
                            </x-ui.button>
                        @endif
                    </x-ui.card-content>
                </x-ui.card>
            </div>
        @endif
    </div>
    @hook('smart_form.after', ['form' => $data])
</form>
