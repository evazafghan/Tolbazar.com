import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

/// Flutter twin of the web lint (web/packages/ui/test/lint.test.ts): every Dart file under
/// mobile/**/lib must use directional layout and token colours only.
/// Escape hatch for a justified exception: a `// lint-allow` comment on the same line.
void main() {
  final mobile = Directory.current.parent.parent; // test runs in mobile/packages/ui
  final files = mobile
      .listSync(recursive: true)
      .whereType<File>()
      .where((f) => f.path.endsWith('.dart'))
      .where((f) => f.path.contains('${Platform.pathSeparator}lib${Platform.pathSeparator}'))
      .where((f) => !f.path.contains('.dart_tool') && !f.path.contains('${Platform.pathSeparator}build${Platform.pathSeparator}'))
      .where((f) => !f.path.contains('${Platform.pathSeparator}l10n${Platform.pathSeparator}app_localizations'))
      .toList();

  List<String> offending(RegExp pattern, {bool Function(File)? skip}) => [
        for (final f in files)
          if (skip == null || !skip(f))
            for (final (i, line) in f.readAsLinesSync().indexed)
              if (pattern.hasMatch(line) && !line.contains('lint-allow')) '${f.path.substring(mobile.path.length + 1)}:${i + 1}: ${line.trim()}',
      ];

  test('found the mobile sources', () => expect(files.length, greaterThan(5)));

  test('directional layout only (RTL for ps/fa)', () {
    final physical = RegExp(
      r'EdgeInsets\.(only|fromLTRB)\(|Alignment\.(centerLeft|centerRight|topLeft|topRight|bottomLeft|bottomRight)'
      r'|TextAlign\.(left|right)\b|Positioned\([^)]*\b(left|right):|BorderRadius\.only\([^)]*(topLeft|topRight|bottomLeft|bottomRight)',
    );
    expect(offending(physical), isEmpty);
  });

  test('colours only from tokens', () {
    final raw = RegExp(r'Color\(0x|Color\.fromARGB|Color\.fromRGBO|(?<![A-Za-z])Colors\.(?!transparent\b)\w+');
    expect(offending(raw, skip: (f) => f.path.endsWith('tokens.g.dart')), isEmpty);
  });
}
