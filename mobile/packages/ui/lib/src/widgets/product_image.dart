import 'package:flutter/material.dart';

import '../tokens.g.dart';

/// Square product photo with rounded corners. Shows a soft placeholder while loading, when
/// there is no photo and when loading fails, so layout never shifts.
class ProductImageView extends StatelessWidget {
  const ProductImageView({super.key, required this.url, required this.semanticLabel, this.radius = TbRadius.md});

  final String? url;
  final String semanticLabel;
  final double radius;

  @override
  Widget build(BuildContext context) {
    final placeholder = Semantics(
      label: semanticLabel,
      image: true,
      child: const ColoredBox(color: TbColors.primarySoft, child: SizedBox.expand()),
    );
    return AspectRatio(
      aspectRatio: 1,
      child: ClipRRect(
        borderRadius: BorderRadius.circular(radius),
        child: url == null
            ? placeholder
            : Image.network(
                url!,
                fit: BoxFit.cover,
                semanticLabel: semanticLabel,
                frameBuilder: (context, child, frame, sync) => frame == null && !sync ? placeholder : child,
                errorBuilder: (context, error, stack) => placeholder,
              ),
      ),
    );
  }
}
