# MindSprint – Multi-engine integration pack

Target: Laravel 13, PHP 8.3+, Filament 5, Vue 3 + Inertia.

This pack provides a reusable engine registry and starter implementations for:

- `crack_the_code`: numeric, alphabetic or alphanumeric code answers.
- `word_scramble`: scrambled letters with an answer input.
- `word_search`: grid-based word selection, including horizontal, vertical and diagonal paths.
- `flow_puzzle`: connect color pairs through adjacent grid cells without overlap.

It is an integration pack, not a replacement for your current MindSprint application. Your README says your app already has puzzle publishing, encrypted `solution` / `solution_explanation`, game sessions, guess history, guest limits, scoring and badges. Keep those systems and connect the engine service to the existing gameplay submit action.

## 1. Copy files

Merge the `app/`, `database/`, and `resources/` folders into your Laravel project. Do not overwrite your existing Puzzle model, PuzzleResource, controllers, routes, or gameplay code.

## 2. Migration

The migration expects your puzzle table to be named `puzzles` and adds:

- `game_engine` (defaults to `crack_the_code`)
- `engine_config` (JSON)

**Check your existing schema first.** Your current MVP already has a game-engine selector. If its database column is named `engine` (or another name), do not create a second selector column. Instead, either rename the new `game_engine` references in this pack to your existing column name, or edit the migration to add only `engine_config`. Keep the stored value `crack_the_code` for existing puzzles.

- `game_engine_states` (stores per-game-session state for multi-action puzzles such as Word Search and Flow Puzzle)

Run:

```bash
php artisan migrate
php artisan optimize:clear
```

If your puzzles table has a different name, change `Schema::table('puzzles', ...)` in the migration before running it.

## 3. Puzzle model

Merge this cast into your existing `Puzzle` model; do not replace your existing casts:

```php
'engine_config' => 'array',
```

Keep the encrypted casts for `solution` and `solution_explanation` unchanged. Make sure `game_engine` and `engine_config` can be saved by your existing Filament form (update `$fillable` or `$guarded` as appropriate).

## 4. Filament 5 Resource

Open `docs/PuzzleResource-integration.php`. Merge its imports and schema components into the existing PuzzleResource form. Remove/replace the old hard-coded game-engine options that only expose Crack the Code.

The engine selector is reactive. Selecting an engine dynamically displays only that engine's fields. Filament 5 supports this using `live()` plus a dynamic schema closure. See [Filament 5 dynamic forms](https://filamentphp.com/docs/5.x/forms/overview).

Keep your existing title, slug, description, introduction, difficulty, timer, maximum guesses, clues, encrypted answer/explanation, status, publish date and scheduling fields. The snippet only adds the engine selector and the engine-specific configuration section.

## 5. Public puzzle response

Use `docs/Public-puzzle-payload.php` as a guide when building the public puzzle response. Never return the entire Puzzle model. In particular, never send `solution` or `solution_explanation` to Vue, even though the values are encrypted in the database. Laravel decrypts encrypted casts when reading the model, so returning the property would expose the plaintext answer.

For a Word Scramble, `public_config.scrambled_letters` is generated server-side from the encrypted answer. Word Search returns the playable grid and target word list. Flow Puzzle returns grid dimensions and endpoint positions, but not a winning path.

## 6. Connect the existing gameplay submit action

Use `docs/Gameplay-controller-integration.php` as the insertion point in your current submit controller. Do not add a new independent entry/session controller: your current app already enforces one entry per player/guest per puzzle.

Call:

```php
$result = app(\App\Services\PuzzleEngineService::class)->validate(
    $puzzle,
    $payload,
    $gameSession->getKey(),
);
```

Then persist the action in your existing guess history, increment guesses using your existing logic, and use `$result->completed` to trigger your existing win/scoring/badge logic. Do not trust client-side correctness.

The new `game_engine_states` table is keyed by your existing game session ID and stores accepted incremental state for Word Search / Flow Puzzle. It deliberately has no foreign key because the README did not specify the exact name/key type of your game-session table. If the session ID is not an unsigned bigint, adjust the migration column type.

## 7. Vue component

Copy `resources/js/Components/PuzzleEngines/` into your Vue project. Render `EngineRenderer.vue` in your existing play page:

```vue
<EngineRenderer :puzzle="puzzle" @submit="submitGuess" />
```

`puzzle` should contain `game_engine` and `public_config` from the safe public response. `submitGuess(payload)` must call your existing gameplay endpoint, preserving your CSRF/auth/session behavior and current attempt limits. When the endpoint returns `state`, assign it to `puzzle.engine_state`; this lets Word Search show found words and Flow Puzzle render accepted paths.

The included Word Search and Flow Puzzle components are starter interaction UIs. You should style them to match your existing game screen and test pointer/touch behavior on mobile before production.

## 8. Adding another engine later

1. Create a class in `app/GameEngines/Engines/` implementing `GameEngine`.
2. Implement `key()`, `label()`, `formSchema()`, `publicConfig()` and `validate()`.
3. Register the class in `GameEngineRegistry::$engines`.
4. Create a Vue component and add it to the `engines` map in `EngineRenderer.vue`.
5. Add any engine-specific tests.

## 9. Important correctness / security notes

- Keep the one-entry-per-player/guest-per-puzzle check in your existing server controller. Do not rely on disabling a button in Vue.
- Enforce maximum guesses, time limit and puzzle publication status on the server, not in the Vue components.
- Do not expose decrypted `solution` or `solution_explanation` in any public response.
- Do not let admins change gameplay-defining fields after entries exist, matching your current README rules.
- Word Search requires a rectangular grid whose rows have equal width. Enter one row per line in `grid_text`; the target word list must match words actually placed in the grid.
- Flow Puzzle validates paths one color at a time. A path starts and ends at the configured endpoints, moves orthogonally, and cannot overlap another submitted path. Full-grid coverage is optional.
- The included `CrackTheCodeEngine` returns `accepted=false` for a wrong guess; store it as a wrong guess in your existing guess history. A syntactically invalid guess should also be rejected without bypassing your existing attempt policy.

## 10. Verification

After merging, run:

```bash
php artisan optimize:clear
php artisan migrate:status
php artisan test
npm run build
```

Test all engines with both registered and guest users. Verify that a guest cannot create another entry for the same puzzle, guesses cannot exceed the configured limit, time expiry is checked server-side, and the public response contains no answer or private explanation.

This pack has not been run against your full MindSprint application because the complete Laravel source code and existing controller/model definitions were not attached. The integration points marked above must be merged into your actual class names and gameplay flow. The included frontend components are starter renderers for these four engines, not a finished 3D/WebGL engine or the full catalog of possible games.
