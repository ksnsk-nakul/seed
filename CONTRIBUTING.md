# Contributing

## Setup

```bash
composer setup
git config core.hooksPath .githooks
composer dev
```

The hook configuration is local to your clone. Run it once after cloning.

## Hooks

| Hook         | Runs                                     |
| ------------ | ---------------------------------------- |
| `pre-commit` | Pint on staged PHP files.                |
| `pre-push`   | Pint check, PHPStan, and the Pest suite. |

Skip a hook when necessary with `git commit --no-verify` or
`git push --no-verify`.

## Branching

- `main` is always deployable.
- Create a short-lived branch from `main`: `feature/user-invitations`,
  `fix/email-verification`, `docs/deployment`.
- Rebase on `main` before opening a pull request.

## Commits

Use [Conventional Commits](https://www.conventionalcommits.org/):

```text
feat(events): dispatch UserRegistered after registration
fix(auth): resend verification mail when the email changes
test(listeners): cover password change notification
docs(deploy): document the scheduler container
chore(ci): cache Composer downloads
```

Keep each commit focused. Include the tests for a behaviour change in the same
commit.

## Pull requests

Before opening a pull request, run:

```bash
composer test
npm run check
npm run types:check
```

A pull request should:

- Explain the problem and the chosen approach.
- Include or update tests for behaviour changes.
- Update the relevant documentation in `docs/` or `README.md`.
- Keep controllers thin and put new side effects in listeners.

## Adding a use case

Follow the layering rules in [docs/architecture.md](docs/architecture.md):

1. Add an action in `app/Actions`.
2. Dispatch a domain event from the action when something notable happened.
3. Add listeners in `app/Listeners` for side effects.
4. Add the event to [docs/events.md](docs/events.md).
5. Add feature tests for the entry point and focused tests for each listener.
