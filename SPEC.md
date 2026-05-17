# Video Sharing Platform — Specification

## 1. Overview

A video sharing platform built with Laravel (Blade + Livewire) and MariaDB. Users authenticate via passkeys (WebAuthn), publish videos by providing YouTube links, rate and comment on videos, and watch them via embedded YouTube player. The homepage ranks videos using the IMDB Bayesian weighted rating formula. Real-time view counts and ratings are pushed to clients via WebSockets.

This is a school project for a PHP/database course. The grading emphasis is on PHP server logic and database design (≥4 tables with multi-way relationships).

---

## 2. Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 11 (PHP 8.3) |
| Frontend | Blade templates + Livewire 3 |
| Styling | Tailwind CSS |
| Database | MariaDB 10.11+ |
| Auth | WebAuthn / Passkeys (via `asbiin/laravel-webauthn` or `laragear/webauthn`) |
| Video Player | YouTube IFrame Player API |
| WebSockets | Laravel Reverb (or Pusher-compatible driver) |
| Real-time | Laravel Echo (client) + Reverb (server) |

### Accessibility

No custom web components. All UI is built with semantic HTML5 elements and standard Blade/Livewire components. This keeps accessibility straightforward:

- Use native `<button>`, `<a>`, `<form>`, `<input>`, `<select>`, `<dialog>` elements — they provide keyboard navigation and screen reader support for free.
- Star rating input: a `<fieldset>` with radio `<input>`s (one per half-star value), styled visually with Tailwind. No custom JS widget needed.
- Livewire components render as standard HTML — `wire:click` on a `<button>` still produces a real `<button>` in the DOM.
- YouTube embed is already an `<iframe>` with a `title` attribute — accessible by default.
- Use `aria-live="polite"` on the view count and rating display regions so screen readers announce real-time updates pushed via WebSockets.
- Forms use `<label>` elements associated with inputs. Validation errors are linked via `aria-describedby`.

---

## 3. Database Schema

Seven tables (exceeds the 4-table minimum). All tables use MariaDB's native `UUID` type for primary keys, generated via `UUID_V7()`. MariaDB 10.11+ stores UUIDv7 values without byte-swapping, so they are naturally time-ordered and index-friendly — no performance penalty vs auto-increment.

### 3.1 `users`

| Column | Type | Notes |
|---|---|---|
| id | UUID PK (DEFAULT UUID_V7()) | |
| username | VARCHAR(50) UNIQUE | Display name |
| email | VARCHAR(255) UNIQUE | Used for Gravatar hash |
| role | ENUM('user','admin') | Default 'user'. Admin can manage all channels/videos. |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

Avatar is derived at runtime: `https://gravatar.com/avatar/{md5(email)}`.

### 3.2 `webauthn_credentials`

Managed by the WebAuthn package. Stores credential IDs, public keys, counters, etc. Linked to `users.id` via `user_id` foreign key.

### 3.3 `channels`

| Column | Type | Notes |
|---|---|---|
| id | UUID PK (DEFAULT UUID_V7()) | |
| name | VARCHAR(100) | |
| slug | VARCHAR(100) UNIQUE | URL-friendly identifier |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

### 3.4 `channel_user` (pivot)

| Column | Type | Notes |
|---|---|---|
| id | UUID PK (DEFAULT UUID_V7()) | |
| channel_id | UUID FK → channels | |
| user_id | UUID FK → users | |
| role | ENUM('owner','member') | Owner can manage channel settings and members. Member can upload videos. |
| created_at | TIMESTAMP | |

Unique constraint on `(channel_id, user_id)`.

### 3.5 `videos`

| Column | Type | Notes |
|---|---|---|
| id | UUID PK (DEFAULT UUID_V7()) | |
| channel_id | UUID FK → channels | |
| user_id | UUID FK → users | Who uploaded it |
| title | VARCHAR(255) | |
| description | TEXT | Nullable |
| youtube_url | VARCHAR(2048) | YouTube video URL (e.g. https://www.youtube.com/watch?v=...) |
| thumbnail_url | VARCHAR(2048) | Nullable |
| published_at | TIMESTAMP | Nullable; null = draft |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

FULLTEXT index on `(title, description)` for search.

### 3.6 `ratings`

| Column | Type | Notes |
|---|---|---|
| id | UUID PK (DEFAULT UUID_V7()) | |
| video_id | UUID FK → videos | |
| user_id | UUID FK → users | |
| stars | DECIMAL(2,1) | CHECK (stars BETWEEN 1.0 AND 5.0 AND MOD(stars * 2, 1) = 0) — allows 1.0, 1.5, 2.0, ..., 5.0 |
| comment | TEXT | Nullable (rating without comment is allowed) |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

Unique constraint on `(video_id, user_id)` — one rating per user per video (can be updated).

Covering index on `(video_id, stars)` — the IMDB ranking subquery (`SELECT video_id, COUNT(*), AVG(stars) FROM ratings GROUP BY video_id`) can be resolved entirely from this index without a table lookup. An index on `stars` alone would not help since the query groups by `video_id`.

### 3.7 `views`

| Column | Type | Notes |
|---|---|---|
| id | UUID PK (DEFAULT UUID_V7()) | |
| video_id | UUID FK → videos | |
| user_id | UUID FK → users | Nullable (anonymous views possible) |
| session_id | UUID | Client-generated UUIDv7 per watch session |
| timestamp_from | FLOAT UNSIGNED | Playback position (seconds) at start of heartbeat window |
| timestamp_to | FLOAT UNSIGNED | Playback position (seconds) at end of heartbeat window |
| created_at | TIMESTAMP | Server receive time |

Index on `(video_id, session_id)` for dedup lookups.

YouTube IFrame API exposes `player.getCurrentTime()` which returns the current playback position in seconds. This is read at each heartbeat interval to populate `timestamp_from` / `timestamp_to`.

### ER Summary

```
users ──< webauthn_credentials
users ──<── channel_user ──>── channels
users ──< ratings >── videos
users ──< views >── videos
channels ──< videos
```

Relationships: 7 tables, multiple M:N and 1:N relationships.

---

## 4. Authentication — Passkeys (WebAuthn)

### 4.1 Registration Flow

1. User visits `/register`, enters username + email.
2. Server generates a WebAuthn registration challenge.
3. Browser prompts the user to create a passkey (biometric/security key).
4. Credential is stored in `webauthn_credentials`.
5. User is logged in.

### 4.2 Login Flow

1. User visits `/login`, enters username (or email).
2. Server generates a WebAuthn authentication challenge.
3. Browser prompts for passkey verification.
4. On success, Laravel session is created.

### 4.3 Logout

Standard Laravel session invalidation.

No password fields, no OAuth. The `webauthn_credentials` table replaces the OAuth configuration entity from the original ER diagram.

---

## 5. View Counting (Heartbeat Ingestion)

### 5.1 Client Behavior

The YouTube IFrame Player API exposes an `onStateChange` event and `getCurrentTime()` method. A JavaScript timer sends heartbeat POSTs to `/api/views/heartbeat` every **10 seconds** while the player state is `PLAYING`. Payload:

```json
{
  "video_id": 42,
  "session_id": "a1b2c3d4...",
  "timestamp_from": 30.5,
  "timestamp_to": 40.5
}
```

- `session_id` is generated client-side (UUIDv7) when the player loads. It persists for the duration of that page visit. UUIDv7 embeds a timestamp, which makes the values naturally sortable and provides a creation-time signal in the ID itself.
- `timestamp_from` is the `getCurrentTime()` value when the heartbeat interval started.
- `timestamp_to` is the `getCurrentTime()` value when the heartbeat fires.
- When the player state changes to `PAUSED` or `ENDED`, the timer stops and no heartbeats are sent.

### 5.2 Server Logic

1. Receive heartbeat.
2. Insert a row into `views`.
3. **Dedup rule**: A `session_id` counts as **one view** regardless of how many heartbeats it sends. The view count for a video is:

```sql
SELECT COUNT(DISTINCT session_id) FROM views WHERE video_id = ?
```

4. After inserting, broadcast a `ViewCountUpdated` event on the video's WebSocket channel.

### 5.3 Why Store All Heartbeats?

Even though view count is deduplicated by session, storing individual heartbeats enables future analytics (watch-through rate, drop-off points, average watch duration). For now, only the deduplicated count is displayed.

---

## 6. Ratings & Comments

- A user can rate a video once (1–5 stars in half-star increments: 1, 1.5, 2, ..., 5), optionally with a comment.
- Updating a rating replaces the previous one (upsert on `video_id + user_id`).
- Deleting a rating removes both the stars and the comment.
- Ratings are displayed below the video player, sorted by newest first.
- After a rating is created/updated/deleted, broadcast a `RatingUpdated` event on the video's WebSocket channel.

---

## 7. IMDB Weighted Ranking (Homepage)

The homepage lists published videos sorted by their Bayesian weighted rating:

```
WR = (v / (v + m)) × R + (m / (v + m)) × C
```

Where:
- `v` = number of ratings for this video
- `R` = average star rating for this video
- `m` = minimum votes threshold (configurable, e.g. `5`)
- `C` = mean star rating across all rated videos in the database

Computed on-the-fly in SQL:

```sql
SELECT
  videos.*,
  COALESCE(agg.vote_count, 0) AS vote_count,
  COALESCE(agg.avg_rating, 0) AS avg_rating,
  (COALESCE(agg.vote_count, 0) / (COALESCE(agg.vote_count, 0) + :m)) * COALESCE(agg.avg_rating, 0)
    + (:m / (COALESCE(agg.vote_count, 0) + :m)) * :C
  AS weighted_rating
FROM videos
LEFT JOIN (
  SELECT video_id, COUNT(*) AS vote_count, AVG(stars) AS avg_rating
  FROM ratings
  GROUP BY video_id
) agg ON agg.video_id = videos.id
WHERE videos.published_at IS NOT NULL
ORDER BY weighted_rating DESC
```

`:C` is computed once per request as a subquery: `SELECT AVG(stars) FROM ratings`.

`:m` is stored in config (`config('app.imdb_min_votes')`), default `5`.

---

## 8. Real-Time Updates (WebSockets)

### 8.1 Technology

Laravel Reverb as the WebSocket server. Laravel Echo on the client.

### 8.2 Channels & Events

| WebSocket Channel | Event | Payload | Trigger |
|---|---|---|---|
| `video.{id}` | `ViewCountUpdated` | `{ view_count: int }` | New unique session_id heartbeat |
| `video.{id}` | `RatingUpdated` | `{ avg_rating: float, vote_count: int }` | Rating created/updated/deleted |

### 8.3 Client

Livewire components listen to Echo events and update the DOM without a full page reload. The view count and star rating on the video watch page update in real time.

---

## 9. Pages & Routes

### 9.1 Public (no auth required)

| Route | Page | Description |
|---|---|---|
| `GET /` | Homepage | Video grid sorted by IMDB weighted rating. Paginated. |
| `GET /search?q=` | Search results | FULLTEXT search across video title, description, and channel name. |
| `GET /channel/{slug}` | Channel page | Channel info + list of its videos. |
| `GET /video/{id}` | Video watch page | YouTube embed, ratings/comments, live view count. |
| `GET /login` | Login | Passkey authentication. |
| `GET /register` | Register | Username + email, then passkey creation. |

### 9.2 Authenticated

| Route | Page | Description |
|---|---|---|
| `POST /logout` | — | Logout. |
| `GET /channel/{slug}/manage` | Channel management | Edit channel info, manage members (owner only). |
| `GET /channel/{slug}/upload` | Upload video | Form: title, description, YouTube URL, thumbnail URL (auto-derived from YouTube if omitted). |
| `POST /video/{id}/rate` | — | Submit/update rating (1–5 stars, half-star increments + optional comment). |
| `DELETE /video/{id}/rate` | — | Remove own rating. |
| `POST /api/views/heartbeat` | — | Heartbeat ingestion endpoint. |

### 9.3 Admin

Admin users (`role = 'admin'`) have full edit/delete access to all entities.

| Route | Page | Description |
|---|---|---|
| `GET /admin/users` | User list | List all users. Change roles. |
| `GET /admin/users/{id}/edit` | Edit user | Change username, email, role (user ↔ admin). |
| `GET /admin/channels` | Channel list | List all channels. Edit, delete. |
| `GET /admin/channels/{id}/edit` | Edit channel | Change name, slug, manage members. |
| `DELETE /admin/channels/{id}` | — | Delete channel (cascades to videos). |
| `GET /admin/videos` | Video list | List all videos. Edit, delete. |
| `GET /admin/videos/{id}/edit` | Edit video | Change title, description, YouTube URL, thumbnail, channel. |
| `DELETE /admin/videos/{id}` | — | Delete video (cascades to ratings, views). |
| `GET /admin/ratings` | Rating list | List all ratings. Delete individual ratings. |
| `DELETE /admin/ratings/{id}` | — | Delete a rating. |

---

## 10. Search

`GET /search?q={query}`

Implementation:

```sql
SELECT videos.*, channels.name AS channel_name
FROM videos
JOIN channels ON channels.id = videos.channel_id
WHERE
  MATCH(videos.title, videos.description) AGAINST(:query IN BOOLEAN MODE)
  OR channels.name LIKE CONCAT('%', :query, '%')
ORDER BY
  MATCH(videos.title, videos.description) AGAINST(:query IN BOOLEAN MODE) DESC
```

Falls back to `LIKE` for channel name since FULLTEXT index is on the `videos` table only.

---

## 11. Channel Membership & Permissions

### Roles

| Role | Can upload videos | Can edit/delete channel videos | Can manage members | Can edit channel info |
|---|---|---|---|---|
| Owner | ✅ | ✅ | ✅ | ✅ |
| Member | ✅ | Own videos only | ❌ | ❌ |

### Management UI

Channel owners see a "Manage" tab on their channel page with:
- A list of current members with their roles.
- An "Add member" form (search by username).
- Remove member button.
- Transfer ownership (optional, low priority).

---

## 12. Video Player

Videos are embedded using the [YouTube IFrame Player API](https://developers.google.com/youtube/iframe_api_reference). When uploading, the user pastes a YouTube URL (e.g. `https://www.youtube.com/watch?v=dQw4w9WgXcQ`). The server extracts the video ID and stores the full URL.

On the watch page:

1. The YouTube IFrame API loads the video by ID.
2. A JS listener hooks into `onStateChange` to detect `PLAYING` / `PAUSED` / `ENDED`.
3. While `PLAYING`, a `setInterval` (10s) reads `player.getCurrentTime()` and sends heartbeat POSTs.
4. A `session_id` (UUIDv7) is generated on page load and included in every heartbeat.
5. Thumbnail is auto-derived from `https://img.youtube.com/vi/{video_id}/hqdefault.jpg` if not provided.

No server-side transcoding or file storage.

---

## 13. UI Structure (Blade + Livewire)

```
layouts/
  app.blade.php          — Main layout (nav, footer, Tailwind)

pages/
  home.blade.php         — Video grid, IMDB-ranked
  search.blade.php       — Search results
  channel/
    show.blade.php       — Channel page
    manage.blade.php     — Channel management (Livewire)
    upload.blade.php     — Upload form (YouTube URL + metadata)
  video/
    show.blade.php       — Watch page (player + ratings)
  auth/
    login.blade.php      — Passkey login
    register.blade.php   — Passkey registration
  admin/
    users.blade.php      — User list + role management
    channels.blade.php   — Channel list + edit/delete
    videos.blade.php     — Video list + edit/delete
    ratings.blade.php    — Rating list + delete

livewire/
  VideoRatings.php       — Ratings list + form, listens to RatingUpdated
  ViewCounter.php        — Live view count, listens to ViewCountUpdated
  ChannelMembers.php     — Member management for channel owners
  VideoSearch.php        — Live search (optional, could be standard form)
```

---

## 14. Seed Data

Provide a Laravel seeder (`DatabaseSeeder`) that populates the database with realistic sample data for development and demo purposes:

- **Users** — ~10 users with varied roles (at least 1 admin). Emails should be real-looking for Gravatar to work (or use known Gravatar test emails).
- **Channels** — ~5 channels, each owned by a different user, some with additional members.
- **Videos** — ~20 videos spread across channels, using real YouTube URLs (public domain / Creative Commons content like Big Buck Bunny, Sintel, Tears of Steel, etc.). Mix of published and draft.
- **Ratings** — ~50-100 ratings across videos, with varied star values and some with comments. Distribute unevenly so the IMDB ranking produces interesting ordering.
- **Views** — ~200 heartbeat rows across videos with varied session IDs, so view counts are non-trivial.

The seeder should be idempotent (`php artisan migrate:fresh --seed` as the standard reset flow).

---

## 15. Non-Functional Notes

- **No production deployment needed** — runs on a school server or locally.
- **No file uploads** — videos are YouTube links, avatars are Gravatar.
- **Validation** — all forms validate server-side. YouTube URL must be a valid YouTube link (regex for youtube.com/watch or youtu.be). Stars must be a half-star value between 1 and 5 (1, 1.5, 2, ..., 5). Username/email must be unique.
- **CSRF** — standard Laravel CSRF on all forms.
- **SQL injection** — prevented by Eloquent/query builder parameterized queries.

---

## 16. Priority Order (if time is tight)

1. **Database schema + migrations** — all 7 tables with proper constraints and indexes.
2. **Seed data** — realistic sample data for all tables (see §14).
3. **Passkey auth** — register, login, logout.
4. **Channel + Video CRUD** — create channel, upload video, view channel, view video.
5. **Ratings** — rate videos, display ratings.
6. **Homepage with IMDB ranking** — the SQL query + paginated grid.
7. **View counting** — heartbeat ingestion + deduplicated count.
8. **Search** — FULLTEXT search.
9. **WebSocket real-time updates** — live view count + rating updates.
10. **Channel member management** — add/remove members, roles.
11. **Admin panel** — user/channel management.
