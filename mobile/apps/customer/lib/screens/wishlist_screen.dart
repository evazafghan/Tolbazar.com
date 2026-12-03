import 'package:flutter/material.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../api/models.dart';
import '../widgets/async_view.dart';
import '../widgets/listing_grid.dart';
import '../widgets/scope.dart';
import 'product_screen.dart';
import 'signin_screen.dart';

class WishlistScreen extends StatelessWidget {
  const WishlistScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final session = context.session;
    return Scaffold(
      appBar: AppBar(title: Text(l.wishlist_title)),
      body: !session.signedIn
          ? EmptyState(
              icon: Icons.favorite_border,
              title: l.wishlist_title,
              message: l.wishlist_signInPrompt,
              actionLabel: l.auth_signIn,
              onAction: () => SignInScreen.open(context),
            )
          : AsyncView<List<WishlistItem>>(
              reloadKey: (session.locale, session.phone),
              load: () => session.api.wishlist(),
              builder: (context, items, reload) => items.isEmpty
                  ? EmptyState(
                      icon: Icons.favorite_border,
                      title: l.wishlist_empty,
                    )
                  : RefreshIndicator(
                      onRefresh: reload,
                      child: ListView.separated(
                        padding: const EdgeInsetsDirectional.all(TbSpace.s4),
                        itemCount: items.length,
                        separatorBuilder: (_, _) =>
                            const SizedBox(height: TbSpace.s2),
                        itemBuilder: (context, i) =>
                            _WishlistTile(item: items[i], onRemoved: reload),
                      ),
                    ),
            ),
    );
  }
}

class _WishlistTile extends StatelessWidget {
  const _WishlistTile({required this.item, required this.onRemoved});
  final WishlistItem item;
  final Future<void> Function() onRemoved;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final o = item.listing;
    final name = o?.product?.name ?? '';
    return Card(
      child: ListTile(
        contentPadding: const EdgeInsetsDirectional.all(TbSpace.s2),
        leading: SizedBox(
          width: 56,
          child: ProductImageView(
            url: o?.product?.image?.sm,
            semanticLabel: name,
            radius: TbRadius.sm,
          ),
        ),
        title: Text(name, maxLines: 2, overflow: TextOverflow.ellipsis),
        subtitle: !item.available || o == null
            ? StatusBadge(label: l.wishlist_unavailable, tone: TbTone.danger)
            : OfferPrice(price: o.price),
        onTap: o?.product == null
            ? null
            : () => ProductScreen.open(context, o!.product!.uuid),
        trailing: IconButton(
          tooltip: l.wishlist_remove,
          icon: const Icon(Icons.delete_outline),
          onPressed: () async {
            try {
              await context.readSession.api.removeFromWishlist(item.offerUuid);
              await onRemoved();
            } catch (e) {
              if (context.mounted) context.toast(context.errorText(e));
            }
          },
        ),
      ),
    );
  }
}
