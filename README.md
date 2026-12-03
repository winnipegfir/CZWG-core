# Academy public-embed URL patch

This deploy contains one Laravel migration:

`database/migrations/2026_12_03_000000_publish_radar_academy_slides.php`

It changes only the 14 newer Departure, Arrival, Terminal, and Centre module
`google_slides_url` values from private editor/embed URLs to verified Google
Slides **Publish to web** embed URLs. It does not change course assignments,
student progress, quizzes, permissions, or the older Academy decks.

## Apply

Copy the `database` folder into the repository so the migration is at the path
shown above, commit it, and deploy normally. Laravel will run it once with:

```sh
php artisan migrate --force
```

No database reset or manual data edit is required.
