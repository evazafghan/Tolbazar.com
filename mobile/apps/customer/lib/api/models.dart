// Response models for the customer API (/api/v1). They mirror the web contract
// (web/packages/api-client/src/schemas.ts); the tests parse the same responses recorded
// from the real API (web/packages/api-client/fixtures), so both clients agree.

typedef Json = Map<String, dynamic>;

/// Money as the API sends it: integer minor units, currency and a localized string.
class Money {
  const Money({
    required this.amount,
    required this.currency,
    required this.formatted,
  });
  factory Money.fromJson(Json j) => Money(
    amount: j['amount'] as int,
    currency: j['currency'] as String,
    formatted: j['formatted'] as String,
  );
  static Money? maybe(Object? j) =>
      j == null ? null : Money.fromJson(j as Json);

  final int amount;
  final String currency;
  final String formatted;
}

class ImageSet {
  const ImageSet({required this.sm, required this.md, required this.lg});
  factory ImageSet.fromJson(Json j) => ImageSet(
    sm: (j['sm'] as Json)['webp'] as String,
    md: (j['md'] as Json)['webp'] as String,
    lg: (j['lg'] as Json)['webp'] as String,
  );
  static ImageSet? maybe(Object? j) =>
      j == null ? null : ImageSet.fromJson(j as Json);

  /// WebP renditions, 320 / 800 / 1600 px.
  final String sm;
  final String md;
  final String lg;
}

class StoreRef {
  const StoreRef({required this.uuid, required this.slug, this.name});
  factory StoreRef.fromJson(Json j) => StoreRef(
    uuid: j['uuid'] as String,
    slug: j['slug'] as String,
    name: j['name'] as String?,
  );
  final String uuid;
  final String slug;
  final String? name;
}

class Price {
  const Price({required this.current, this.compareAt, this.discountEndsAt});
  factory Price.fromJson(Json j) => Price(
    current: Money.fromJson(j['current'] as Json),
    compareAt: Money.maybe(j['compare_at']),
    discountEndsAt: j['discount_ends_at'] == null
        ? null
        : DateTime.parse(j['discount_ends_at'] as String),
  );
  final Money current;
  final Money? compareAt;
  final DateTime? discountEndsAt;
}

class ListingProduct {
  const ListingProduct({
    required this.uuid,
    required this.slug,
    this.name,
    this.brand,
    required this.condition,
    this.image,
  });
  factory ListingProduct.fromJson(Json j) => ListingProduct(
    uuid: j['uuid'] as String,
    slug: j['slug'] as String,
    name: j['name'] as String?,
    brand: j['brand'] as String?,
    condition: j['condition'] as String,
    image: ImageSet.maybe(j['image']),
  );
  final String uuid;
  final String slug;
  final String? name;
  final String? brand;
  final String condition;
  final ImageSet? image;
}

/// One store's offer of one product variant.
class Offer {
  const Offer({
    required this.offerUuid,
    required this.variantUuid,
    required this.variantAttributes,
    required this.store,
    required this.price,
    required this.inStock,
    required this.lowStock,
    this.maxPerOrder,
    this.product,
  });
  factory Offer.fromJson(Json j) => Offer(
    offerUuid: j['offer_uuid'] as String,
    variantUuid: (j['variant'] as Json)['uuid'] as String,
    variantAttributes: Map<String, Object>.from(
      (j['variant'] as Json)['attributes'] as Map,
    ),
    store: StoreRef.fromJson(j['store'] as Json),
    price: Price.fromJson(j['price'] as Json),
    inStock: j['in_stock'] as bool,
    lowStock: j['low_stock'] as bool,
    maxPerOrder: j['max_per_order'] as int?,
    product: j['product'] == null
        ? null
        : ListingProduct.fromJson(j['product'] as Json),
  );

  final String offerUuid;
  final String variantUuid;
  final Map<String, Object> variantAttributes;
  final StoreRef store;
  final Price price;
  final bool inStock;
  final bool lowStock;
  final int? maxPerOrder;

  /// Present on search listings, absent on a product page's offers.
  final ListingProduct? product;
}

class ListingPage {
  const ListingPage({
    required this.data,
    required this.page,
    required this.perPage,
    required this.total,
  });
  factory ListingPage.fromJson(Json j) {
    final meta = j['meta'] as Json;
    return ListingPage(
      data: [for (final l in j['data'] as List) Offer.fromJson(l as Json)],
      page: meta['page'] as int,
      perPage: meta['per_page'] as int,
      total: meta['total'] as int,
    );
  }
  final List<Offer> data;
  final int page;
  final int perPage;
  final int total;
  bool get hasMore => page * perPage < total;
}

class ProductImage {
  const ProductImage({required this.uuid, this.alt, required this.urls});
  factory ProductImage.fromJson(Json j) => ProductImage(
    uuid: j['uuid'] as String,
    alt: j['alt'] as String?,
    urls: ImageSet.fromJson(j['urls'] as Json),
  );
  final String uuid;
  final String? alt;
  final ImageSet urls;
}

class ProductDetail {
  const ProductDetail({
    required this.uuid,
    this.name,
    this.description,
    this.brand,
    required this.condition,
    required this.categoryName,
    required this.images,
    required this.offers,
  });
  factory ProductDetail.fromJson(Json j) => ProductDetail(
    uuid: j['uuid'] as String,
    name: j['name'] as String?,
    description: j['description'] as String?,
    brand: j['brand'] as String?,
    condition: j['condition'] as String,
    categoryName: (j['category'] as Json)['name'] as String?,
    images: [
      for (final i in j['images'] as List) ProductImage.fromJson(i as Json),
    ],
    offers: [for (final o in j['offers'] as List) Offer.fromJson(o as Json)],
  );
  final String uuid;
  final String? name;
  final String? description;
  final String? brand;
  final String condition;
  final String? categoryName;
  final List<ProductImage> images;

  /// Cheapest in-stock offer first (API order).
  final List<Offer> offers;
}

class Category {
  const Category({
    required this.uuid,
    required this.slug,
    this.name,
    this.icon,
    required this.children,
  });
  factory Category.fromJson(Json j) => Category(
    uuid: j['uuid'] as String,
    slug: j['slug'] as String,
    name: j['name'] as String?,
    icon: j['icon'] as String?,
    children: [
      for (final c in j['children'] as List) Category.fromJson(c as Json),
    ],
  );
  final String uuid;
  final String slug;
  final String? name;
  final String? icon;
  final List<Category> children;
}

class Store {
  const Store({
    required this.uuid,
    required this.slug,
    this.name,
    this.description,
    this.businessName,
    this.provinceName,
    this.addressText,
    required this.fulfillmentMethods,
    this.minOrder,
    this.prepTimeMinutes,
  });
  factory Store.fromJson(Json j) => Store(
    uuid: j['uuid'] as String,
    slug: j['slug'] as String,
    name: j['name'] as String?,
    description: j['description'] as String?,
    businessName: (j['business'] as Json)['display_name'] as String?,
    provinceName: (j['province'] as Json?)?['name'] as String?,
    addressText: j['address_text'] as String?,
    fulfillmentMethods: [
      for (final m in j['fulfillment_methods'] as List) m as String,
    ],
    minOrder: Money.maybe(j['min_order']),
    prepTimeMinutes: j['prep_time_minutes'] as int?,
  );
  final String uuid;
  final String slug;
  final String? name;
  final String? description;
  final String? businessName;
  final String? provinceName;
  final String? addressText;
  final List<String> fulfillmentMethods;
  final Money? minOrder;
  final int? prepTimeMinutes;
}

/// Why a cart line can't be bought as it is: UNAVAILABLE, INSUFFICIENT_STOCK (available),
/// QUANTITY_LIMIT (maxPerOrder).
class CartIssue {
  const CartIssue({required this.code, this.available, this.maxPerOrder});
  factory CartIssue.fromJson(Json j) => CartIssue(
    code: j['code'] as String,
    available: j['available'] as int?,
    maxPerOrder: j['max_per_order'] as int?,
  );
  final String code;
  final int? available;
  final int? maxPerOrder;
}

class CartItem {
  const CartItem({
    required this.offerUuid,
    required this.qty,
    this.listing,
    this.unitPrice,
    this.lineTotal,
    required this.issues,
  });
  factory CartItem.fromJson(Json j) => CartItem(
    offerUuid: j['offer_uuid'] as String,
    qty: j['qty'] as int,
    listing: j['listing'] == null ? null : Offer.fromJson(j['listing'] as Json),
    unitPrice: Money.maybe(j['unit_price']),
    lineTotal: Money.maybe(j['line_total']),
    issues: [
      for (final i in j['issues'] as List) CartIssue.fromJson(i as Json),
    ],
  );
  final String offerUuid;
  final int qty;
  final Offer? listing;
  final Money? unitPrice;
  final Money? lineTotal;
  final List<CartIssue> issues;
}

class CartGroup {
  const CartGroup({
    this.store,
    required this.items,
    required this.subtotal,
    this.minOrder,
    required this.meetsMinOrder,
  });
  factory CartGroup.fromJson(Json j) => CartGroup(
    store: j['store'] == null ? null : StoreRef.fromJson(j['store'] as Json),
    items: [for (final i in j['items'] as List) CartItem.fromJson(i as Json)],
    subtotal: Money.fromJson(j['subtotal'] as Json),
    minOrder: Money.maybe(j['min_order']),
    meetsMinOrder: j['meets_min_order'] as bool,
  );
  final StoreRef? store;
  final List<CartItem> items;
  final Money subtotal;
  final Money? minOrder;
  final bool meetsMinOrder;
}

class Cart {
  const Cart({
    required this.groups,
    required this.itemCount,
    required this.subtotal,
    required this.hasIssues,
  });
  factory Cart.fromJson(Json j) => Cart(
    groups: [
      for (final g in j['groups'] as List) CartGroup.fromJson(g as Json),
    ],
    itemCount: j['item_count'] as int,
    subtotal: Money.fromJson(j['subtotal'] as Json),
    hasIssues: j['has_issues'] as bool,
  );
  final List<CartGroup> groups;
  final int itemCount;
  final Money subtotal;
  final bool hasIssues;
  bool get isEmpty => groups.isEmpty;
  int qtyOf(String offerUuid) => groups
      .expand((g) => g.items)
      .where((i) => i.offerUuid == offerUuid)
      .fold(0, (sum, i) => sum + i.qty);
}

class WishlistItem {
  const WishlistItem({
    required this.offerUuid,
    required this.available,
    this.listing,
    required this.savedAt,
  });
  factory WishlistItem.fromJson(Json j) => WishlistItem(
    offerUuid: j['offer_uuid'] as String,
    available: j['available'] as bool,
    listing: j['listing'] == null ? null : Offer.fromJson(j['listing'] as Json),
    savedAt: DateTime.parse(j['saved_at'] as String),
  );
  final String offerUuid;
  final bool available;
  final Offer? listing;
  final DateTime savedAt;
}

class OtpRequested {
  const OtpRequested({required this.expiresIn, required this.resendAfter});
  factory OtpRequested.fromJson(Json j) => OtpRequested(
    expiresIn: j['expires_in'] as int,
    resendAfter: j['resend_after'] as int,
  );
  final int expiresIn;
  final int resendAfter;
}

class AuthSession {
  const AuthSession({required this.token, required this.phone});
  factory AuthSession.fromJson(Json j) => AuthSession(
    token: j['token'] as String,
    phone: (j['user'] as Json)['phone'] as String,
  );
  final String token;
  final String phone;
}
