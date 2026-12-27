<img src="{{ isset($appearance) && $appearance?->logo_path ? asset('storage/' . $appearance->logo_path) : asset('images/logo-kotak.png') }}" {{ $attributes }} alt="{{ school_short_name() }} Logo">
