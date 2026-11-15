# MindSprint MVP — Laravel 13 + Vue + Inertia

This is the first playable slice of MindSprint. It is an integration pack for a **fresh Laravel 13 application created with the official Vue starter kit**. It is not a complete Laravel installation and does not include the `vendor/` or `node_modules/` directories.

## Included in this slice

- Landing page with a distinctive responsive design.
- Guest-first gameplay: no registration is needed to start.
- One entry per puzzle per browser: starting the same puzzle again resumes the original game session instead of resetting the eight guesses.
- One playable game: **Crack the Code** (secret answer `042`).
- Three-minute timer and an eight-attempt limit.
- Server-side answer validation; the secret solution is encrypted in the database and is never sent to the browser.
- Attempt history, score calculation, win/loss states, and badges.
- Optional display name and avatar on a winning result.
- Global top-three podium. Overall score is calculated from each player's **best score per puzzle**, so replaying the same puzzle does not farm leaderboard points.
- Guest identity stored in an encrypted HTTP-only one-year cookie and hashed before database storage. No email or password is collected.

## 1. Create the Laravel application

Use PHP 8.3+ and create the official Vue starter kit:

```bash
composer global require laravel/installer
laravel new mindsprint
```

When prompted, choose the **Vue** starter kit. It includes Vue 3, Inertia, TypeScript, Tailwind CSS, and Vite.

Then install frontend dependencies:

```bash
cd mindsprint
npm install
```

## 2. Copy this pack into the project

Copy the contents of this folder into the Laravel project root, preserving the folder structure. Allow these files to be added to the matching `app/`, `database/`, `resources/`, and `routes/` directories.

## 3. Register the routes

Open `routes/web.php`. Remove the starter kit's default `/` route (if present), then add:

```php
require __DIR__.'/mindsprint.php';
```

This pack includes `routes/mindsprint.php`.

## 4. Register the seeder

Open `database/seeders/DatabaseSeeder.php` and call the MindSprint seeder inside `run()`:

```php
public function run(): void
{
    $this->call(\Database\Seeders\MindSprintSeeder::class);
}
```

Keep any existing seeders you still need.

## 5. Configure the database and storage

Set your MySQL credentials in `.env`, then run:

```bash
php artisan migrate --seed
php artisan storage:link
```

Keep `APP_KEY` stable after seeding. Puzzle solutions use Laravel's encrypted Eloquent cast, so changing the key later will make existing encrypted solutions unreadable unless they are re-encrypted.

## 6. Run locally

```bash
npm run dev
php artisan serve
```

Open the local URL shown by `php artisan serve`.

## 7. Filament 5 administration

A complete Filament 5 admin-panel integration is now included in this pack. It contains the panel provider, dashboard widgets, puzzle CRUD and scheduling, badge management, player profile management, read-only game-session / guess / guest-entry monitoring, recent activity, and status filters.

Follow [`FILAMENT_ADMIN_SETUP.md`](FILAMENT_ADMIN_SETUP.md) for installation, provider registration, production admin allowlisting, migration, and usage instructions. The admin panel is available at `/admin` after setup. See the official Filament 5 installation documentation: https://filamentphp.com/docs/5.x/introduction/installation

## Gameplay rules in this MVP

- Each browser receives a random guest token in an encrypted, HTTP-only cookie with a one-year lifetime. Only an HMAC hash is stored in the database.
- The `guest_puzzle_attempts` table has a unique constraint on puzzle + guest token. A guest can start a given puzzle only once; repeated start requests return the original session, including after a win or loss. The unique constraint also prevents parallel start requests from creating multiple sessions.
- This is a no-signup fairness control, not identity verification: clearing site cookies or using another browser/device creates a new guest identity. Strict cross-device one-person-one-attempt enforcement would require signup or another verified identity method.
- The answer is compared on the server only. Do not add the `solution` attribute to Inertia props or frontend JavaScript.
- A correct answer earns `max(100, 1000 - (100 × wrong guesses) - (10 × floor(elapsed seconds / 5)))` points.
- The timer is 180 seconds and the maximum number of submitted guesses is 8. Those eight guesses are the guest's entire entry for that puzzle; refreshing, returning later, or pressing the puzzle's start URL again does not reset the attempt.
- The winning player may claim the result with a 2–32 character display name and an optional JPG, PNG, or WebP avatar up to 2 MB.
- Default badge awards are controlled by `badges.award_rule`: a loss can award `Never Give Up`; wins can award `Code Breaker`, `Speed Genius`, and `Flawless Mind`; claiming a player’s first win can add `First Victory`. Admins can configure additional badges with the supported automatic rules.
- A player profile is created only when a winning result is claimed. Losing guests still see their earned session badge, but it is not attached to a public profile because they have not created one.

## Before public launch

This is an MVP foundation, not a production security review. Before opening it to unrestricted traffic, add automated feature tests, abuse protection beyond the basic route throttles, a privacy/retention policy for uploaded avatars and anonymous session data, image processing/size limits at the web server, and monitoring. Consider adding account recovery only if players later request persistent identities across devices.

## Guest replay protection update

A new migration creates `guest_puzzle_attempts`. Run this in an existing installation:

```bash
php artisan migrate
```

The puzzle page now uses unboxed clue typography and a lightweight right-hand information rail. Completed result screens link back to other puzzles instead of offering a replay of the same puzzle.

## Next development slices

1. Word Scramble and Number Sequence game engines.
2. Per-game and weekly leaderboards, public player profiles, and shareable result cards.
3. Add richer badge conditions, badge analytics, and manual-award history.
4. Social sharing, analytics, and production deployment.

## Run the included checks

After installing the project dependencies and copying the pack:

```bash
php artisan test
```

The included tests verify score calculation, uniqueness of the seeded code (`042`), and that a guest cannot create a second session for a puzzle by submitting the start request again, including after the original attempt is lost.
