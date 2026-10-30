<img src="{{ asset('images/logo.png') }}" alt="MEGADATA" {{ $attributes }} class="{{ $attributes->get('class', '') }} dark:hidden">
<img src="{{ asset('images/logo-light.png') }}" alt="MEGADATA" {{ $attributes->except('class') }} class="{{ $attributes->get('class', '') }} hidden dark:block">
