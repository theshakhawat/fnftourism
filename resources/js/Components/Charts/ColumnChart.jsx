import { useState } from 'react';
import { useWidth } from '@/Components/Charts/LineChart';
import { barColor, barColorMuted, formatCompact, formatCount } from '@/Components/Charts/palette';
import { cn } from '@/Utils/format';

const MARGIN = { top: 12, right: 4, bottom: 26, left: 40 };
const GAP = 2;

function niceMax(value) {
    if (value <= 4) {
        return 4;
    }

    const magnitude = 10 ** Math.floor(Math.log10(value / 4));
    const step = [1, 2, 2.5, 5, 10].map((m) => m * magnitude).find((s) => s * 4 >= value);

    return step * 4;
}

/**
 * One column per period (e.g. month), one hue; the last column (the current
 * period) is full colour and earlier ones lighter. `data` is [{ key, label, title, value }].
 */
export default function ColumnChart({ data, label, height = 220, formatValue = formatCount, unit = '' }) {
    const [containerRef, width] = useWidth();
    const [active, setActive] = useState(null);

    const plotWidth = Math.max(0, width - MARGIN.left - MARGIN.right);
    const plotHeight = height - MARGIN.top - MARGIN.bottom;
    const max = niceMax(Math.max(0, ...data.map((item) => item.value)));
    const band = data.length ? plotWidth / data.length : 0;
    const barWidth = Math.max(4, Math.min(36, band * 0.62));
    const y = (value) => plotHeight - (value / max) * plotHeight;
    const ticks = [0, 1, 2, 3, 4].map((i) => (max / 4) * i);
    const activeItem = active !== null ? data[active] : null;
    const tooltipLeft = active !== null ? MARGIN.left + band * active + band / 2 : 0;

    return (
        <div ref={containerRef} className="relative w-full" style={{ height }}>
            {width > 0 && (
                <svg width={width} height={height} role="img" aria-label={label}>
                    <g transform={`translate(${MARGIN.left},${MARGIN.top})`}>
                        {ticks.map((tick) => (
                            <g key={tick}>
                                <line x1={0} x2={plotWidth} y1={y(tick)} y2={y(tick)} stroke="#eef0f3" />
                                <text x={-10} y={y(tick)} dy="0.32em" textAnchor="end" className="fill-gray-400 text-[11px] tabular-nums">
                                    {formatCompact(tick)}
                                </text>
                            </g>
                        ))}

                        {data.map((item, index) => {
                            const barHeight = plotHeight - y(item.value);
                            const x = band * index + (band - barWidth) / 2;
                            const isLast = index === data.length - 1;
                            const radius = Math.min(4, barHeight / 2, barWidth / 2);

                            return (
                                <g key={item.key}>
                                    {item.value > 0 && (
                                        <path
                                            d={`M${x},${plotHeight} V${plotHeight - barHeight + radius} Q${x},${plotHeight - barHeight} ${x + radius},${plotHeight - barHeight} H${x + barWidth - radius} Q${x + barWidth},${plotHeight - barHeight} ${x + barWidth},${plotHeight - barHeight + radius} V${plotHeight} Z`}
                                            fill={isLast || active === index ? barColor : barColorMuted}
                                            className="transition-colors"
                                        />
                                    )}
                                    <text
                                        x={band * index + band / 2}
                                        y={plotHeight + 18}
                                        textAnchor="middle"
                                        className={cn('text-[11px]', isLast ? 'fill-gray-700 font-semibold' : 'fill-gray-400')}
                                    >
                                        {item.label}
                                    </text>
                                    <rect
                                        x={band * index + GAP / 2}
                                        width={Math.max(0, band - GAP)}
                                        height={plotHeight}
                                        fill="transparent"
                                        tabIndex={0}
                                        aria-label={`${item.title}: ${formatValue(item.value)}${unit ? ` ${unit}` : ''}`}
                                        onPointerEnter={() => setActive(index)}
                                        onPointerLeave={() => setActive(null)}
                                        onFocus={() => setActive(index)}
                                        onBlur={() => setActive(null)}
                                        className="focus:outline-none"
                                    />
                                </g>
                            );
                        })}
                    </g>
                </svg>
            )}

            {activeItem && (
                <div
                    className="pointer-events-none absolute top-0 z-10 -translate-x-1/2 rounded-lg bg-white px-3 py-2 text-xs whitespace-nowrap shadow-float ring-1 ring-black/5"
                    style={{ left: Math.min(Math.max(tooltipLeft, 70), width - 70) }}
                    role="status"
                >
                    <p className="font-medium text-gray-500">{activeItem.title}</p>
                    <p className="mt-0.5 font-semibold text-ink tabular-nums">
                        {formatValue(activeItem.value)} {unit}
                    </p>
                </div>
            )}
        </div>
    );
}
