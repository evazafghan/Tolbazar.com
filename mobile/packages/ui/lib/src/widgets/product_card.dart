import 'package:flutter/material.dart';

import '../tokens.g.dart';
import 'product_image.dart';

/// Product tile for grids and lists. The whole card is one tap target and one
/// semantics node, so screen readers announce it once.
class ProductCard extends StatelessWidget {
  const ProductCard({
    super.key,
    required this.name,
    required this.imageUrl,
    required this.price,
    required this.storeName,
    required this.onTap,
    this.status,
  });

  final String name;
  final String? imageUrl;
  final Widget price;
  final String? storeName;
  final VoidCallback onTap;

  /// e.g. an out-of-stock [StatusBadge].
  final Widget? status;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsetsDirectional.all(TbSpace.s2),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              ProductImageView(url: imageUrl, semanticLabel: name, radius: TbRadius.sm),
              const SizedBox(height: TbSpace.s2),
              Text(name, maxLines: 2, overflow: TextOverflow.ellipsis, style: t.bodyMedium),
              const SizedBox(height: TbSpace.s1),
              price,
              if (storeName != null)
                Text(
                  storeName!,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: t.bodySmall?.copyWith(color: TbColors.textMutedStrong),
                ),
              if (status != null) ...[const SizedBox(height: TbSpace.s1), status!],
            ],
          ),
        ),
      ),
    );
  }
}
