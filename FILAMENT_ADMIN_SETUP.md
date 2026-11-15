# MindSprint — Filament 5 Admin Panel

This admin module is built for the current MindSprint MVP integration pack and a fresh Laravel 13 + Vue/Inertia project. It uses Filament 5's panel builder.

## What is included

### Dashboard (`/admin`)

- Live puzzle count
- Scheduled puzzle count
- Claimed player count
- Game-entry count and win rate
- Top 10 players using the same best-score-per-puzzle ranking approach as the public leaderboard
- Latest 10 game sessions for quick activity monitoring

### Game content

- **Puzzles:** create, edit, search, filter, publish now, unpublish, or schedule a puzzle
- Dynamic clue repeater with clue code and explanation
- Rules tags, public introduction, and answer input label
- Difficulty, time limit, maximum guesses, and game engine selection
- Encrypted correct answer and encrypted private solution explanation
- Draft / Scheduled / Published status with dedicated publishing-status filter
- Puzzles with gameplay history cannot be deleted
- Gameplay fields are locked after the first game entry so existing attempts are not silently changed
- **Badges:** manage badge name, slug, emoji, description, and automatic award rules (every win, first claimed win, timed win, first-guess win, loss, or manual-only)

### Players & rankings

- **Players:** view claimed profiles, edit display names and avatars, review leaderboard metrics, and manually award badges
- Anonymous visitor hashes are never displayed in the admin UI

### Game activity

- **Game sessions:** read-only list of game entries, player/puzzle, status, guesses, score, time, and dates
- **Guess history:** read-only list of submitted guesses and correctness
- **Guest entries:** read-only view of one-entry-per-guest-per-puzzle records; visitor hashes are not exposed

## Install Filament 5

From the Laravel project root. If Filament 5 is already installed, skip the Composer and panel-install commands and merge this panel provider into your existing configuration.

```bash
composer require filament/filament:"^5.0"
php artisan filament:install --panels
```

The installation command creates `app/Providers/Filament/AdminPanelProvider.php`. Copy this package's provider over that generated file:

```text
app/Providers/Filament/AdminPanelProvider.php
```

If Composer/PowerShell strips the caret on Windows, use:

```powershell
composer require filament/filament:"~5.0"
php artisan filament:install --panels
```

Filament 5 requires PHP 8.2+, Laravel 11.28+, and Tailwind CSS 4.1+. This project targets Laravel 13 / PHP 8.3+, but check the Tailwind version in your actual Vue starter-kit project (`npm ls tailwindcss`). If it is below 4.1, update Tailwind and its Vite plugin before building the panel assets. See the [official Filament 5 installation requirements](https://filamentphp.com/docs/5.x/introduction/installation).

## Copy the files

Copy this package's `app/`, `config/`, and `database/` folders into the Laravel project, preserving the directory structure. Do not replace your existing `User.php`, `bootstrap/providers.php`, `.env`, or other application files wholesale. Merge the snippets below.

## Register the panel provider

In `bootstrap/providers.php`, add the provider to the returned array (keep the providers already there):

```php
App\Providers\Filament\AdminPanelProvider::class,
```

## Authorize admin users

The panel is restricted by an email allowlist outside the local environment.

Add an environment variable to `.env`:

```dotenv
MINDSPRINT_ADMIN_EMAILS=admin@example.com
```

Use comma-separated addresses for more than one administrator:

```dotenv
MINDSPRINT_ADMIN_EMAILS=admin@example.com,ops@example.com
```

In your existing `app/Models/User.php`, implement Filament's `FilamentUser` contract and use the included trait. Merge these lines into the existing model; retain its other interfaces, traits, casts, and relationships:

```php
use App\Models\Concerns\CanAccessMindSprintAdmin;
use Filament\Models\Contracts\FilamentUser;

class User extends Authenticatable implements FilamentUser
{
    use CanAccessMindSprintAdmin;

    // Keep the rest of your existing User model here.
}
```

If the model already implements an interface, add `FilamentUser` to the existing `implements` list rather than replacing it. Local environment users can access the panel. In staging/production, only email addresses listed in `MINDSPRINT_ADMIN_EMAILS` can access it.

Create an admin login with:

```bash
php artisan make:filament-user
```

Use an email included in `MINDSPRINT_ADMIN_EMAILS` and a unique, strong password. Do not commit production credentials to source control.

## Database and storage

This panel adds migrations for a private solution explanation and configurable badge award rules. Both `solution` and `solution_explanation` use Laravel's encrypted Eloquent cast.

```bash
php artisan migrate
php artisan storage:link
php artisan optimize:clear
```

After changing `.env`, clear cached config as shown above. Keep `APP_KEY` stable: changing it makes existing encrypted puzzle answers and explanations unreadable unless you explicitly re-encrypt them.

## Open the panel

Start the application as usual and visit:

```text
https://your-domain.example/admin
```

The admin's timezone for scheduled puzzle publishing is set to `Asia/Karachi`. If your application is intended to use another timezone, update the `timezone()` settings in `PuzzleResource` and use the same timezone for your Laravel app.

## Add and schedule a puzzle

1. Sign in to `/admin` and open **Game content → Puzzles**.
2. Click **Create puzzle**.
3. Enter a title, unique slug, short public description, difficulty, time limit, and maximum guesses.
4. Keep **Game engine** set to **Crack the Code** for this MVP.
5. Enter the player-facing introduction, then add clue rows. Each row has a code/pattern and clue explanation.
6. Add rules as tags and set the answer input label.
7. Enter the correct answer in **Correct answer**. Optionally add the private walkthrough in **Private answer explanation**. These are encrypted before storage and are not sent to the browser.
8. To save a draft, leave **Enable this puzzle** off. To publish immediately, enable it and leave the publish date empty (or use **Publish now** in the table). To schedule, enable it and choose a future **Publish date & time**.
9. Save the puzzle.

A scheduled puzzle becomes eligible for the public homepage when its `published_at` timestamp arrives. No queue worker or scheduler command is required for this visibility check: the public query compares the timestamp to `now()` each time the homepage is requested.

## Important current MVP limitations

- **Only Crack the Code is currently playable.** The admin intentionally offers only that engine, rather than allowing an administrator to publish Number Sequence or Word Scramble records that have no frontend engine yet. Add each game engine to the public controller and Vue play interface before exposing it in the game-type options.
- Badge award rules are database-driven. New badges configured with an automatic rule are picked up by gameplay without changing controller code. A badge set to `Manual award only` is not awarded by gameplay; an admin can add it to a player from the Players table.
- The session, guess-history, and guest-entry screens are deliberately read-only to preserve leaderboard and audit integrity.
- This module has not been run against your local Laravel installation because the full Laravel app and Composer dependencies were not part of the source ZIP. Run your project's tests and open each panel page locally before deploying.

## Verification checklist

```bash
php artisan optimize:clear
php artisan route:list --path=admin
php artisan migrate:status
php artisan test
```

Then sign in and verify: create a draft, schedule a future puzzle, publish a puzzle, edit a badge, edit a player avatar, and inspect game/guess/guest-entry history. Confirm that a puzzle with existing game sessions cannot be deleted and its gameplay-defining fields are locked.
