@php $favicon = \App\Models\Setting::get('app_favicon'); @endphp
@if($favicon)
<link rel="icon" type="image/x-icon" href="{{ asset('storage/'.$favicon) }}">
<link rel="shortcut icon" href="{{ asset('storage/'.$favicon) }}">
@else
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='20' fill='%231D4ED8'/><path d='M30 50l15 15 25-30' stroke='white' stroke-width='8' fill='none' stroke-linecap='round' stroke-linejoin='round'/></svg>">
@endif
