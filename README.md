# Video Sharing Platform

Laravel 11 + Livewire 3 project for a PHP/database course. The app lets users browse channels, register and sign in with passkeys, upload YouTube-backed videos, rate them, and track deduplicated views from heartbeat events. Styling is built with Tailwind CSS v4.1 and Vite.

## Development

After updating the devcontainer configuration, rebuild the devcontainer once so the MariaDB packages are present. Ona will then auto-start MariaDB and run the app setup task on startup.

```bash
gitpod automations service start laravel-server
gitpod automations service start vite
```

The devcontainer is now set up for MariaDB-backed development. The test suite stays pinned to in-memory SQLite so feature tests remain fast and do not depend on the MariaDB service.

## Deployment

Production Docker Compose deployment instructions for TrueNAS SCALE are in [docs/truenas-scale-deployment.md](docs/truenas-scale-deployment.md).

## Progress

Estimated progress against the priority list in `SPEC.md`: about `87%` complete.

Scoring used for that estimate:
- `Done` = 1.0
- `Mostly done` = 0.75
- `Partial` = 0.5
- `Not started` = 0.0

| Priority | Area | Status | What is already built | What is still missing |
|---|---|---|---|---|
| 1 | Database schema + migrations | Mostly done | Core tables for users, channels, memberships, videos, ratings, views, sessions, and WebAuthn credentials exist with relationships, uniqueness rules, and the important indexes/checks. | Exact MariaDB-native `UUID_V7()` defaults from the spec are not in place; UUIDv7 values are generated in Laravel instead. |
| 2 | Seed data | Done | `DatabaseSeeder` creates realistic users, channels, memberships, videos, ratings, and view heartbeats. | Nothing major. |
| 3 | Passkey auth | Done | Account creation, passkey registration, passkey login, logout, and a passkey management page are wired into the Laravel session guard. | Account recovery and multi-device polish are still open. |
| 4 | Channel + video CRUD | Done | Channel creation, edit/delete flows, channel pages, upload permissions, video uploads, drafts, published watch pages, and video edit/delete flows work. | Nothing major. |
| 5 | Ratings | Done | Users can create, update, and delete half-star ratings with optional comments through Livewire, and rating changes broadcast to open video pages. | Nothing major. |
| 6 | Homepage with IMDB ranking | Done | Homepage query computes weighted ranking, shows vote counts, and paginates published videos. | Nothing major. |
| 7 | View counting | Done | The YouTube player sends heartbeat requests, the backend stores them, view counts are deduplicated by `session_id`, and unique-session count changes broadcast to open video pages. | Nothing major. |
| 8 | Search | Mostly done | Search page exists, with FULLTEXT for MySQL/MariaDB and a fallback query for local SQLite. | No live search component; otherwise the core slice is there. |
| 9 | WebSocket real-time updates | Done | Reverb/Echo is configured, a Reverb Ona service exists, video rating/view events broadcast on public video channels, and Livewire components refresh from Echo messages. | Nothing major. |
| 10 | Channel member management | Done | Channel owners can add existing users by email, change member roles, remove members, and the app prevents removing or demoting the last owner. | Nothing major. |
| 11 | Admin panel | Partial | Admins have searchable channel and user listings. Channel results link into the existing channel management interface, and admins can promote/demote other users. | Dedicated video and rating moderation pages/actions are still missing. |

## Current Focus

The strongest completed slices are the data model, seeding, homepage ranking, channel and video CRUD, member management, admin channel/user lists, upload flow, ratings, search, heartbeat-based view counting, and WebSocket updates.

The next high-impact gaps are:
- video and rating admin tooling
- passkey recovery and multi-device polish
