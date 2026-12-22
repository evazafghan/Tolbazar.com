# Load tests (k6)

`run.sh` measures how many search, checkout and bidding flows per second the API handles on the
machine it runs on, and writes `report.md`. CI runs it in `.github/workflows/loadtest.yml`; the report
is in the job summary and the `loadtest-report` artifact.

```bash
# needs k6, the backend .env (PostgreSQL, Redis; Meilisearch when SEARCH_DRIVER=meilisearch)
# and an empty database named *_load with the extensions from TESTING_STRATEGY.md §4
loadtest/run.sh                          # → loadtest/results/report.md (git-ignored)
LOADTEST_STEP=10s LOADTEST_SEARCH_RATES="10 50" loadtest/run.sh /tmp/lt   # a quick run
```

| Variable | Default | |
|---|---|---|
| `LOADTEST_DB` | `tolbazar_load` | must end in `_load`; it is wiped |
| `LOADTEST_USERS` | 300 | customers with their own token and address |
| `LOADTEST_WORKERS` | CPU count | PHP built-in server workers |
| `LOADTEST_STEP` | `30s` | duration of each rate step |
| `LOADTEST_{SEARCH,CHECKOUT,BID}_RATES` | see `run.sh` | flows per second per step; a flow stops after a clearly failed step |
| `LOADTEST_DEBUG` | | `1` logs every unexpected response |

What it does:

1. Migrates a fresh `*_load` database and runs `LoadTestSeeder` (DEMO DATA: the demo catalogue plus
   load-test customers, stock and live auctions; refuses production). The customer tokens go to a
   JSON file that `run.sh` deletes when it exits.
2. Caches config, routes and events and starts PHP's built-in server with one worker per core and
   OPcache, plus one queue worker.
3. Runs `tolbazar.js` for each flow at rising fixed arrival rates (k6 `constant-arrival-rate`):
   - **search**: product search (Pashto, Dari and English words, all sorts), then a product page;
   - **checkout**: add to cart, view cart, quote with pickup, place a cash-on-delivery order;
   - **bid**: open one of the live auctions and bid the minimum shown (or a step or two above).
4. `report.py` builds the report. A step passes when the p95 request time is within the target,
   under 1% of responses are unexpected, no flow was dropped and the rate was reached.

**Limits of the numbers.** They describe the machine that ran the test. The web server is PHP's
built-in server, not the production php-fpm and nginx containers (Phase 15), and the database,
Redis and the load generator share the same machine. Point `BASE_URL`-based runs of `tolbazar.js`
at staging before go-live to measure the VPS. The p95 targets in `report.py` (search 300 ms,
checkout 800 ms, bidding 300 ms) were agreed with the owner on 2026-12-13.
