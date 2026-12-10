# Documentation

Your documentation should be placed in this directory.

## Iteration 3 rate limiting

This feature uses the team's JWT middleware and shared `LogHelper`.
Apply [rate-limits.sql](../data/sql/rate-limits.sql) and the team's
`ws-users.sql` to an existing development database. Set `$settings['jwt']['secret']`
in your ignored `config/env.php` to a random secret of at least 32 bytes.
Use your local API base URL and send `Accept: application/json`.

1. In the Nouto API extension, create `POST /register` with a JSON body containing
   `username`, `email`, and `password`. Send the username and password to
   `POST /login`, then set the returned `jwt` under **Auth → Bearer Token**
   on your Artifacts requests. Registration creates a general account. To test the admin tier,
   set a dedicated test account’s role to `admin` in `ws_users` and
   log in again to receive the updated role.
2. Test both public endpoints with empty JSON bodies to avoid creating accounts.
   From a fresh window, send six requests to each endpoint from the same
   client. The first five reach the handler and the sixth returns `429`.
   The two endpoints use separate counters. Changing `X-Forwarded-For`
   does not reset either counter.
3. Use a general token and send 61 requests to `GET /artifacts?limit=1`
   within the same window. The 61st should return `429`. Repeat with
   the admin token for 301 requests. Requests to another protected route
   using the same token consume the same quota.
4. On each `429`, check the JSON body, `X-RateLimit-Limit`,
   `X-RateLimit-Remaining: 0`, `X-RateLimit-Reset` (Unix seconds), and
   `Retry-After` (seconds). Wait until the reset timestamp and retry.
   Remaining should return to the limit minus one. Check
   `var/logs/access.log` for the WARNING entries.

The fixed-window procedure follows the [course rate-limiting guide](https://ws.frostybee.dev/implementation/common/rate-limiting/).

## Artifact historical enrichment

With a valid Bearer token and available quota, send
`GET /artifacts/7/enrichment`. It returns the local catalog record in
`artifact` and historical context in `wikipedia`. The service looks up the
stored title at Wikipedia's `GET /api/rest_v1/page/summary/{title}` endpoint.
The seeded Great Wave title maps to the Wikipedia page
`The_Great_Wave_off_Kanagawa`. No additional database migration is needed.

A missing local artifact returns `404`. If Wikipedia has no matching page or
returns a disambiguation page, `wikipedia` is `null` and the catalog record
is still returned. Other upstream failures return `502`.

The endpoint follows the [course composite resource pattern](https://ws.frostybee.dev/implementation/common/composite-resource/).

## Artifact mass estimate

In Nouto API, send `POST /artifacts/mass-estimate` with an admin Bearer token and
`Content-Type: application/json`:

```json
{
  "outer_diameter_cm": 10,
  "outer_height_cm": 12,
  "inner_diameter_cm": 8,
  "cavity_depth_cm": 10,
  "density_g_cm3": 2.5
}
```

The example yields about 439.823 cm³ of material and 1.100 kg. The calculation
models the vessel and its cavity as cylinders with uniform material density.
It subtracts the cavity volume from the outer volume and multiplies by density,
then divides by 1,000 to convert grams to kilograms. Valicomb validates required
numeric inputs. The request also needs positive JSON numbers and a cavity
smaller than the outer dimensions.

[Course Valicomb guide](https://ws.frostybee.dev/implementation/input-validation/valitron/) · [Cylinder volume](https://www.calculator.net/volume-calculator.html) · [Glass mass and density](https://www.omnicalculator.com/construction/glass-weight)
