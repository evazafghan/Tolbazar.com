import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/models.dart';
import '../widgets/order_text.dart';
import '../widgets/scope.dart';
import 'order_screen.dart';

/// The customer's orders, newest first, loaded a page at a time.
class OrdersScreen extends StatefulWidget {
  const OrdersScreen({super.key});

  static Future<void> open(BuildContext context) =>
      Navigator.of(context)
          .push(MaterialPageRoute(builder: (_) => const OrdersScreen()));

  @override
  State<OrdersScreen> createState() => _OrdersScreenState();
}

class _OrdersScreenState extends State<OrdersScreen> {
  final _orders = <OrderListItem>[];
  String? _cursor;
  bool _loading = false;
  bool _loaded = false;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _load(reset: true);
  }

  Future<void> _load({bool reset = false}) async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final page = await context.readSession.api.orders(
        cursor: reset ? null : _cursor,
      );
      if (!mounted) return;
      setState(() {
        if (reset) _orders.clear();
        _orders.addAll(page.data);
        _cursor = page.nextCursor;
        _loaded = true;
      });
    } catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    Widget body;
    if (!_loaded && _error != null) {
      body = EmptyState(
        icon: Icons.cloud_off_outlined,
        title: l.error_title,
        message: context.errorText(_error!),
        actionLabel: l.common_retry,
        onAction: () => _load(reset: true),
      );
    } else if (!_loaded) {
      body = Center(
        child: CircularProgressIndicator(semanticsLabel: l.common_loading),
      );
    } else if (_orders.isEmpty) {
      body = EmptyState(
        icon: Icons.receipt_long_outlined,
        title: l.orders_empty,
      );
    } else {
      body = RefreshIndicator(
        onRefresh: () => _load(reset: true),
        child: ListView(
          padding: const EdgeInsetsDirectional.all(TbSpace.s4),
          children: [
            for (final o in _orders)
              Card(
                key: Key('order-${o.uuid}'),
                margin: const EdgeInsetsDirectional.only(bottom: TbSpace.s3),
                child: InkWell(
                  onTap: () async {
                    await OrderScreen.open(context, o.uuid);
                    if (mounted) await _load(reset: true);
                  },
                  child: Padding(
                    padding: const EdgeInsetsDirectional.all(TbSpace.s3),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                l.orders_number(context.digits(o.number)),
                                style: t.titleSmall,
                              ),
                            ),
                            Text(o.totals.total.formatted, style: t.titleSmall),
                          ],
                        ),
                        Text(
                          l.orders_placedOn(
                            formatKabulDate(o.placedAt, context.locale),
                          ),
                          style: t.bodySmall,
                        ),
                        const SizedBox(height: TbSpace.s2),
                        StatusBadge(
                          label: context.orderStatusLabel(o.status),
                          tone: statusTone(o.status),
                        ),
                        for (final vo in o.vendorOrders)
                          Padding(
                            padding: const EdgeInsetsDirectional.only(
                              top: TbSpace.s1,
                            ),
                            child: Text(
                              '${vo.store?.name ?? ''} · ${context.vendorOrderStatusLabel(vo.status)}',
                              style: t.bodySmall,
                            ),
                          ),
                      ],
                    ),
                  ),
                ),
              ),
            if (_cursor != null)
              OutlinedButton(
                key: const Key('more-orders'),
                onPressed: _loading ? null : _load,
                child: Text(l.orders_more),
              ),
          ],
        ),
      );
    }
    return Scaffold(
      appBar: AppBar(title: Text(l.orders_title)),
      body: body,
    );
  }
}
