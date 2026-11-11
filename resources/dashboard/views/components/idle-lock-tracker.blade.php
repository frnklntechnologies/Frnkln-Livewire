@props([
    'enable' => false,
    'timeoutMinutes' => 15,
    'isLocked' => false,
    'userId' => null,
    'adminDir' => null,
])

@php
    $adminDir = $adminDir ?? \Frnkln\Support\Helpers::adminPrefix();
    $userId = $userId ?? auth()->id();
    $lockTriggerUrl = route('user.lock');
    $lockScreenUrl = route('user.lock-screen');
@endphp

@if($enable && $userId)
<div
    x-data="{
        enableIdle: @js($enable),
        timeoutMinutes: @js($timeoutMinutes),
        timeoutMs: Math.max(1, @js($timeoutMinutes)) * 60 * 1000,
        isServerLocked: @js($isLocked),
        userId: @js($userId),
        lockTriggerUrl: @js($lockTriggerUrl),
        lockScreenUrl: @js($lockScreenUrl),
        csrfToken: '{{ csrf_token() }}',
        storageKeyLastActivity: 'dashboard_last_activity_' + @js($userId),
        storageKeyIsLocked: 'dashboard_is_locked_' + @js($userId),
        isLockedLocally: false,
        lastActivity: Date.now(),
        lastSavedActivity: 0,
        intervalId: null,

        triggerLock() {
            if (this.isLockedLocally) return;
            this.isLockedLocally = true;

            try {
                if (typeof window.playLockSound === 'function') {
                    window.playLockSound();
                }
                localStorage.setItem(this.storageKeyIsLocked, 'true');
            } catch (e) {}

            window.http.raw(this.lockTriggerUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken,
                    'Accept': 'application/json'
                }
            }).catch(() => {}).finally(() => {
                window.location.href = this.lockScreenUrl;
            });
        },

        init() {
            if (!this.enableIdle) return;

            const now = Date.now();
            this.lastActivity = now;

            try {
                localStorage.removeItem(this.storageKeyIsLocked);
                const storedStr = localStorage.getItem(this.storageKeyLastActivity);
                const stored = storedStr ? Number(storedStr) : 0;
                if (!Number.isNaN(stored) && stored > 0) {
                    if (now - stored < this.timeoutMs) {
                        this.lastActivity = stored;
                    } else {
                        this.triggerLock();
                        return;
                    }
                } else {
                    localStorage.setItem(this.storageKeyLastActivity, String(now));
                }
            } catch (e) {}

            if (this.isServerLocked) {
                this.triggerLock();
                return;
            }

            const handleActivity = () => {
                if (this.isLockedLocally) return;
                const currentTime = Date.now();

                if (currentTime - this.lastActivity < 1000) return;
                this.lastActivity = currentTime;

                if (currentTime - this.lastSavedActivity > 3000) {
                    this.lastSavedActivity = currentTime;
                    try {
                        localStorage.setItem(this.storageKeyLastActivity, String(currentTime));
                    } catch (e) {}
                }
            };

            const events = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'];
            events.forEach(ev => window.addEventListener(ev, handleActivity, { passive: true }));

            this.intervalId = setInterval(() => {
                if (this.isLockedLocally) return;

                let storedActivity = this.lastActivity;
                try {
                    const storedStr = localStorage.getItem(this.storageKeyLastActivity);
                    const stored = storedStr ? Number(storedStr) : 0;
                    if (!Number.isNaN(stored) && stored > 0) {
                        storedActivity = Math.max(storedActivity, stored);
                    }
                } catch (e) {}

                if (Date.now() - storedActivity >= this.timeoutMs) {
                    this.triggerLock();
                }
            }, 1000);

            window.addEventListener('storage', (e) => {
                if (e.key === this.storageKeyIsLocked && e.newValue === 'true') {
                    this.triggerLock();
                } else if (e.key === this.storageKeyLastActivity && e.newValue) {
                    const updated = Number(e.newValue);
                    if (!Number.isNaN(updated) && updated > 0) {
                        this.lastActivity = Math.max(this.lastActivity, updated);
                    }
                }
            });
        }
    }"
    class="hidden"
    aria-hidden="true"
></div>
@endif

