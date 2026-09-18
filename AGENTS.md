# AI Development Guidance

AGENTS.md is the canonical source of truth for AI development guidance in this repo.

This file should be tool, harness, and AI model agnostic. Tool-specific files such as `CLAUDE.md`, `.agents/skills/.../SKILL.md`, and other agent adapters should point back to AGENTS.md instead of duplicating the same rules.

Keep team-wide requirements in tracked repo files. Keep personal tool preferences in local/global tool config when they do not affect shared code, CI, deploys, or pushed branch history.

Use `docs/` only for durable project documentation that should be reviewed and kept.

Use `.agents/handoffs/`, `.agents/plans/`, and `.agents/tmp/` for temporary AI working notes, handoffs, plans, and scratch files. These paths are gitignored and may be deleted after the worktree or feature is finished.

Prefer naming temporary handoffs by project and feature, such as `.agents/handoffs/lifehack-shopping-list.md` or `.agents/handoffs/lifehack-checkout-refactor.md`.

## User Interface

Do not use browser-native `alert`, `confirm`, or `prompt` dialogs in app UI. Use the app's dialog, modal, toast, or inline validation components so confirmations, errors, and success messages match the product experience.
