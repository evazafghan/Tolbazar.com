import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:tolbazar_ui/tolbazar_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../widgets/job_map.dart';
import '../widgets/job_status.dart';
import '../widgets/scope.dart';

/// One delivery: store and drop-off, the map, and the next step. Hand-over needs the
/// customer's 6-digit delivery code; after pickup the courier can report a failed delivery,
/// before pickup they can release the job.
class JobScreen extends StatefulWidget {
  const JobScreen({super.key, required this.job});
  final Job job;

  static Future<void> open(BuildContext context, Job job) =>
      Navigator.of(context).push(MaterialPageRoute(builder: (_) => JobScreen(job: job)));

  static const failReasons = [
    'customer_unreachable',
    'customer_refused',
    'address_not_found',
    'vehicle_problem',
    'other',
  ];

  @override
  State<JobScreen> createState() => _JobScreenState();
}

class _JobScreenState extends State<JobScreen> {
  late Job _job = widget.job;
  final _code = TextEditingController();
  bool _busy = false;
  String? _codeError;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _reload());
  }

  @override
  void dispose() {
    _code.dispose();
    super.dispose();
  }

  Future<void> _reload() async {
    try {
      final j = await context.readSession.api.job(_job.uuid);
      if (mounted) setState(() => _job = j);
    } on ApiException {
      // Keep what we have; actions report their own errors.
    }
  }

  /// Runs an action that returns the updated job. [done] is shown and the screen closes
  /// when the job has ended.
  Future<void> _act(Future<Job> Function() action, {String? done}) async {
    setState(() {
      _busy = true;
      _codeError = null;
    });
    try {
      final j = await action();
      if (!mounted) return;
      context.readSession.updateJob(j);
      setState(() => _job = j);
      if (done != null) context.toast(done);
      if (!j.live) Navigator.of(context).pop();
    } on ApiException catch (e) {
      if (!mounted) return;
      if (e.code == 'DELIVERY_CODE_INVALID') {
        final left = e.extra['attempts_left'];
        setState(() => _codeError = context.l10n.driver_job_wrongCode(context.digits(left ?? 0)));
      } else {
        context.toast(context.errorText(e));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  ApiClient get _api => context.readSession.api;

  Future<void> _deliver() async {
    final code = asciiDigits(_code.text).trim();
    if (code.length != 6) return;
    await _act(() => _api.deliver(_job.uuid, code), done: context.l10n.driver_job_delivered);
  }

  Future<void> _fail() async {
    final result = await showModalBottomSheet<(String, String)>(
      context: context,
      isScrollControlled: true,
      builder: (_) => const _FailSheet(),
    );
    if (result == null || !mounted) return;
    await _act(() => _api.fail(_job.uuid, result.$1, result.$2), done: context.l10n.driver_job_failed);
  }

  Future<void> _call(String phone) => launchUrl(Uri(scheme: 'tel', path: phone));

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final j = _job;
    final t = Theme.of(context).textTheme;
    Widget phone(String? number) => number == null
        ? const SizedBox.shrink()
        : Align(
            alignment: AlignmentDirectional.centerStart,
            child: TextButton.icon(
              onPressed: () => _call(number),
              icon: const Icon(Icons.call),
              // Phone numbers are always written left to right.
              label: Text('${l.driver_job_call} $number', textDirection: TextDirection.ltr),
            ),
          );
    return Scaffold(
      appBar: AppBar(title: Text(l.driver_job_title(context.digits(j.number)))),
      body: ListView(
        padding: const EdgeInsetsDirectional.all(TbSpace.s4),
        children: [
          Align(alignment: AlignmentDirectional.centerStart, child: JobStatusBadge(j.status)),
          const SizedBox(height: TbSpace.s3),
          JobMap(pickup: j.pickup, dropoff: j.dropoff),
          SectionHeader(title: l.driver_job_pickup),
          Text(context.name(j.storeName), style: t.titleMedium),
          if (j.storeAddress != null) Text(j.storeAddress!, style: t.bodyMedium),
          phone(j.storePhone),
          SectionHeader(title: l.driver_job_dropoff),
          if (j.recipientName != null) Text(j.recipientName!, style: t.titleMedium),
          if (j.addressLine != null) Text(j.addressLine!, style: t.bodyMedium),
          if (j.landmark != null) Text(j.landmark!, style: t.bodyMedium),
          phone(j.recipientPhone),
          const SizedBox(height: TbSpace.s3),
          _Line(label: l.driver_job_cash, value: j.cash.formatted, strong: j.cash.amount > 0),
          if (j.earning != null) _Line(label: l.driver_job_earning, value: j.earning!.formatted),
          const SizedBox(height: TbSpace.s4),
          if (j.status == 'assigned') ...[
            OutlinedButton(
              key: const Key('arrived-pickup'),
              onPressed: _busy ? null : () => _act(() => _api.step(j.uuid, 'arrived-pickup')),
              child: Text(l.driver_job_arrivedPickup),
            ),
            const SizedBox(height: TbSpace.s2),
            FilledButton(
              key: const Key('picked-up'),
              onPressed: _busy ? null : () => _act(() => _api.step(j.uuid, 'picked-up')),
              child: Text(l.driver_job_pickedUp),
            ),
            const SizedBox(height: TbSpace.s2),
            TextButton(
              key: const Key('release'),
              onPressed: _busy ? null : () => _act(() => _api.step(j.uuid, 'release'), done: l.driver_job_released),
              child: Text(l.driver_job_release),
            ),
          ],
          if (j.status == 'picked_up') ...[
            OutlinedButton(
              key: const Key('arrived-dropoff'),
              onPressed: _busy ? null : () => _act(() => _api.step(j.uuid, 'arrived-dropoff')),
              child: Text(l.driver_job_arrivedDropoff),
            ),
            const SizedBox(height: TbSpace.s3),
            Text(l.driver_job_codeHint, style: t.bodySmall),
            TextField(
              key: const Key('delivery-code'),
              controller: _code,
              keyboardType: TextInputType.number,
              textDirection: TextDirection.ltr,
              maxLength: 6,
              inputFormatters: [FilteringTextInputFormatter.allow(RegExp('[0-9۰-۹٠-٩]'))],
              decoration: InputDecoration(labelText: l.driver_job_code, errorText: _codeError),
              onSubmitted: (_) => _deliver(),
            ),
            FilledButton(
              key: const Key('deliver'),
              onPressed: _busy ? null : _deliver,
              child: Text(l.driver_job_deliver),
            ),
            const SizedBox(height: TbSpace.s2),
            TextButton(
              key: const Key('fail'),
              style: TextButton.styleFrom(foregroundColor: TbColors.danger),
              onPressed: _busy ? null : _fail,
              child: Text(l.driver_job_fail),
            ),
          ],
        ],
      ),
    );
  }
}

class _Line extends StatelessWidget {
  const _Line({required this.label, required this.value, this.strong = false});
  final String label;
  final String value;
  final bool strong;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme.bodyLarge;
    return Padding(
      padding: const EdgeInsetsDirectional.symmetric(vertical: TbSpace.s1),
      child: Row(
        children: [
          Expanded(child: Text(label, style: t)),
          Text(value, style: strong ? t?.copyWith(fontWeight: FontWeight.w700) : t),
        ],
      ),
    );
  }
}

/// Why the delivery failed: one reason and optional details.
class _FailSheet extends StatefulWidget {
  const _FailSheet();

  @override
  State<_FailSheet> createState() => _FailSheetState();
}

class _FailSheetState extends State<_FailSheet> {
  String? _reason;
  final _note = TextEditingController();

  @override
  void dispose() {
    _note.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final labels = {
      'customer_unreachable': l.driver_failReason_customer_unreachable,
      'customer_refused': l.driver_failReason_customer_refused,
      'address_not_found': l.driver_failReason_address_not_found,
      'vehicle_problem': l.driver_failReason_vehicle_problem,
      'other': l.driver_failReason_other,
    };
    return Padding(
      padding: EdgeInsetsDirectional.only(
        start: TbSpace.s4,
        end: TbSpace.s4,
        top: TbSpace.s4,
        bottom: MediaQuery.viewInsetsOf(context).bottom + TbSpace.s4,
      ),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(l.driver_job_failTitle, style: Theme.of(context).textTheme.titleMedium),
            RadioGroup<String>(
              groupValue: _reason,
              onChanged: (v) => setState(() => _reason = v),
              child: Column(
                children: [
                  for (final r in JobScreen.failReasons)
                    RadioListTile<String>(key: Key('reason-$r'), value: r, title: Text(labels[r]!)),
                ],
              ),
            ),
            TextField(
              controller: _note,
              maxLength: 500,
              decoration: InputDecoration(labelText: l.driver_job_failNote),
            ),
            FilledButton(
              key: const Key('fail-confirm'),
              style: FilledButton.styleFrom(backgroundColor: TbColors.danger),
              onPressed: _reason == null ? null : () => Navigator.of(context).pop((_reason!, _note.text.trim())),
              child: Text(l.driver_job_failConfirm),
            ),
          ],
        ),
      ),
    );
  }
}
