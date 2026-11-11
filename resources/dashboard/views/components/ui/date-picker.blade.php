{{--
    Date / date-time picker for the dashboard — the single replacement for <input type="date|datetime-local">.
    Submits the same values as the native inputs (`Y-m-d` / `Y-m-d\TH:i`); shows `d/m/Y` (`d/m/Y H:i`).

    <x-ui.date-picker name="birthday" :value="$user->birthday" />
    <x-ui.date-picker name="schedule_post" type="datetime" :value="old('schedule_post')" />
    <x-ui.date-picker name="due_date" model="taskForm.due_date" />   (two-way binding with a parent Alpine scope)
--}}
@props([
    'name' => null,
    'id' => null,
    'value' => null,
    'type' => 'date',
    'model' => null,
    'class' => '',
])

@php
    $enableTime = $type === 'datetime';

    $normalized = $value;
    if ($normalized instanceof \DateTimeInterface) {
        $normalized = $normalized->format($enableTime ? 'Y-m-d\TH:i' : 'Y-m-d');
    } elseif (is_string($normalized) && $normalized !== '') {
        $normalized = $enableTime
            ? substr(str_replace(' ', 'T', $normalized), 0, 16)
            : substr($normalized, 0, 10);
    } else {
        $normalized = null;
    }
@endphp

@once
    @frnklnAssets('vendor/libs/css/flatpickr.css')
@endonce

<div
    x-ignore
    data-alpine-lazy="datePicker"
    x-data="datePicker({ enableTime: @js($enableTime) })"
    @if($model) x-effect="sync({{ $model }})" @endif
    class="relative w-full"
>
    <x-ui.input
        type="text"
        :name="$name"
        :id="$id"
        :value="$normalized"
        x-ref="input"
        autocomplete="off"
        data-date-picker="{{ $type }}"
        :class="'pr-9 '.$class"
        {{ $attributes->except(['class'])->merge($model ? ['x-model' => $model] : []) }}
    />
    @if($enableTime)
        <x-hugeicons-calendar-03 class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
    @else
        <x-hugeicons-calendar-01 class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
    @endif
</div>
