# First Steps After Installation

This walks through everything between "the app is running" and "a second admin can log
in and see their own work" — enabling a module, creating your first records, and setting
up a role so you're not the only person who can use the installation.

Prerequisite: you've completed [`installation.md`](../installation.md) and can reach the
login page.

## 1. Log in and complete the setup wizard

Log in with the admin account created by `AdminSeeder` (email `admin@railsky.app` unless
you set `ADMIN_EMAIL` in `.env`; password is either what you set in `ADMIN_PASSWORD`, or a
generated one printed to the console during `php artisan db:seed` — check your terminal
output/logs if you didn't capture it).

Every user is redirected to **Module & Features** (`/module-settings`) until this step is
completed once — you cannot skip it. Toggle on the module(s) you need:

- **Personalmanagement** (`personal_management`) — employee records, qualifications,
  monitoring, and (once enabled) the add-on features underneath it
- **Infrastrukturmanagement** (`infrastructure_module`) — line network, inspections,
  timetables, and its own add-on features

You can enable both, either, or come back and add more later — this isn't a one-time
decision. Click **Save**.

## 2. Create your first operational structure

Every employee needs an **operational division** (Betriebsteil) to belong to, and every
piece of infrastructure needs a **line** (Strecke) to belong to. Do this before creating
individual records, not after — most create forms require picking an existing one.

**Personnel:** Administration → Settings → Divisions (this page isn't in the sidebar on
its own — it's only reachable via Settings). Required fields: name, code (short,
unique), and type (`eiu`/`evu`). Address fields are optional.

**Infrastructure:** Settings → Infrastructure → Streckennetz to create your first
`InfLine` (line/Strecke) — see [`modules/infrastructure.md`](../modules/infrastructure.md)
for what's required there.

## 3. Create your first employee (if Personnel is enabled)

Sidebar → Personalmanagement → Mitarbeiter → New. Required fields: employee number, first
name, last name, birth date, nationality (defaults to the installation's configured
default nationality), and gender. Everything else — contact data, qualifications,
functions — can be filled in afterwards from the employee's detail tabs.

## 4. Set up roles so you're not the only user

By default, only the seeded admin account can do anything — new users have no role and
therefore no permissions. To bring a second person on board:

1. **Create the user.** Sidebar → Administration → Benutzer → New. Set their email and an
   initial password (or leave them to set one via a password-reset flow if you've
   configured mail).
2. **Create or reuse a role.** Sidebar → Administration → Rollen. A role is just a name
   plus a set of permissions — check the boxes for whatever that role should be allowed
   to do. Permissions follow the pattern `{view|create|update|delete}_{module_or_feature_code}`,
   e.g. `view_personal_management` or `update_infrastructure_module` — one CRUD set per
   module/feature, not per individual table. See
   [`modules-and-features.md`](modules-and-features.md) for the full code list.
3. **Assign the role to the user.** Either from the user's edit form (role picker) or the
   role's own page, depending on which one you're already on.

A user with a role that has none of the CRUD permissions for a module can still log in,
but every gated page will show "not authorized" — this is expected, not a bug; give them
at least `view_*` for whatever module they need to see.

## Where to go next

- [`modules-and-features.md`](modules-and-features.md) — full list of module/feature
  toggles and what each unlocks
- [`settings-overview.md`](settings-overview.md) — map of everything under the Settings
  page once you're past initial setup
- The module-specific guides under [`../modules/`](../modules/) for anything you enabled
  in step 1 (ZLB, BÜV Ne, Training & Exams, RailML import)
