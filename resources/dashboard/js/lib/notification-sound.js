let sharedAudio = null;
let isUnlocked = false;
let lastPlayedAt = 0;

function getAudio() {
    if (typeof window === 'undefined') return null;

    if (!sharedAudio) {
        const audioUrl = `${window.location.origin}/notification.mp3`;
        sharedAudio = new Audio(audioUrl);
        sharedAudio.preload = 'auto';
        sharedAudio.volume = 0.75;
    }
    return sharedAudio;
}

if (typeof window !== 'undefined') {
    const unlockAudio = () => {
        if (isUnlocked) return;
        const audio = getAudio();
        if (audio) {
            audio
                .play()
                .then(() => {
                    audio.pause();
                    audio.currentTime = 0;
                    isUnlocked = true;
                })
                .catch(() => {});
        }
    };

    window.addEventListener('click', unlockAudio, { once: true, passive: true });
    window.addEventListener('keydown', unlockAudio, { once: true, passive: true });
    window.addEventListener('touchstart', unlockAudio, { once: true, passive: true });
}

export function playNotificationSound() {
    if (typeof window === 'undefined') return;

    const now = Date.now();
    if (now - lastPlayedAt < 1500) {
        return;
    }
    lastPlayedAt = now;

    try {
        const audio = getAudio();
        if (!audio) return;

        audio.currentTime = 0;
        const playPromise = audio.play();
        if (playPromise !== undefined) {
            playPromise.catch((err) => {
                console.warn('[NotificationSound] Audio playback prevented by browser policy:', err);
            });
        }
    } catch (err) {
        console.warn('[NotificationSound] Audio playback failed:', err);
    }
}

if (typeof window !== 'undefined') {
    window.playNotificationSound = playNotificationSound;
}

