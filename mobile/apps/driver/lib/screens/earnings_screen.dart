import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/models.dart';
import '../widgets/async_view.dart';
import '../widgets/scope.dart';

/// TolBazar drivers' earnings per delivery. They stay "waiting for payout" until Finance
/// (Phase 9) pays them out.
class EarningsScreen extends StatelessWidget {
  const EarningsScreen({super.key});

  static Future<void> open(BuildContext context) =>
      Navigator.of(context).push(MaterialPageRoute(builder: (_) => const EarningsScreen()));

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    return Scaffold(
      appBar: AppBar(title: Text(l.driver_earnings)),
      body: AsyncView<Earnings>(
        load: () => context.readSession.api.earnings(),
        builder: (context, e, reload) => RefreshIndicator(
          onRefresh: reload,
          child: ListView(
            padding: const EdgeInsetsDirectional.all(TbSpace.s4),
            children: [
              Text(l.driver_earningsHint, style: t.bodySmall),
              if (e.items.isEmpty)
                Padding(
                  padding: const EdgeInsetsDirectional.only(top: TbSpace.s4),
                  child: Text(l.driver_earningsNone, style: t.bodyMedium),
                ),
              for (final total in e.totals)
                Card(
                  margin: const EdgeInsetsDirectional.only(top: TbSpace.s3),
                  child: Padding(
                    padding: const EdgeInsetsDirectional.all(TbSpace.s3),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        // Only "pending" exists until payouts (Phase 9).
                        if (total.status == 'pending') const StatusBadgeLabel(),
                        Text(total.net.formatted, style: t.headlineSmall),
                        Text(l.driver_deliveries(context.digits(total.jobs)), style: t.bodyMedium),
                        Text('${l.driver_cashCollected}: ${total.cash.formatted}', style: t.bodyMedium),
                      ],
                    ),
                  ),
                ),
              if (e.items.isNotEmpty) const SizedBox(height: TbSpace.s3),
              for (final item in e.items)
                ListTile(
                  contentPadding: EdgeInsetsDirectional.zero,
                  title: Text(item.net.formatted),
                  subtitle: Text(formatKabulDate(item.createdAt, context.locale)),
                  trailing: item.cash.amount > 0 ? Text(item.cash.formatted, style: t.bodySmall) : null,
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class StatusBadgeLabel extends StatelessWidget {
  const StatusBadgeLabel({super.key});

  @override
  Widget build(BuildContext context) => StatusBadge(label: context.l10n.driver_earningsPending, tone: TbTone.pending);
}
