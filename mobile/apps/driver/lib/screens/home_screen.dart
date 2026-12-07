import 'dart:async';

import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/models.dart';
import '../widgets/job_status.dart';
import '../widgets/language_menu.dart';
import '../widgets/scope.dart';
import 'earnings_screen.dart';
import 'job_screen.dart';

/// Online switch (TolBazar drivers), offers with their countdown, and my active jobs.
class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  bool _busy = false;

  Future<void> _run(Future<void> Function() action) async {
    setState(() => _busy = true);
    try {
      await action();
    } catch (e) {
      if (mounted) context.toast(context.errorText(e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _accept(Offer offer) => _run(() async {
    final job = await context.readSession.accept(offer);
    if (!mounted) return;
    context.toast(context.l10n.driver_accepted);
    await JobScreen.open(context, job);
  });

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final s = context.session;
    final me = s.me;
    final platform = me?.platform;
    final t = Theme.of(context).textTheme;
    return Scaffold(
      appBar: AppBar(
        title: Text(l.driver_appName),
        actions: [
          const LanguageMenu(),
          PopupMenuButton<String>(
            key: const Key('menu'),
            onSelected: (v) => switch (v) {
              'earnings' => EarningsScreen.open(context),
              'refresh' => _run(context.readSession.refresh),
              _ => context.readSession.signOut(),
            },
            itemBuilder: (_) => [
              if (platform != null) PopupMenuItem(value: 'earnings', child: Text(l.driver_earnings)),
              PopupMenuItem(value: 'refresh', child: Text(l.driver_refresh)),
              PopupMenuItem(value: 'signout', child: Text(l.auth_signOut)),
            ],
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () => _run(context.readSession.refresh),
        child: ListView(
          padding: const EdgeInsetsDirectional.all(TbSpace.s4),
          children: [
            if (s.phone != null) Text(l.auth_signedInAs(s.phone!), style: t.bodySmall),
            for (final store in me?.stores ?? const <StoreDriver>[])
              Padding(
                padding: const EdgeInsetsDirectional.only(top: TbSpace.s2),
                child: Text(l.driver_storeDriverFor(context.name(store.businessName)), style: t.bodyMedium),
              ),
            if (platform != null && !platform.approved)
              Padding(
                padding: const EdgeInsetsDirectional.only(top: TbSpace.s3),
                child: Text(l.driver_suspended, style: t.bodyMedium?.copyWith(color: TbColors.danger)),
              ),
            if (platform != null && platform.approved)
              Card(
                margin: const EdgeInsetsDirectional.only(top: TbSpace.s3),
                child: SwitchListTile(
                  key: const Key('online'),
                  value: s.online,
                  onChanged: _busy ? null : (v) => _run(() => context.readSession.setOnline(v)),
                  title: Text(s.online ? l.driver_online : l.driver_offline),
                  subtitle: Text(s.online ? l.driver_onlineHint : l.driver_offlineHint),
                ),
              ),
            if (s.online) ...[
              SectionHeader(title: l.driver_offersTitle),
              if (s.offers.isEmpty)
                Text(l.driver_noOffers, style: t.bodyMedium?.copyWith(color: TbColors.textMutedStrong))
              else
                for (final o in s.offers)
                  OfferCard(
                    key: ValueKey(o.uuid),
                    offer: o,
                    busy: _busy,
                    onAccept: () => _accept(o),
                    onDecline: () => _run(() => context.readSession.decline(o)),
                  ),
            ],
            SectionHeader(title: l.driver_jobsTitle),
            if (s.jobs.isEmpty)
              Text(l.driver_noJobs, style: t.bodyMedium?.copyWith(color: TbColors.textMutedStrong))
            else
              for (final j in s.jobs)
                Card(
                  child: ListTile(
                    key: ValueKey('job-${j.uuid}'),
                    title: Text(l.driver_job_title(context.digits(j.number))),
                    subtitle: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [Text(context.name(j.storeName)), JobStatusBadge(j.status)],
                    ),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => JobScreen.open(context, j),
                  ),
                ),
          ],
        ),
      ),
    );
  }
}

/// An offer: where, how far, what I earn and the cash to collect; accept or decline before
/// the countdown ends.
class OfferCard extends StatefulWidget {
  const OfferCard({
    super.key,
    required this.offer,
    required this.busy,
    required this.onAccept,
    required this.onDecline,
  });

  /// TEST ONLY switch: widget tests turn the one-second countdown tick off so frames settle.
  static bool ticking = true;

  final Offer offer;
  final bool busy;
  final VoidCallback onAccept;
  final VoidCallback onDecline;

  @override
  State<OfferCard> createState() => _OfferCardState();
}

class _OfferCardState extends State<OfferCard> {
  Timer? _tick;

  int get _left => widget.offer.expiresAt.difference(DateTime.now()).inSeconds.clamp(0, 3600);

  @override
  void initState() {
    super.initState();
    if (OfferCard.ticking) {
      _tick = Timer.periodic(const Duration(seconds: 1), (t) {
        if (_left <= 0) t.cancel();
        if (mounted) setState(() {});
      });
    }
  }

  @override
  void dispose() {
    _tick?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final o = widget.offer;
    final t = Theme.of(context).textTheme;
    return Card(
      child: Padding(
        padding: const EdgeInsetsDirectional.all(TbSpace.s3),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Expanded(child: Text(context.name(o.storeName), style: t.titleMedium)),
                Text(l.driver_secondsLeft(context.digits(_left)), style: t.bodySmall),
              ],
            ),
            if (o.dropoffProvince != null) Text(o.dropoffProvince!, style: t.bodySmall),
            const SizedBox(height: TbSpace.s2),
            Text(l.driver_earn(o.earning.formatted), style: t.bodyLarge?.copyWith(fontWeight: FontWeight.w600)),
            if (o.cash.amount > 0) Text(l.driver_collect(o.cash.formatted), style: t.bodyMedium),
            Text(
              '${l.driver_toPickup(context.km(o.toPickupM))} · ${l.driver_trip(context.km(o.tripM))}',
              style: t.bodySmall,
            ),
            const SizedBox(height: TbSpace.s2),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton(
                    key: Key('decline-${o.uuid}'),
                    onPressed: widget.busy ? null : widget.onDecline,
                    child: Text(l.driver_decline),
                  ),
                ),
                const SizedBox(width: TbSpace.s2),
                Expanded(
                  child: FilledButton(
                    key: Key('accept-${o.uuid}'),
                    onPressed: widget.busy || _left <= 0 ? null : widget.onAccept,
                    child: Text(l.driver_accept),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
