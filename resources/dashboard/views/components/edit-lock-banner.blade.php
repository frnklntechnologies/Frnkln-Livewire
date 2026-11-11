@props([
    'entityType' => null,
    'entityId' => null,
    'type' => null,
    'id' => null,
    'lock' => null,
])

@php
    $entityType = $entityType ?? $type;
    $entityId = $entityId ?? $id;

    if (! $entityType || ! $entityId) {
        return;
    }

    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $currentUserId = auth()->id();
    $lockData = is_object($lock) ? (array) $lock : ($lock ?: []);
    $isLockedByOther = !empty($lockData) && isset($lockData['user_id']) && (string)$lockData['user_id'] !== (string)$currentUserId;
    $lockedByName = $lockData['user_name'] ?? __('client.other_user');
    $user = auth()->user();
    $canTakeover = $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['Super Admin', 'Admin']);

    $heartbeatUrl = \Illuminate\Support\Facades\Route::has('edit-lock.heartbeat') ? route('edit-lock.heartbeat') : '';
    $releaseUrl = \Illuminate\Support\Facades\Route::has('edit-lock.release') ? route('edit-lock.release') : '';
    $takeoverUrl = \Illuminate\Support\Facades\Route::has('edit-lock.takeover') ? route('edit-lock.takeover') : '';
@endphp

<div
    x-data="{
        entityType: @js($entityType),
        entityId: @js($entityId),
        isLockedByOther: @js($isLockedByOther),
        lockedByName: @js($lockedByName),
        canTakeover: @js($canTakeover),
        confirmModalOpen: false,
        takingOver: false,
        heartbeatInterval: null,
        csrfToken: '{{ csrf_token() }}',
        heartbeatUrl: @js($heartbeatUrl),
        releaseUrl: @js($releaseUrl),
        takeoverUrl: @js($takeoverUrl),

        async heartbeat() {
            if (this.isLockedByOther) return;
            try {
                const res = await window.http.raw(this.heartbeatUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ type: this.entityType, id: this.entityId })
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data.status === 'locked' && data.lock && String(data.lock.user_id) !== String({{ json_encode($currentUserId) }})) {
                        this.isLockedByOther = true;
                        this.lockedByName = data.lock.user_name || @js(__('client.other_user'));
                        this.notifyStatus();
                    }
                }
            } catch (e) {}
        },

        notifyStatus() {
            window.dispatchEvent(new CustomEvent('lock-status-changed', {
                detail: {
                    isLockedByOther: this.isLockedByOther,
                    lockedByName: this.lockedByName
                }
            }));
        },

        async forceTakeover() {
            this.takingOver = true;
            try {
                const res = await window.http.raw(this.takeoverUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ type: this.entityType, id: this.entityId })
                });
                if (res.ok) {
                    if (window.Livewire && typeof window.Livewire.navigate === 'function') {
                        window.Livewire.navigate(window.location.href);
                    } else {
                        window.location.reload();
                    }
                    return;
                }
            } catch (e) {}
            this.takingOver = false;
            this.confirmModalOpen = false;
        },

        init() {
            this.notifyStatus();
            if (!this.isLockedByOther) {
                this.heartbeat();
                this.heartbeatInterval = setInterval(() => this.heartbeat(), 30000);

                let released = false;
                const release = () => {
                    if (released || !this.releaseUrl) return;
                    released = true;
                    clearInterval(this.heartbeatInterval);
                    const data = new Blob([JSON.stringify({
                        type: this.entityType,
                        id: this.entityId,
                        _token: this.csrfToken
                    })], { type: 'application/json' });
                    navigator.sendBeacon(this.releaseUrl, data);
                };

                // wire:navigate visits do not fire unload events, so release on those too.
                window.addEventListener('pagehide', release);
                window.addEventListener('beforeunload', release);
                document.addEventListener('livewire:navigate', release, { once: true });
            }
        }
    }"
    class="w-full"
>
    {{-- Warning Banner when locked by another user --}}
    <div x-show="isLockedByOther" x-cloak class="w-full">
        <x-ui.alert variant="warning">
            <x-hugeicons-lock-key class="size-4" />
            <div class="col-start-2 flex flex-col sm:flex-row sm:items-center justify-between gap-3 w-full">
                <div class="space-y-0.5">
                    <x-ui.alert-title class="font-semibold">{{ __('views.edit_lock_banner.concurrency_lock') }}</x-ui.alert-title>
                    <x-ui.alert-description>
                        <p>
                            {{ __('views.edit_lock_banner.this_item_is_currently_being_edited') }} <strong class="text-foreground font-semibold" x-text="lockedByName"></strong>{{ __('views.edit_lock_banner.to_avoid_data_loss_your_changes') }}
                        </p>
                    </x-ui.alert-description>
                </div>

                <template x-if="canTakeover">
                    <div class="shrink-0 mt-2 sm:mt-0">
                        <x-ui.button
                            type="button"
                            variant="warning"
                            size="sm"
                            @click="confirmModalOpen = true"
                            class="w-full sm:w-auto"
                        >
                            <x-hugeicons-shield-01 class="h-4 w-4 mr-2" />
                            {{ __('views.edit_lock_banner.force_unlock') }}
                        </x-ui.button>
                    </div>
                </template>
            </div>
        </x-ui.alert>
    </div>

    {{-- Takeover Confirmation Modal --}}
    <x-ui.alert-dialog x-model="confirmModalOpen">
        <div class="space-y-3">
            <div class="flex items-center gap-3 text-amber-500">
                <x-hugeicons-alert-02 class="h-5 w-5 shrink-0" />
                <h3 class="text-base font-semibold leading-tight tracking-tight text-foreground">
                    {{ __('views.edit_lock_banner.force_unlock_2') }}
                </h3>
            </div>

            <p class="text-sm text-muted-foreground leading-relaxed">
                {{ __('views.edit_lock_banner.are_you_sure_you_want_to') }} <strong class="text-foreground font-semibold" x-text="lockedByName"></strong> {{ __('views.edit_lock_banner.may_be_lost') }}
            </p>
        </div>

        <x-slot:footer>
            <x-ui.button
                type="button"
                variant="outline"
                @click="confirmModalOpen = false"
            >
                {{ __('views.shared.cancel') }}
            </x-ui.button>
            <x-ui.button
                type="button"
                variant="warning"
                @click="forceTakeover()"
                x-bind:loading="takingOver"
                loadingText="Assumindo controle..."
            >
                {{ __('views.edit_lock_banner.confirm_unlock') }}
            </x-ui.button>
        </x-slot:footer>
    </x-ui.alert-dialog>
</div>

