import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/models.dart';
import '../widgets/scope.dart';
import 'checkout_screen.dart';
import 'product_screen.dart';
import 'signin_screen.dart';

/// Cart grouped by store, with live prices and per-line issues. Checkout needs an account
/// (signing in keeps the cart), no line issues and every store's minimum order met.
class CartScreen extends StatefulWidget {
  const CartScreen({super.key, required this.onStartShopping});
  final VoidCallback onStartShopping;

  @override
  State<CartScreen> createState() => _CartScreenState();
}

class _CartScreenState extends State<CartScreen> {
  bool _busy = false;
  Object? _error;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback(
      (_) => _run(() => context.readSession.refreshCart()),
    );
  }

  Future<void> _run(Future<Object?> Function() action) async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await action();
    } catch (e) {
      if (mounted) {
        setState(() => _error = e);
        context.toast(context.errorText(e));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _checkout() async {
    if (!context.readSession.signedIn) {
      await SignInScreen.open(context);
      if (!mounted || !context.readSession.signedIn) return;
    }
    await CheckoutScreen.open(context);
    if (mounted) await _run(() => context.readSession.refreshCart());
  }

  String _issueText(CartIssue i) {
    final l = context.l10n;
    return switch (i.code) {
      'INSUFFICIENT_STOCK' => l.cart_issue_INSUFFICIENT_STOCK(
        context.digits(i.available ?? 0),
      ),
      'QUANTITY_LIMIT' => l.cart_issue_QUANTITY_LIMIT(
        context.digits(i.maxPerOrder ?? 0),
      ),
      _ => l.cart_issue_UNAVAILABLE,
    };
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final session = context.session;
    final cart = session.cart;
    return Scaffold(
      appBar: AppBar(
        title: Text(l.cart_title),
        actions: [
          if (cart != null && !cart.isEmpty)
            TextButton(
              onPressed: _busy ? null : () => _run(session.clearCart),
              child: Text(l.cart_clear),
            ),
        ],
      ),
      body: cart == null || cart.isEmpty
          ? (_busy
                ? Center(
                    child: CircularProgressIndicator(
                      semanticsLabel: l.common_loading,
                    ),
                  )
                : _error != null
                ? EmptyState(
                    icon: Icons.cloud_off_outlined,
                    title: l.error_title,
                    message: context.errorText(_error!),
                    actionLabel: l.common_retry,
                    onAction: () => _run(session.refreshCart),
                  )
                : EmptyState(
                    icon: Icons.shopping_cart_outlined,
                    title: l.cart_empty,
                    message: l.cart_emptyHint,
                    actionLabel: l.cart_startShopping,
                    onAction: widget.onStartShopping,
                  ))
          : RefreshIndicator(
              onRefresh: () => _run(session.refreshCart),
              child: ListView(
                padding: const EdgeInsetsDirectional.all(TbSpace.s4),
                children: [
                  if (cart.hasIssues)
                    Padding(
                      padding: const EdgeInsetsDirectional.only(
                        bottom: TbSpace.s3,
                      ),
                      child: StatusBadge(
                        label: l.cart_fixIssues,
                        tone: TbTone.pending,
                      ),
                    ),
                  for (final g in cart.groups) _group(g, t),
                  const Divider(),
                  Padding(
                    padding: const EdgeInsetsDirectional.symmetric(
                      vertical: TbSpace.s3,
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          child: Text(l.cart_total, style: t.titleMedium),
                        ),
                        Text(cart.subtotal.formatted, style: t.titleMedium),
                      ],
                    ),
                  ),
                  Text(
                    l.cart_items(
                      cart.itemCount,
                      context.digits(cart.itemCount),
                    ),
                    style: t.bodySmall,
                  ),
                  const SizedBox(height: TbSpace.s3),
                  FilledButton(
                    key: const Key('checkout'),
                    onPressed:
                        _busy ||
                            cart.hasIssues ||
                            cart.groups.any((g) => !g.meetsMinOrder)
                        ? null
                        : _checkout,
                    child: Text(l.cart_checkout),
                  ),
                ],
              ),
            ),
    );
  }

  Widget _group(CartGroup g, TextTheme t) {
    final l = context.l10n;
    final session = context.readSession;
    return Card(
      margin: const EdgeInsetsDirectional.only(bottom: TbSpace.s3),
      child: Padding(
        padding: const EdgeInsetsDirectional.all(TbSpace.s3),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(g.store?.name ?? '', style: t.titleSmall),
            for (final item in g.items) ...[
              const SizedBox(height: TbSpace.s3),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  SizedBox(
                    width: 72,
                    child: ProductImageView(
                      url: item.listing?.product?.image?.sm,
                      semanticLabel: item.listing?.product?.name ?? '',
                      radius: TbRadius.sm,
                    ),
                  ),
                  const SizedBox(width: TbSpace.s3),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        InkWell(
                          onTap: item.listing?.product == null
                              ? null
                              : () => ProductScreen.open(
                                  context,
                                  item.listing!.product!.uuid,
                                ),
                          child: Text(
                            item.listing?.product?.name ?? '',
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: t.bodyMedium,
                          ),
                        ),
                        if (item.unitPrice != null)
                          Text(item.unitPrice!.formatted, style: t.bodySmall),
                        for (final issue in item.issues)
                          StatusBadge(
                            label: _issueText(issue),
                            tone: TbTone.danger,
                          ),
                        Row(
                          children: [
                            QuantityStepper(
                              value: item.qty,
                              max: item.listing?.maxPerOrder ?? 999,
                              enabled: !_busy,
                              onChanged: (v) =>
                                  _run(() => session.setQty(item.offerUuid, v)),
                              increaseLabel: l.cart_increase,
                              decreaseLabel: l.cart_decrease,
                              display: context.digits,
                            ),
                            const Spacer(),
                            IconButton(
                              tooltip: l.cart_remove,
                              onPressed: _busy
                                  ? null
                                  : () => _run(
                                      () => session.remove(item.offerUuid),
                                    ),
                              icon: const Icon(Icons.delete_outline),
                            ),
                          ],
                        ),
                        if (item.lineTotal != null)
                          Text(item.lineTotal!.formatted, style: t.titleSmall),
                      ],
                    ),
                  ),
                ],
              ),
            ],
            const Divider(height: TbSpace.s6),
            Row(
              children: [
                Expanded(child: Text(l.cart_subtotal, style: t.bodyMedium)),
                Text(g.subtotal.formatted, style: t.titleSmall),
              ],
            ),
            if (!g.meetsMinOrder && g.minOrder != null)
              Padding(
                padding: const EdgeInsetsDirectional.only(top: TbSpace.s2),
                child: StatusBadge(
                  label: l.cart_minOrderNotMet(_shortfall(g)),
                  tone: TbTone.pending,
                ),
              ),
          ],
        ),
      ),
    );
  }

  /// How much more is needed for this store's minimum order (both amounts from the API).
  String _shortfall(CartGroup g) => formatMoney(
    g.minOrder!.amount - g.subtotal.amount,
    g.minOrder!.currency,
    context.locale,
  );
}
