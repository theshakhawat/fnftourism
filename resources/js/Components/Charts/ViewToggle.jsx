import { BarChart3, Table2 } from 'lucide-react';
import { cn } from '@/Utils/format';

/** Switch a chart card between the chart and a table of the same numbers. */
export default function ViewToggle({ view, onChange }) {
    const options = [
        { value: 'chart', label: 'Chart', icon: BarChart3 },
        { value: 'table', label: 'Table', icon: Table2 },
    ];

    return (
        <div className="inline-flex rounded-lg bg-gray-100 p-0.5" role="radiogroup" aria-label="View">
            {options.map(({ value, label, icon: Icon }) => (
                <button
                    key={value}
                    type="button"
                    role="radio"
                    aria-checked={view === value}
                    onClick={() => onChange(value)}
                    className={cn(
                        'inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-colors',
                        view === value ? 'bg-white text-ink shadow-xs' : 'text-gray-500 hover:text-ink',
                    )}
                >
                    <Icon className="size-3.5" /> {label}
                </button>
            ))}
        </div>
    );
}
