# Winnipeg FIR waitlist fix

This package was built against the current `CZWG-core-master(3)` source. It contains only the files changed for this fix; it does not replace the rest of the website.

Changes:

- Active waitlist entries receive Introduction to Air Traffic Services, Introduction to Aviation, Software Setup, Clearance Delivery, and Ground.
- Existing active waitlist entries are backfilled by the migration. CIDs without website accounts receive the same courses on first login.
- Archived records no longer inflate the Waitlist or Linked dashboard cards.
- Waitlist and Linked counts are calculated in the controller from current active records.
- Existing instructor, mentor, permission, and dashboard logic from the current source is preserved.

Deploy by copying the files into the matching repository paths, committing them to a new branch, opening a PR, and running `php artisan migrate --force` after the code is deployed.
