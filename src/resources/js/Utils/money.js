/**
 * Format a numeric or decimal string into BDT currency display.
 * Hides `.00` unless showZeroDecimals is true (e.g. 1250 -> ৳1,250, 18.50 -> ৳18.50).
 */
export function formatBdt(amount, showZeroDecimals = false) {
    const raw = String(amount ?? '0').trim();
    const match = raw.match(/^(-)?(\d+)(?:\.(\d+))?$/);
    if (!match) {
        return '৳0';
    }

    const negative = Boolean(match[1]);
    const wholeRaw = match[2].replace(/^0+(?=\d)/, '') || '0';
    const fracRaw = (match[3] ?? '00').padEnd(2, '0').slice(0, 2);

    const formattedWhole = wholeRaw.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    const value =
        !showZeroDecimals && fracRaw === '00'
            ? formattedWhole
            : `${formattedWhole}.${fracRaw}`;

    return `${negative ? '-' : ''}৳${value}`;
}
