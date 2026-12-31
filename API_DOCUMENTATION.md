# JupiterAstroFin API v1 Documentation

Complete developer reference for all **28** endpoints in JupiterAstroFin (`/api/v1/*`), corresponding directly to the Postman collection in [jupiterastrofin_postman_collection.json](jupiterastrofin_postman_collection.json).

> **Scope Note:** All astrological analysis endpoints cover pure Vedic / KP astronomy calculations only. Live stock/option price APIs are intentionally excluded.

---

## 1. Common Response Format & Conventions

### Base URL
```text
{{base_url}}/api/v1
```

### Standard JSON Envelope
Every API endpoint returns a consistent wrapper via `api_success()` / `api_error()`:

- **Success (`status: 100`)**
```json
{
  "status": 100,
  "message": "Human-readable success message",
  "data": {}
}
```
- **Error / Validation Failure (`status: 101`)**
```json
{
  "status": 101,
  "message": "Error message string OR { \"field\": [\"Validation message\"] }",
  "data": []
}
```
> **Note:** HTTP `200` is used for domain errors and validation failures with `status: 101`, except `401 Unauthorized` (missing/invalid bearer token), `403 Forbidden` (inactive or validity-expired account), and `404 Not Found` (invalid country/state/city ID on location endpoints).

### Authentication
Protected routes require `auth:api` and `active` middleware:
```http
Authorization: Bearer <access_token>
Accept: application/json
```
Obtained from `POST /api/v1/login` in `data.access_token`.

### Houses Storage vs. Display (`good_houses` / `bad_houses`)
- **Database Storage:** Stored as integer arrays (`1–12`) in `kp_settings.good_houses` and `kp_settings.bad_houses` (defaults: `good_houses = [2, 7, 10, 11]`, `bad_houses = [1, 8, 12]`). Any house in `good_houses` is automatically excluded from `bad_houses`.
- **API Input:** Accepts integer arrays (`[2, 7, 10, 11]`), comma-separated strings (`"2,7,10,11"`), whitespace-separated strings, or exact English house labels (`"Wealth / Money"`).
- **API Output:** Always formatted into human-readable English text labels (never raw `1, 8, 12` integers) alongside machine keys in `house_options`:

| House | Machine `key` | API `label` |
| --- | --- | --- |
| 1 | `self_wealth_negation` | `Self / Wealth Negation` |
| 2 | `wealth_money` | `Wealth / Money` |
| 3 | `courage_effort` | `Courage / Effort` |
| 4 | `happiness_property` | `Happiness / Property` |
| 5 | `children_speculation` | `Children / Speculation` |
| 6 | `disease_debt` | `Disease / Debt` |
| 7 | `business_partnership` | `Business / Partnership` |
| 8 | `sudden_loss_obstacles` | `Sudden Loss / Obstacles` |
| 9 | `fortune_luck` | `Fortune / Luck` |
| 10 | `career_growth` | `Career / Growth` |
| 11 | `profit_gains` | `Profit / Gains` |
| 12 | `expenses_losses` | `Expenses / Losses` |

### Multi-Language Translation Readiness
All Astro APIs emit English strings plus machine keys/parameters so client apps (`en`, `gu`, `hi`, `mr`) can localize without fragile text parsing:
- **Summary reasons:** `reasons[]` returns `{ code, weight, type, params, text }`.
- **Flags:** `flag_items[]` returns `{ code, params, text }` alongside `flags[]`.
- **Planet statuses:** `planet_strengths[]` returns both `statuses[]` and `status_keys[]` (`exalted`, `debilitated`, `mool_trikon`, `own_sign`, `combust`, `retrograde`, `friendly_sign`, `enemy_sign`, `sandhi`, `vargottam`).
- **Warnings:** `warnings[]` returns `{ code, signal, params, text }`.
- **Thumb rules:** `active_thumb_rules[]` returns `{ key, params, label }`.
- **Positional rules:** `rules[]` returns `{ number, key, name, active, counted, value, signal, description, sectors }`.

---

## 2. Auth & Account APIs (7 Endpoints)

### `POST /api/v1/login`
- **Auth:** Public (`throttle:login`)
- **Inputs (JSON):**
  - `email` *(required unless `login` is sent)* — email or username string (max `191`)
  - `login` *(optional alias of `email`)*
  - `password` *(required)* — string
- **What it returns (`data`):** All `UserResource` fields (`id`, `first_name`, `last_name`, `username`, `email`, `phone`, `image`, `role_id`, `status`, `valid_until`, `is_expired`, `remaining_days`, `email_verified_at`, `last_login`, `created_at`, `updated_at`) plus `access_token`.
- **Notes:** Only active, non-expired `User`-role accounts can log in; replaces previous token (`last_login` updated).

### `POST /api/v1/logout`
- **Auth:** Bearer Token (`auth:api`, `active`)
- **Inputs:** None
- **What it returns:** Clears `access_token` in DB; `data: []`.

### `POST /api/v1/forgot-password`
- **Auth:** Public (`throttle:6,1`)
- **Inputs (JSON):** `email` *(required, email)*
- **What it returns:** Generates a reset token and emails the reset code if active and mail is enabled; always returns a safe status response (`data: []`) unless mail delivery fails/is disabled.

### `POST /api/v1/reset-password`
- **Auth:** Public (`throttle:6,1`)
- **Inputs (JSON):** `email` *(required, email)*, `token` *(required)*, `password` *(required, min `8`, confirmed)*, `password_confirmation` *(required)*
- **What it returns:** Resets password and invalidates `access_token`; `data: []`.

### `POST /api/v1/change-password`
- **Auth:** Bearer Token (`auth:api`, `active`)
- **Inputs (JSON):** `current_password` *(required)*, `password` *(required, min `8`, confirmed)*, `password_confirmation` *(required)*
- **What it returns:** Updates authenticated user's password; `data: []`.

### `GET /api/v1/profile`
- **Auth:** Bearer Token (`auth:api`, `active`)
- **Inputs:** None
- **What it returns (`data`):** Complete `UserResource` object including `valid_until`, `is_expired`, and `remaining_days`.

### `POST /api/v1/profile`
- **Auth:** Bearer Token (`auth:api`, `active`)
- **Inputs (`multipart/form-data` or JSON):**
  - `first_name` *(required, string, max `191`)*
  - `last_name` *(nullable, string, max `191`)*
  - `username` *(nullable, unique `alpha_dash:ascii`, min `3`, max `191`, auto-lowercased)*
  - `email` *(required, email, unique, max `191`)*
  - `phone` *(nullable, regex `^[0-9]{4,15}$`, spaces/dashes stripped, unique)*
  - `image` *(nullable file, `jpg`/`jpeg`/`png`/`webp`, max `2048` KB)*
- **What it returns (`data`):** Updated `UserResource`.

---

## 3. Locations APIs (7 Endpoints)

All Location endpoints are public under `throttle:locations`.

### `GET /api/v1/countries`
- **Query Params:** `search` *(optional)*, `page` *(optional, min `1`)*, `per_page` *(optional, `1–100`, default `50`)*
- **Response (`data`):** `{ items: [{ id, name, iso2, iso3, phonecode, capital, currency, latitude, longitude, emoji, timezones }], pagination }`

### `GET /api/v1/countries/{id}`
- **Path Param:** `id` *(numeric country ID)*
- **Response (`data`):** Single country object (`404` if inactive/missing).

### `GET /api/v1/states/{country_id}`
- **Path Param:** `country_id` *(numeric country ID)*
- **Query Params:** `search` *(optional)*, `page`, `per_page` *(optional, `1–100`, default `100`)*
- **Response (`data`):** `{ items: [{ id, name, country_id, country_code, iso2, latitude, longitude }], pagination }`

### `GET /api/v1/cities`
- **Query Params:** `search` *(optional)*, `country_id` *(optional)*, `state_id` *(optional)*, `page`, `per_page` *(optional, `1–100`, default `25`)*
- **Response (`data`):** `{ items: [{ id, name, state_id, state, country_id, country, country_code, latitude, longitude, timezone }], pagination }`

### `GET /api/v1/cities/{state_id}`
- **Path Param:** `state_id` *(numeric state ID)*
- **Query Params:** `search` *(optional)*, `page`, `per_page` *(optional, `1–100`, default `50`)*
- **Response (`data`):** Paginated cities within the selected state (`items`, `pagination`).

### `GET /api/v1/city/{id}`
- **Path Param:** `id` *(numeric city ID)*
- **Response (`data`):** City object with resolved `latitude`, `longitude`, and IANA `timezone` (`Asia/Kolkata`, etc.).

### `GET /api/v1/locations/search`
- **Query Param:** `search` *(required, `2–100` chars)*
- **Response (`data`):** `{ countries (max 10), states (max 10), cities (max 20) }` for unified autocomplete.

---

## 4. KP & Houses APIs (5 Endpoints)

Protected by `auth:api`, `active`, `throttle:kp`.

### `GET /api/v1/kp/settings`
- **Inputs:** None
- **Response (`data`):**
  - `good_houses`: formatted English labels array
  - `bad_houses`: formatted English labels array
  - `house_options`: full list of `{ house, key, label }` for houses `1–12`

### `POST /api/v1/kp/settings`
- **Inputs (JSON):** `good_houses` *(present)*, `bad_houses` *(present)* — accepts `1–12` integers or label strings; at least one non-empty list is required.
- **Response (`data`):** `{ good_houses: [...labels], bad_houses: [...labels] }`.

### `GET /api/v1/kp/chart`
- **Query Params:** `date` *(required `Y-m-d`)*, `time` *(required `HH:MM` / `24:00`)*, `city_id` *(required)*, `good_houses` *(optional override)*, `bad_houses` *(optional override)*
- **Response (`data`):** Location metadata, `julian_day`, `ayanamsa` (`"kp"`), `ayanamsa_degrees`, `kp_offset` (`-0.12`), `market_closed`, `good_houses`, `bad_houses`, `strength`, `signal`, `vedha`, `planets[]` (sign, nakshatra, star/sub/sub-sub lords, houses), `cusps[]` (12 Placidus cusps), `ruling_planets`, `fruitful_significators`.

### `GET /api/v1/kp/intraday`
- **Query Params:** `date` *(required `Y-m-d`)*, `city_id` *(required)*, `time` *(optional `HH:MM` for `now_index` slot)*, `good_houses` *(optional)*, `bad_houses` *(optional)*
- **Response (`data`):** `now_index`, `now_time`, `average_strength`, `current_strength`, `rows[]` (**61** slots every 15 minutes from `09:00` to `24:00` with `sr`, `time`, `moon_nakshatra`, `moon_pada`, `strength`, `signal`, `planet_house`, `star_lord_house`, `sub_lord_house`, `planet_signification`, `star_signification`, `sub_signification`, `lagna_sub_lord`, `vedha`), and merged `windows[]`.

### `GET /api/v1/kp/intraday-range`
- **Query Params:** `from` *(required `Y-m-d`)*, `to` *(required `Y-m-d`, swapped if `to < from`, max `31` days)*, `city_id` *(required)*, `good_houses` *(optional)*, `bad_houses` *(optional)*
- **Response (`data`):** `{ from, to, city_id, city, timezone, good_houses, bad_houses, days: [{ date, average_strength, market_closed, rows }] }`.

---

## 5. Panchak & Summary APIs (3 Endpoints)

Protected by `auth:api`, `active`, `throttle:kp`.

### `GET /api/v1/panchak`
- **Query Params:** `date` *(required `Y-m-d`)*, `city_id` *(required)*, `time` *(optional)*, `good_houses` *(optional)*, `bad_houses` *(optional)*
- **Response (`data`):** `panchak_today` (active status, signal `bearish` in Aquarius / `bullish` in Pisces, Moon longitude/sign), `month_panchak[]` (cached monthly Aquarius/Pisces windows), `summary` (`astro` + `kp`), and `kp_chart`.

### `GET /api/v1/panchak/month`
- **Query Params:** `city_id` *(required)*, plus either `date` (`Y-m-d`) OR both `year` (`1900–2100`) and `month` (`1–12`).
- **Response (`data`):** `{ month, year, month_number, city_id, city, timezone, windows }`.

### `GET /api/v1/astro/summary`
- **Query Params:** `date` *(required `Y-m-d`)*, `city_id` *(required)*, `time` *(optional)*, `good_houses` *(optional)*, `bad_houses` *(optional)*
- **Response (`data`):**
  - `astro`: `{ score, signal, tithi, nakshatra, reasons: [{ code, weight, type, params, text }], flags, flag_items: [{ code, params, text }], moon_aspects, planet_aspects }`
  - `kp`: `{ average_strength, current_strength, now_index, now_time }`

---

## 6. Core Astro Modules APIs (6 Endpoints)

Protected by `auth:api`, `active`, `throttle:kp`. Optional `good_houses` / `bad_houses` overrides apply where KP scores are calculated.

### `GET /api/v1/daily-format`
- **Query Params:** `date` *(required)*, `city_id` *(required)*, `time`, `good_houses`, `bad_houses`
- **What it provides:**
  - `summary` (`astro` + `kp`) & `market_summary` (`verdict`, `bullish_minutes`, `bearish_minutes`, `sideways_minutes`, window counts totaling `915` mins)
  - `index_verdicts` (`nifty`, `banknifty`) & intraday `windows`
  - `day_lord` & `moon_nakshatra` (`name`, `pada`, `lord`, `same_as_day_lord`)
  - `kartari` (`malefic_kartari`, `benefic_kartari`, `before_planets`, `after_planets`)
  - `bhadra` (`from`, `to`, `residence`, `signal`) & structured `warnings[]`
  - `planet_strengths[]` (9 planets with `sign`, `nakshatra`, `pada`, `d9_sign`, `statuses[]`, `status_keys[]`, `score`, `signal`, `speed`)
  - `planetary_transits[]` (cached daily transits with `next_signal_change`, `retrograde_change`, `sign_change`, `aspects[]`)
  - `yogas` (`d9_conjunctions`, `sign_exchanges`, `nakshatra_exchanges`, `adjacent_signs_2_12`, `sixth_eighth_6_8`, `combust_planets`, `exalted_planets`)
  - `moon_nakshatra_changes`, `vedha_windows`, `moon_aspects_time`

### `GET /api/v1/daily-prediction`
- **Query Params:** `date` *(required)*, `city_id` *(required)*, `time`, `good_houses`, `bad_houses`
- **What it provides:** 26-section daily prediction response including:
  - `day_lord`, `nakshatra_lord`, `aspects_of_moon`, `other_aspects`, `sarvatobhadra_vedha`
  - `moon_d9_conjunctions` (`vargottam`, `own_d9`, `banknifty_bullish`, `planets`, `outer_planets`) & `moon_d9_intraday_changes`
  - `benefic_malefic_planets` (`benefic`, `malefic`, `waning_dark_moon`, `mercury_treated_as_malefic`, `mercury_with_malefic_planets`)
  - `planet_friendships` (`friends`, `neutral`, `enemies`), `moon_sign_nature`, `planet_sectors`, `mercury_status` (`combust`, `status`: `visible|combust`, `speed_kala`, `high_volatility`)
  - `important_rules`, `india_chart`, `zodiac_house_reference` (`signs`, `houses`), `other_d9_conjunctions`
  - `tithi_weekday_nakshatra`, `nakshatra_exchanges`, `intraday_planet_transitions`
  - `moon_malefic_kartari` & `moon_exchange` (with `banknifty_bullish` override check)
  - `kp_and_panchang_status`, `warnings`, `active_thumb_rules` (`key`, `params`, `label`), and `prediction` (`overall`, `nifty`, `banknifty`)

### `GET /api/v1/outlook`
- **Query Params:** `date` *(required)*, `city_id` *(required)*, `days` *(optional integer `1–15`, default `10`)*, `good_houses`, `bad_houses`
- **What it provides:** Multi-day day-by-day forecast (`start_date`, `days_count`, `days[]`) containing weekday, `market_closed`, combined `signal` & `score`, `morning_average`/`afternoon_average`, `kp_average`/`kp_score`, `bullish_slots_count`/`bearish_slots_count`, `astro_score`, `moon_nakshatra`, `top_reasons`, `flags`, and `bhadra`.

### `GET /api/v1/positional`
- **Query Params:** `date` *(required)*, `city_id` *(required)*, `time` *(optional)*
- **What it provides:** Evaluates all **15** positional rules (`rules[]` with `number`, `key`, `name`, `active`, `counted`, `value`, `signal`, `description`, `sectors`), `active_rules_count`, `nifty` & `banknifty` tallies (`bullish_count`, `bearish_count`, `sideways_count`), `moon_nakshatra`, `stelliums`, `retrograde_planets`, `sign_ingresses`, `malefic_kartari_planets`, and `slow_planet_conjunctions`.

### `GET /api/v1/book-all`
- **Query Params:** `date` *(required)*, `city_id` *(required)*, `time`, `good_houses`, `bad_houses`
- **What it provides:** Complete **15-section** Book All sheet: `verdict`, `index_verdicts`, `outer_planets` (`Uranus`, `Neptune`, `Pluto`), `declination`, `apogee_perigee`, `moon_sign_bias`, `planet_aspects`, `sector_signals`, `monthly_events`, `all_d9_conjunctions`, `sun_solstice_transition`, `moon_declination_extrema`, `gandmool`, `gann_static_levels` (`25..400`), `monthly_calendar`, `month_bhadra`, `panchak`, and `warnings`.

### `GET /api/v1/all`
- **Query Params:** `date` *(required)*, `city_id` *(required)*, `time` *(optional)*, `days` *(optional `1–15`, default `10`)*, `good_houses` *(optional)*, `bad_houses` *(optional)*
- **What it provides:** Combined single-request astro bundle returning `summary`, `kp` (`chart`, `intraday`), `panchak` (`panchak_today`, `month_panchak`), `book_all`, `daily_format`, `daily_prediction`, `outlook`, and `positional` (with zero stock/option keys).
