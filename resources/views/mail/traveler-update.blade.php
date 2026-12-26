{{--
    One layout for every email a traveler gets about a booking, visa application or payment.

    $status   badge text          $tone     success | info | error
    $heading  big title           $name     traveler's name
    $intro    lines above the details table
    $details  label => value rows (plain text)
    $actionText / $actionUrl      the button
    $outro    lines below the button
--}}
<x-mail::message>
<span class="status status-{{ $tone }}">{{ $status }}</span>

# {{ $heading }}

Hello {{ $name }},

@foreach ($intro as $line)
{{ $line }}

@endforeach
@if (! empty($details))
<x-mail::table>
| Details | |
|:--|:--|
@foreach ($details as $label => $value)
| {{ $label }} | **{{ str_replace(['|', "\n"], ['/', ' '], (string) $value) }}** |
@endforeach
</x-mail::table>
@endif

@if (! empty($actionUrl))
<x-mail::button :url="$actionUrl">
{{ $actionText }}
</x-mail::button>
@endif

@foreach ($outro as $line)
{{ $line }}

@endforeach
Thank you,<br>
The {{ $site }} team
</x-mail::message>
