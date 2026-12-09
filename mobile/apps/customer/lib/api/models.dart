// Response models for the customer API (/api/v1). They mirror the web contract
// (web/packages/api-client/src/schemas.ts); the tests parse the same responses recorded
// from the real API (web/packages/api-client/fixtures), so both clients agree.

import 'vertical_models.dart';

export 'vertical_models.dart';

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
    this.details,
    this.enquiryOnly = false,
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
    details: VerticalDetails.maybe(j['details']),
    enquiryOnly: j['enquiry_only'] as bool? ?? false,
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

  /// Real estate, vehicle or handicraft details, when the category has a vertical.
  final VerticalDetails? details;

  /// Bought by contacting the store: no cart (config `tolbazar.verticals.enquiry_only`).
  final bool enquiryOnly;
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

// ---------------------------------------------------------------------------------------
// Checkout and orders (Phase 7)

class Province {
  const Province({required this.code, required this.name});
  factory Province.fromJson(Json j) =>
      Province(code: j['code'] as String, name: j['name'] as String);
  final String code;
  final String name;
}

class LatLng {
  const LatLng(this.lat, this.lng);
  factory LatLng.fromJson(Json j) =>
      LatLng((j['lat'] as num).toDouble(), (j['lng'] as num).toDouble());
  final double lat;
  final double lng;
  Json toJson() => {'lat': lat, 'lng': lng};
}

class Address {
  const Address({
    required this.uuid,
    this.label,
    required this.recipientName,
    required this.recipientPhone,
    this.province,
    required this.landmark,
    this.addressLine,
    required this.location,
    required this.isDefault,
  });
  factory Address.fromJson(Json j) => Address(
    uuid: j['uuid'] as String,
    label: j['label'] as String?,
    recipientName: j['recipient_name'] as String,
    recipientPhone: j['recipient_phone'] as String,
    province: j['province'] == null
        ? null
        : Province.fromJson(j['province'] as Json),
    landmark: j['landmark'] as String,
    addressLine: j['address_line'] as String?,
    location: LatLng.fromJson(j['location'] as Json),
    isDefault: j['is_default'] as bool,
  );
  final String uuid;
  final String? label;
  final String recipientName;
  final String recipientPhone;
  final Province? province;
  final String landmark;
  final String? addressLine;
  final LatLng location;
  final bool isDefault;
}

/// A new delivery address (POST /me/addresses).
class NewAddress {
  const NewAddress({
    this.label,
    required this.recipientName,
    required this.recipientPhone,
    required this.provinceCode,
    required this.landmark,
    this.addressLine,
    required this.location,
  });
  final String? label;
  final String recipientName;
  final String recipientPhone;
  final String provinceCode;
  final String landmark;
  final String? addressLine;
  final LatLng location;
  Json toJson() => {
    'label': label,
    'recipient_name': recipientName,
    'recipient_phone': recipientPhone,
    'province_code': provinceCode,
    'landmark': landmark,
    'address_line': addressLine,
    'location': location.toJson(),
  };
}

/// Delivery or preparation time range, in minutes.
class Eta {
  const Eta(this.min, this.max);
  static Eta? maybe(Object? j) =>
      j == null ? null : Eta((j as Json)['min'] as int, j['max'] as int);
  final int min;
  final int max;
}

/// `vendor_delivery`, `platform_delivery` or `pickup`.
typedef FulfillmentMethod = String;

class FulfillmentOption {
  const FulfillmentOption({
    required this.method,
    required this.available,
    this.reason,
    this.fee,
    this.eta,
    this.distanceKm,
  });
  factory FulfillmentOption.fromJson(Json j) => FulfillmentOption(
    method: j['method'] as String,
    available: j['available'] as bool,
    reason: j['reason'] as String?,
    fee: Money.maybe(j['fee']),
    eta: Eta.maybe(j['eta_minutes']),
    distanceKm: (j['distance_km'] as num?)?.toDouble(),
  );
  final FulfillmentMethod method;
  final bool available;

  /// NOT_OFFERED, NOT_YET_AVAILABLE, ADDRESS_REQUIRED or OUT_OF_RANGE.
  final String? reason;

  /// Null when the method is not available.
  final Money? fee;
  final Eta? eta;
  final double? distanceKm;
}

class QuoteItem {
  const QuoteItem({
    required this.offerUuid,
    this.name,
    required this.variant,
    this.image,
    required this.qty,
    required this.unitPrice,
    required this.lineTotal,
    this.issue,
  });
  factory QuoteItem.fromJson(Json j) => QuoteItem(
    offerUuid: j['offer_uuid'] as String,
    name: j['name'] as String?,
    variant: Map<String, Object>.from(j['variant'] as Map),
    image: ImageSet.maybe(j['image']),
    qty: j['qty'] as int,
    unitPrice: Money.fromJson(j['unit_price'] as Json),
    lineTotal: Money.fromJson(j['line_total'] as Json),
    issue: j['issue'] as String?,
  );
  final String offerUuid;
  final String? name;
  final Map<String, Object> variant;
  final ImageSet? image;
  final int qty;
  final Money unitPrice;
  final Money lineTotal;
  final String? issue;
}

/// One store's part of a checkout quote.
class QuoteGroup {
  const QuoteGroup({
    required this.store,
    this.method,
    required this.fee,
    this.eta,
    required this.options,
    this.pickupAddress,
    required this.items,
    required this.minOrder,
    required this.subtotal,
    required this.total,
    required this.issues,
  });
  factory QuoteGroup.fromJson(Json j) {
    final f = j['fulfillment'] as Json;
    return QuoteGroup(
      store: StoreRef.fromJson(j['store'] as Json),
      method: f['method'] as String?,
      fee: Money.fromJson(f['fee'] as Json),
      eta: Eta.maybe(f['eta_minutes']),
      options: [
        for (final o in f['options'] as List)
          FulfillmentOption.fromJson(o as Json),
      ],
      pickupAddress: (f['pickup'] as Json?)?['address'] as String?,
      items: [
        for (final i in j['items'] as List) QuoteItem.fromJson(i as Json),
      ],
      minOrder: Money.fromJson(j['min_order'] as Json),
      subtotal: Money.fromJson(j['subtotal'] as Json),
      total: Money.fromJson(j['total'] as Json),
      issues: [for (final i in j['issues'] as List) i as String],
    );
  }
  final StoreRef store;

  /// The chosen method (null when none is available).
  final FulfillmentMethod? method;
  final Money fee;
  final Eta? eta;
  final List<FulfillmentOption> options;
  final String? pickupAddress;
  final List<QuoteItem> items;
  final Money minOrder;
  final Money subtotal;
  final Money total;
  final List<String> issues;
}

class OrderTotals {
  const OrderTotals({
    required this.subtotal,
    required this.deliveryFee,
    required this.discount,
    required this.starsDiscount,
    required this.total,
  });
  factory OrderTotals.fromJson(Json j) => OrderTotals(
    subtotal: Money.fromJson(j['subtotal'] as Json),
    deliveryFee: Money.fromJson(j['delivery_fee'] as Json),
    discount: Money.fromJson(j['discount'] as Json),
    starsDiscount: Money.fromJson(j['stars_discount'] as Json),
    total: Money.fromJson(j['total'] as Json),
  );
  final Money subtotal;
  final Money deliveryFee;
  final Money discount;

  /// Paid by TolBazar with a Stars coupon.
  final Money starsDiscount;
  final Money total;
}

/// The Stars coupon applied to a quote, or why it cannot be used.
class QuoteCoupon {
  const QuoteCoupon({
    required this.uuid,
    this.code,
    this.name,
    required this.discount,
    this.issue,
  });
  factory QuoteCoupon.fromJson(Json j) => QuoteCoupon(
    uuid: j['uuid'] as String,
    code: j['code'] as String?,
    name: j['name'] as String?,
    discount: Money.fromJson(j['discount'] as Json),
    issue: j['issue'] as String?,
  );
  final String uuid;
  final String? code;
  final String? name;
  final Money discount;

  /// COUPON_NOT_FOUND, COUPON_USED, COUPON_EXPIRED, COUPON_CURRENCY, COUPON_MIN_ORDER, or null.
  final String? issue;
}

/// A priced, time-limited checkout (POST /checkout/quote).
class Quote {
  const Quote({
    required this.quoteId,
    required this.expiresAt,
    required this.placeable,
    required this.issues,
    this.addressUuid,
    required this.groups,
    required this.totals,
    required this.vendorSavings,
    required this.paymentMethods,
    this.coupon,
  });
  factory Quote.fromJson(Json j) {
    final t = j['totals'] as Json;
    return Quote(
      quoteId: j['quote_id'] as String,
      expiresAt: DateTime.parse(j['expires_at'] as String),
      placeable: j['placeable'] as bool,
      issues: [for (final i in j['issues'] as List) i as String],
      addressUuid: (j['address'] as Json?)?['uuid'] as String?,
      groups: [
        for (final g in j['groups'] as List) QuoteGroup.fromJson(g as Json),
      ],
      totals: OrderTotals.fromJson(t),
      vendorSavings: Money.fromJson(t['vendor_savings'] as Json),
      paymentMethods: [
        for (final m in j['payment_methods'] as List) m as String,
      ],
      coupon: j['coupon'] == null
          ? null
          : QuoteCoupon.fromJson(j['coupon'] as Json),
    );
  }
  final String quoteId;
  final DateTime expiresAt;
  final bool placeable;
  final List<String> issues;
  final String? addressUuid;
  final List<QuoteGroup> groups;
  final OrderTotals totals;
  final Money vendorSavings;
  final List<String> paymentMethods;
  final QuoteCoupon? coupon;
}

class OrderListVendorOrder {
  const OrderListVendorOrder({
    required this.uuid,
    required this.status,
    required this.method,
    this.store,
    required this.total,
  });
  factory OrderListVendorOrder.fromJson(Json j) => OrderListVendorOrder(
    uuid: j['uuid'] as String,
    status: j['status'] as String,
    method: j['fulfillment_method'] as String,
    store: j['store'] == null ? null : StoreRef.fromJson(j['store'] as Json),
    total: Money.fromJson(j['total'] as Json),
  );
  final String uuid;
  final String status;
  final FulfillmentMethod method;
  final StoreRef? store;
  final Money total;
}

class OrderListItem {
  const OrderListItem({
    required this.uuid,
    required this.number,
    required this.status,
    required this.placedAt,
    required this.totals,
    required this.vendorOrders,
  });
  factory OrderListItem.fromJson(Json j) => OrderListItem(
    uuid: j['uuid'] as String,
    number: j['number'] as String,
    status: j['status'] as String,
    placedAt: DateTime.parse(j['placed_at'] as String),
    totals: OrderTotals.fromJson(j['totals'] as Json),
    vendorOrders: [
      for (final v in j['vendor_orders'] as List)
        OrderListVendorOrder.fromJson(v as Json),
    ],
  );
  final String uuid;
  final String number;
  final String status;
  final DateTime placedAt;
  final OrderTotals totals;
  final List<OrderListVendorOrder> vendorOrders;
}

class OrderListPage {
  const OrderListPage({required this.data, this.nextCursor});
  factory OrderListPage.fromJson(Json j) => OrderListPage(
    data: [
      for (final o in j['data'] as List) OrderListItem.fromJson(o as Json),
    ],
    nextCursor: (j['meta'] as Json)['next_cursor'] as String?,
  );
  final List<OrderListItem> data;
  final String? nextCursor;
}

class OrderItem {
  const OrderItem({
    this.productUuid,
    this.name,
    required this.variant,
    this.image,
    required this.qty,
    required this.unitPrice,
    required this.lineTotal,
  });
  factory OrderItem.fromJson(Json j) => OrderItem(
    productUuid: j['product_uuid'] as String?,
    name: j['name'] as String?,
    variant: Map<String, Object>.from(j['variant'] as Map),
    image: ImageSet.maybe(j['image']),
    qty: j['qty'] as int,
    unitPrice: Money.fromJson(j['unit_price'] as Json),
    lineTotal: Money.fromJson(j['line_total'] as Json),
  );
  final String? productUuid;
  final String? name;
  final Map<String, Object> variant;
  final ImageSet? image;
  final int qty;
  final Money unitPrice;
  final Money lineTotal;
}

class Refund {
  const Refund({required this.amount, required this.status});
  factory Refund.fromJson(Json j) => Refund(
    amount: Money.fromJson(j['amount'] as Json),
    status: j['status'] as String,
  );
  final Money amount;
  final String status;
}

class PickupInfo {
  const PickupInfo({this.code, this.address, this.phone, this.instructions});
  static PickupInfo? maybe(Object? j) => j == null
      ? null
      : PickupInfo(
          code: (j as Json)['code'] as String?,
          address: j['address'] as String?,
          phone: j['phone'] as String?,
          instructions: j['instructions'] as String?,
        );
  final String? code;
  final String? address;
  final String? phone;
  final String? instructions;
}

class StatusChange {
  const StatusChange(this.status, this.at);
  final String status;
  final DateTime at;
}

/// One store's part of an order.
class VendorOrder {
  const VendorOrder({
    required this.uuid,
    required this.number,
    required this.status,
    required this.method,
    this.store,
    this.eta,
    required this.items,
    required this.totals,
    required this.refunds,
    this.pickup,
    required this.canCancel,
    required this.canRequestReturn,
    this.returnDeadline,
    required this.history,
  });
  factory VendorOrder.fromJson(Json j) => VendorOrder(
    uuid: j['uuid'] as String,
    number: j['number'] as String,
    status: j['status'] as String,
    method: j['fulfillment_method'] as String,
    store: j['store'] == null ? null : StoreRef.fromJson(j['store'] as Json),
    eta: Eta.maybe(j['eta_minutes']),
    items: [for (final i in j['items'] as List) OrderItem.fromJson(i as Json)],
    totals: OrderTotals.fromJson(j['totals'] as Json),
    refunds: [for (final r in j['refunds'] as List) Refund.fromJson(r as Json)],
    pickup: PickupInfo.maybe(j['pickup']),
    canCancel: j['can_cancel'] as bool,
    canRequestReturn: j['can_request_return'] as bool,
    returnDeadline: j['return_deadline'] == null
        ? null
        : DateTime.parse(j['return_deadline'] as String),
    history: [
      for (final h in j['history'] as List)
        StatusChange(
          (h as Json)['status'] as String,
          DateTime.parse(h['at'] as String),
        ),
    ],
  );
  final String uuid;
  final String number;
  final String status;
  final FulfillmentMethod method;
  final StoreRef? store;
  final Eta? eta;
  final List<OrderItem> items;
  final OrderTotals totals;
  final List<Refund> refunds;
  final PickupInfo? pickup;
  final bool canCancel;
  final bool canRequestReturn;
  final DateTime? returnDeadline;
  final List<StatusChange> history;
}

class OrderAddress {
  const OrderAddress({
    this.label,
    required this.recipientName,
    required this.landmark,
    this.addressLine,
  });
  static OrderAddress? maybe(Object? j) => j == null
      ? null
      : OrderAddress(
          label: (j as Json)['label'] as String?,
          recipientName: j['recipient_name'] as String,
          landmark: j['landmark'] as String,
          addressLine: j['address_line'] as String?,
        );
  final String? label;
  final String recipientName;
  final String landmark;
  final String? addressLine;
}

class Order {
  const Order({
    required this.uuid,
    required this.number,
    required this.status,
    required this.placedAt,
    required this.totals,
    this.note,
    this.address,
    required this.vendorOrders,
  });
  factory Order.fromJson(Json j) => Order(
    uuid: j['uuid'] as String,
    number: j['number'] as String,
    status: j['status'] as String,
    placedAt: DateTime.parse(j['placed_at'] as String),
    totals: OrderTotals.fromJson(j['totals'] as Json),
    note: j['note'] as String?,
    address: OrderAddress.maybe(j['address']),
    vendorOrders: [
      for (final v in j['vendor_orders'] as List)
        VendorOrder.fromJson(v as Json),
    ],
  );
  final String uuid;
  final String number;
  final String status;
  final DateTime placedAt;
  final OrderTotals totals;
  final String? note;
  final OrderAddress? address;
  final List<VendorOrder> vendorOrders;
}

/// Customer delivery tracking for one store's part (GET …/vendor-orders/{vo}/delivery).
class Tracking {
  const Tracking({
    required this.vendorOrderStatus,
    required this.jobStatus,
    required this.courierName,
    required this.vehicleType,
    required this.positionAt,
    required this.deliveryCode,
  });
  factory Tracking.fromJson(Json j) {
    final courier = j['courier'] as Json?;
    final position = j['courier_position'] as Json?;
    return Tracking(
      vendorOrderStatus: (j['vendor_order'] as Json)['status'] as String,
      jobStatus: (j['job'] as Json?)?['status'] as String?,
      courierName: courier?['name'] as String?,
      vehicleType: courier?['vehicle_type'] as String?,
      positionAt: position == null
          ? null
          : DateTime.parse(position['at'] as String),
      deliveryCode: j['delivery_code'] as String?,
    );
  }
  final String vendorOrderStatus;
  final String? jobStatus;
  final String? courierName;
  final String? vehicleType;
  final DateTime? positionAt;

  /// Read it to the courier at the door; only while the order is on its way.
  final String? deliveryCode;

  /// waiting, assigned, onTheWay, delivered, failed or cancelled (same rules as the website).
  String get state {
    if (vendorOrderStatus == 'delivered' || vendorOrderStatus == 'completed') {
      return 'delivered';
    }
    return switch (jobStatus) {
      'assigned' => 'assigned',
      'picked_up' => 'onTheWay',
      'delivered' => 'delivered',
      'failed' => 'failed',
      'cancelled' => 'cancelled',
      _ => vendorOrderStatus == 'out_for_delivery' ? 'onTheWay' : 'waiting',
    };
  }

  bool get live => const ['waiting', 'assigned', 'onTheWay'].contains(state);
}
