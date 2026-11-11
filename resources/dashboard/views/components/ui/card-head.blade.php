@props([
    'title' => null,
    'description' => null,
    'icon' => null,
    'action' => null,
    'wrapInHeader' => true,
    'class' => '',
    'headerClass' => '',
])

<x-card-head
    :title="$title"
    :description="$description"
    :icon="$icon"
    :action="$action"
    :wrap-in-header="$wrapInHeader"
    :class="$class"
    :header-class="$headerClass"
    {{ $attributes }}
>
    @if(isset($action))
        <x-slot:action>{{ $action }}</x-slot:action>
    @elseif(isset($actions))
        <x-slot:action>{{ $actions }}</x-slot:action>
    @endif
    {{ $slot }}
</x-card-head>
