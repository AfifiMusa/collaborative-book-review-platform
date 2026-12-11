# Buku Repository — Version 3 (FYP)

## Setup on XAMPP
1. Back up your V2 application folder, uploaded images, and database.
2. Extract this ZIP into `C:\xampp\htdocs\buku_repository` (replace files but preserve existing `uploads/` images).
3. In phpMyAdmin select `Buku` and import `migration_v3.sql` **once** if upgrading V2. A fresh install imports `schema.sql` only.
4. Set credentials in `config.php`, start Apache/MySQL, then visit `http://localhost/buku_repository/`.
5. Existing V2 records are marked approved. New member books and reviews require moderation.
6. The login page has a Forgot Password link. Reset requires PHP `mail()` configured with a working mail transport/SMTP relay. XAMPP does not generally send mail by default: configure sendmail / SMTP integration and change the sample `noreply@example.com` sender to your domain. No reset token is exposed in the web UI; use a real mail service when deploying. Reset links expire after 30 minutes and are single use.
7. Charts use Chart.js via CDN and need internet connectivity for the chart library. Counts and automated narrative are derived from SQL (not from an AI model). To label a feature as AI-powered, connect a real LLM API server-side and handle cost/privacy/security appropriately.

## Workflow
- Member submits book => `pending` approval. Admin approves/rejects in Manage Books.
- Member can hide/unhide their book, even when approved; Admin can still see hidden titles and status in Manage Books.
- Public catalogue shows only `approved + visible` books. A book owner can inspect their own hidden/pending books.
- Member reviews => `pending`, visible only to their author and admins until approved. Admin approves/rejects in Moderate Reviews.
- Ratings use accessible 1–5 interactive star inputs. Average is calculated from unique per-user ratings.
- Admin Dashboard displays rolling 12-month submission, review and rating counts, average ratings, and an SQL-generated textual narrative.

## Testing checklist
- Register member, submit a book: absent from public catalogue, present in My Profile with Pending status.
- Admin approves: book becomes public. Member hides: disappears from public catalogue but still visible on admin Manage Books as Hidden.
- Submit review: pending; admin approves/rejects. Unapproved review not visible to other members.
- Submit and update star ratings; check average.
- Try direct edit/delete on someone else's book as member => HTTP 403.
- Configure email and test password reset; use a test mailbox. Verify expired and reused links fail.
- Verify viewport sizes and navigation hover/current-page state.

## Security notes
Use HTTPS for hosted deployment, configure reliable email delivery, backups and rate-limits for authentication/reset routes, adjust PHP upload and server permissions, and add audit logs for administrative moderation before public release. Never store API keys in client JavaScript.
