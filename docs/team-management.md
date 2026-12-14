# Team and document management

## Deployment

- Run `composer install`, `npm ci`, `npm run build`, `php artisan migrate --force`, then `php artisan db:seed --class=TeamManagementSeeder --force`.
- Use Composer 2.11+ when updating or validating the lockfile; it includes the security policy in the content hash. This lockfile was generated and validated with Composer 2.11.4, matching CI.
- The cPanel deployment script runs the new seeder automatically. It initializes designations and About copy only once; it never creates fictional employees or overwrites subsequent admin edits.
- `APP_URL` must be the canonical HTTPS production URL before issuing documents. QR destinations and the issued PDF are frozen at issue time.
- Keep `storage/app/private` outside the web root and back it up alongside the database. PDFs, portraits, signatures and seals use this private disk. Only published, active profiles expose their portrait through the checked photo endpoint.
- PHP GD and mbstring are required. mPDF's bundled FreeSerif regular font is used for Bengali shaping, including the Bengali bold alias because its bold font lacks Bengali glyphs.

## Owner workflow

Employee IDs use the saved joining year and a database-locked yearly sequence, for example `AHC-2026-001`. The sequence includes archived members, never reuses numbers, and grows past three digits after 999. Once allocated, the ID does not change when the joining date is edited. Existing members without a joining date retain their legacy ID until an owner fills and saves the date; new documents cannot be issued for them until then.

New and existing draft documents receive random identifiers such as `ID-KRMT-582741` or `NOC-BXWP-936205`, protected by a unique database index. Changing a draft's document type assigns a matching new identifier. Issued/revoked document numbers, snapshots, PDF files and verification tokens are preserved. Both legacy and new member anchors remain on published About profiles. The extra ID-card verification text link is removed; both QR codes and captions remain. Revoke/reissue to replace an already issued card; it is never silently regenerated.

The owner/super-admin sees **Team & Documents / টিম ও নথি** in the panel.

1. Edit Organization profile in both languages.
2. Create or edit designations. Display sections are Leadership, Executive and Team; numeric order controls order within each section. Defaults place CEO before CFO before CTO.
3. Add a member with both names, a portrait and both introductions. Founder/co-founder title is independent of the primary designation; additional designations are optional.
4. Enable Publish profile to show the member on `/about`. Archiving hides the member and preserves their ID and document history. Restore is available through the archived filter.
5. From a member's row, create a document. Choose ID card or NOC and the document's language. Upload an authorized signature, and an optional seal. NOC wording, purpose, recipient and applicable dates must be reviewed by an authorized officer.
6. Save the draft, preview its PDF, then choose **Approve & issue**. Issuing stores an immutable PDF and identity snapshot. Download does not regenerate it from a changed profile.
7. Revoke an issued document with a reason. Reissue by creating a new draft, never by editing the issued copy.

The primary QR goes to the member anchor on the About page. New ID cards and NOCs also have a separate verification QR with the existing UUID-token URL; no redundant text verification link is printed. Previously issued PDFs and both QR destinations remain unchanged. The public verification page exposes only document identity, member name, designation, issue/expiry dates and status, never the NOC statement, recipient, signature or seal. Draft tokens return 404. Archived/inactive members invalidate current credentials; revocation is permanent.

## NOC letterhead

ID cards and their public verification pages show the expiry date, not the issue date. Issue timestamps remain stored for the audit history. NOC PDFs and verification pages still show the issue date. Existing issued PDF files are immutable; create a replacement card to apply the new printed layout to an older card. Existing verification QR URLs automatically use the updated display.

- Under **Organization profile > NOC letterhead contacts**, select up to two active phone channels, and the General enquiries and Partnerships email channels. These selectors reference **Site Settings > Contact Channels**; changing a number or email there updates future drafts/issuance. The same email cannot fill both roles.
- With no selections, the first two active phones/emails in footer display order are used. Fallback emails keep their existing labels. A selected channel that is deactivated or deleted is omitted, not replaced with an unrelated contact. Clear the selections to return to automatic selection.
- All active **Office Locations**, including their bilingual addresses and office phone numbers, are included. Up to three short addresses fit in the footer; larger/longer directories continue on separate pages. Central Contact and the document/page references remain in the footer. Header/footer space expands to avoid overlap; office details are never silently truncated.
- Draft preview reads the latest records directly, bypassing the footer cache. Issuing snapshots the contacts, offices, canonical website URL and logo along with the existing identity, signature, seal and QR URLs. Subsequent settings changes never rewrite an issued PDF or snapshot. The migration adds only nullable organization preferences and does not modify document history.
- **Document valid until** is the expiry of the certificate. **Approved period start/end** describe the permitted activity/travel dates; both are optional, but supplying either requires the other, with end on or after start. The selected document language controls all labels; entered recipient, purpose, statement and signer text should be in that language. Missing Bangla office/contact translations fall back to their English values.
- Signature remains required and the official seal optional. Both appear in a dedicated approval row beside the two QR codes. Long statements flow onto additional A4 pages without reducing the QR size.

## Checks

Application and CI dependencies continue to support PHP 8.2. The optional Pint formatter is isolated in `tools/pint` because its patched version requires PHP 8.3+. On a PHP 8.3+ development machine, run `composer --working-dir=tools/pint install`, then `php tools/pint/vendor/bin/pint` from the repository root. The vulnerable older formatter is not installed with the application; the mandatory Composer audit remains enabled.

`php artisan test --filter=TeamManagementTest` covers access control, bilingual ordering, uploads, archive/restore, immutable PDFs, expiry, private data and document actions. Tests use only in-memory SQLite and fake storage.

Set `TEAM_QA_OUTPUT` to an ignored local folder to export sample PDFs and populated HTML fixtures. `scripts/qa-team-responsive.cjs` uses those fixtures to check 390, 768, 1280 and 1440 pixel viewports in both languages and live locale switching. It expects a local server on port 8000, Edge, and a Playwright module supplied through `PLAYWRIGHT_MODULE` or the Node module path. Fixtures use sample identities and the logo in place of real portraits; they are never seeded into the public site.

For NOC visual QA, render exported `letterhead-{en,bn}`, `long-noc-{en,bn}` and `id_card-{en,bn}` PDFs to PNGs using `pdftoppm -scale-to 1400 -png`. Run `node scripts/qa-noc-pdfs.cjs` with `QR_QA_MODULES` pointing to a local directory containing `jsqr` and `pngjs`. It decodes both QRs from the rendered pages and compares the letterhead destinations against exported snapshots. Inspect all rendered pages for text clipping, signature/seal placement and office continuation.
