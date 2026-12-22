// Timer istirahat berbasis timestamp akhir (US-20): benar setelah layar terkunci.

export function remainingSeconds(endsAtMs, nowMs) {
    return Math.max(0, Math.ceil((endsAtMs - nowMs) / 1000));
}

export function formatMMSS(totalSeconds) {
    const s = Math.max(0, Math.floor(totalSeconds));
    return `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`;
}

export function extend(endsAtMs, seconds) {
    return endsAtMs + seconds * 1000;
}
