# Updating from Event Schedule upstream

The remotes are intentionally `origin` (ClubJapo fork) and `upstream` (`eventschedule/eventschedule`), whose primary branch is `main`.

1. Start from a clean ClubJapo branch and fetch: `git fetch upstream --prune`.
2. Review the range: `git log --oneline HEAD..upstream/main` and `git diff --stat HEAD..upstream/main`.
3. Merge or rebase deliberately, resolving only the integration boundary: `routes/auth.php`, `app/Models/User.php`, login Blade, config, AppServiceProvider, migrations, Docker and ClubJapo classes.
4. Run migrations and the full test suite in a disposable MySQL database. Confirm the DiscourseConnect valid, invalid signature, nonce replay, existing user, email-change and collision cases.
5. Build an image, run the migration Job first, then deploy the service and scheduler Job from the same immutable image digest.

Never overwrite local history with reset/checkout. Keep ClubJapo changes in small focused commits; do not edit unrelated upstream code merely to reformat it.
