import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';

import '../widgets/scope.dart';

/// Phone number → SMS code. On success the guest cart moves into the account and the
/// screen closes.
class SignInScreen extends StatefulWidget {
  const SignInScreen({super.key});

  static Future<void> open(BuildContext context) => Navigator.of(context).push(
    MaterialPageRoute(
      builder: (_) => const SignInScreen(),
      fullscreenDialog: true,
    ),
  );

  @override
  State<SignInScreen> createState() => _SignInScreenState();
}

class _SignInScreenState extends State<SignInScreen> {
  final _phone = TextEditingController();
  final _code = TextEditingController();
  String? _sentTo;
  String? _error;
  bool _busy = false;
  int _resendIn = 0;
  Timer? _timer;

  @override
  void dispose() {
    _timer?.cancel();
    _phone.dispose();
    _code.dispose();
    super.dispose();
  }

  void _countdown(int seconds) {
    _timer?.cancel();
    setState(() => _resendIn = seconds);
    _timer = Timer.periodic(const Duration(seconds: 1), (t) {
      if (!mounted || _resendIn <= 1) {
        t.cancel();
        if (mounted) setState(() => _resendIn = 0);
      } else {
        setState(() => _resendIn--);
      }
    });
  }

  Future<void> _send() async {
    final phone = asciiDigits(_phone.text).replaceAll(RegExp(r'[\s-]'), '');
    if (phone.isEmpty) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final r = await context.readSession.requestCode(phone);
      if (!mounted) return;
      setState(() => _sentTo = phone);
      _countdown(r.resendAfter);
    } catch (e) {
      if (mounted) setState(() => _error = context.errorText(e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _verify() async {
    final code = asciiDigits(_code.text).trim();
    if (code.isEmpty) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await context.readSession.signIn(_sentTo!, code);
      if (mounted) Navigator.of(context).pop();
    } catch (e) {
      if (mounted) setState(() => _error = context.errorText(e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final t = Theme.of(context).textTheme;
    final sent = _sentTo != null;
    return Scaffold(
      appBar: AppBar(title: Text(l.auth_signIn)),
      body: ListView(
        padding: const EdgeInsetsDirectional.all(TbSpace.s4),
        children: [
          if (!sent) ...[
            TextField(
              key: const Key('phone'),
              controller: _phone,
              keyboardType: TextInputType.phone,
              autofillHints: const [AutofillHints.telephoneNumber],
              // Phone numbers are always written left to right, also in ps/fa.
              textDirection: TextDirection.ltr,
              decoration: InputDecoration(
                labelText: l.auth_phone,
                helperText: l.auth_phoneHint,
              ),
              onSubmitted: (_) => _send(),
            ),
            const SizedBox(height: TbSpace.s4),
            FilledButton(
              onPressed: _busy ? null : _send,
              child: Text(l.auth_sendCode),
            ),
          ] else ...[
            Text(l.auth_codeSent(_sentTo!), style: t.bodyMedium),
            const SizedBox(height: TbSpace.s3),
            TextField(
              key: const Key('code'),
              controller: _code,
              keyboardType: TextInputType.number,
              autofillHints: const [AutofillHints.oneTimeCode],
              textDirection: TextDirection.ltr,
              maxLength: 6,
              inputFormatters: [
                FilteringTextInputFormatter.allow(RegExp('[0-9۰-۹٠-٩]')),
              ],
              decoration: InputDecoration(labelText: l.auth_code),
              onSubmitted: (_) => _verify(),
            ),
            FilledButton(
              onPressed: _busy ? null : _verify,
              child: Text(l.auth_verify),
            ),
            const SizedBox(height: TbSpace.s2),
            Wrap(
              alignment: WrapAlignment.spaceBetween,
              children: [
                TextButton(
                  onPressed: _busy
                      ? null
                      : () => setState(() {
                          _sentTo = null;
                          _code.clear();
                          _error = null;
                        }),
                  child: Text(l.auth_changePhone),
                ),
                TextButton(
                  onPressed: _busy || _resendIn > 0 ? null : _send,
                  child: Text(
                    _resendIn > 0
                        ? l.auth_resendIn(context.digits(_resendIn))
                        : l.auth_resend,
                  ),
                ),
              ],
            ),
          ],
          if (_error != null)
            Padding(
              padding: const EdgeInsetsDirectional.only(top: TbSpace.s3),
              child: Semantics(
                liveRegion: true,
                child: Text(
                  _error!,
                  style: t.bodyMedium?.copyWith(color: TbColors.danger),
                ),
              ),
            ),
        ],
      ),
    );
  }
}
