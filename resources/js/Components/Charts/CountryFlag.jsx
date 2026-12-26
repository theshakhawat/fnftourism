import { Globe } from 'lucide-react';

/** A country's flag (from flagcdn.com) or a globe when the country is not known. */
export default function CountryFlag({ code, name, className = 'h-3.5 w-5' }) {
    if (!code) {
        return <Globe className="size-4 shrink-0 text-gray-400" aria-hidden="true" />;
    }

    const lower = code.toLowerCase();

    return (
        <img
            src={`https://flagcdn.com/w40/${lower}.png`}
            srcSet={`https://flagcdn.com/w80/${lower}.png 2x`}
            alt={name ? `${name} flag` : `${code} flag`}
            loading="lazy"
            className={`${className} shrink-0 rounded-[2px] object-cover ring-1 ring-black/10`}
        />
    );
}
