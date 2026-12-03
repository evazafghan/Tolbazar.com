import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/models.dart';
import '../screens/product_screen.dart';
import 'scope.dart';

/// Price line for an offer: current price, previous price and whole-percent discount.
class OfferPrice extends StatelessWidget {
  const OfferPrice({super.key, required this.price, this.large = false});
  final Price price;
  final bool large;

  @override
  Widget build(BuildContext context) {
    final compare = price.compareAt;
    final pct = compare == null
        ? 0
        : discountPercent(price.current.amount, compare.amount);
    return PriceText(
      current: price.current.formatted,
      compareAt: compare?.formatted,
      discountLabel: pct > 0
          ? context.l10n.product_discount(context.digits(pct))
          : null,
      large: large,
    );
  }
}

class ListingCard extends StatelessWidget {
  const ListingCard({super.key, required this.offer});
  final Offer offer;

  @override
  Widget build(BuildContext context) {
    final p = offer.product!;
    final l = context.l10n;
    return ProductCard(
      name: p.name ?? '',
      imageUrl: p.image?.md,
      price: OfferPrice(price: offer.price),
      storeName: offer.store.name,
      status: !offer.inStock
          ? StatusBadge(label: l.product_outOfStock, tone: TbTone.danger)
          : offer.lowStock
          ? StatusBadge(label: l.product_lowStock, tone: TbTone.pending)
          : null,
      onTap: () => ProductScreen.open(context, p.uuid),
    );
  }
}

/// Two columns on phones, more on wider screens. Rows size to their tallest card (no fixed
/// tile height), so long Pashto/Dari names and large accessibility text never overflow.
class ListingGrid extends StatelessWidget {
  const ListingGrid({super.key, required this.offers});
  final List<Offer> offers;

  @override
  Widget build(BuildContext context) {
    return SliverLayoutBuilder(
      builder: (context, constraints) {
        final cols = (constraints.crossAxisExtent / 180).floor().clamp(2, 6);
        final rows = (offers.length / cols).ceil();
        return SliverList.separated(
          itemCount: rows,
          separatorBuilder: (_, _) => const SizedBox(height: TbSpace.s3),
          itemBuilder: (context, r) => IntrinsicHeight(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                for (var c = 0; c < cols; c++) ...[
                  if (c > 0) const SizedBox(width: TbSpace.s3),
                  Expanded(
                    child: r * cols + c < offers.length
                        ? ListingCard(offer: offers[r * cols + c])
                        : const SizedBox.shrink(),
                  ),
                ],
              ],
            ),
          ),
        );
      },
    );
  }
}
