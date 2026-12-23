// Reakcie na fotku — jedno emoji od každého z nás. Rovnaká logika ako v natívnej
// appke (src/lib/reactions.ts), kde má aj testy; pri zmene uprav obe.
//
// Nie je to pripnutie (srdiečko v lište): to je spoločné a vyberá fotky do
// koláží a Wrapped. Reakcia patrí tomu, kto ju dal.

/** To, čo dá dvojité ťuknutie. */
export const HEART = '❤️';

/** Prvý riadok výberu. */
export const QUICK = [HEART, '😍', '😂', '🥹', '🔥', '😮'];

/** Zvyšok po ťuknutí na „+". */
export const MORE = [
    '🥰', '😘', '🤗', '😊', '😁', '🤣', '😭',
    '😢', '🥺', '😳', '🙈', '😏', '😜', '🤪',
    '😎', '🤩', '🥳', '😴', '🤔', '🙄', '😱',
    '🤤', '😇', '🫠', '👏', '👌', '👍', '💪',
    '🫶', '🙏', '💋', '💚', '💔', '💯', '🎉',
    '✨', '🌅', '🏔️', '🍕', '🍷', '☕', '🐶',
];

export const reactionOf = (reactions, who) => reactions?.find((r) => r.who === who)?.emoji ?? null;

/** Reakcie po tom, čo `who` zmenil tú svoju (`null` = zrušil). Zmenená ostáva na svojom mieste. */
export function withReaction(reactions, who, emoji) {
    const list = reactions ?? [];
    if (!emoji) return list.filter((r) => r.who !== who);
    if (list.some((r) => r.who === who)) return list.map((r) => (r.who === who ? { who, emoji } : r));

    return [...list, { who, emoji }];
}

/** Ťuknutie na to isté emoji reakciu zruší, na iné ju vymení. */
export const pickReaction = (current, picked) => (current === picked ? null : picked);

/** Rovnaké emoji od oboch je jeden čip s dvoma menami. */
export function groupReactions(reactions) {
    const out = [];

    for (const r of reactions ?? []) {
        const same = out.find((g) => g.emoji === r.emoji);
        if (same) same.who.push(r.who);
        else out.push({ emoji: r.emoji, who: [r.who] });
    }

    return out;
}

/** Dve ťuknutia rýchlo po sebe a na to isté miesto. */
export const isDoubleTap = (prev, tap) =>
    !!prev && tap.at - prev.at <= 400 && Math.hypot(tap.x - prev.x, tap.y - prev.y) <= 40;

/** Horný okraj výberu: nad prstom, ale celý v ploche medzi `min` a `max`. */
export const pickerTop = (touchY, height, min, max) =>
    Math.max(min, Math.min(touchY - height - 28, max - height));
