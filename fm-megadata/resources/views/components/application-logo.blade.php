@if (! ($brandHasCustomLogo ?? false))
<img src="{{ asset('images/logo.svg') }}" alt="{{ $brandName ?? config('brand.name') }}" {{ $attributes }} class="{{ $attributes->get('class', '') }} dark:hidden">
<img src="{{ asset('images/logo-light.svg') }}" alt="{{ $brandName ?? config('brand.name') }}" {{ $attributes->except('class') }} class="{{ $attributes->get('class', '') }} hidden dark:block">
@else
<img src="{{ $brandLogoUrl }}" alt="{{ $brandName ?? config('brand.name') }}" {{ $attributes }} class="{{ $attributes->get('class', '') }}">
@endif
