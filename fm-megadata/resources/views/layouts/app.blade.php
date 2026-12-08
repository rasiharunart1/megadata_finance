@include('layouts.shell', ['platform' => \App\Support\Navigation::isPlatformMode(Auth::user())])
