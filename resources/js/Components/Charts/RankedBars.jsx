import { Link } from '@inertiajs/react';
import { barColor, formatCount } from '@/Components/Charts/palette';

/**
 * Largest first, one hue, value printed at the end of each bar.
 * `items` is [{ key, label, count, href?, icon? }] where icon is a node shown before the label.
 */
export default function RankedBars({ items, formatValue = formatCount, empty = 'No data yet.' }) {
    const max = Math.max(1, ...items.map((item) => item.count));

    if (items.length === 0) {
        return <p className="py-6 text-center text-sm text-gray-500">{empty}</p>;
    }

    return (
        <ul className="space-y-3">
            {items.map((item) => {
                const body = (
                    <>
                        <div className="flex items-center justify-between gap-3 text-sm">
                            <span className="flex min-w-0 items-center gap-2 text-gray-700">
                                {item.icon}
                                <span className="truncate">{item.label}</span>
                            </span>
                            <span className="shrink-0 font-semibold text-ink tabular-nums">{formatValue(item.count)}</span>
                        </div>
                        <div className="mt-1.5 h-2 rounded-full bg-gray-100">
                            <div
                                className="h-2 rounded-full"
                                style={{ width: `${Math.max(2, (item.count / max) * 100)}%`, backgroundColor: barColor }}
                            />
                        </div>
                    </>
                );

                return (
                    <li key={item.key ?? item.label}>
                        {item.href ? (
                            <Link href={item.href} className="-mx-2 block rounded-lg px-2 py-1 hover:bg-gray-50">
                                {body}
                            </Link>
                        ) : (
                            body
                        )}
                    </li>
                );
            })}
        </ul>
    );
}
