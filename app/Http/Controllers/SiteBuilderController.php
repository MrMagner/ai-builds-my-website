<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\SiteSection;
use App\Models\SiteSource;
use App\Services\GeminiWebsiteService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SiteBuilderController extends Controller
{
    public function index()
    {
        $sites = Site::latest()->take(10)->get();
        return view('builder.create', compact('sites'));
    }

    public function store(Request $request, GeminiWebsiteService $gemini)
    {
        $validated = $request->validate([
            'business_name' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:5000',
            'urls' => 'nullable|string|max:3000',
            'files.*' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,webp',
        ]);

        $baseSlug = Str::slug($validated['business_name'] ?: 'business-site');
        $slug = ($baseSlug ?: 'business-site') . '-' . Str::lower(Str::random(5));

        $site = Site::create([
            'slug' => $slug,
            'business_name' => $validated['business_name'] ?? null,
            'city' => $validated['city'] ?? null,
            'status' => 'draft',
            'theme_color' => '#2563eb',
        ]);

        if (!empty($validated['business_name']) || !empty($validated['city']) || !empty($validated['notes'])) {
            SiteSource::create([
                'site_id' => $site->id,
                'source_type' => 'user_input',
                'label' => 'Direct Business Input',
                'raw_content' => "Business Name: " . ($validated['business_name'] ?? 'N/A')
                    . "\nCity: " . ($validated['city'] ?? 'N/A')
                    . "\nDetails: " . ($validated['notes'] ?? 'N/A'),
                'fetch_status' => 'ok',
            ]);
        }

        if (!empty($validated['urls'])) {
            $lines = preg_split('/[\r\n,]+/', $validated['urls']);
            foreach ($lines as $line) {
                $url = trim($line);
                if ($url === '') {
                    continue;
                }
                if (!preg_match('#^https?://#i', $url)) {
                    $url = 'https://' . $url;
                }
                $fetched = $gemini->fetchUrlSafely($url);
                SiteSource::create([
                    'site_id' => $site->id,
                    'source_type' => 'url',
                    'label' => $url,
                    'raw_content' => $fetched['text'],
                    'fetch_status' => $fetched['status'],
                ]);
            }
        }

        if (!empty($validated['business_name'])) {
            $searchQuery = trim($validated['business_name'] . ' ' . ($validated['city'] ?? ''));
            $searchSummary = $gemini->searchWebSafely($searchQuery);
            SiteSource::create([
                'site_id' => $site->id,
                'source_type' => 'web_search',
                'label' => "Web Search: {$searchQuery}",
                'raw_content' => $searchSummary,
                'fetch_status' => 'ok',
            ]);
        }
        
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $mime = $file->getMimeType();
                $originalName = $file->getClientOriginalName();

                if ($mime === 'application/pdf') {
                    try {
                        $parser = new \Smalot\PdfParser\Parser();
                        $pdf = $parser->parseFile($file->getRealPath());
                        $text = mb_substr(trim($pdf->getText()), 0, 12000);
                        SiteSource::create([
                            'site_id' => $site->id,
                            'source_type' => 'pdf',
                            'label' => $originalName,
                            'raw_content' => $text !== '' ? $text : "PDF [{$originalName}] had no extractable text.",
                            'fetch_status' => 'ok',
                        ]);
                    } catch (\Throwable $e) {
                        SiteSource::create([
                            'site_id' => $site->id,
                            'source_type' => 'pdf',
                            'label' => $originalName,
                            'raw_content' => "Could not parse PDF [{$originalName}]: {$e->getMessage()}",
                            'fetch_status' => 'failed',
                        ]);
                    }
                } else {
                    $storedPath = $file->store("sites/{$site->id}", 'public');
                    SiteSource::create([
                        'site_id' => $site->id,
                        'source_type' => 'image',
                        'label' => $originalName,
                        'file_path' => $storedPath,
                        'raw_content' => "Uploaded image file: {$originalName} (inspect image visually for facts, prices, or contact info).",
                        'fetch_status' => 'ok',
                    ]);
                }
            }
        }

        $site->load('sources');
        $extraction = $gemini->extractFactsAndConflicts($site);

        $facts = $extraction['verified_facts'] ?? [];
        if (empty($site->business_name) && !empty($facts['business_name'])) {
            $site->business_name = $facts['business_name'];
        }
        if (empty($site->city) && !empty($facts['city'])) {
            $site->city = $facts['city'];
        }

        $questions = [];
        foreach (($extraction['candidate_matches'] ?? []) as $idx => $match) {
            $label = is_array($match) ? json_encode($match) : (string) $match;
            $questions[] = [
                'id' => 'match_' . $idx,
                'key' => 'confirmed_entity',
                'prompt' => 'Multiple businesses match your name/city. Which one is yours?',
                'options' => [$label, 'None of these / My details are in my notes or files'],
                'allow_custom' => true,
            ];
        }

        foreach (($extraction['conflicts'] ?? []) as $idx => $conflict) {
            $field = $conflict['field'] ?? 'conflicting_field';
            $options = array_values(array_filter((array) ($conflict['options'] ?? [])));
            $questions[] = [
                'id' => 'conflict_' . $idx,
                'key' => $field,
                'prompt' => ($conflict['reason'] ?? "Conflicting values found for {$field}.") . ' Choose the right one or enter the exact value:',
                'options' => $options,
                'allow_custom' => true,
            ];
        }

        foreach (($extraction['clarification_questions'] ?? []) as $idx => $q) {
            $questions[] = [
                'id' => 'clarify_' . $idx,
                'key' => $q['key'] ?? 'additional_info',
                'prompt' => $q['question'] ?? 'Please confirm this missing detail:',
                'options' => [],
                'allow_custom' => true,
            ];
        }

        $site->verified_facts = $facts;
        $site->pending_questions = $questions;
        $site->status = count($questions) > 0 ? 'needs_clarification' : 'draft';
        $site->save();

        if (count($questions) > 0) {
            return redirect()->route('sites.clarify', $site);
        }

        $this->buildSectionsFromFacts($site, $gemini);
        return redirect()->route('sites.edit', $site);
    }

    public function clarify(Site $site)
    {
        $site->load('sources');
        return view('builder.clarify', compact('site'));
    }

    public function resolveClarifications(Request $request, Site $site, GeminiWebsiteService $gemini)
    {
        $facts = $site->verified_facts ?? [];
        $answers = $request->input('answers', []);
        $customAnswers = $request->input('custom_answers', []);

        foreach (($site->pending_questions ?? []) as $q) {
            $qid = $q['id'];
            $key = $q['key'];
            $chosen = trim((string) ($customAnswers[$qid] ?? ''));
            if ($chosen === '') {
                $chosen = trim((string) ($answers[$qid] ?? ''));
            }
            if ($chosen !== '') {
                $facts[$key] = $chosen;
            }
        }

        $site->verified_facts = $facts;
        if (!empty($facts['business_name'])) {
            $site->business_name = $facts['business_name'];
        }
        $site->pending_questions = [];
        $site->status = 'draft';
        $site->save();

        $this->buildSectionsFromFacts($site, $gemini);

        return redirect()->route('sites.edit', $site);
    }

    public function edit(Site $site)
    {
        $site->load(['sections', 'sources']);
        return view('builder.edit', compact('site'));
    }

    public function updateSection(Request $request, Site $site, SiteSection $section)
    {
        abort_unless($section->site_id === $site->id, 404);

        $rawContent = $request->input('content', []);
        $section->content = $rawContent;
        $section->save();

        if ($request->filled('theme_color')) {
            $site->update(['theme_color' => $request->input('theme_color')]);
        }

        return back()->with('status', ucfirst($section->section_key) . ' section saved to MySQL.');
    }

    public function regenerateSection(Request $request, Site $site, GeminiWebsiteService $gemini)
    {
        $request->validate([
            'section_id' => 'required|exists:site_sections,id',
            'instruction' => 'nullable|string|max:1000',
        ]);

        $section = SiteSection::where('site_id', $site->id)->findOrFail($request->input('section_id'));
        $updatedContent = $gemini->regenerateSingleSection(
            $site,
            $section->section_key,
            $section->content ?? [],
            $request->input('instruction')
        );

        $section->content = $updatedContent;
        $section->save();

        return back()->with('status', ucfirst($section->section_key) . ' section regenerated with AI.');
    }

    public function publish(Request $request, Site $site)
    {
        if ($request->filled('theme_color')) {
            $site->theme_color = $request->input('theme_color');
        }
        $site->status = 'published';
        $site->save();

        return redirect()->route('sites.edit', $site)
            ->with('status', 'Site published! Shareable public URL is live.');
    }

    public function publicShow(string $slug)
    {
        $site = Site::with('sections')->where('slug', $slug)->firstOrFail();
        return view('builder.public', compact('site'));
    }

    private function buildSectionsFromFacts(Site $site, GeminiWebsiteService $gemini): void
    {
        $generated = $gemini->generateWebsiteSections($site);

        $order = [
            'hero' => 'Hero Banner',
            'about' => 'About Us',
            'offerings' => 'Services & Pricing',
            'contact' => 'Visit & Contact',
        ];

        $site->sections()->delete();

        $i = 1;
        foreach ($order as $key => $title) {
            SiteSection::create([
                'site_id' => $site->id,
                'section_key' => $key,
                'title' => $title,
                'content' => $generated[$key] ?? [],
                'sort_order' => $i++,
            ]);
        }
    }
}