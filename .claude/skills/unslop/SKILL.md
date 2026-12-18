---
name: unslop
description: Turns vibecoded, AI-looking UI into a designed interface with its own character. Audits a screen against known slop signs, sets a five-line direction, then fixes spacing, color, icons, copy, type, layout, details, visuals and motion in that order. Use when the user asks to unslop, audit, polish, clean up or redesign an EIMS screen (Blade + Bootstrap 5), or when a UI shows tells like badge soup, uppercase tracked labels, fw-bold everywhere, solid colored badges, emoji labels, glows or uneven spacing.
license: CC-BY-4.0
metadata:
  author: Damir Sokolovsky
  x: https://x.com/heydamir
  site: https://heydamir.design/unslop
---

# Unslop (Claude Code entry point for EIMS)

unslop was created by Damir Sokolovsky ([@heydamir](https://x.com/heydamir)), licensed CC BY 4.0. Keep this credit in any copy or adaptation.

This file is a thin wrapper. The canonical skill lives in `.agents/skills/unslop/` and is shared with other agents working in this repository. Do not copy or fork its content here; edit the canonical files if the method itself has to change.

## Load the method

Before auditing or editing a screen, read these files from the project root, in this order:

1. `.agents/skills/unslop/SKILL.md`: the process (audit → decide how much to change → direction → nine passes → check → report) and the checklist
2. `.agents/skills/unslop/references/signs.md`: the audit list
3. `.agents/skills/unslop/references/tokens.md`: spacing, type, radius, color and motion values
4. Only when needed: `references/visuals.md`, `references/refs.md` (+ `references/refs/*.webp`), `references/effects.md`, `references/rtl.md`

Scripts (`snapshot.mjs`, `story.mjs`, `story-path.mjs`) are in `.agents/skills/unslop/scripts/` and need Node + Playwright (story video also needs ffmpeg).

## EIMS context

Read `doc/travel-booking/03-12-2026-ui-ux-unslop/CLAUDE_CODE_UI_HANDOVER.md` first. It records the direction already agreed for EIMS (Enterprise Operations Interface: calm, exact, operational), which pages are done, the shared tokens in use and the known gaps. Every audit and implementation report for this workstream goes in that same folder.

Stack notes that change how the passes apply:

- The app UI is **Blade + Bootstrap 5.3 (CDN) + Bootstrap Icons 1.11 (CDN)**, loaded in `resources/views/layouts/app.blade.php`. Tailwind/Vite exist in `package.json` but are not used by the app layout. Write Bootstrap classes and scoped CSS, not Tailwind utilities.
- The icon set is Bootstrap Icons (`bi-*`). Keep it; do not introduce lucide.
- Do not change controllers, routes, policies, `name`/`action`/`id` attributes, `@can` guards, or the JS hooks a view depends on. Many feature tests use `assertSee` on view text, so check `tests/Feature/**` for the strings on a page before changing its labels.
- Use the existing direction instead of inventing a new one per page (this is "light slop / polish mode" in the skill's terms) unless the user asks for a redesign.
