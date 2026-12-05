<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $site->business_name ?: 'Business Website' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white text-slate-900">
    @php
        $sections = $site->sections->keyBy('section_key');
        $hero = $sections['hero']->content ?? [];
        $about = $sections['about']->content ?? [];
        $offerings = $sections['offerings']->content ?? [];
        $contact = $sections['contact']->content ?? [];
        $accent = $site->theme_color ?: '#2563eb';
    @endphp

    <header class="text-white py-20 px-6" style="background-color: {{ $accent }};">
        <div class="max-w-4xl mx-auto">
            <p class="text-xs uppercase tracking-widest opacity-85 mb-2">{{ $site->business_name }}{{ $site->city ? ' · ' . $site->city : '' }}</p>
            <h1 class="text-4xl md:text-5xl font-bold leading-tight">{{ $hero['headline'] ?? ($site->business_name ?: 'Welcome') }}</h1>
            @if (!empty($hero['subheadline']))
                <p class="mt-4 text-lg opacity-95 max-w-2xl">{{ $hero['subheadline'] }}</p>
            @endif
            @if (!empty($hero['cta_text']))
                <a href="#contact" class="inline-block mt-7 bg-white text-slate-900 font-semibold px-6 py-3 rounded-lg text-sm shadow">
                    {{ $hero['cta_text'] }}
                </a>
            @endif
        </div>
    </header>

    <main class="max-w-4xl mx-auto py-14 px-6 space-y-14">
        @if (!empty($about['body']))
            <section>
                <h2 class="text-2xl font-bold mb-3">{{ $about['heading'] ?? 'About Us' }}</h2>
                <p class="text-slate-700 leading-relaxed">{{ $about['body'] }}</p>
            </section>
        @endif

        @if (!empty($offerings['items']))
            <section>
                <h2 class="text-2xl font-bold mb-5">{{ $offerings['heading'] ?? 'Services & Pricing' }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($offerings['items'] as $item)
                        @if (!empty($item['name']))
                            <div class="border border-slate-200 rounded-xl p-4">
                                <div class="flex items-baseline justify-between gap-2">
                                    <h3 class="font-semibold text-slate-900">{{ $item['name'] }}</h3>
                                    @if (!empty($item['price']))
                                        <span class="text-sm font-semibold" style="color: {{ $accent }};">{{ $item['price'] }}</span>
                                    @endif
                                </div>
                                @if (!empty($item['description']))
                                    <p class="text-sm text-slate-600 mt-1.5">{{ $item['description'] }}</p>
                                @endif
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        <section id="contact" class="bg-slate-50 border border-slate-200 rounded-xl p-6">
            <h2 class="text-2xl font-bold mb-4">{{ $contact['heading'] ?? 'Visit & Contact' }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm text-slate-700">
                @if (!empty($contact['address']))
                    <div><span class="font-semibold text-slate-900">Address:</span> {{ $contact['address'] }}</div>
                @endif
                @if (!empty($contact['phone']))
                    <div><span class="font-semibold text-slate-900">Phone:</span> {{ $contact['phone'] }}</div>
                @endif
                @if (!empty($contact['email']))
                    <div><span class="font-semibold text-slate-900">Email:</span> {{ $contact['email'] }}</div>
                @endif
                @if (!empty($contact['hours']))
                    <div><span class="font-semibold text-slate-900">Hours:</span> {{ $contact['hours'] }}</div>
                @endif
            </div>
        </section>
    </main>
</body>
</html>