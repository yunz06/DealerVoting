# Dealer Voting - Repository Agent Instructions

These instructions apply to the entire repository. User instructions, current task scope, and applicable safety rules take precedence over convenience. Keep changes small, verifiable, and consistent with the existing foundation.

## 1. Project Overview and Purpose

Dealer Voting is an internal PHP web application for member registration, account approval, dealer voting polls, secure one-vote-per-member behavior, and auditable vote history.

The system uses plain PHP with a lightweight custom MVC structure. It has no Composer dependency, framework, Node.js build step, or database abstraction beyond PDO. Preserve the simple deployment model and vertical slices.

Current implementation status:
- Router, request, response, view, logger, error handler, CSRF primitives, UTC PDO foundation, health route, and landing/dashboard shell exist.
- Authentication, authorization, registration, account approval, poll CRUD, voting, results, and history are not implemented unless explicitly present in future code/tests.
- Do not present placeholders, disabled controls, or sample data as live functionality.

## 2. Runtime and Hosting Constraints

- Target PHP 8.2 or compatible 8.x runtime. Use `declare(strict_types=1)`, strict types where practical, no PHP 8.3-only syntax, and no runtime dependency not in the project.
- Local runtime is XAMPP using Apache and MariaDB 10.4.32.
- Database target is MariaDB/MySQL compatible, InnoDB, `utf8mb4_unicode_ci`, and UTC timestamps.
- Supported local entry point is `index.php` with `index.php?route=/path`; do not assume Apache mod_rewrite is available.
- Hosting target is InfinityFree. PHP and database configuration must match the actual account/control panel.
- Verify before deployment: FTP path, PHP version, DB host/port/name/user, session storage, outbound email support, and environment-variable support. Current production values are unknown.
- Do not add Composer, Node.js, npm scripts, framework dependencies, or a build pipeline unless the task explicitly requires a compatible change.
- No secrets belong in source, documentation, migrations, logs, screenshots, or chat. `.env` is ignored and must remain local.

## 3. MVC Architecture and Folder Conventions

Keep this structure:
- `index.php`: front controller, autoload, configuration, timezone, sessions, router dispatch.
- `routes/`: route registration only.
- `app/Core/`: framework-level HTTP, view, database, response, logging, errors, and controller primitives.
- `app/Controllers/`: request-to-service orchestration.
- `app/Models/`: data records or model behavior with no output rendering.
- `app/Repositories/`: SQL/data access and query integrity.
- `app/Services/`: authorization, lifecycle, registration, authentication, and business rules.
- `app/Validators/`: input validation and normalized domain values.
- `app/Middleware/`: authentication and role guards.
- `app/Views/`: PHP templates grouped by feature (`auth`, `dashboard`, `polls`, `admin`, `errors`, `layouts`).
- `assets/`: CSS, JavaScript, images, and fonts.
- `config/`: application configuration.
- `database/migrations/`: ordered schema migrations. Read only; do not modify or replace existing migration files.
- `database/seeds/`: fixed seed data.
- `storage/logs/`: server logs outside HTTP roots.
- `storage/cache/sessions/`: local session storage.
- `tests/Unit/`, `tests/Integration/`, `tests/Security/`: test suites.
- `docs/`: short operational/reference documentation.
- `.github/workflows/`: deployment automation.

Use the existing namespace `DealerVoting\...` and PSR-4-style autoload mapping. Controllers must use existing `Request`, `Response`, `Router`, `View`, `Controller`, `Database`, and `Logger` patterns unless a narrow, verified need requires extending them.

## 4. Database Schema and Data Integrity

Canonical schema documentation is `docs/database-schema.md`; migrations are the executable schema source. The nine core tables are:

1. `roles`
2. `users`
3. `auth_tokens`
4. `polls`
5. `poll_options`
6. `votes`
7. `vote_change_logs`
8. `poll_revisions`
9. `audit_logs`

Required fixed role codes:
- `OWNER`
- `MANAGER`
- `MEMBER`

User statuses:
- `PENDING_APPROVAL`
- `ACTIVE`
- `REJECTED`
- `SUSPENDED`

Poll statuses:
- `DRAFT`
- `OPEN`
- `CLOSED`
- `CANCELLED`

Data integrity rules:
- Use InnoDB and `utf8mb4_unicode_ci`.
- Use UTC `DATETIME` values in application/database sessions.
- Preserve foreign keys and `ON UPDATE RESTRICT` / `ON DELETE RESTRICT`.
- `roles.code`, `users.email`, and `auth_tokens.token_hash` must remain unique.
- Store only password hashes and SHA-256 auth token digests. Never store plaintext passwords or raw verification/reset tokens.
- Email comparison is case-insensitive under the configured collation; normalize and validate consistently in application code.
- `votes` is the only source for current poll results.
- Enforce one current vote per `(poll_id, user_id)`.
- Ensure an option belongs to the same poll through the composite poll/option foreign key.
- On initial vote and every later change, update `votes` and append `vote_change_logs` in one database transaction.
- `vote_change_logs.old_option_id` is nullable only for the initial submission.
- Never count `vote_change_logs` rows as current votes.
- Preserve poll, vote, and history records. Use lifecycle states or audit records instead of hard deletes.
- Do not hard-delete users, polls, options, current votes, vote history, revisions, or audit records.
- Never write passwords, raw auth tokens, or authentication secrets into audit or revision snapshots.

## 5. Permission Matrix

Authorization is a server-side requirement. Hidden UI controls are not authorization.

| Capability | OWNER | MANAGER | MEMBER |
|---|---|---|---|
| Register account | Yes | Yes | Yes |
| Login | Active only | Active only | Active only |
| View own profile/status | Yes | Yes | Yes |
| Approve/reject registrations | Yes | No | No |
| Suspend/reactivate account | Yes | No | No |
| Assign/revoke MANAGER role | Yes | No | No |
| Create/edit DRAFT poll | Yes | Yes | No |
| Open/close/cancel poll | Yes | Yes | No |
| View active OPEN poll | Yes | Yes | Yes, if ACTIVE |
| Cast/change vote while OPEN and before deadline | Yes | Yes | Yes, if ACTIVE |
| View aggregate results | Yes | Yes | No |
| View participant identities/details | Yes | Yes | No |
| View own vote/history | Yes | Yes | Yes |
| View audit/poll revisions | Yes | No | No |

OWNER has the final administrative authority. MANAGER can manage polls and vote as an ACTIVE member but cannot manage accounts or roles. MEMBER may not create or change polls and may not receive result or participant data.

## 6. Registration, Authentication, and Approval

Registration:
- Create new users with `MEMBER` role and `PENDING_APPROVAL` status.
- Validate full name and email format/length; reject duplicate email.
- Store `password_hash` using `password_hash()` and verify with `password_verify()`.
- Rehash when needed with `PASSWORD_DEFAULT`.
- Add optional email verification through `auth_tokens` only if the verification workflow is included by an approved task. Raw verification/reset values must never enter the database.

Authentication:
- Use server-side sessions with strict mode, only cookies, HTTP-only cookies, and `SameSite=Lax`; enable `Secure` under HTTPS.
- Regenerate the session ID after login and privilege changes.
- Allow login only for `ACTIVE` users.
- Reject expired, consumed, mismatched, or unknown auth tokens.
- Logout must invalidate the authenticated session.
- Rate-limit failed login and reset flows according to hosting limits; do not log passwords or credential payloads.
- Return non-sensitive login and reset responses.

Approval:
- Only an authenticated OWNER may approve or reject pending accounts.
- Approval sets `ACTIVE`, `approved_by`, and `approved_at`.
- Rejection sets `REJECTED`, `rejected_by`, `rejected_at`, and `rejection_reason`.
- Suspension sets `SUSPENDED`, `suspended_at`, and `suspension_reason`.
- Role changes belong to OWNER-only flows and remain limited to the fixed role set.

## 7. Poll Lifecycle and Voting Rules

Valid lifecycle:
- `DRAFT`: poll being prepared.
- `DRAFT` -> `OPEN`: only OWNER or MANAGER.
- `OPEN` -> `CLOSED`: at deadline or by authorized action.
- `OPEN` -> `CANCELLED`: by authorized action with reason.
- `CANCELLED` and `CLOSED` are terminal for normal voting.

Lifecycle safeguards:
- Require at least two valid options before opening a poll.
- Require a non-null, future UTC `ends_at` when opening.
- Do not permit adding/removing/reordering options after a poll opens unless a separately approved migration/domain design explicitly supports it.
- Record actor and timestamp fields for open, close, and cancel actions.
- Create poll revisions for supported edits and audit records for security-sensitive actions.
- Re-check authorization and state at the service/repository boundary; do not rely only on route or UI state.

Voting safeguards:
- Require authenticated `ACTIVE` MEMBER, MANAGER, or OWNER according to the matrix.
- Require poll status `OPEN` and `NOW_UTC < ends_at`.
- Submit only an option belonging to the same poll.
- Use one transaction for current vote plus history insertion.
- Allow changing the current vote while the poll remains open.
- Never accept multiple selected options or duplicate poll/user records.
- Aggregate only `votes`; optionally expose user identities only to OWNER/MANAGER.
- Display deadline and current state consistently in UTC or a clearly labeled local conversion.
- Handle deadline races at SQL/service boundaries, not only in JavaScript.

## 8. Security Requirements

- Prepare every SQL statement with native PDO prepared statements. No string-built SQL values.
- Enable PDO exception mode, associative fetches, and native prepares.
- Escape output with `View::escape()` or `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
- Require CSRF validation for every state-changing POST route.
- Validate method, route, and CSRF before invoking domain logic.
- Return generic production errors and log details only server-side.
- Keep debug output disabled in production.
- Protect session data and disable unsafe session/cache paths from HTTP access.
- Add security headers such as CSP, `X-Content-Type-Options`, `Referrer-Policy`, and `Permissions-Policy` only after verifying assets/routes.
- Reject invalid IDs, route parameters containing nulls, slashes, or control characters.
- Limit request body sizes and text field lengths at validation and database boundaries.
- Do not expose database errors, credentials, tokens, account states, stack traces, or internal paths.
- Never log password fields, raw tokens, session IDs, or secret configuration.
- Ensure all destructive operations require authorization, confirmation, transactions, and an auditable reason.
- Run authorization and input validation on server code, never CSS or hidden form fields.

## 9. Official DEALERS Brand Identity

The visual identity is official and restrained:
- Primary black/obsidian: `#090A0C`
- Charcoal: `#111315`
- Surface grey: `#17191D`
- Raised grey: `#202328`
- Border/graphite: `#303238`
- Steel grey: `#555A61`
- Chrome silver: `#BFC1C4`
- Platinum text: `#E5E6E8`
- Muted text: `#70747B`

Use black, grey, and chrome silver only; do not introduce a new accent palette or visual theme without explicit approval.
Existing fonts are DM Sans for UI and Playfair Display for display text. Preserve incumbent typography unless a scoped frontend task explicitly changes it.
The dominant brand artifact is the existing `assets/images/logo.gif`.

## 10. Global GIF Background Requirements

- `assets/images/logo.gif` is the global animated brand background for relevant public and application views.
- Render it as a fixed, full-viewport, cover-fitted background with `pointer-events: none`, an overlay, and content above it.
- Do not substitute static images or remove the GIF for branding convenience.
- Do not animate independent decorative GIFs elsewhere.
- Respect `prefers-reduced-motion`: freeze or remove equivalent motion and avoid CSS animation when reduced motion is requested.
- Preserve legibility through the existing dark overlay and surface/background colors.
- Do not use the GIF as a button, clickable control, or data-bearing content. Provide text and accessible labels for all meaning.

## 11. Global UI Components and Buttons

Reuse existing primitives and tokens in `assets/css/app.css`; do not duplicate inline styles or introduce ad-hoc component classes.

CSS conventions:
- Use the `--dv-*` design tokens.
- Use the existing radius scale: small `3px`, medium `8px`, large `14px`.
- Use restrained borders, dark surfaces, subtle elevation, and the existing transitions.
- Preserve the fixed global background plus dark overlay layering.
- Keep tables/forms/cards readable over animated backgrounds.

Button conventions:
- `.dv-btn` is the shared button primitive.
- `.dv-btn-primary` is white/platinum with obsidian text.
- `.dv-btn-secondary` is charcoal with chrome/platinum text.
- Set minimum 46px target height, clear labels, 1px borders, and visible hover/focus states.
- Use real `<button type="button|submit|reset">` or `<a>` only for navigation.
- Disabled states must explain why; do not use fake enabled controls.
- No random gradients, glassmorphism, pill shapes, oversized radius, or unrelated icon libraries.

Forms and feedback:
- Use visible labels, associated `for/id` fields, accessible names, inline field errors, a top-level error summary when relevant, and safe POST behavior.
- Use `.dv-alert` for feedback and `.dv-empty` for intentional empty states.
- Loading states must communicate progress and not imply success.
- Do not show fake results, counters, records, or participant names.

## 12. Responsive and Accessibility Requirements

- Preserve working desktop, tablet, 620px, and 900px breakpoints.
- Test 320px+ widths, not only desktop.
- Mobile sidebar and navigation must have equivalent accessible routes.
- Use semantic landmarks: `header`, `nav`, `main`, `aside`, `footer`, headings in order, labels, and status regions.
- All interactive elements need keyboard access and visible `:focus-visible` outlines.
- Text and meaningful UI states need WCAG-compatible contrast, not just color.
- Do not communicate status by color alone.
- Icon-only controls need accessible names.
- Images need meaningful alt text or `alt=""` when decorative.
- Respect `prefers-reduced-motion`.
- Animations and global GIF motion must not hide content or prevent interaction.
- Use `lang="vi"` or the correct page language consistently.
- Forms, dialogs, menus, and alerts must be operable with keyboard and screen readers.

## 13. Mandatory Frontend Agent Skills Workflow

The following tools were inspected and their availability is documented explicitly:

- **Impeccable: installed.** Verified at `C:\Users\ADMIN\.agents\skills\impeccable\SKILL.md`, plus `scripts\impeccable.cmd` and browser/screenshot helpers.
  - For frontend design, UI critique, accessibility, adaptation, responsive work, refinement, or browser visual verification, load it first.
  - Follow `SKILL.md` setup and craft-floor workflow. Use `impeccable context` once per session; use browser/MCP or the bundled screenshot command for rendered verification.
- **Web Design Guidelines: installed.** Verified at `C:\Users\ADMIN\.agents\skills\web-design-guidelines\SKILL.md`.
  - Use for UI/UX/accessibility reviews; fetch the source guideline from the skill before each review and use the skill's terse finding format.
- **Superpowers: installed.** Verified as `C:\Users\ADMIN\.agents\skills\superpowers\` with process skills including brainstorming, writing/executing plans, TDD, systematic debugging, verification, review, and finishing work.
  - Use relevant process skill before starting ambiguous design/feature/bug work.
  - Do not claim a subskill is used unless invoked and its workflow is followed.
- **Caveman: installed.** Verified at `C:\Users\ADMIN\.agents\skills\caveman\SKILL.md`.
  - Optional concise-output mode only when the user requests it or a task clearly benefits from terse communication.
- **UI UX Pro Max CLI: installed.** Verified at `C:\Users\ADMIN\.agents\skills\ui-ux-pro-max\SKILL.md` and `scripts\search.py` with local datasets.
  - Use for design-system or targeted UX searches before new UI work or UI redesign.
  - On Windows run `python C:\Users\ADMIN\.agents\skills\ui-ux-pro-max\scripts\search.py "<query>" --design-system ...` or use the equivalent `-p`/`--domain`/`--stack` parameters.
  - The project stack is plain HTML/CSS/vanilla JavaScript/PHP. Search local guidance only; no React/Next.js assumptions.
  - Never persist unverified search output or let a generated design system override this repository's explicit brand and constraints.

Discovery rule:
- Prefer the host skill tool or verify `SKILL.md` exists below `%USERPROFILE%\.agents\skills\<skill>\`.
- Do not claim availability solely from the conversation or a catalog entry.
- If a skill's base directory or launcher is unavailable, state that and continue by reading existing project context and source files directly.
- For any frontend implementation or redesign: first read existing view/CSS/assets and the relevant official brand constraints; then apply only relevant installed skills. Do not create separate design systems or duplicate a MASTER file unless explicitly requested.

## 14. Testing and Quality Assurance

Before changes:
- Inspect existing files, dirty working tree, relevant migration, routes, and tests.
- Reproduce or identify acceptance criteria.
- Confirm that `.env`, secrets, binary assets, and migrations are not inadvertently modified.

For implementation changes:
- Add or update focused tests in existing Unit/Integration/Security folders.
- Test success and failure paths, authorization, CSRF, validation, deadline boundaries, and database rollback behavior.
- Test one-vote and vote-change transaction behavior with an actual or isolated test database.
- Test no duplicate registration, no cross-poll options, and no double vote.
- Test all role/status/poll-state combinations relevant to the change.

Minimum verification:
- Run the smallest project test command covering the change.
- Run existing PHP lint/check commands for changed PHP files.
- Perform HTTP smoke tests for routes and 404/405 behavior.
- For UI changes, verify desktop/mobile rendering and keyboard/focus behavior.
- Verify console/network errors and reduced-motion behavior when browser tooling is available.
- Run `git diff --check` and inspect `git diff --stat`/`git diff` before reporting completion.

Do not claim tests pass unless commands were actually run and results are known.

## 15. GitHub Actions and InfinityFree Deployment

Existing `.github/workflows/deploy.yml` is a placeholder and must not be presented as working FTP deployment.
- Deployment changes require explicit approval and verified secrets.
- Store FTP credentials, DB credentials, and API tokens only as GitHub Actions secrets or InfinityFree secure configuration.
- Never put secrets in YAML, SQL, PHP defaults, `AGENTS.md`, logs, or committed `.env`.
- Use a narrow allowlist/upload process; do not upload `.git`, `.env`, tests, local logs, cache, or development-only files.
- Preserve `index.php`, routes, assets, storage directories, and InfinityFree-compatible paths.
- Do not assume GitHub-hosted deployment can execute server-side database migrations or secrets access; migration actions require a reviewed, manual or approved process.
- Verify InfinityFree PHP support and database connectivity before enabling FTP or migration workflows.
- The initial workflow_dispatch deployment must perform a dry run or require review until FTP host/path and credentials are confirmed.
- Production rollback must be scoped and reversible. Do not reset or drop database data.

## 16. Strict Change and Safety Rules

- Do not overwrite existing working code or rewrite architecture just to match a different framework.
- Make surgical changes. Avoid unrelated formatting, dependency upgrades, or broad file moves.
- Do not modify existing migrations. If schema change is required, add a new ordered migration and document the compatibility/rollback review.
- Do not add DROP, TRUNCATE, destructive DELETE, reset, or repair scripts unless the user explicitly approves the exact operation and data scope.
- Do not run destructive database operations against shared or production data.
- Do not fabricate features, routes, account credentials, seed users, sample records, API integrations, email delivery, or deployment success.
- Do not fabricate skill availability or test/verification results.
- Do not add placeholder buttons that imply authentication, voting, results, or administration is live.
- Do not change fixed role codes or status strings without a reviewed specification and migration impact.
- Do not use unknown SQL features: preserve MariaDB 10.4-compatible syntax.
- Preserve existing user changes and uncommitted work. Read relevant dirty diffs before editing touched files.
- Stop and report blockers rather than guessing hosting values, database state, product requirements, or missing credentials.
