<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Builds My Website — Websites.co.in</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen">
    <div class="max-w-4xl mx-auto py-10 px-4">
        <div class="mb-8">
            <span class="text-xs font-semibold uppercase tracking-wider px-2.5 py-1 rounded bg-blue-100 text-blue-700">Laravel + Gemini</span>
            <h1 class="text-3xl font-bold mt-2">AI Builds My Website</h1>
            <p class="text-slate-600 mt-1">Share whatever you have. We verify facts without inventing details, resolve conflicts, and generate a publishable site.</p>
        </div>

        @if ($errors->any())
            <div class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('sites.store') }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-5">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Business Name</label>
                    <input type="text" name="business_name" value="{{ old('business_name') }}" placeholder="e.g., Brew & Bean Cafe" class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">City / Location</label>
                    <input type="text" name="city" value="{{ old('city') }}" placeholder="e.g., Vijayawada" class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Links (Social media, Google Business, website — one per line)</label>
                <textarea name="urls" rows="3" placeholder="https://instagram.com/example&#10;https://g.page/example" class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">{{ old('urls') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Files (PDF brochures, price lists, photos — up to 10MB each)</label>
                <input type="file" name="files[]" multiple accept=".pdf,image/*" class="block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Additional Notes / Known Facts</label>
                <textarea name="notes" rows="3" placeholder="Paste menu items, phone numbers, hours, or special instructions..." class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">{{ old('notes') }}</textarea>
            </div>

            <div class="pt-2 flex items-center justify-between">
                <span class="text-xs text-slate-500">Golden Rule: Unverified facts are flagged instead of guessed.</span>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-5 py-2.5 rounded-lg text-sm cursor-pointer">
                    Analyze & Build Website
                </button>
            </div>
        </form>

        @if ($sites->isNotEmpty())
            <div class="mt-10">
                <h2 class="text-lg font-semibold text-slate-800 mb-3">Recent Sites</h2>
                <div class="bg-white rounded-xl border border-slate-200 divide-y">
                    @foreach ($sites as $item)
                        <div class="p-4 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="font-medium text-slate-900">{{ $item->business_name ?: 'Untitled Business' }} <span class="text-slate-400 text-sm">({{ $item->city ?: 'No city' }})</span></div>
                                <div class="text-xs text-slate-500 mt-0.5">Status: <span class="font-semibold">{{ $item->status }}</span> · Slug: <code>/p/{{ $item->slug }}</code></div>
                            </div>
                            <div class="flex items-center gap-3 text-sm">
                                @if ($item->status === 'needs_clarification')
                                    <a href="{{ route('sites.clarify', $item) }}" class="text-amber-700 font-medium hover:underline">Resolve Conflicts</a>
                                @else
                                    <a href="{{ route('sites.edit', $item) }}" class="text-blue-600 font-medium hover:underline">Edit</a>
                                @endif
                                @if ($item->status === 'published')
                                    <a href="{{ route('sites.public', $item->slug) }}" target="_blank" class="text-emerald-600 font-medium hover:underline">View Live</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</body>
</html>