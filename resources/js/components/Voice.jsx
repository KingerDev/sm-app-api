// Prehrávač hlasovky — tlačidlo, vlna a čas. Zrkadlí src/components/VoicePill.tsx
// z natívnej appky.
import { useEffect, useRef, useState } from 'react';
import { barsOf, clock } from '../lib/voice';

// Hrá vždy len jedna; pustenie druhej tú prvú zastaví.
let current = null;

export default function Voice({ voice, ink = 'var(--green)', on = 'var(--paper)', style }) {
    const audio = useRef(null);
    const [playing, setPlaying] = useState(false);
    const [at, setAt] = useState(0);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        const el = audio.current;
        return () => { el?.pause(); };
    }, []);

    const toggle = () => {
        const el = audio.current;
        if (!el.paused) return el.pause();
        if (current !== el) current?.pause();
        current = el;
        setFailed(false);
        // Pauza hneď po pustení prehliadač tiež hlási ako chybu, tá nás nezaujíma.
        el.play().catch((e) => { if (e.name !== 'AbortError') setFailed(true); });
    };

    const seek = (e) => {
        if (!at && !playing) return toggle();
        const box = e.currentTarget.getBoundingClientRect();
        audio.current.currentTime = ((e.clientX - box.left) / box.width) * voice.duration;
    };

    const bars = barsOf(voice.peaks);
    const done = at || playing ? at / voice.duration : 1;

    return (
        <div style={{ display: 'flex', alignItems: 'center', gap: 10, ...style }} onDoubleClick={(e) => e.stopPropagation()}>
            <audio ref={audio} src={voice.url} preload="none"
                onPlay={() => setPlaying(true)} onPause={() => setPlaying(false)}
                onTimeUpdate={(e) => setAt(e.currentTarget.currentTime)}
                onEnded={() => { setPlaying(false); setAt(0); audio.current.currentTime = 0; }}
                onError={() => { setPlaying(false); setFailed(true); }} />
            <button type="button" onClick={toggle} aria-label={playing ? 'pozastaviť hlasovku' : `pustiť hlasovku, ${clock(voice.duration)}`} style={{
                width: 36, height: 36, borderRadius: '50%', border: 'none', cursor: 'pointer', padding: 0, flexShrink: 0,
                background: ink, color: on, display: 'grid', placeItems: 'center',
            }}>
                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true">
                    {playing
                        ? <><rect x="5.5" y="4" width="4.6" height="16" rx="1.4" /><rect x="13.9" y="4" width="4.6" height="16" rx="1.4" /></>
                        : <path d="M7 4.5v15a1 1 0 0 0 1.5.87l13-7.5a1 1 0 0 0 0-1.74l-13-7.5A1 1 0 0 0 7 4.5z" />}
                </svg>
            </button>
            {failed
                ? <span style={{ flex: 1, fontSize: 12, color: ink }}>nedá sa prehrať</span>
                : (
                    <div onClick={seek} style={{ flex: 1, height: 26, display: 'flex', alignItems: 'center', gap: 2, cursor: 'pointer', minWidth: 0 }}>
                        {bars.map((b, i) => (
                            <span key={i} style={{
                                flex: 1, maxWidth: 6, height: Math.max(3, Math.round(b * 26)), borderRadius: 2, background: ink,
                                opacity: (i + 0.5) / bars.length <= done ? 1 : 0.32,
                            }} />
                        ))}
                    </div>
                )}
            <span className="mono" style={{ fontSize: 11, color: ink, minWidth: 30, textAlign: 'right' }}>
                {clock(at || playing ? at : voice.duration)}
            </span>
        </div>
    );
}
