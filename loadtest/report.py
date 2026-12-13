#!/usr/bin/env python3
"""Builds loadtest/run.sh's report from the k6 summaries.

  report.py <results-dir>              markdown report on stdout
  report.py --overloaded <summary>     exit 0 if that step failed clearly (stop climbing), else 1
"""
import glob
import json
import os
import re
import sys

# Proposed targets (not yet agreed with the owner): 95% of requests within this many ms.
# Agreed with the owner on 2026-12-13 (DEVELOPMENT_STATUS.md §P14).
TARGET_P95_MS = {'search': 300, 'checkout': 800, 'bid': 300}
MAX_UNEXPECTED = 0.01
TITLES = {
    'search': 'Search and product page (anonymous)',
    'checkout': 'Checkout: add to cart, view cart, quote, place a cash-on-delivery order',
    'bid': 'Bidding: open an auction, bid the shown minimum (or a step or two above)',
}


def metric(s, name, stat, default=0.0):
    m = s.get('metrics', {}).get(name)
    return m['values'].get(stat, default) if m else default


def step(path):
    flow, rate = re.match(r'(\w+)-(\d+)\.json$', os.path.basename(path)).groups()
    s = json.load(open(path))
    rate = int(rate)
    target = TARGET_P95_MS[flow]
    r = {
        'flow': flow, 'rate': rate, 'target': target,
        'achieved': metric(s, 'iterations', 'rate'),
        'flows': int(metric(s, 'iterations', 'count')),
        'rps': metric(s, 'http_reqs', 'rate'),
        'p50': metric(s, 'http_req_duration', 'p(50)'),
        'p95': metric(s, 'http_req_duration', 'p(95)'),
        'p99': metric(s, 'http_req_duration', 'p(99)'),
        'flow_p95': metric(s, 'flow_duration', 'p(95)'),
        'unexpected': metric(s, 'unexpected_responses', 'rate'),
        'dropped': int(metric(s, 'dropped_iterations', 'count')),
        'lost': int(metric(s, 'bids_outbid_before_commit', 'count')),
    }
    r['ok'] = (r['p95'] <= target and r['unexpected'] < MAX_UNEXPECTED and r['dropped'] == 0
               and r['achieved'] >= 0.95 * rate)
    return r


def overloaded(path):
    r = step(path)
    planned = max(1, r['flows'] + r['dropped'])
    return r['unexpected'] > 0.05 or r['p95'] > 3 * r['target'] or r['dropped'] > 0.1 * planned


def report(d):
    env = dict(line.rstrip('\n').split('=', 1) for line in open(os.path.join(d, 'environment.txt')) if '=' in line)
    steps = [step(p) for p in glob.glob(os.path.join(d, '*-*.json')) if re.search(r'/\w+-\d+\.json$', p)]
    out = ['# Load test report', '',
           f"Commit `{env.get('commit')}`, {env.get('date')}. Each step ran for {env.get('step')} at a fixed arrival rate (k6 `constant-arrival-rate`).",
           '',
           '**These numbers describe the machine below, not the production VPS.** The API code, PostgreSQL, Redis and search are '
           'the real ones; the web server is PHP\'s built-in server with one worker per core, because the production containers '
           '(php-fpm behind nginx) are built in Phase 15. Rerun `loadtest/run.sh` against staging before go-live.', '',
           '| Machine | |', '|---|---|']
    for k in ('cpu', 'memory', 'php', 'postgres', 'search', 'users'):
        out.append(f'| {k} | {env.get(k, "?")} |')
    out += ['', f'A step passes when 95% of requests finish within the target, fewer than {MAX_UNEXPECTED:.0%} of responses are unexpected '
            '(server errors, timeouts, wrong refusals), no planned flow was dropped for lack of capacity, and the rate was reached. '
            'Targets were agreed with the owner on 2026-12-13.', '']
    summary = ['## Measured capacity', '', '| Flow | Target p95 | Highest passing rate |', '|---|---|---|']
    body = []
    for flow in ('search', 'checkout', 'bid'):
        rows = sorted((s for s in steps if s['flow'] == flow), key=lambda s: s['rate'])
        if not rows:
            continue
        best = max((s['rate'] for s in rows if s['ok']), default=None)
        top = rows[-1]['rate']
        cap = 'none of the steps' if best is None else (f'**{best} flows/s** (the highest step tried)' if best == top else f'**{best} flows/s**')
        summary.append(f"| {TITLES[flow]} | {TARGET_P95_MS[flow]} ms | {cap} |")
        body += [f'## {TITLES[flow]}', '',
                 '| Rate (flows/s) | Achieved | Requests/s | p50 ms | p95 ms | p99 ms | Flow p95 ms | Unexpected | Dropped |'
                 + (' Outbid first |' if flow == 'bid' else '') + ' Result |',
                 '|---|---|---|---|---|---|---|---|---|' + ('---|' if flow == 'bid' else '') + '---|']
        for s in rows:
            body.append(f"| {s['rate']} | {s['achieved']:.1f} | {s['rps']:.1f} | {s['p50']:.0f} | {s['p95']:.0f} | {s['p99']:.0f} | "
                        f"{s['flow_p95']:.0f} | {s['unexpected']:.2%} | {s['dropped']} |"
                        + (f" {s['lost']} |" if flow == 'bid' else '') + (' ✅ |' if s['ok'] else ' ❌ |'))
        body.append('')
    notes = ['## Notes', '',
             '- Every iteration sends its own `X-Forwarded-For` address (trusted from 127.0.0.1 only for this run), so per-address limits '
             'act as they would for many separate customers. Each customer has its own token, so per-customer limits apply as in real use.',
             '- Checkout uses pickup, so delivery fees and dispatch are not part of this flow. Orders are placed and left unaccepted.',
             '- "Outbid first" counts bids refused with `BID_BELOW_MINIMUM` or `ALREADY_HIGHEST_BIDDER` because another customer bid in '
             'between: the correct answer, so they are not counted as unexpected.',
             '- One queue worker runs beside the API; outbox events are not dispatched during the run.', '']
    return '\n'.join(out + summary + [''] + body + notes)


if __name__ == '__main__':
    if sys.argv[1] == '--overloaded':
        sys.exit(0 if overloaded(sys.argv[2]) else 1)
    print(report(sys.argv[1]))
