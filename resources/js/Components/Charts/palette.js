/**
 * Chart colours, validated on the white panel surface with the dataviz
 * palette checker (no orange/amber, per the brand).
 *
 * - `lineSeries`: brand green + blue, CVD ΔE 23.7 — two-line charts.
 * - `categorical`: four hues, all pairs pass CVD and normal-vision checks;
 *   the light blue is under 3:1 contrast, so every chart that uses it
 *   prints its values in a legend. A fifth group is never a new hue: it
 *   folds into the neutral `other`.
 */
export const lineSeries = ['#16904a', '#257de0'];

export const categorical = ['#16904a', '#1b64be', '#e24d8b', '#84b9f3'];

export const other = '#c4c9d1';

/** Single-hue bars (magnitude). */
export const barColor = '#16904a';

export const barColorMuted = '#a7d9b8';

/** Give each group its fixed colour; groups past the fourth (and "Other") are grey. */
export function withColors(items) {
    return items.map((item, index) => ({
        ...item,
        color: item.label === 'Other' || index >= categorical.length ? other : categorical[index],
    }));
}

const compact = new Intl.NumberFormat('en-US', { notation: 'compact', maximumFractionDigits: 1 });
const whole = new Intl.NumberFormat('en-US');

export const formatCount = (value) => whole.format(value);

export const formatCompact = (value) => compact.format(value);

export const formatTaka = (value) => `৳${whole.format(value)}`;

export const formatTakaCompact = (value) => `৳${compact.format(value)}`;
