<x-mail::layout>
{{-- Header --}}
<x-slot:header>
@php
    $brand = rescue(fn () => \App\Models\Setting::branding(), ['name' => config('site.name', config('app.name')), 'tagline' => '', 'logo' => null], false);
    $contact = rescue(fn () => \App\Models\Setting::contact(), [], false);
    $logo = $brand['logo'] ?? null;
@endphp
<x-mail::header :url="config('app.url')">
@if ($logo)
<img src="{{ $logo }}" class="logo" alt="">
@endif
<span class="brand-name">{{ $brand['name'] }}</span>
@if (! empty($brand['tagline']))
<span class="brand-tagline">{{ $brand['tagline'] }}</span>
@endif
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
**{{ $brand['name'] }}**<br>
@if (! empty($contact['address']))
{{ implode(', ', (array) $contact['address']) }}<br>
@endif
@if (! empty($contact['phone']))
Phone: {{ $contact['phone'] }}
@endif
@if (! empty($contact['email']))
 · Email: {{ $contact['email'] }}
@endif
<br>© {{ date('Y') }} {{ $brand['name'] }}. {{ __('All rights reserved.') }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
