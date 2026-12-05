<?php

namespace App\Services;

use App\Models\Site;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiWebsiteService
{
    private string $apiKey;
    private string $model;

    public function __construct()
    {
        $this->apiKey = (string) config('services.gemini.key', env('GEMINI_API_KEY'));
        $this->model = (string) env('GEMINI_MODEL', 'gemini-2.5-flash');

        if ($this->apiKey === '') {
            throw new RuntimeException('GEMINI_API_KEY is missing in .env');
        }
    }

    public function fetchUrlSafely(string $url): array
    {
        try {
            $response = Http::timeout(6)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                ])
                ->get($url);

            $status = $response->status();
            $body = $response->body();
            $lower = strtolower($body);

            $looksBlocked = in_array($status, [401, 403, 405, 429, 999], true)
                || str_contains($lower, 'login')
                || str_contains($lower, 'sign in')
                || str_contains($lower, 'captcha')
                || str_contains($lower, 'access denied');

            if (!$response->successful() || $looksBlocked || strlen(trim(strip_tags($body))) < 120) {
                return [
                    'status' => 'blocked',
                    'text' => "URL [{$url}] could not be scraped directly (HTTP {$status} or login/anti-bot wall). Use Google Search to look up public mentions of this URL/business if available.",
                ];
            }

            $cleanText = preg_replace('/\s+/', ' ', strip_tags($body));
            return [
                'status' => 'ok',
                'text' => mb_substr((string) $cleanText, 0, 8000),
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'blocked',
                'text' => "URL [{$url}] fetch error ({$e->getMessage()}). Rely on Google Search and user-provided sources.",
            ];
        }
    }

    public function extractFactsAndConflicts(Site $site): array
    {
        $parts = [];
        $promptLines = [
            "You are a strict business data extractor for 'AI Builds My Website'.",
            "GOLDEN RULE: NEVER invent or guess facts. If information is missing or uncertain, leave it null and add a clarification question.",
            "Also check for THREE edge cases:",
            "1. Multiple distinct businesses matching the name/city -> list candidate_matches if ambiguous.",
            "2. Conflicting facts across sources (e.g., two phone numbers, two addresses, different hours) -> list them in conflicts.",
            "3. Social/listing URLs that blocked scraping -> note what could not be verified from them.",
            "",
            "Use Google Search when helpful to verify public business info, but do not fabricate unverified details.",
            "Return ONLY valid JSON matching this exact structure (no markdown code fences):",
            json_encode([
                'verified_facts' => [
                    'business_name' => null,
                    'tagline' => null,
                    'category' => null,
                    'city' => null,
                    'address' => null,
                    'phone' => null,
                    'email' => null,
                    'hours' => null,
                    'about' => null,
                    'offerings' => [
                        ['name' => 'Example Item', 'price' => '₹299', 'description' => 'Short verified description'],
                    ],
                    'source_urls' => [],
                ],
                'candidate_matches' => [],
                'conflicts' => [
                    [
                        'field' => 'phone',
                        'options' => ['+91 98000 11111', '+91 98000 22222'],
                        'reason' => 'Found two different phone numbers across sources.',
                    ],
                ],
                'clarification_questions' => [
                    [
                        'key' => 'hours',
                        'question' => 'Opening hours were not found in your files or search results. What are your business hours?',
                        'type' => 'text',
                    ],
                ],
            ], JSON_PRETTY_PRINT),
            "",
            "--- COLLECTED SOURCES ---",
        ];

        foreach ($site->sources as $source) {
            $promptLines[] = "[Source #{$source->id} | Type: {$source->source_type} | Status: {$source->fetch_status} | Label: {$source->label}]";
            if (!empty($source->raw_content)) {
                $promptLines[] = $source->raw_content;
            }
            if (!empty($source->file_path) && $source->source_type === 'image') {
                $fullPath = storage_path('app/public/' . $source->file_path);
                if (is_file($fullPath)) {
                    $mime = mime_content_type($fullPath) ?: 'image/jpeg';
                    $parts[] = [
                        'inline_data' => [
                            'mime_type' => $mime,
                            'data' => base64_encode((string) file_get_contents($fullPath)),
                        ],
                    ];
                }
            }
            $promptLines[] = "---";
        }

        array_unshift($parts, ['text' => implode("\n", $promptLines)]);

        $rawText = $this->callGemini($parts, useSearch: true);
        return $this->decodeJsonStrict($rawText);
    }

    public function generateWebsiteSections(Site $site): array
    {
        $factsJson = json_encode($site->verified_facts ?? [], JSON_PRETTY_PRINT);

        $sourceDump = [];
        foreach ($site->sources as $src) {
            if (!empty($src->raw_content) && $src->fetch_status === 'ok') {
                $sourceDump[] = "[{$src->label}]\n{$src->raw_content}";
            }
        }
        $sourcesText = implode("\n---\n", $sourceDump);

        $prompt = <<<PROMPT
You are building a business website from ONLY the verified facts and user-provided sources below.
GOLDEN RULE: NEVER invent phone numbers, addresses, prices, hours, or claims not explicitly written in the Verified Facts JSON or Verified Sources below.
HOWEVER, you MUST extract and include EVERY real fact that IS written in the Verified Facts JSON or Verified Sources (such as business name, city, address, phone, email, opening hours, description, and every menu/service item with its price and description).

Return ONLY valid JSON (no markdown fences) with this exact structure:
{
  "hero": {
    "headline": "string",
    "subheadline": "string",
    "cta_text": "string"
  },
  "about": {
    "heading": "About Us",
    "body": "string",
    "highlights": ["string"]
  },
  "offerings": {
    "heading": "Services & Pricing",
    "items": [
      {"name": "string", "price": "string or null", "description": "string or null"}
    ]
  },
  "contact": {
    "heading": "Visit & Contact",
    "address": "string or null",
    "phone": "string or null",
    "email": "string or null",
    "hours": "string or null"
  }
}

Verified Facts JSON:
{$factsJson}

Verified User & Fetched Sources:
{$sourcesText}
PROMPT;

        $rawText = $this->callGemini([['text' => $prompt]], useSearch: false);
        return $this->decodeJsonStrict($rawText);
    }

    public function regenerateSingleSection(Site $site, string $sectionKey, array $currentSectionContent, ?string $instruction = null): array
    {
        $factsJson = json_encode($site->verified_facts ?? [], JSON_PRETTY_PRINT);
        $currentJson = json_encode($currentSectionContent, JSON_PRETTY_PRINT);
        $extraInstruction = $instruction ? "User instruction: {$instruction}" : "Improve clarity and tone while staying strictly truthful.";

        $prompt = <<<PROMPT
Regenerate ONLY the "{$sectionKey}" section of a website using ONLY the verified facts below.
GOLDEN RULE: Never invent facts not in verified_facts. {$extraInstruction}

Current section JSON:
{$currentJson}

Verified Facts JSON:
{$factsJson}

Return ONLY valid JSON for this single section object (no markdown fences).
PROMPT;

        $rawText = $this->callGemini([['text' => $prompt]], useSearch: false);
        return $this->decodeJsonStrict($rawText);
    }

    public function searchWebSafely(string $query): string
    {
        try {
            $response = Http::timeout(6)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                ])
                ->get('https://html.duckduckgo.com/html/', ['q' => $query]);

            if (!$response->successful()) {
                return "Web search unavailable (HTTP {$response->status()}).";
            }

            preg_match_all('/<a[^>]*class="result__a"[^>]*>(.*?)<\/a>.*?<a[^>]*class="result__snippet"[^>]*>(.*?)<\/a>/si', $response->body(), $matches, PREG_SET_ORDER);

            $snippets = [];
            foreach (array_slice($matches, 0, 5) as $m) {
                $title = trim(strip_tags($m[1]));
                $desc = trim(strip_tags($m[2]));
                $snippets[] = "- {$title}: {$desc}";
            }

            return count($snippets) > 0
                ? implode("\n", $snippets)
                : "No public web snippets returned for [{$query}].";
        } catch (\Throwable $e) {
            return "Web search error: {$e->getMessage()}";
        }
    }

    private function callGemini(array $parts, bool $useSearch = false): string
    {
        $modelsToTry = array_unique([$this->model, 'gemini-2.5-flash-lite', 'gemini-2.0-flash']);

        $lastBody = '';
        foreach ($modelsToTry as $modelName) {
            $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$modelName}:generateContent?key={$this->apiKey}";

            $payload = [
                'contents' => [
                    ['parts' => $parts],
                ],
                'generationConfig' => [
                    'temperature' => 0.2,
                ],
            ];

            if ($useSearch) {
                $payload['tools'] = [
                    ['google_search' => (object) []],
                ];
            } else {
                $payload['generationConfig']['responseMimeType'] = 'application/json';
            }

            $response = Http::timeout(45)->post($endpoint, $payload);

            // If free-tier quota blocks Google Search Grounding (429), retry cleanly without search tool
            if ($useSearch && $response->status() === 429) {
                unset($payload['tools']);
                $payload['generationConfig']['responseMimeType'] = 'application/json';
                $response = Http::timeout(45)->post($endpoint, $payload);
            }

            // If temporary 503 high demand or 404 model unavailability, wait briefly and try next model
            if (in_array($response->status(), [503, 404], true)) {
                $lastBody = $response->body();
                usleep(500000); // 0.5 second pause
                continue;
            }

            if (!$response->successful()) {
                throw new RuntimeException('Gemini API error: ' . $response->body());
            }

            $textParts = [];
            foreach ($response->json('candidates.0.content.parts', []) as $part) {
                if (isset($part['text'])) {
                    $textParts[] = $part['text'];
                }
            }

            $combined = trim(implode("\n", $textParts));
            if ($combined !== '') {
                return $combined;
            }
        }

        throw new RuntimeException('Gemini API error: ' . $lastBody);
    }

    private function decodeJsonStrict(string $raw): array
    {
        $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($raw));
        $decoded = json_decode((string) $cleaned, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            throw new RuntimeException('Failed to parse JSON from Gemini: ' . json_last_error_msg() . ' | Raw: ' . mb_substr($raw, 0, 500));
        }

        return $decoded;
    }
}