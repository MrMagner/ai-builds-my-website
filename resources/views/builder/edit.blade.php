<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Site — {{ $site->business_name ?: 'Builder' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen">
    <div class="max-w-5xl mx-auto py-8 px-4 space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4 bg-white p-5 rounded-xl border border-slate-200">
            <div>
                <a href="{{ route('home') }}" class="text-xs text-blue-600 hover:underline">&larr; New Site</a>
                <h1 class="text-2xl font-bold mt-1">{{ $site->business_name ?: 'Untitled Business' }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Status: <span class="font-semibold">{{ strtoupper($site->status) }}</span>
                    · Public URL: <a href="{{ route('sites.public', $site->slug) }}" target="_blank" class="text-blue-600 underline">{{ url('/p/' . $site->slug) }}</a>
                </p>
            </div>

            <form action="{{ route('sites.publish', $site) }}" method="POST" class="flex items-center gap-3">
                @csrf
                <label class="text-xs text-slate-600 flex items-center gap-1.5">
                    Theme
                    <input type="color" name="theme_color" value="{{ $site->theme_color }}" class="h-8 w-10 rounded cursor-pointer border-0">
                </label>
                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-4 py-2 rounded-lg cursor-pointer">
                    Publish Site
                </button>
            </form>
        </div>

        @if (session('status'))
            <div class="p-3.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
                {{ session('status') }}
            </div>
        @endif

        @foreach ($site->sections as $section)
            @php $c = $section->content ?? []; @endphp
            <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <h2 class="text-lg font-semibold">{{ $section->title }} <span class="text-xs font-normal text-slate-400">({{ $section->section_key }})</span></h2>

                    <form action="{{ route('sites.regenerate', $site) }}" method="POST" class="flex items-center gap-2">
                        @csrf
                        <input type="hidden" name="section_id" value="{{ $section->id }}">
                        <input type="text" name="instruction" placeholder="Optional tweak (e.g., make shorter)..." class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs w-52">
                        <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white text-xs font-medium px-3 py-1.5 rounded-lg cursor-pointer">
                            Regenerate Section
                        </button>
                    </form>
                </div>

                <form action="{{ route('sections.update', [$site, $section]) }}" method="POST" class="space-y-3">
                    @csrf
                    @method('PUT')

                    @if ($section->section_key === 'hero')
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Headline</label>
                            <input type="text" name="content[headline]" value="{{ $c['headline'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Subheadline</label>
                            <textarea name="content[subheadline]" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $c['subheadline'] ?? '' }}</textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">CTA Button Text</label>
                            <input type="text" name="content[cta_text]" value="{{ $c['cta_text'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    @elseif ($section->section_key === 'about')
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Heading</label>
                            <input type="text" name="content[heading]" value="{{ $c['heading'] ?? 'About Us' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Body</label>
                            <textarea name="content[body]" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $c['body'] ?? '' }}</textarea>
                        </div>
                    @elseif ($section->section_key === 'offerings')
    @php $items = $c['items'] ?? []; @endphp
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Heading</label>
        <input type="text" name="content[heading]" value="{{ $c['heading'] ?? 'Services & Pricing' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    @for ($idx = 0; $idx < max(count($items), 5); $idx++)
        @php $item = $items[$idx] ?? []; @endphp
        <div class="grid grid-cols-1 md:grid-cols-3 gap-2 p-3 bg-slate-50 rounded-lg">
            <input type="text" name="content[items][{{ $idx }}][name]" value="{{ $item['name'] ?? '' }}" placeholder="Item / Service (e.g., Filter Kaapi)" class="rounded border border-slate-300 px-2.5 py-1.5 text-sm bg-white">
            <input type="text" name="content[items][{{ $idx }}][price]" value="{{ $item['price'] ?? '' }}" placeholder="Price (e.g., ₹180)" class="rounded border border-slate-300 px-2.5 py-1.5 text-sm bg-white">
            <input type="text" name="content[items][{{ $idx }}][description]" value="{{ $item['description'] ?? '' }}" placeholder="Description (optional)" class="rounded border border-slate-300 px-2.5 py-1.5 text-sm bg-white">
        </div>
    @endfor
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Heading</label>
                            <input type="text" name="content[heading]" value="{{ $c['heading'] ?? 'Services & Pricing' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        @foreach (($c['items'] ?? []) as $idx => $item)
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-2 p-3 bg-slate-50 rounded-lg">
                                <input type="text" name="content[items][{{ $idx }}][name]" value="{{ $item['name'] ?? '' }}" placeholder="Item / Service" class="rounded border border-slate-300 px-2.5 py-1.5 text-sm bg-white">
                                <input type="text" name="content[items][{{ $idx }}][price]" value="{{ $item['price'] ?? '' }}" placeholder="Price (optional)" class="rounded border border-slate-300 px-2.5 py-1.5 text-sm bg-white">
                                <input type="text" name="content[items][{{ $idx }}][description]" value="{{ $item['description'] ?? '' }}" placeholder="Description (optional)" class="rounded border border-slate-300 px-2.5 py-1.5 text-sm bg-white">
                            </div>
                        @endforeach
                    @elseif ($section->section_key === 'contact')
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Address</label>
                                <input type="text" name="content[address]" value="{{ $c['address'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Phone</label>
                                <input type="text" name="content[phone]" value="{{ $c['phone'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Email</label>
                                <input type="text" name="content[email]" value="{{ $c['email'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Hours</label>
                                <input type="text" name="content[hours]" value="{{ $c['hours'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                        </div>
                    @endif

                    <div class="pt-1">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium px-4 py-2 rounded-lg cursor-pointer">
                            Save Section Changes
                        </button>
                    </div>
                </form>
            </div>
        @endforeach
    </div>
</body>
</html>