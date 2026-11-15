# Scoring examples

The scoring service is `app/Services/PuzzleScoringService.php`.

| Wrong guesses before winning | Elapsed seconds | Score |
| ---------------------------: | --------------: | ----: |
|                            0 |              28 |   950 |
|                            1 |              45 |   810 |
|                            3 |              60 |   580 |

The seeded logic puzzle has been checked against all 3-digit permutations with distinct digits. Its clues produce exactly one solution: `042`.
