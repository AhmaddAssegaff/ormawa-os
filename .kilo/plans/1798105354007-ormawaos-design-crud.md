# Implement ORMAWAOS design + Laravel CRUD

## Goal
Port the 9 screens in `design/` (6 distinct pages, admin/member variants) into the Laravel 13 + Breeze + Tailwind v3 + Alpine app, with real CRUD backed by the existing domain schema (groups/periods/memberships/functional_roles/attachments), role-aware visibility, private file storage, and period handover.

## Confirmed decisions (from user)
1. **Org model**: `groups` is a self-referencing tree — root (`parent_id = null`) = organization, children = divisi, grandchildren = sub-divisi. `memberships.group_id` points at the member's **leaf group**; org root + active period are derived by walking ancestors. Sub-division membership implies parent-division membership for access checks.
2. **Handover**: copies **functional-role templates only** (no members), creates the new period + successor Ketum membership in it. Old period becomes read-only. Other members re-join via invite.
3. **Joining**: implement **both** email invitation (`invitations` table, auto-attaches on register/login when email matches) **and** per-org invite code (redeem → membership in root group, no functional role until assigned).
4. **Authorization**: `functional_roles` (via `membership_roles`, `is_group_admin`, `permissions` json) are the source of truth for workspace access. Spatie (`admin`/`user`, `teams=false`) stays untouched for the existing platform routes only; no syncing.
5. **Scope**: full CRUD for all screens in one pass, files on the **private** `local` disk, downloaded only through an authorized controller route. Dark-mode tokens go into Tailwind config, but dark variants are out of scope (screens are light-only).

## Current state (verified)
- Stock Breeze: auth + profile only. `routes/web.php` has placeholder `/admin` stub + `permission:manage users` stub. No domain models/controllers/views beyond User.
- Domain **migrations exist but have no models**: `groups`, `periods`, `memberships`, `functional_roles`, `membership_roles`, `attachments`, `attachment_permissions` (all UUID PKs, no `updated_at` on most tables).
- Schema gaps vs design: no `periods.is_active`/timestamps, no `functional_roles.period_id` (handover copy needs it), no `attachments.category`/`uploaded_by`/`mime`/`size`, no `groups.abbreviation`/`invite_code`, no `invitations` table.
- `resources/css/app.css` = bare Tailwind directives; `tailwind.config.js` = Breeze default (Figtree). Design tokens live inline in each `design/*/code.html` `<script>` (lines ~8–147) and in `design/ormawaos_design_system.md`. The referenced `design/components/` sticker sheets do **not** exist — components must be extracted from the inline `data-component-id` markup.
- DB is SQLite (`.env.example`, `phpunit.xml` `:memory:`). Tailwind is **v3** (config file + `@tailwind` directives) despite `@tailwindcss/vite` v4 also being in devDependencies — stay on v3 directives.
- `AGENTS.md` requires Laravel Boost setup before app changes (step 0 below).

## Screen → route/view map
| Design folder(s) | Route | View |
|---|---|---|
| `masuk_workspace` | `GET /login`, `GET /register` (existing Breeze) | restyled guest pages, split plum layout, tab bar linking the two pages |
| `belum_ada_organisasi` | `GET /onboarding` | create-org / join-by-code tabs |
| `dashboard_periode_aktif` + `dashboard_anggota_non_admin` | `GET /workspace/{organization}/dashboard` | one role-aware dashboard (admin metrics+actions vs member assignment card) |
| `struktur_organisasi_anggota` + `struktur_anggota_non_admin` | `GET /workspace/{organization}/struktur?group=` | tree + members/roles tabs; admin controls hidden for members |
| `arsip_dokumen_hak_akses` + `arsip_dokumen_non_admin` | `GET /workspace/{organization}/arsip?period=&category=` | accessible-docs table; upload/edit/delete/`Atur Izin` for authorized users |
| `serah_terima_jabatan` | `GET/POST /workspace/{organization}/serah-terima` | handover form (Ketum only) + period history cards |

`{organization}` = root `Group` route-model-bound (constrained `parent_id IS NULL` via a custom binding/scope). Bare `/dashboard` redirects: no memberships → `/onboarding`, else first workspace.

## Workspace resolution (middleware)
`ResolveWorkspace` middleware on all `/workspace/*` routes:
- 403 unless user has a membership whose group's root is `{organization}`.
- Attaches to request + views: `organization`, `activePeriod` (`periods.is_active`), user's memberships in that org/active period (`currentMemberships`), derived flags `isWorkspaceAdmin` (any role with `is_group_admin` at root group), `isKetuaUmum` (role at root with `permissions` containing `handover` slot — see below), `canManageStructure`.
- `EnsureActivePeriod` on mutating routes: writes only allowed against the active period (old periods immutable — enforced in policies too).
- Sidebar switcher = `POST /groups/switch` (or plain links per org) redirecting to that org's dashboard; lists distinct roots from the user's memberships, plus "Gabung / Buat Ormawa" → `/onboarding`.

## Schema additions (one new migration, sqlite-compatible)
1. `groups`: `abbreviation` nullable string, `description` nullable text, `invite_code` nullable unique string, `updated_at` nullable timestamp.
2. `periods`: `is_active` boolean default false, `created_at`, `updated_at`. Backfill: latest period per group → active.
3. `functional_roles`: `period_id` nullable FK → `periods` cascadeOnDelete, `updated_at`. Backfill: active/latest period of the role's org root. Queries filter `period_id = active` (treat null as match-all-periods legacy).
4. `attachments`: `category` nullable string, `uploaded_by_id` nullable FK → `users` nullOnDelete, `mime_type` nullable, `file_size` nullable unsignedBigInt, `updated_at`.
5. New `invitations`: uuid id, `email`, `group_id` FK, `period_id` FK, `functional_role_id` nullable FK, `invited_by` FK users, `token` string, `expires_at` nullable, `accepted_at` nullable, timestamps.
6. Keep `attachments.visibility` strings, mapped to design labels via model constants: `org_wide` = Umum, `group_only` = Khusus Grup, `restricted` = Terbatas. Categories fixed list: `AD/ART, LPJ, RAB, Notulensi, Proposal, Pedoman, Lainnya`.

## Backend tasks
1. **Step 0**: `php -v`/`composer -V` sanity, `composer require laravel/boost --dev && php artisan boost:install`, re-read `AGENTS.md`.
2. **Models** (`app/Models/`): `Group`, `Period`, `Membership`, `FunctionalRole`, `MembershipRole`, `Attachment`, `AttachmentPermission`, `Invitation` — `HasUuids`, fillable/casts (`permissions` → array), relations; `Group`: `parent()`, `children()`, `root()`, `ancestorIds()`, `descendants()`, `isAncestorOf()`, `subtreeMemberCount(period)`; `Period::activeFor(Group)` scope + `isActive()`; `User`: `memberships()`, `organizations()` (distinct roots via ancestors), `membershipsIn($orgRoot, $period)`.
3. **Authorization helpers**: on `Membership` — `functionalRoles()`, `isGroupAdmin()`, `isRootAdmin()`, `isKetuaUmum()`, `hasWorkspacePermission($key)` reading role `permissions` json. Canonical permission keys (constant on `FunctionalRole`): `manage_structure`, `manage_members`, `upload_documents`, `manage_documents`, `manage_permissions`, `handover`. `is_group_admin` expands to manage_* within that role's group subtree; root `is_group_admin` = workspace admin.
4. **Policies**: `GroupPolicy` (create/edit/delete subtree), `MembershipPolicy` (invite/assign/remove), `FunctionalRolePolicy` (CRUD), `AttachmentPolicy` (`view`: visibility matrix below; `create` active-period only; `update`/`delete`: owner, group-admin of owning subtree, or `access_level=edit` grant, active period only), `PeriodPolicy` (`handover`: Ketum of active period only).
   **Visibility matrix** (`AttachmentPolicy::view`, evaluated against the attachment's own period, except Umum which also passes for any-period members of the same root):
   - `org_wide`: any membership in same root.
   - `group_only`: membership group == attachment group or descendant of it (same period), or any `attachment_permissions` grant (view/edit) targeting user's group/role/user.
   - `restricted`: only explicit `attachment_permissions` grants (+ uploader + root admins).
5. **Controllers** (`app/Http/Controllers/Workspace/`):
   - `OnboardingController`: `index`, `storeOrganization` (transaction: root group + first period active + creator membership at root + creator functional role from "Jabatan Anda" field with `is_group_admin=true`, full manage_* permissions + invite code generated), `joinByCode`, `rotateInviteCode` (admin).
   - `DashboardController@show`: admin metrics (active members, docs this period, restricted count, locked periods, latest 5 accessible docs) or member metrics (accessible docs count, division peers, assignment card: group path, role name, direct coordinator = holder of parent group's head role if resolvable else omitted).
   - `GroupController`: `store` (name + parent select within org), `update`, `destroy` (blocked 422 when children or active-period members exist).
   - `StructureController@index`: tree (recursive, subtree counts for active period), `?group=` selection (default: user's first membership group, else first top-level divisi), members table + roles/jobdesc panels (both rendered, Alpine tab switch like design).
   - `MemberController`: `store` invite-by-email — if user exists → create membership (+optional role) now; else create `invitation` row + notification mail (must not fail when mailer is `log`); `update` assign/remove functional roles (`membership_roles` sync); `destroy` remove membership (active period only); `destroyInvitation` revoke.
   - `FunctionalRoleController`: CRUD per group (name, jobdesc, `is_group_admin`, permission checkboxes); destroy blocked when assigned in active period.
   - `AttachmentController`: `index` (period selector incl. read-only old periods, category filter as **server query params**), `create/store` (upload to `local` disk at `attachments/{group}/{period}/{uuid}.{ext}`, store mime/size; form syncs `attachment_permissions` grants for `group_only`/`restricted`), `edit/update` (metadata + grants; file replacement optional), `destroy`, `download` (policy-checked `Storage::download`). "Atur Izin" button = edit form for restricted docs.
   - `HandoverController`: `index` (form + history cards: ketua name, member count, doc count, link to that period's arsip), `store` → `HandoverService` (below).
   - `WorkspaceSwitchController@store`: validate membership, redirect.
6. **Services**: `HandoverService::execute(Period $active, string $newName, User $successor)` in a DB transaction — assert caller is Ketum (policy), successor must be a registered user (422 otherwise), close old period (`end_time=now`, `is_active=false`), create new active period, copy functional roles (with `period_id`=new), create successor membership at root + Ketum role in new period. `AcceptPendingInvitations` — called after login and registration: pending unexpired invitations matching email → memberships (+roles), stamp `accepted_at`.
7. **Auth changes (minimal)**: restyle only + post-auth redirect (`AuthenticatedSessionController`, `RegisteredUserController`): run `AcceptPendingInvitations`, then redirect to first workspace dashboard or `/onboarding`. Update the two Breeze tests asserting `/dashboard` redirects. Keep profile routes; restyle into workspace layout.
8. **Requests**: FormRequests per write action (group, role, member invite/assign, attachment upload/edit with `visibility`/`category` in-lists, handover, onboarding) with Indonesian validation messages where Breeze defaults would show English.
9. **Factories + seeder**: factories for all models (needed by tests); `WorkspaceDemoSeeder` (manual, not in `DatabaseSeeder`) building "BEM FKI UMS" with locked 2025/2026 + active 2026/2027, BPH/Kominfo(+2 sub-divisi)/Riset/Eksternal, sample roles/members matching design names, for visual verification.

## Frontend tasks
1. **Tailwind config**: port tokens from `design/dashboard_periode_aktif/code.html:8-147` into `tailwind.config.js` `theme.extend` — colors (`light-*`, `success*`, `warning*`, `*-container`, `on-*`), `spacing.gutter-*`/`section`/`page-margin`, `fontFamily` (display/headline/title = Plus Jakarta Sans, body/label = Instrument Sans, mono = Source Code Pro), `fontSize` tokens (`display-lg`…`mono-sm` incl. mobile variants), borderRadius (sm 6 / DEFAULT 8 / md 12 / lg 16), transitionDuration/TimingFunction (`state-change` 120ms, `surface-enter` 220ms, `surface-exit` 150ms). Keep v3 `@tailwind` directives in `app.css`.
2. **Shared CSS**: in `resources/css/app.css` `@layer components`: `btn-primary`, `btn-secondary`, `card`, `input`, `select`, `badge-success/warning/neutral/primary`, table base — mirroring the inline design classes so Blade markup stays readable.
3. **Layouts**: 
   - `layouts/guest.blade.php` → `masuk_workspace` split layout (plum left context column + form column, `lang="id"`, Google Fonts + Material Symbols links in head). Login/register/forgot/reset views restyled onto it (password visibility toggle via small Alpine/JS).
   - `layouts/workspace.blade.php` → 240px left rail: org switcher (Alpine dropdown, initials avatar, role+period line, active-period badge, "Gabung / Buat Ormawa" link), nav (Dashboard, Struktur & Anggota, Arsip Dokumen, Serah Terima Jabatan — last hidden/disabled for non-Ketum), user footer (avatar initials, name, role, logout POST form, profile link). Empty state (`belum_ada_organisasi`): disabled nav + "Belum Terhubung Ormawa" badge when no org selected. Responsive: rail collapses to top bar on mobile (design is desktop-first; keep functional, not pixel-perfect).
4. **Components**: restyle existing Breeze Blade components to tokens (`primary-button`, `secondary-button`, `text-input`, `input-label`, `input-error`, `modal`, `dropdown*`, `application-logo` → initials/text mark); add `components/access-badge.blade.php` (Umum/Khusus Grup/Terbatas variants with lock icon) and reuse in dashboard + arsip.
5. **Screens**: implement per map above, copying layout/classes/text (Indonesian copy, `tabular-nums`, `24 Des 2026` date format via `translatedFormat`) from the corresponding `design/*/code.html`. JS from designs reduced to Alpine where server-rendered: switcher dropdown, tabs (auth, onboarding create/join, struktur members/roles), tree selection = plain links with `?group=`, doc category filter = server params (links/select), password toggle.
6. **Profile pages**: restyle Breeze profile views into workspace layout (keep partials/logic).

## Tests (Feature, sqlite `:memory:`)
- `OnboardingTest`: create org (root+period+membership+Ketum role+invite code), join by valid/invalid code, no-org user redirected to onboarding.
- `WorkspaceAccessTest`: non-member 403 on all workspace routes; member of org A cannot access org B; switcher lists only own orgs.
- `StructureCrudTest`: admin creates/edits/deletes divisi + sub-divisi (parent), delete blocked with members/children; member gets 403 on all writes and sees read-only page.
- `MemberInviteTest`: invite registered email → immediate membership; invite unknown email → pending invitation, accepted on registration; assign/remove roles; revoke invitation.
- `FunctionalRoleTest`: CRUD + permission keys persisted; delete blocked while assigned.
- `AttachmentAccessTest`: visibility matrix (org_wide/group_only/restricted × member of owning group / descendant / other group / granted role / uploader / root admin), download 403 losers, upload stores on `local` disk (Storage::fake), category/period filters, old-period uploads/edits/deletes 403, restricted grants editable via "Atur Izin" flow.
- `HandoverTest`: non-Ketum 403; unknown successor email 422; success → old period inactive+read-only, templates copied to new period, successor is Ketum of new period, other members not carried over, history lists old period.
- Update `AuthenticationTest`/`RegistrationTest` redirect expectations; keep all other Breeze tests green.

## Validation steps
1. `php artisan migrate:fresh --seed` (sqlite) + `php artisan db:seed --class=WorkspaceDemoSeeder`; `npm run build`.
2. `php artisan test` — all suites green (new + existing Breeze).
3. `./vendor/bin/pint` on touched PHP files.
4. Manual/visual: serve app, screenshot each of the 6 pages (admin Ketum, plain member, no-org user, old-period arsip) and compare against `design/*/screen.png`; verify switcher, tabs, upload/download, handover end-to-end.

## Risks / assumptions (explicit)
- No campus-email domain restriction (`@student.ums.ac.id`) in v1 — format validation only. Add as config rule later if required.
- A user may hold multiple memberships in one org+period (unique is per group); dashboard/arsip scope = union of the user's groups in that period; sidebar role label = first functional role found.
- `jsonb` on sqlite: Laravel maps it acceptably (existing migration already uses it); verify `migrate:fresh` passes in step 0 and switch new columns to `json` if not.
- Dashboard "Koordinator Langsung" and handover history "Ketua" are best-effort derivations from role assignments; omit gracefully when unresolvable.
- Out of scope: dark-mode variants, inline file preview (download only), soft deletes, mail template design (framework default notification), Spatie sync.
