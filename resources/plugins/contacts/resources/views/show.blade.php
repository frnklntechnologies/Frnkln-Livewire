@props([
    'contact',
    'messages' => [],
])

@php
    $id = is_array($contact) ? ($contact['id'] ?? 0) : ($contact->id ?? 0);
    $uuid = is_array($contact) ? ($contact['uuid'] ?? $id) : ($contact->uuid ?? $id);
    $name = is_array($contact) ? ($contact['name'] ?? '') : ($contact->name ?? '');
    $email = is_array($contact) ? ($contact['email'] ?? '') : ($contact->email ?? '');
    $phone = is_array($contact) ? ($contact['phone'] ?? '') : ($contact->phone ?? '');
    $address = is_array($contact) ? ($contact['address'] ?? '') : ($contact->address ?? '');
    $subject = is_array($contact) ? ($contact['subject'] ?? '') : ($contact->subject ?? '');
    $content = is_array($contact) ? ($contact['content'] ?? '') : ($contact->content ?? '');
    $status = is_array($contact) ? ($contact['status'] ?? 'new') : ($contact->status ?? 'new');
    $createdAt = is_array($contact) ? ($contact['created_at'] ?? '') : ($contact->created_at ?? '');
    $ipAddress = is_array($contact) ? ($contact['ip_address'] ?? '') : ($contact->ip_address ?? '');
    $userAgent = is_array($contact) ? ($contact['user_agent'] ?? '') : ($contact->user_agent ?? '');
    $repliedAt = is_array($contact) ? ($contact['replied_at'] ?? '') : ($contact->replied_at ?? '');
    $responder = is_array($contact) ? ($contact['responder'] ?? null) : ($contact->responder ?? null);

    $allMessages = !empty($messages) ? $messages : (is_object($contact) && method_exists($contact, 'messages') ? $contact->messages : (is_array($contact) ? ($contact['messages'] ?? []) : []));

    $repliesList = collect($allMessages)->filter(function ($m) {
        $type = is_array($m) ? ($m['type'] ?? '') : ($m->type ?? '');
        return in_array($type, ['email_reply', 'private_note'], true);
    })->values();

    $statusOptions = [
        [
            'value' => 'new',
            'label' => __('contacts::contacts.statuses.new'),
            'icon' => '<span class="h-2 w-2 rounded-full bg-amber-500"></span>',
        ],
        [
            'value' => 'in_progress',
            'label' => __('contacts::contacts.statuses.in_progress'),
            'icon' => '<span class="h-2 w-2 rounded-full bg-blue-500"></span>',
        ],
        [
            'value' => 'replied',
            'label' => __('contacts::contacts.statuses.replied'),
            'icon' => '<span class="h-2 w-2 rounded-full bg-emerald-500"></span>',
        ],
        [
            'value' => 'archived',
            'label' => __('contacts::contacts.statuses.archived'),
            'icon' => '<span class="h-2 w-2 rounded-full bg-slate-400"></span>',
        ],
    ];
    $indexUrl = \Illuminate\Support\Facades\Route::has('contacts.index') ? route('contacts.index') : '#';
    $replyUrl = \Illuminate\Support\Facades\Route::has('contacts.reply') ? route('contacts.reply', $uuid) : '#';
    $noteUrl = \Illuminate\Support\Facades\Route::has('contacts.note') ? route('contacts.note', $uuid) : '#';
    $statusUrl = \Illuminate\Support\Facades\Route::has('contacts.status') ? route('contacts.status', $uuid) : '#';
@endphp

<x-layouts.app
    :breadcrumbs="[
        ['title' => __('contacts::contacts.title'), 'href' => $indexUrl],
        ['title' => $subject ?: 'Detalhes', 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex flex-col gap-6">
            {{-- Page Header --}}
            <div class="flex items-center justify-between">
                <x-heading
                    variant="small"
                    :title="$subject ?: 'Mensagem de Contato'"
                    :description="__('contacts::contacts.messages.view_description')"
                    no-margin />
            </div>

            {{-- 2-Column Standard Frnkln Grid --}}
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                {{-- Main Content (Left Column - 3 cols) --}}
                <div class="lg:col-span-3 space-y-6">
                    {{-- Card 1: Contact Information --}}
                    <x-ui.card>
                        <x-ui.card-header>
                            <x-ui.card-title>
                                {{ __('contacts::contacts.tabs.details') }}
                            </x-ui.card-title>
                        </x-ui.card-header>
                        <x-ui.card-content class="space-y-6">
                            {{-- Row 1: Name, Email, Time --}}
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                        {{ __('contacts::contacts.fields.name') }}
                                    </p>
                                    <p class="mt-1 text-sm font-medium text-foreground">
                                        {{ $name ?: '—' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                        {{ __('contacts::contacts.fields.email') }}
                                    </p>
                                    <p class="mt-1 text-sm font-medium">
                                        <a href="mailto:{{ $email }}" class="text-primary hover:underline break-all">
                                            {{ $email ?: '—' }}
                                        </a>
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                        {{ __('contacts::contacts.fields.created_at') }}
                                    </p>
                                    <p class="mt-1 text-sm font-medium text-foreground">
                                        {{ $createdAt ? \Carbon\Carbon::parse($createdAt)->format('d/m/Y H:i:s') : '—' }}
                                    </p>
                                </div>
                            </div>

                            {{-- Row 2: Address, Phone, Subject --}}
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                        {{ __('contacts::contacts.fields.address') }}
                                    </p>
                                    <p class="mt-1 text-sm font-medium text-foreground">
                                        {{ $address ?: '—' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                        {{ __('contacts::contacts.fields.phone') }}
                                    </p>
                                    <p class="mt-1 text-sm font-medium text-foreground">
                                        @if($phone)
                                            <a href="tel:{{ $phone }}" class="hover:underline">
                                                {{ $phone }}
                                            </a>
                                        @else
                                            —
                                        @endif
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                        {{ __('contacts::contacts.fields.subject') }}
                                    </p>
                                    <p class="mt-1 text-sm font-medium text-foreground">
                                        {{ $subject ?: '—' }}
                                    </p>
                                </div>
                            </div>

                            {{-- Row 3: Message Content --}}
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground mb-2">
                                    {{ __('contacts::contacts.fields.content') }}
                                </p>
                                <div class="rounded-xl border border-border/80 bg-muted/20 p-4 text-sm text-foreground leading-relaxed">
                                    {{ $content }}
                                </div>
                            </div>
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Card 2: Replies --}}
                    <x-ui.card>
                        <x-ui.card-header class="flex flex-row items-center justify-between">
                            <div>
                                <x-ui.card-title>
                                    {{ __('contacts::contacts.tabs.replies') }}
                                </x-ui.card-title>
                                @if(count($repliesList) > 0)
                                    <x-ui.card-description class="mt-0.5">
                                        {{ count($repliesList) }} {{ __('contacts::contacts.interactions') }}
                                    </x-ui.card-description>
                                @endif
                            </div>
                        </x-ui.card-header>
                        <x-ui.card-content class="space-y-6">
                            {{-- Replies History Timeline --}}
                            @if(count($repliesList) > 0)
                                <div class="space-y-4">
                                    @foreach($repliesList as $message)
                                        @php
                                            $mType = is_array($message) ? ($message['type'] ?? '') : ($message->type ?? '');
                                            $mContent = is_array($message) ? ($message['content'] ?? '') : ($message->content ?? '');
                                            $mDate = is_array($message) ? ($message['created_at'] ?? '') : ($message->created_at ?? '');
                                            $mAuthor = is_array($message) ? ($message['author'] ?? null) : ($message->author ?? null);
                                            $mAuthorName = is_array($mAuthor) ? ($mAuthor['name'] ?? 'Administrador') : ($mAuthor?->name ?? 'Administrador');
                                            $mDeliveryStatus = is_array($message) ? ($message['delivery_status'] ?? null) : ($message->delivery_status ?? null);
                                            $mDeliveryError = is_array($message) ? ($message['delivery_error'] ?? null) : ($message->delivery_error ?? null);
                                        @endphp

                                        @if($mType === 'email_reply')
                                            <div class="rounded-xl border border-emerald-500/20 bg-emerald-500/5 p-4 sm:p-5 space-y-3">
                                                <div class="flex items-center justify-between border-b border-emerald-500/15 pb-3">
                                                    <div class="flex items-center gap-2.5">
                                                        <div class="h-8 w-8 rounded-full bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                                                            <x-hugeicons-sent class="h-4 w-4" />
                                                        </div>
                                                        <div>
                                                            <p class="font-semibold text-sm text-foreground">
                                                                {{ $mAuthorName }}
                                                            </p>
                                                            <div class="flex items-center gap-2 mt-0.5">
                                                                <x-ui.badge variant="success">
                                                                    {{ __('contacts::contacts.timeline.email_reply') }}
                                                                </x-ui.badge>
                                                                @if($mDeliveryStatus === 'sent')
                                                                    <span class="text-[11px] text-emerald-600 flex items-center gap-1 font-medium">
                                                                        <x-hugeicons-tick-02 class="h-3 w-3" />
                                                                        {{ __('contacts::contacts.timeline.delivery_sent') }}
                                                                    </span>
                                                                @elseif($mDeliveryStatus === 'failed')
                                                                    <span class="text-[11px] text-destructive flex items-center gap-1 font-medium" data-tooltip="{{ $mDeliveryError }}">
                                                                        <x-hugeicons-alert-circle class="h-3 w-3" />
                                                                        {{ __('contacts::contacts.timeline.delivery_failed') }}
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <span class="text-xs text-muted-foreground">
                                                        {{ $mDate ? \Carbon\Carbon::parse($mDate)->format('d/m/Y H:i') : '' }}
                                                    </span>
                                                </div>
                                                <div class="text-sm text-foreground leading-relaxed prose dark:prose-invert max-w-none prose-p:my-1.5 prose-headings:my-2">
                                                    {!! app(\App\Services\HtmlSanitizerService::class)->sanitize((string) $mContent) !!}
                                                </div>
                                            </div>
                                        @elseif($mType === 'private_note')
                                            <div class="rounded-xl border border-amber-500/20 bg-amber-500/5 dark:border-amber-400/15 dark:bg-amber-400/[0.04] p-4 sm:p-3 space-y-3">
                                                <div class="flex items-center justify-between border-b border-amber-500/15 dark:border-amber-400/10 pb-3">
                                                    <div class="flex items-center gap-2.5">
                                                        <div class="h-8 w-8 rounded-full bg-amber-500/20 dark:bg-amber-400/10 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                                                            <x-hugeicons-square-lock-02 class="h-4 w-4" />
                                                        </div>
                                                        <div>
                                                            <p class="font-semibold text-sm text-foreground">
                                                                {{ $mAuthorName }}
                                                            </p>
                                                            <x-ui.badge variant="warning" class="mt-0.5">
                                                                {{ __('contacts::contacts.timeline.private_note') }}
                                                            </x-ui.badge>
                                                        </div>
                                                    </div>
                                                    <span class="text-xs text-muted-foreground">
                                                        {{ $mDate ? \Carbon\Carbon::parse($mDate)->format('d/m/Y H:i') : '' }}
                                                    </span>
                                                </div>
                                                <div class="text-sm text-foreground leading-relaxed prose dark:prose-invert max-w-none prose-p:my-1.5 prose-headings:my-2">
                                                    {!! app(\App\Services\HtmlSanitizerService::class)->sanitize((string) $mContent) !!}
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            @endif

                            {{-- Inline Unified Composer Section --}}
                            <div
                                x-data="{
                                    isPrivate: false,
                                    replyUrl: '{{ $replyUrl }}',
                                    noteUrl: '{{ $noteUrl }}'
                                }"
                                class="pt-2"
                            >
                                <form
                                    method="POST"
                                    :action="isPrivate ? noteUrl : replyUrl"
                                    class="space-y-3"
                                >
                                    @csrf
                                    <div class="flex items-center justify-between">
                                        <label
                                            class="text-xs font-semibold uppercase text-muted-foreground"
                                            x-text="isPrivate ? '{{ __('contacts::contacts.actions.add_note') }}' : '{{ __('contacts::contacts.actions.send_reply') }}'"
                                        >
                                            {{ __('contacts::views.show.reply_to_sender') }}
                                        </label>
                                        <span
                                            class="text-xs text-muted-foreground"
                                            x-text="isPrivate ? '{{ __('contacts::contacts.form.private_note_hint') }}' : '{{ __('contacts::contacts.form.email_reply_hint', ['email' => $email]) }}'"
                                        >
                                            {{ __('contacts::contacts.form.email_reply_hint', ['email' => $email]) }}
                                        </span>
                                    </div>

                                    {{-- Rich Text Editor (Muse / Plate Parity) --}}
                                    <div
                                        :class="isPrivate
                                            ? 'border-amber-500/80 dark:border-amber-400/30 ring-2 ring-amber-500/20 dark:ring-amber-400/10 shadow-xs focus-within:border-amber-500 dark:focus-within:border-amber-400/50 focus-within:ring-amber-500/30 dark:focus-within:ring-amber-400/20'
                                            : 'border-border focus-within:ring-2 focus-within:ring-primary/20'"
                                        class="rounded-xl border transition-all overflow-hidden bg-background"
                                    >
                                        <x-ui.rich-text-editor
                                            name="content"
                                            id="contact_composer_content"
                                            height="min-h-[180px]"
                                            :placeholder="__('contacts::contacts.form.reply_placeholder')"
                                        />
                                    </div>

                                    @error('content')
                                        <p class="text-xs text-destructive mt-1.5">{{ $message }}</p>
                                    @enderror

                                    {{-- Action Bar --}}
                                    <div class="flex flex-wrap items-center justify-end gap-3 pt-1">
                                        {{-- Button to toggle Private Note --}}
                                        <button
                                            type="button"
                                            @click="isPrivate = !isPrivate"
                                            :class="isPrivate
                                                ? 'border-amber-500/50 bg-amber-500/15 text-amber-700 dark:text-amber-300 hover:bg-amber-500/25'
                                                : 'border-input bg-background text-muted-foreground hover:bg-accent hover:text-foreground'"
                                            class="inline-flex items-center justify-center h-9 px-4 py-2 rounded-md text-sm font-medium border transition-all cursor-pointer shadow-2xs"
                                        >
                                            <x-hugeicons-square-lock-02
                                                class="mr-1.5 h-4 w-4"
                                                ::class="isPrivate ? 'text-amber-600 dark:text-amber-400' : 'text-muted-foreground'"
                                            />
                                            <span x-text="isPrivate ? '{{ __('contacts::contacts.form.private_active') }}' : '{{ __('contacts::contacts.form.mark_private') }}'"></span>
                                        </button>

                                        {{-- Submit Button --}}
                                        <x-ui.button type="submit" class="min-w-[140px]">
                                            <template x-if="isPrivate">
                                                <span class="inline-flex items-center">
                                                    <x-hugeicons-tick-02 class="mr-1.5 h-4 w-4" />
                                                    <span>{{ __('contacts::contacts.form.save_note_button') }}</span>
                                                </span>
                                            </template>
                                            <template x-if="!isPrivate">
                                                <span class="inline-flex items-center">
                                                    <x-hugeicons-sent class="mr-1.5 h-4 w-4" />
                                                    <span>{{ __('contacts::contacts.form.send_reply_button') }}</span>
                                                </span>
                                            </template>
                                        </x-ui.button>
                                    </div>
                                </form>
                            </div>
                        </x-ui.card-content>
                    </x-ui.card>
                </div>

                {{-- Sidebar (Right Column - 1 col) --}}
                <div class="lg:col-span-1 space-y-6">
                    {{-- Card 1: Publicação (Blueprint Pattern - No icon on header per user rule) --}}
                    <x-ui.card class="gap-2">
                        <x-ui.card-header>
                            <x-ui.card-title>
                                {{ __('contacts::contacts.form.publishing') }}
                            </x-ui.card-title>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-3.5">
                            <div class="flex items-center justify-start space-x-2">
                                <x-ui.button type="submit" form="status-form">
                                    <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                                    <span>{{ __('common.save') }}</span>
                                </x-ui.button>
                                <x-ui.button variant="outline" as-child>
                                    <a href="{{ $indexUrl }}">
                                        {{ __('common.cancel') }}
                                    </a>
                                </x-ui.button>
                            </div>
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Card 2: Status (No icon on header per user rule) --}}
                    <x-ui.card class="gap-2">
                        <x-ui.card-header>
                            <x-ui.card-title class="flex items-center gap-1">
                                <span>{{ __('contacts::contacts.fields.status') }}</span>
                                <span class="text-destructive">*</span>
                            </x-ui.card-title>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-3.5">
                            <form id="status-form" method="POST" action="{{ $statusUrl }}">
                                @csrf
                                @method('PATCH')
                                <x-ui.combobox
                                    name="status"
                                    :options="$statusOptions"
                                    :value="$status"
                                    :searchable="false"
                                    class="w-full"
                                />
                            </form>
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Card 3: Metadata / Info (No icon on header per user rule) --}}
                    @if($ipAddress || $repliedAt)
                        <x-ui.card class="gap-2">
                            <x-ui.card-header>
                                <x-ui.card-title class="text-sm font-medium">
                                    {{ __('contacts::contacts.fields.meta') }}
                                </x-ui.card-title>
                            </x-ui.card-header>
                            <x-ui.card-content class="text-xs space-y-2 text-muted-foreground p-3.5">
                                @if($ipAddress)
                                    <div>
                                        <span class="font-semibold text-foreground">{{ __('contacts::views.show.ip') }}</span>
                                        <span class="font-mono">{{ $ipAddress }}</span>
                                    </div>
                                @endif
                                @if($repliedAt)
                                    <div>
                                        <span class="font-semibold text-foreground">
                                            {{ __('contacts::contacts.fields.replied_at') }}:
                                        </span>
                                        <span>{{ \Carbon\Carbon::parse($repliedAt)->format('d/m/Y H:i') }}</span>
                                        @if($responder)
                                            por {{ is_array($responder) ? ($responder['name'] ?? '') : ($responder->name ?? '') }}
                                        @endif
                                    </div>
                                @endif
                            </x-ui.card-content>
                        </x-ui.card>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
