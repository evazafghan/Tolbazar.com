#!/usr/bin/env python3
"""Markdown summary of ZAP baseline JSON reports, with the action rules.tsv gives each alert.

  summary.py rules.tsv report.json [report.json …]
"""
import json
import sys

rules = {}
for line in open(sys.argv[1], encoding='utf-8'):
    if line.strip() and not line.startswith('#'):
        rid, action, *_ = line.rstrip('\n').split('\t')
        rules[rid] = action

out = ['# OWASP ZAP baseline (passive)', '']
for path in sys.argv[2:]:
    report = json.load(open(path, encoding='utf-8'))
    for site in report.get('site', []):
        alerts = sorted(site.get('alerts', []), key=lambda a: -int(a.get('riskcode', 0)))
        out += [f"## {site.get('@name')}", '']
        if not alerts:
            out += ['No alerts.', '']
            continue
        out += ['| Rule | Alert | Risk | Instances | Action |', '|---|---|---|---|---|']
        for a in alerts:
            rid = a.get('pluginid', '')
            action = rules.get(rid, 'WARN')
            out.append(f"| {rid} | {a.get('alert', a.get('name', ''))} | {a.get('riskdesc', '')} | {a.get('count', len(a.get('instances', [])))} | {action} |")
        out.append('')
print('\n'.join(out))
