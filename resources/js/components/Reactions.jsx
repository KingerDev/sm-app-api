// Reakcie v prehliadači fotiek: výber emoji, čipy pod fotkou a emoji, ktoré
// vyskočí pod prstom. Zrkadlí src/components/Reactions.tsx z natívnej appky.
import { cloneElement, useState } from 'react';
import { Icons } from './shell';
import { groupReactions, MORE, pickerTop, QUICK } from '../lib/reactions';

const CELL = 44;
const PAD = 6;
const COLS = QUICK.length + 1;
const MORE_HEIGHT = Math.ceil(MORE.length / COLS) * CELL + 9;

/** Emoji, ktoré vyskočí na mieste ťuknutia a zmizne. Nové ťuknutie = nový `key`. */
export function ReactionBurst({ emoji, x, y }) {
    return (
        <div className="reaction-burst" style={{ left: x - 80, top: y - 80 }} aria-hidden="true">{emoji}</div>
    );
}

/** Výber reakcie nad prstom. Súradnice sú v rámci prehliadača fotiek, nie okna. */
export function ReactionPicker({ y, current, height, onPick, onClose }) {
    const [more, setMore] = useState(false);
    const boxHeight = CELL + PAD * 2 + (more ? MORE_HEIGHT : 0);

    const cell = (emoji) => (
        <button key={emoji} onClick={() => onPick(emoji)}
            aria-label={current === emoji ? `zrušiť reakciu ${emoji}` : `reagovať ${emoji}`}
            style={{
                width: CELL, height: CELL, borderRadius: '50%', border: 'none', cursor: 'pointer', padding: 0,
                fontSize: 26, lineHeight: 1, display: 'grid', placeItems: 'center',
                background: current === emoji ? 'var(--green)' : 'none',
            }}>{emoji}</button>
    );

    return (
        <div style={{ position: 'absolute', inset: 0, zIndex: 8 }} onClick={onClose}>
            <div onClick={(e) => e.stopPropagation()} style={{
                position: 'absolute', left: '50%', transform: 'translateX(-50%)',
                top: pickerTop(y, boxHeight, 64, height - 24),
                width: COLS * CELL + PAD * 2, padding: PAD, boxSizing: 'border-box',
                borderRadius: CELL / 2 + PAD, background: 'rgba(44, 52, 46, 0.98)',
                boxShadow: '0 6px 24px rgba(0,0,0,0.45)', animation: 'fadeIn 140ms ease both',
            }}>
                <div style={{ display: 'flex' }}>
                    {QUICK.map(cell)}
                    <button onClick={() => setMore((v) => !v)} aria-label={more ? 'menej emoji' : 'ďalšie emoji'} style={{
                        width: 32, height: 32, margin: 6, borderRadius: '50%', border: 'none', cursor: 'pointer', padding: 0,
                        background: 'rgba(250,250,247,0.14)', color: 'var(--paper)', display: 'grid', placeItems: 'center',
                    }}>{cloneElement(more ? Icons.close : Icons.plus, { style: { width: 16, height: 16 } })}</button>
                </div>
                {more && (
                    <div style={{
                        display: 'flex', flexWrap: 'wrap', marginTop: 4, paddingTop: 4,
                        borderTop: '0.5px solid rgba(250,250,247,0.16)',
                    }}>{MORE.map(cell)}</div>
                )}
            </div>
        </div>
    );
}

/** Čipy s reakciami a tlačidlo na pridanie. */
export function ReactionBar({ reactions, me, whoColor, onToggle, onAdd }) {
    return (
        <div className="row" style={{ justifyContent: 'center', gap: 6, padding: '8px 16px' }}>
            {groupReactions(reactions).map((g) => {
                const mine = g.who.includes(me);

                return (
                    <button key={g.emoji} onClick={() => onToggle?.(g.emoji)} disabled={!onToggle}
                        aria-label={`${g.emoji} od ${g.who.join(' a ')}`}
                        style={{
                            height: 34, padding: '0 10px', borderRadius: 999, border: 'none', font: 'inherit',
                            cursor: onToggle ? 'pointer' : 'default', display: 'flex', alignItems: 'center', gap: 5,
                            background: mine ? 'var(--green)' : 'rgba(250,250,247,0.14)',
                        }}>
                        <span style={{ fontSize: 17, lineHeight: 1 }}>{g.emoji}</span>
                        {g.who.map((who) => (
                            <span key={who} style={{ fontWeight: 600, fontSize: 12, color: mine ? 'var(--paper)' : whoColor(who) }}>{who}</span>
                        ))}
                    </button>
                );
            })}
            {onAdd && (
                <button onClick={onAdd} aria-label="pridať reakciu" title="pridať reakciu" style={{
                    width: 34, height: 34, borderRadius: '50%', border: 'none', cursor: 'pointer', padding: 0,
                    background: 'rgba(250,250,247,0.14)', color: 'var(--paper)', display: 'grid', placeItems: 'center',
                }}>{cloneElement(Icons.react, { style: { width: 19, height: 19 } })}</button>
            )}
        </div>
    );
}

/** Reakcie na dlaždici v mriežke — len na pozeranie. */
export function ReactionBadge({ reactions }) {
    const groups = groupReactions(reactions);
    if (!groups.length) return null;

    return (
        <div style={{
            position: 'absolute', right: 5, bottom: 5, height: 22, padding: '0 5px', borderRadius: 999,
            display: 'flex', alignItems: 'center', gap: 2, fontSize: 12, lineHeight: 1,
            background: 'rgba(20,30,22,0.5)', pointerEvents: 'none',
        }}>{groups.map((g) => <span key={g.emoji}>{g.emoji}</span>)}</div>
    );
}
