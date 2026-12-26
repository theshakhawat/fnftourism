import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { formatCount, withColors } from '@/Components/Charts/palette';
import { cn } from '@/Utils/format';

const SIZE = 168;
const STROKE = 26;

/**
 * Share of a whole for up to four groups (the rest fold into "Other"), with a
 * legend that prints every value. `items` is [{ label, count, href? }].
 */
export default function DonutChart({ items, label, formatValue = formatCount, centerLabel = 'Total' }) {
    const [active, setActive] = useState(null);
    const segments = withColors(items);
    const total = segments.reduce((sum, item) => sum + item.count, 0);
    const radius = (SIZE - STROKE) / 2;
    const circumference = 2 * Math.PI * radius;
    const visible = segments.filter((item) => item.count > 0);
    // A 2px surface gap between segments, unless one segment fills the ring.
    const gap = visible.length > 1 ? 2 : 0;

    let offset = 0;
    const arcs = segments.map((item) => {
        const length = total ? (item.count / total) * circumference : 0;
        const arc = { ...item, length: Math.max(0, length - gap), offset };
        offset += length;
        return arc;
    });

    const focus = active !== null ? segments[active] : null;

    return (
        <div className="flex flex-col items-center gap-5">
            <div className="relative shrink-0" style={{ width: SIZE, height: SIZE }}>
                <svg width={SIZE} height={SIZE} viewBox={`0 0 ${SIZE} ${SIZE}`} role="img" aria-label={label} className="-rotate-90">
                    <circle cx={SIZE / 2} cy={SIZE / 2} r={radius} fill="none" stroke="#f1f3f5" strokeWidth={STROKE} />
                    {total > 0 &&
                        arcs.map((arc, index) =>
                            arc.count > 0 ? (
                                <circle
                                    key={arc.label}
                                    cx={SIZE / 2}
                                    cy={SIZE / 2}
                                    r={radius}
                                    fill="none"
                                    stroke={arc.color}
                                    strokeWidth={active === index ? STROKE + 4 : STROKE}
                                    strokeDasharray={`${arc.length} ${circumference - arc.length}`}
                                    strokeDashoffset={-arc.offset}
                                    className="transition-[stroke-width]"
                                    onPointerEnter={() => setActive(index)}
                                    onPointerLeave={() => setActive(null)}
                                />
                            ) : null,
                        )}
                </svg>
                <div className="pointer-events-none absolute inset-0 grid place-items-center text-center">
                    <div>
                        <p className="font-display text-2xl leading-none font-bold text-ink tabular-nums">
                            {formatValue(focus ? focus.count : total)}
                        </p>
                        <p className="mt-1 max-w-24 truncate text-[11px] text-gray-500">{focus ? focus.label : centerLabel}</p>
                    </div>
                </div>
            </div>

            <ul className="w-full min-w-0 space-y-0.5">
                {segments.map((item, index) => {
                    const share = total ? Math.round((item.count / total) * 100) : 0;
                    const content = (
                        <>
                            <span className="size-2.5 shrink-0 rounded-sm" style={{ backgroundColor: item.color }} />
                            <span className="min-w-0 flex-1 truncate text-gray-600">{item.label}</span>
                            <span className="font-semibold text-ink tabular-nums">{formatValue(item.count)}</span>
                            <span className="w-9 text-right text-xs text-gray-400 tabular-nums">{share}%</span>
                        </>
                    );
                    const className = cn(
                        'flex items-center gap-2.5 rounded-lg px-2 py-1.5 text-sm transition-colors',
                        active === index && 'bg-gray-50',
                        item.href && 'hover:bg-gray-50',
                    );

                    return (
                        <li key={item.label} onPointerEnter={() => setActive(index)} onPointerLeave={() => setActive(null)}>
                            {item.href ? (
                                <Link href={item.href} className={className}>
                                    {content}
                                </Link>
                            ) : (
                                <div className={className}>{content}</div>
                            )}
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}
