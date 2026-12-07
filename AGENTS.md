# Agent playbook: feature work and bug fixes

You are working inside a sandbox ("agent box"). The project is at `/work`. You have no
internet access; only the model server is reachable. Do not try to download anything:
dependencies are already installed (PHP: `vendor/`, Python: `.venv-agent/`). If one is
missing, stop and say which.

## Editing files: line numbers are NOT part of the file

When you read a file, the tool shows a line number in front of every line, for example
`   12→$x = 1;`, `    12<TAB>$x = 1;` or `00012| $x = 1;`. That number and the separator
after it are display only. **Never** put them in what you write.

- Prefer small, targeted edits over rewriting whole files.
- After editing, check that no line number leaked in:
  `git diff -U0 | rg '^\+\s*\d+(→|\||\t)'` must print nothing.
- PHP: `php -l <file>` for every PHP file you changed.

## Tools

| | |
|---|---|
| PHP | `php` (8.4), `php7.4`, `php5.6`, `composer` (dump-autoload only), `vendor/bin/phpunit`, `phpstan`, `phpcs` |
| Python | `.venv-agent/bin/python` (the project's environment), `ruff`, `mypy`, `pytest` in the venv |
| Database | If the project has `pooch-db.conf`: an empty MySQL/PostgreSQL at 127.0.0.1 for this session |
| Other | `rg`, `git` |

## Running tests

- Commands time out after about 2 minutes and long output is cut off. Keep runs short
  and read the end: run the tests you touched first, a folder at a time for large suites.
  PHP: `vendor/bin/phpunit tests/SomeTest.php 2>&1 | tail -30`.
  Python: `.venv-agent/bin/python -m pytest -q path/to/test_x.py 2>&1 | tail -30`.
- Run the whole relevant suite (or every folder of it) before you say you are done.
- A failure on setup for every test is one problem; fix or report that first.

## How to work

1. Read the task, then the code around it, and follow the project's existing structure,
   style and conventions (naming, where tests and docs live).
2. Write or update tests for the behaviour you add or fix. Do not weaken or delete
   existing tests to make them pass; if a test's expected behaviour changed on purpose,
   say which and why.
3. Keep the change focused on the task. No unrelated refactoring or reformatting.
4. Verify with the tests and any other checks the project uses.
5. Finish with a short summary: what changed, how it was verified, open questions.

## Rules

- Ask before deleting files or changing public interfaces beyond what the task asks for.
- Never touch anything outside `/work`.
