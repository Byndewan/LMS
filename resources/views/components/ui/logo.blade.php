{{-- Site logo: the uploaded logo from Site Settings, else the built-in mark + app name. --}}
@php
    $settings = \App\Support\SiteMode::settings();
    $logo = $settings?->logo && is_file(public_path($settings->logo)) ? $settings->logo : null;
@endphp
<a href="{{ url('/') }}" {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 text-[26px] font-black tracking-tight text-brand-ink no-underline']) }}>
    @if ($logo)
        <img src="{{ asset($logo) }}" alt="{{ config('app.name') }}" class="h-9 w-auto">
    @else
        <svg class="h-9 w-9" viewBox="0 0 36 36" aria-hidden="true"><rect x="2" y="2" width="32" height="32" rx="10" class="fill-brand"/><path d="M11 10v16h14" class="stroke-brand-on" stroke-width="4" fill="none" stroke-linecap="round" stroke-linejoin="round"/><circle cx="24" cy="12" r="3" fill="#FFC53D"/></svg>
        <span class="lowercase">{{ config('app.name') }}</span>
    @endif
</a>
