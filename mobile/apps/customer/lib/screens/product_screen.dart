import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../widgets/async_view.dart';
import '../widgets/listing_grid.dart';
import '../widgets/scope.dart';
import '../widgets/vertical_details.dart';
import 'signin_screen.dart';
import 'store_screen.dart';

class ProductScreen extends StatelessWidget {
  const ProductScreen({super.key, required this.uuid});
  final String uuid;

  static Future<void> open(BuildContext context, String uuid) =>
      Navigator.of(context)
          .push(MaterialPageRoute(builder: (_) => ProductScreen(uuid: uuid)));

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(),
      body: AsyncView<ProductDetail>(
        reloadKey: context.session.locale,
        load: () => context.readSession.api.product(uuid),
        builder: (context, p, _) => _ProductBody(product: p),
      ),
    );
  }
}

class _ProductBody extends StatefulWidget {
  const _ProductBody({required this.product});
  final ProductDetail product;

  @override
  State<_ProductBody> createState() => _ProductBodyState();
}

class _ProductBodyState extends State<_ProductBody> {
  late Offer? _offer = widget.product.offers.firstOrNull;
  int _qty = 1;
  bool _busy = false;
  bool _saved = false;

  Future<void> _addToCart() async {
    final l = context.l10n;
    setState(() => _busy = true);
    try {
      await context.readSession.addToCart(_offer!.offerUuid, _qty);
      if (mounted) context.toast(l.product_added);
    } catch (e) {
      if (mounted) context.toast(context.errorText(e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _toggleSave() async {
    final session = context.readSession;
    if (!session.signedIn) {
      await SignInScreen.open(context);
      if (!session.signedIn || !mounted) return;
    }
    try {
      if (_saved) {
        await session.api.removeFromWishlist(_offer!.offerUuid);
      } else {
        await session.api.saveToWishlist(_offer!.offerUuid);
      }
      if (mounted) setState(() => _saved = !_saved);
    } on ApiException catch (e) {
      if (mounted) context.toast(context.errorText(e));
    }
  }

  @override
  Widget build(BuildContext context) {
    final p = widget.product;
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final o = _offer;
    final name = p.name ?? '';
    final max = o?.maxPerOrder ?? 999;
    return ListView(
      padding: const EdgeInsetsDirectional.all(TbSpace.s4),
      children: [
        Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 360),
            child: p.images.isEmpty
                ? ProductImageView(url: null, semanticLabel: l.common_demoImage)
                : AspectRatio(
                    aspectRatio: 1,
                    child: PageView(
                      children: [
                        for (final img in p.images)
                          ProductImageView(
                            url: img.urls.md,
                            semanticLabel: img.alt ?? name,
                          ),
                      ],
                    ),
                  ),
          ),
        ),
        const SizedBox(height: TbSpace.s4),
        if (p.brand != null)
          Text(
            p.brand!,
            style: t.bodySmall?.copyWith(color: TbColors.textMutedStrong),
          ),
        Semantics(header: true, child: Text(name, style: t.titleLarge)),
        const SizedBox(height: TbSpace.s1),
        Wrap(
          spacing: TbSpace.s2,
          children: [
            Chip(
              label: Text(switch (p.condition) {
                'used' => l.product_condition_used,
                'refurbished' => l.product_condition_refurbished,
                _ => l.product_condition_new,
              }),
            ),
            if (p.categoryName != null) Chip(label: Text(p.categoryName!)),
          ],
        ),
        if (o == null)
          Padding(
            padding: const EdgeInsetsDirectional.only(top: TbSpace.s4),
            child: StatusBadge(
              label: l.product_outOfStock,
              tone: TbTone.danger,
            ),
          )
        else ...[
          const SizedBox(height: TbSpace.s3),
          OfferPrice(price: o.price, large: true),
          if (o.price.discountEndsAt != null)
            Text(
              l.product_saleEnds(
                formatKabulDate(o.price.discountEndsAt!, context.locale),
              ),
              key: const Key('sale-ends'),
              style: t.bodySmall?.copyWith(color: TbColors.textMutedStrong),
            ),
          if (p.enquiryOnly) ...[
            const SizedBox(height: TbSpace.s3),
            ContactStore(productUuid: p.uuid),
          ] else ...[
            const SizedBox(height: TbSpace.s2),
            StatusBadge(
              label: !o.inStock
                  ? l.product_outOfStock
                  : (o.lowStock ? l.product_lowStock : l.product_inStock),
              tone: !o.inStock
                  ? TbTone.danger
                  : (o.lowStock ? TbTone.pending : TbTone.success),
            ),
            if (o.maxPerOrder != null)
              Text(
                l.product_maxPerOrder(context.digits(o.maxPerOrder!)),
                style: t.bodySmall,
              ),
            const SizedBox(height: TbSpace.s3),
            Row(
              children: [
                QuantityStepper(
                  value: _qty.clamp(1, max),
                  max: max,
                  enabled: o.inStock && !_busy,
                  onChanged: (v) => setState(() => _qty = v),
                  increaseLabel: l.cart_increase,
                  decreaseLabel: l.cart_decrease,
                  display: context.digits,
                ),
                const SizedBox(width: TbSpace.s2),
                IconButton(
                  tooltip: _saved ? l.product_saved : l.product_save,
                  onPressed: _toggleSave,
                  icon: Icon(
                    _saved ? Icons.favorite : Icons.favorite_border,
                    color: TbColors.primaryDark,
                  ),
                ),
              ],
            ),
            const SizedBox(height: TbSpace.s2),
            FilledButton.icon(
              onPressed: o.inStock && !_busy ? _addToCart : null,
              icon: const Icon(Icons.add_shopping_cart),
              label: Text(l.product_addToCart),
            ),
          ],
        ],
        if (p.offers.isNotEmpty) ...[
          SectionHeader(
            title: l.product_offers(
              p.offers.length,
              context.digits(p.offers.length),
            ),
          ),
          RadioGroup<String>(
            groupValue: o?.offerUuid,
            onChanged: (uuid) => setState(() {
              _offer = p.offers.firstWhere((x) => x.offerUuid == uuid);
              _qty = 1;
              _saved = false;
            }),
            child: Column(
              children: [
                for (final offer in p.offers)
                  Card(
                    margin: const EdgeInsetsDirectional.only(
                      bottom: TbSpace.s2,
                    ),
                    child: RadioListTile<String>(
                      value: offer.offerUuid,
                      title: OfferPrice(price: offer.price),
                      subtitle: Text(
                        l.product_soldBy(offer.store.name ?? offer.store.slug),
                      ),
                      secondary: IconButton(
                        tooltip: offer.store.name,
                        icon: const Icon(Icons.storefront_outlined),
                        onPressed: () =>
                            StoreScreen.open(context, offer.store.slug),
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ],
        if (p.details != null) VerticalDetailsCard(details: p.details!),
        if (p.description != null && p.description!.isNotEmpty) ...[
          SectionHeader(title: l.product_description),
          Text(p.description!, style: t.bodyMedium),
        ],
        const SizedBox(height: TbSpace.s6),
      ],
    );
  }
}
