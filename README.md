# AI Builds My Website (Laravel + MySQL + Gemini)

An AI-assisted website builder that ingests mixed business inputs (business name/city, social/Google links, PDFs, price lists, photos, and notes), verifies facts without fabricating details, resolves conflicts or ambiguities with the owner, and generates an editable, publishable website backed by MySQL.

## Features
- **Multi-Source Ingestion:** Parses PDF brochures/menus (`smalot/pdfparser`), inspects uploaded price list/business images via Gemini multimodal vision, fetches public links with anti-scraping fallbacks, and runs web search queries.
- **Zero-Hallucination Fact Gate ("Golden Rule"):** Separates fact extraction from copywriting. Missing fields, ambiguous duplicate business names, and conflicting details (e.g., two phone numbers) pause generation and prompt the owner to confirm before publishing.
- **Section Editor & AI Regeneration:** Edit individual sections (`Hero`, `About`, `Services & Pricing`, `Contact`), regenerate a single section with optional custom instructions, customize theme colors, and publish to a shareable public URL (`/p/{slug}`).

## Setup Instructions
1. Clone the repository and install dependencies:
   ```bash
   composer install