let sharedLockAudio = null;
let audioContext = null;
let audioBuffer = null;
let isContextResumed = false;
let lastPlayedAt = 0;

function getAudioUrl() {
    if (typeof window === 'undefined') return '/lock.mp3';
    return `${window.location.origin}/lock.mp3`;
}

function getAudioContext() {
    if (typeof window === 'undefined') return null;
    if (!audioContext) {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (AudioCtx) {
            audioContext = new AudioCtx();
        }
    }
    return audioContext;
}

async function preloadAudioBuffer() {
    if (typeof window === 'undefined' || audioBuffer) return;
    const ctx = getAudioContext();
    if (!ctx) return;

    try {
        const response = await fetch(getAudioUrl());
        const arrayBuffer = await response.arrayBuffer();
        audioBuffer = await ctx.decodeAudioData(arrayBuffer);
    } catch {
        // Ignored - fallback to HTMLAudioElement
    }
}

function getLockAudioElement() {
    if (typeof window === 'undefined') return null;

    if (!sharedLockAudio) {
        sharedLockAudio = new Audio(getAudioUrl());
        sharedLockAudio.preload = 'auto';
        sharedLockAudio.volume = 0.85;
        sharedLockAudio.load();
    }
    return sharedLockAudio;
}

if (typeof window !== 'undefined') {
    getLockAudioElement();
    preloadAudioBuffer();

    const resumeContextOnGesture = () => {
        if (isContextResumed) return;
        const ctx = getAudioContext();
        if (ctx && ctx.state === 'suspended') {
            ctx.resume().then(() => {
                isContextResumed = true;
            }).catch(() => {});
        } else if (ctx && ctx.state === 'running') {
            isContextResumed = true;
        }
    };

    window.addEventListener('click', resumeContextOnGesture, { passive: true });
    window.addEventListener('keydown', resumeContextOnGesture, { passive: true });
    window.addEventListener('touchstart', resumeContextOnGesture, { passive: true });
}

export function playLockSound() {
    if (typeof window === 'undefined') return;

    const now = Date.now();
    if (now - lastPlayedAt < 5000) {
        return;
    }
    lastPlayedAt = now;

    let playedViaWebAudio = false;
    const ctx = getAudioContext();

    if (ctx && audioBuffer) {
        try {
            if (ctx.state === 'suspended') {
                ctx.resume().catch(() => {});
            }

            const source = ctx.createBufferSource();
            const gainNode = ctx.createGain();
            gainNode.gain.value = 0.85;
            source.buffer = audioBuffer;
            source.connect(gainNode);
            gainNode.connect(ctx.destination);
            source.start(0);
            playedViaWebAudio = true;
        } catch {
            playedViaWebAudio = false;
        }
    }

    if (!playedViaWebAudio) {
        try {
            const audio = getLockAudioElement();
            if (!audio) return;

            audio.currentTime = 0;
            const playPromise = audio.play();
            if (playPromise !== undefined) {
                playPromise.catch((err) => {
                    console.warn('[LockSound] Playback prevented by browser policy:', err);
                });
            }
        } catch (err) {
            console.warn('[LockSound] Playback failed:', err);
        }
    }
}

if (typeof window !== 'undefined') {
    window.playLockSound = playLockSound;
}

