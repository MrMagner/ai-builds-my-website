<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clarify Facts — {{ $site->business_name ?: 'Site Builder' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen">
    <div class="max-w-3xl mx-auto py-10 px-4">
        <div class="mb-6">
            <a href="{{ route('home') }}" class="text-sm text-blue-600 hover:underline">&larr; Back to Start</a>
            <h1 class="text-2xl font-bold mt-2">Fact Check & Clarification Needed</h1>
            <p class="text-slate-600 text-sm mt-1">To follow the Golden Rule (never invent facts), please confirm conflicting or missing details before we generate your site.</p>
        </div>

        @if ($site->sources->where('fetch_status', 'blocked')->isNotEmpty())
            <div class="mb-6 p-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm">
                <div class="font-semibold mb-1">Some links blocked direct scraping:</div>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($site->sources->where('fetch_status', 'blocked') as $blocked)
                        <li>{{ $blocked->label }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('sites.clarify.resolve', $site) }}" method="POST" class="bg-white rounded-xl border border-slate-200 p-6 space-y-6">
            @csrf

            @foreach (($site->pending_questions ?? []) as $q)
                <div class="border-b border-slate-100 pb-5 last:border-b-0 last:pb-0">
                    <label class="block font-medium text-slate-800 mb-2">{{ $q['prompt'] }}</label>

                    @if (!empty($q['options']))
                        <div class="space-y-2 mb-3">
                            @foreach ($q['options'] as $opt)
                                <label class="flex items-center gap-2 text-sm text-slate-700">
                                    <input type="radio" name="answers[{{ $q['id'] }}]" value="{{ $opt }}" class="text-blue-600">
                                    <span>{{ $opt }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    @if (!empty($q['allow_custom']))
                        <input type="text" name="custom_answers[{{ $q['id'] }}]" placeholder="Or type exact verified value here (leave blank to skip)..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @endif
                </div>
            @endforeach

            <div class="flex justify-end pt-2">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-5 py-2.5 rounded-lg text-sm cursor-pointer">
                    Generate Website with Confirmed Facts
                </button>
            </div>
        </form>
    </div>
</body>
</html>