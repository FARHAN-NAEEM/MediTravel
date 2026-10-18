# Site maintenance

Only the active owner with site-settings permission can manage **Site Settings > সাইট মেইনটেন্যান্স** at `/admin/maintenance`.

1. Choose **অবস্থা পরিবর্তন করুন**.
2. Set **মেইনটেন্যান্স চালু** on/off, enter the visitor message and a reason.
3. Choose **নিশ্চিত করে সংরক্ষণ**. Changes take effect on the next request without waiting for a cache expiry.

The default is **off**. Deploying this feature does not close the live site. The `settings.site_maintenance` JSON value persists across deployments. Changes are recorded in admin activity logs.

When on, application routes return HTTP 503 with `Retry-After: 600` and `Cache-Control: no-store`. This includes public pages, forms, search, agent authentication/portals, referral operations and unknown URLs. JSON requests receive the same status, not application data. Requests already completed before enabling cannot be undone; an open page remains visible until navigation/submission, but its new requests are blocked.

Admin routes remain available for authenticated administrators so the owner can switch maintenance off. Livewire updates are restricted to admin-origin signed snapshots; normal Livewire authentication, checksum and page authorization still apply. The `/up` GET/HEAD infrastructure health check and admin JavaScript remain available. Static images/CSS/JS served directly by the web server are not business functions and are not gated.

This pauses visitor access, **not** GitHub deployments, scheduled jobs or database backups. Deployments and the existing host backup/preflight flow continue normally. Do not use `php artisan down` for this UI switch because that would also block admin recovery.

For owner lockout, restore normal admin access/reset mail first. An authorized server operator can use the application console to set the existing `SiteMaintenance::KEY` record to JSON with `enabled: false`, preserving the other fields, then record the emergency change and reason. Never publish a secret bypass URL or turn off authentication to regain access.
