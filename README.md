# The Invisible Club

The "Seen / read / heard" pages from invisiblebookclub.svbtle.com, self-hosted: one long page per year, newest first, each line `DD/MM — TITLE` set in the typography of its medium.

- Anyone can read. Only the account in `ADMIN_EMAIL` / `ADMIN_PASSWORD` can sign in at `/login`, add at `/add`, and edit.
- `php artisan svbtle:import` loads the Svbtle pages saved in `database/import/svbtle` and copies their images to the public disk. `--fresh` replaces an earlier import.
- Images live on the `public` disk (a Laravel Cloud bucket in production) and pages refer to them as `/media/{path}`.
- Adding by email is not built yet. `App\Actions\FileEntry` is the one place entries are filed; an inbound-mail webhook should turn a message into its fields and call it with source `email`.
