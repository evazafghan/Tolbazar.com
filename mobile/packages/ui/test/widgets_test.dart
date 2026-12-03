import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

Widget host(Widget child, {TextDirection dir = TextDirection.rtl, String locale = 'ps'}) => MaterialApp(
      theme: TbTheme.light(Locale(locale)),
      home: Directionality(textDirection: dir, child: Scaffold(body: Center(child: child))),
    );

void main() {
  testWidgets('PriceText shows the previous price struck through and the discount', (tester) async {
    await tester.pumpWidget(host(const PriceText(current: '؋ ۹۰', compareAt: '؋ ۱۰۰', discountLabel: '-۱۰٪')));
    expect(find.text('؋ ۹۰'), findsOneWidget);
    expect(find.text('-۱۰٪'), findsOneWidget);
    final old = tester.widget<Text>(find.text('؋ ۱۰۰'));
    expect(old.style?.decoration, TextDecoration.lineThrough);
  });

  testWidgets('PriceText without a previous price has no badge', (tester) async {
    await tester.pumpWidget(host(const PriceText(current: '؋ ۹۰', discountLabel: '-۱۰٪')));
    expect(find.text('-۱۰٪'), findsNothing);
  });

  testWidgets('StatusBadge always shows its text label', (tester) async {
    await tester.pumpWidget(host(const StatusBadge(label: 'Out of stock', tone: TbTone.danger)));
    expect(find.text('Out of stock'), findsOneWidget);
  });

  testWidgets('QuantityStepper respects its bounds and mirrors in RTL', (tester) async {
    var value = 1;
    Widget stepper(TextDirection dir) => host(
          StatefulBuilder(
            builder: (context, setState) => QuantityStepper(
              value: value,
              max: 2,
              onChanged: (v) => setState(() => value = v),
              increaseLabel: 'more',
              decreaseLabel: 'less',
              display: (n) => localDigits(n, const Locale('ps')),
            ),
          ),
          dir: dir,
        );
    await tester.pumpWidget(stepper(TextDirection.rtl));
    // At the minimum, "less" is disabled.
    await tester.tap(find.byTooltip('less'));
    await tester.pump();
    expect(value, 1);
    await tester.tap(find.byTooltip('more'));
    await tester.pump();
    expect(value, 2);
    expect(find.text('۲'), findsOneWidget);
    await tester.tap(find.byTooltip('more'));
    await tester.pump();
    expect(value, 2, reason: 'max reached');
    // RTL: "less" (the first child) sits on the right.
    expect(tester.getCenter(find.byTooltip('less')).dx, greaterThan(tester.getCenter(find.byTooltip('more')).dx));

    await tester.pumpWidget(stepper(TextDirection.ltr));
    expect(tester.getCenter(find.byTooltip('less')).dx, lessThan(tester.getCenter(find.byTooltip('more')).dx));
  });

  testWidgets('ProductCard is one tap target with the product name', (tester) async {
    var taps = 0;
    final semantics = tester.ensureSemantics();
    await tester.pumpWidget(host(SizedBox(
      width: 180,
      child: ProductCard(
        name: 'شنه چای',
        imageUrl: null,
        price: const PriceText(current: '؋ ۱۵۰'),
        storeName: 'پامیر سوپرمارکيټ',
        onTap: () => taps++,
        status: const StatusBadge(label: 'یوازې څو پاتې دي', tone: TbTone.pending),
      ),
    )));
    // InkWell merges the card into one node whose label starts with the product name.
    expect(find.bySemanticsLabel(RegExp('^شنه چای')), findsOneWidget);
    await tester.tap(find.text('شنه چای'));
    expect(taps, 1);
    expect(tester.takeException(), isNull);
    semantics.dispose();
  });

  testWidgets('EmptyState action is a 44 px target', (tester) async {
    var pressed = false;
    await tester.pumpWidget(host(EmptyState(
      icon: Icons.shopping_cart_outlined,
      title: 'Your cart is empty.',
      actionLabel: 'Start shopping',
      onAction: () => pressed = true,
    )));
    final size = tester.getSize(find.byType(FilledButton));
    expect(size.height, greaterThanOrEqualTo(TbSize.touchMin));
    await tester.tap(find.text('Start shopping'));
    expect(pressed, isTrue);
  });
}
