import { useState } from 'react';
import LineChart from '@/Components/Charts/LineChart';
import ViewToggle from '@/Components/Charts/ViewToggle';
import { formatCompact, formatCount } from '@/Components/Charts/palette';
import PanelCard from '@/Components/Panel/PanelCard';

/**
 * Daily lines with period totals above them and a table view.
 * `series` is [{ key, label, color }]; `data` is [{ date, label, [key]: number }].
 */
export default function TrendCard({
    title,
    description,
    data,
    series,
    formatValue = formatCount,
    formatTick = formatCompact,
    action,
    className,
}) {
    const [view, setView] = useState('chart');
    const totals = Object.fromEntries(series.map((line) => [line.key, data.reduce((sum, day) => sum + day[line.key], 0)]));

    return (
        <PanelCard
            title={title}
            description={description}
            action={
                <div className="flex items-center gap-2">
                    {action}
                    <ViewToggle view={view} onChange={setView} />
                </div>
            }
            className={className}
        >
            <ul className="mb-5 flex flex-wrap gap-x-8 gap-y-3">
                {series.map((line) => (
                    <li key={line.key}>
                        <p className="flex items-center gap-2 text-xs text-gray-500">
                            {series.length > 1 && (
                                <span className="h-0.5 w-3.5 rounded-full" style={{ backgroundColor: line.color }} />
                            )}
                            {line.label}
                        </p>
                        <p className="mt-1 font-display text-2xl font-bold text-ink tabular-nums">
                            {formatValue(totals[line.key])}
                        </p>
                    </li>
                ))}
            </ul>

            {view === 'chart' ? (
                <LineChart data={data} series={series} label={title} formatValue={formatValue} formatTick={formatTick} />
            ) : (
                <div className="h-[260px] overflow-y-auto rounded-lg border border-gray-100">
                    <table className="w-full text-sm">
                        <thead className="sticky top-0 bg-gray-50 text-xs text-gray-500">
                            <tr>
                                <th className="px-4 py-2 text-left font-medium">Date</th>
                                {series.map((line) => (
                                    <th key={line.key} className="px-4 py-2 text-right font-medium">
                                        {line.label}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100">
                            {[...data].reverse().map((day) => (
                                <tr key={day.date}>
                                    <td className="px-4 py-2 text-gray-600">{day.label}</td>
                                    {series.map((line) => (
                                        <td key={line.key} className="px-4 py-2 text-right font-medium text-ink tabular-nums">
                                            {formatValue(day[line.key])}
                                        </td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </PanelCard>
    );
}
