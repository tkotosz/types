# tkotosz/types

Types of values as objects PHPStan reads (`src/`, namespace `Tkotosz\Types\`):
`Type::listOf(User::class)` is a `Type<list<User>>`. No dependencies at run time; keep it that
way. It follows the package skeleton (`php-packages-project/php-package-skeleton`).

- Install: `composer install` (`composer.lock` is not committed: CI resolves the dependencies
  fresh, highest and lowest).
- Tests: `vendor/bin/phpunit`: the types at run time, the types PHPStan works out
  (`tests/data/types.php`, analysed by the tests themselves), and the README's example
  (`tests/ReadmeTest.php`: its comments on their own lines are what it must print).
- Static analysis: `vendor/bin/phpstan analyse` (level max, `src/` and `tests/`; with the
  deprecation rules, the PHPUnit extension, the strict rules with `?:` allowed, and
  thecodingmachine/safe's rule: the tests call PHP's functions as their `Safe\` versions).
- Code style: `vendor/bin/phpcs` (PSR-12, and classes imported with `use`, root-namespace ones too),
  `vendor/bin/phpcbf` fixes what it reports; long lines are wrapped by hand.
- Mutation testing: `infection` (CI: PHP 8.4 with pcov); at least the share of covered mutants set
  in `infection.json5` must be caught. In CI a pull request mutates only the lines it changes
  (`--git-diff-lines --git-diff-base=origin/main --ignore-msi-with-no-mutations`, the same locally
  on a branch); a push to `main` and the weekly run mutate all of `src/`, and an escaped mutant
  found there is fixed in a pull request of its own.
- CI (`.github/workflows/ci.yml`): its job names are the required checks of the "CI must pass"
  ruleset; renaming a job or changing the matrix means updating the ruleset. Dependabot watches
  the GitHub Actions and, weekly, new major versions of the dependencies.
