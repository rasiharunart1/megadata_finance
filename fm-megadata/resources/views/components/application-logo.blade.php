@if (! ($brandHasCustomLogo ?? false))
<img src="{{ asset('images/logo.png') }}" alt="{{ $brandName ?? 'MEGADATA' }}" {{ $attributes }} class="{{ $attributes->get('class', '') }} dark:hidden">
<img src="{{ asset('images/logo-light.png') }}" alt="{{ $brandName ?? 'MEGADATA' }}" {{ $attributes->except('class') }} class="{{ $attributes->get('class', '') }} hidden dark:block">
@else
<img src="{{ $brandLogoUrl }}" alt="{{ $brandName ?? 'MEGADATA' }}" {{ $attributes }} class="{{ $attributes->get('class', '') }}">
@endif
