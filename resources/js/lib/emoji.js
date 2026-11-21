// Pole na vlastné emoji (ikona bucket listu) — zrkadlí src/lib/emoji.ts z appky.

/** Server berie ikonu do 10 znakov; zložené emoji (rodina, vlajka) ich majú viac než jeden. */
const MAX_CHARS = 10;

/**
 * Čo má byť ikonou po tom, čo sa obsah poľa zmenil z `prev` na `next`.
 * Berie sa len to, čo pribudlo — nové emoji staré nahradí a netreba ho mazať.
 */
export function typedEmoji(prev, next) {
    const added = prev && next.startsWith(prev) ? next.slice(prev.length) : next;
    const value = (added.trim() ? added : next).trim();
    return Array.from(value).slice(0, MAX_CHARS).join('');
}
