// Hlasovky. Zrkadlí src/lib/voice.ts z natívnej appky; na webe sa len prehrávajú.

export const clock = (seconds) => {
    const s = Math.max(0, Math.floor(seconds || 0));
    return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
};

/** Čo ukázať namiesto textu tam, kde sa hlasovka nedá pustiť. */
export const saidText = (x) => x?.text?.trim() || (x?.voice ? `🎙 hlasovka ${clock(x.voice.duration)}` : '');

/** Výšky stĺpčekov (0 až 1); bez uloženej vlny rovná čiara. */
export const barsOf = (peaks, count = 40) => peaks?.length ? peaks.map((p) => p / 100) : Array(count).fill(0.3);
