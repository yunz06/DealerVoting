# Database schema

Schema target: MariaDB 10.4.32 (XAMPP) and compatible MySQL/MariaDB shared hosting. All tables use InnoDB and `utf8mb4_unicode_ci`. Timestamps are UTC by application convention; set the PDO connection/session timezone to `+00:00` when implemented. Snapshots use `LONGTEXT` containing JSON text for MariaDB compatibility.

## Tables and columns

### `roles`

- `id`: unsigned 64-bit primary key.
- `code`: unique role code (`OWNER`, `MANAGER`, `MEMBER`).
- `name`: display name, up to 100 characters.
- `created_at`: UTC creation time.

### `users`

- `id`: unsigned 64-bit primary key.
- `username`: nullable VARCHAR(50), added by migration 004, unique when present and compared under `utf8mb4_unicode_ci`.
- `role_id`: required role reference.
- `full_name`: display name.
- `email`: unique under `utf8mb4_unicode_ci`, which compares email values case-insensitively.
- `password_hash`: password hash only; never plaintext.
- `status`: account lifecycle string; default `PENDING_APPROVAL`.
- `email_verified_at`: nullable email verification time.
- `approved_by`, `approved_at`: nullable approving user and time.
- `rejected_by`, `rejected_at`, `rejection_reason`: nullable rejection metadata.
- `suspended_at`, `suspension_reason`: nullable suspension metadata.
- `last_login_at`: nullable last successful login time.
- `created_at`, `updated_at`: record creation and update times.

Statuses: `PENDING_APPROVAL`, `ACTIVE`, `REJECTED`, `SUSPENDED`. Role and status are separate. This schema uses portable `VARCHAR` values; application validation must restrict allowed values. Public registration intentionally does not require email verification; `email_verified_at` remains NULL unless the policy changes.

### `auth_tokens`

- `id`: unsigned 64-bit primary key.
- `user_id`: required user reference.
- `token_hash`: unique SHA-256 hex digest; raw tokens must never be stored.
- `purpose`: `EMAIL_VERIFICATION` or `PASSWORD_RESET`.
- `expires_at`: expiry time.
- `consumed_at`: nullable one-time-use time.
- `created_at`: creation time.

### `polls`

- `id`: unsigned 64-bit primary key.
- `title`, `description`: poll content.
- `status`: lifecycle string, default `DRAFT`.
- `created_by`: required creator.
- `opened_by`, `closed_by`, `cancelled_by`: nullable users who opened, closed, or cancelled it.
- `opened_at`, `ends_at`, `closed_at`, `cancelled_at`: lifecycle timestamps; `ends_at` is the voting deadline.
- `cancellation_reason`: nullable explanation for cancellation.
- `created_at`, `updated_at`: record timestamps.

Statuses: `DRAFT`, `OPEN`, `CLOSED`, `CANCELLED`. Application logic must enforce transitions and deadlines.

### `poll_options`

- `id`: unsigned 64-bit primary key.
- `poll_id`: parent poll.
- `label`, `description`: option text.
- `sort_order`: display order.
- `created_at`: creation time.
- Unique `(poll_id, id)` supports composite foreign keys that ensure a vote's option belongs to its poll.

### `votes`

- `id`: unsigned 64-bit primary key.
- `poll_id`, `user_id`: poll and voter.
- `option_id`: chosen option, constrained together with `poll_id` to `poll_options`.
- `created_at`, `updated_at`: initial and latest vote times.
- Unique `(poll_id, user_id)` allows one current vote per user per poll.
- Unique `(id, poll_id, user_id)` is the referenced key for history context integrity.

This table is the source for current results. Never count `vote_change_logs` as current votes.

### `vote_change_logs`

- `id`: unsigned 64-bit primary key.
- `vote_id`: current vote record being tracked.
- `poll_id`, `user_id`: poll and voter context.
- `old_option_id`: nullable for the initial submission.
- `new_option_id`: submitted option.
- `changed_at`: submission/change time.

Insert one row for the initial vote (`old_option_id = NULL`) and each later change. Update `votes` and insert this row in one transaction. Composite FK `(vote_id, poll_id, user_id)` ensures log context matches the referenced current vote; option FKs validate both option scopes.

Indexes include `(vote_id, poll_id, user_id)` for the composite history FK and `(vote_id, changed_at)` for chronological vote history lookups.

### `poll_revisions`

- `id`: unsigned 64-bit primary key.
- `poll_id`: revised poll.
- `changed_by`: editing user.
- `before_data`, `after_data`: JSON-encoded `LONGTEXT` snapshots.
- `created_at`: revision time.

### `audit_logs`

- `id`: unsigned 64-bit primary key.
- `actor_user_id`: nullable for system actions.
- `action`, `entity_type`: event and entity labels.
- `entity_id`: nullable entity identifier.
- `before_data`, `after_data`: optional JSON-encoded `LONGTEXT` snapshots.
- `created_at`: event time.

Never place passwords, raw tokens, or authentication secrets in audit snapshots.

## Relationships

```mermaid
erDiagram
    roles ||--o{ users : assigns
    users ||--o{ users : approves_or_rejects
    users ||--o{ auth_tokens : owns
    users ||--o{ polls : creates_or_opens_or_closes
    polls ||--o{ poll_options : offers
    polls ||--o{ votes : receives
    users ||--o{ votes : casts
    poll_options ||--o{ votes : selected_by
    votes ||--o{ vote_change_logs : records_changes
    polls ||--o{ vote_change_logs : scopes
    users ||--o{ vote_change_logs : makes
    polls ||--o{ poll_revisions : records
    users ||--o{ poll_revisions : changes
    users o|--o{ audit_logs : acts
```

All foreign keys use `ON DELETE RESTRICT` and `ON UPDATE RESTRICT`. Do not hard-delete polls, votes, or history. Database permissions and application policy should prevent updates/deletes to history tables.

## Workflows

### Registration approval

Create each registration with the `MEMBER` role and `PENDING_APPROVAL` status. Only an authenticated OWNER may approve or reject it. Approval sets `ACTIVE`, `approved_by`, and `approved_at`; rejection sets `REJECTED`, rejection metadata. OWNER-only role changes assign or revoke `MANAGER`. These rules require application authorization; schema references do not enforce actor roles.

### Poll lifecycle

Expected states: `DRAFT`, `OPEN`, `CLOSED`, `CANCELLED`. Managers create/manage polls; application logic validates allowed transitions. Voting requires an authenticated `ACTIVE` member, an `OPEN` poll, and current UTC time before `ends_at`. Only OWNER and MANAGER may access results or participant details. These access and transition rules are not SQL-enforced here.

### Current vote and history

`votes` stores one current choice per `(poll_id, user_id)`. `vote_change_logs` stores initial submission and every change for history. Results aggregate only `votes`. Update current vote and append history atomically in a transaction.

## Import with XAMPP phpMyAdmin

1. Start MySQL in XAMPP and open phpMyAdmin.
2. Create database `dealer_voting` with collation `utf8mb4_unicode_ci`.
3. Import `001_create_identity_tables.sql`, then `002_create_voting_tables.sql`, then `003_create_history_tables.sql`.
4. Import `database/seeds/001_seed_roles.sql` after migration 001. `INSERT IGNORE` skips existing role codes; it adds only the three fixed roles, no users or Owner credentials.
5. Apply `004_add_username_to_users.sql` only after checking `SHOW COLUMNS FROM users LIKE 'username'` and `SHOW INDEX FROM users WHERE Key_name = 'uq_users_username'`. If the column and unique index already exist, do not run migration 004 again.
6. Confirm all nine tables exist. Do not re-import the seed after it has run; role codes are unique.

The scripts contain no drop/reset statements. phpMyAdmin import is not a transactional migration runner; if an import stops halfway, inspect tables before retrying. Import migration 002 only after 001, then migration 003 after 002. Migration 004 is additive and must be applied once per database after verifying it is not already present.

## Future PDO configuration

Expected local fields: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, and `DB_CHARSET=utf8mb4`. Use a PDO MySQL DSN with host, port, database, and charset; enable exception errors and native prepared statements. Keep production credentials in hosting environment/config outside Git. Do not assume InfinityFree supports environment variables; verify its current control panel and database host before deployment. Use UTC timestamps consistently.

## MariaDB 10.4 compatibility review

DDL uses InnoDB, `utf8mb4_unicode_ci`, standard indexes/foreign keys, `DATETIME`, `LONGTEXT`, and MariaDB-compatible `INSERT IGNORE`; it avoids MySQL JSON, generated columns, checks, triggers, procedures, and MySQL 8-only syntax. Composite target keys `(poll_id, id)` and `(id, poll_id, user_id)` exist before referencing FKs. Production version is unknown; verify InnoDB, collation, DATETIME defaults, and composite FK support on InfinityFree before import. Static review only; not executed against MariaDB or InfinityFree.



## Username migration 004

Migration `004_add_username_to_users.sql` adds nullable `users.username VARCHAR(50)` with `utf8mb4_unicode_ci` and unique key `uq_users_username`. The local database was confirmed to have this column and unique index on 2026-12-31. Do not reapply it locally. A separate production database must be checked independently before applying migration 004.
