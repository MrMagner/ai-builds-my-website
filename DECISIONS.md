# Architectural Decisions & Trade-offs

## 1. Key Technical Choices
- **Two-Stage AI Pipeline (Extract & Verify -> Generate):** Instead of asking the LLM to generate a website directly from raw inputs, Stage 1 extracts a structured `verified_facts` JSON object alongside `candidate_matches`, `conflicts`, and `clarification_questions`. Stage 2 generates section copy strictly from `verified_facts`. This enforces the Golden Rule ("never invent facts") at the data layer.
- **Section-Level Relational Schema (`sites`, `site_sources`, `site_sections`):** Storing each page block as its own JSON row in `site_sections` allows users to manually edit one section or trigger AI regeneration on a single section without overwriting edits made elsewhere.
- **Graceful Scraping & Search Fallbacks:** Social platforms (Instagram, Facebook, Google Business) frequently return `401/403/429` or login walls. `fetchUrlSafely()` detects blocked responses, records `fetch_status = blocked`, surfaces a notice to the user, and falls back to web search snippets + user-uploaded files/screenshots.
- **Blade + Tailwind CDN + Alpine-free Server Actions:** Chosen to keep setup zero-build and reliable while focusing engineering time on ingestion accuracy, MySQL persistence, and edge-case handling.

## 2. What I Cut (Due to 24-Hour Scope)
- **User Authentication & Multi-Tenant Roles:** Omitted login/registration so evaluators can test the end-to-end flow immediately without account friction.
- **Custom Domain Mapping & Drag-and-Drop Layout Builder:** Used clean slug-based public URLs (`/p/{slug}`) and fixed semantic section ordering (`Hero`, `About`, `Offerings`, `Contact`) with theme color customization.
- **Background Queue Workers:** Ran extraction synchronously during submission for instant feedback in local testing rather than requiring a separate `queue:work` daemon.

## 3. What's Next
- **Source Provenance Badges:** Display clickable source citations next to every extracted fact (e.g., "Verified from `menu.pdf`" vs. "Confirmed by owner").
- **OCR + Table Extraction Upgrade:** Add dedicated bounding-box table parsing for multi-column PDF rate cards.
- **Version History & Rollback:** Store snapshots in a `site_section_revisions` table whenever a user manually edits or AI-regenerates a section.