# AGENTS.md — UPAC Electronics

Instructions for AI agents working on this project. Follow strictly.

## Project
Professional premium electronics e-commerce store.
Root: `C:\xampp\htdocs\UPAC` (dev on XAMPP — dev-only, never deployed).

## Approved stack decision (2026-11-15)
- Target: **Laravel 13 (`^13.0`)** — fully supported (bug fixes Q3 2027, security until 17 Mar 2028, requires PHP 8.3+).
- Local dev: standalone **PHP 8.4** in a separate directory (XAMPP PHP 8.2.12 stays untouched; Laravel 13 cannot run on it).
- Local DB: MariaDB 10.4.32 as-is for dev only (EOL since June 2024 — dev only, never production).
- Production (future): Linux, PHP 8.4/8.5, MariaDB 10.11 LTS+ / MySQL 8.x, HTTPS.
- NO Redis / Elasticsearch / CDN until measured need. Search: MariaDB FULLTEXT first, limits documented.

## Mandatory workflow
DISCOVER → AUDIT → PLAN → APPROVAL → IMPLEMENT → TEST → VERIFY → REPORT.
Each phase requires explicit user approval before starting. Two gates required so far:
- P0 (Git init + docs): ✅ authorized 2026-11-15.
- P1 (PHP 8.4 + Composer + Laravel skeleton): ⏳ NOT yet authorized.

## Hard safety rules
- Never delete/overwrite existing files or business data.
- No destructive SQL, no DB resets, no destructive migrations. Never edit applied migrations — new migration per change.
- Never edit `.env` or secrets without explicit approval; never expose secrets in reports.
- No commit, push, deploy, `git reset`, `git clean`, force-push without explicit approval. Corrections are forward-only (`git revert`).
- No dependency or infrastructure install without justification and approval.
- Never claim a test passed unless actually executed and verified.

## Performance (core requirement)
- Server-side pagination only; select only needed columns; cursor pagination beyond ~50k products.
- Filtering/sorting/search in the database; N+1 forbidden; eager loading.
- Indexes only justified by real query patterns and measured evidence (candidate: `(category_id, status)`, `(status, created_at)`, FULLTEXT(name, description)).
- Prices and stock re-verified server-side at order validation; cache is never a source of truth for orders.
- Atomic stock decrement (`UPDATE ... WHERE stock >= qty` in transaction + affected-rows check) — no oversell.
- Benchmarks: isolated test DB (`upac_electronics_bench`), 100% synthetic data (1k/10k/100k products), measured p50/p95, SQL count, HTTP weight, CPU/RAM, concurrency. Honest results only.

## Minimal launch schema (P2)
users (role), categories, products, product_images, product_variants (optional), carts/cart_items, orders, order_items (frozen price/name/sku), payments. Excluded at launch: coupons, reviews, wishlists, multi-warehouse.

## Security
OWASP baseline: CSRF everywhere, output escaping, parameterized queries, Argon2id/bcrypt, validated uploads stored outside webroot, secure session cookies, `.env` out of VCS, no secrets in logs.

## Visual identity
White `#FFFFFF` (base) · Blue `#07539B` (primary) · Elegant black `#171717` · Red `#C81018` restrained accent (CTAs, alerts).
Premium, responsive mobile-first, WCAG 2.1 AA.
⚠️ Le logo UPAC fourni est-il le logo officiel du projet UPAC Electronics ? — À confirmer par l'utilisateur.

## Reporting
STATUS: completed / blocked / awaiting approval — then: what changed, verified findings, tests executed + real results, risks, files/DB impact, next step. Separate facts, assumptions, recommendations.

## Open questions blocking later phases
1. Target market & jurisdiction (payment methods — CIB/Edahabia, cash on delivery?).
2. Production hosting.
3. Languages (FR only / FR+AR).
4. Logo : le logo UPAC fourni est-il le logo officiel ? — À confirmer par l'utilisateur.
5. Expected catalogue size at 12 months.
