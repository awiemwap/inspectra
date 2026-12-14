import 'package:flutter/material.dart';
import 'api.dart';
import 'session.dart';
import 'field_tools.dart';
import 'l10n.dart';
import 'theme.dart';

bool evidenceType(String type) => type == 'photo' || type == 'signature';
bool questionAnswered(Json q, dynamic value) {
  if (evidenceType(string(q['type'])))
    return value is Map && string(value['sha256']).isNotEmpty;
  if (value == null) return false;
  if (value is String) return value.trim().isNotEmpty;
  if (value is List) return value.isNotEmpty;
  return true;
}

Json scalarAnswers(List<Json> questions, Json values) {
  return {
    for (final q in questions)
      if (!evidenceType(string(q['type']))) id(q['id']): values[id(q['id'])],
  };
}

class TaskPage extends StatefulWidget {
  final Session session;
  final String taskId;
  const TaskPage({super.key, required this.session, required this.taskId});
  @override
  State<TaskPage> createState() => _TaskPageState();
}

class _TaskPageState extends State<TaskPage> {
  Json? task, state;
  Json values = {};
  bool busy = false, dirty = false, requiresReload = false;
  String? error;
  Mutation? pending;
  String? pendingKind;
  String? pendingQuestion;
  int generation = 0;
  Session get session => widget.session;
  Api get api => session.api;
  String get path => '${session.tenantPath}/tasks/${id(widget.taskId)}';
  String get executionPath =>
      '${session.tenantPath}/executions/${id(state!['execution_id'])}';
  List<Json> get questions =>
      state == null ? [] : objects(object(state!['snapshot'])['questions']);
  String get revision => string(state!['revision']);
  bool get editable =>
      state != null && !requiresReload && !busy && pending == null;
  @override
  void initState() {
    super.initState();
    load();
  }

  void report(Object e) {
    if (mounted) setState(() => error = message(context, e));
  }

  Future<void> load() async {
    if (busy) return;
    setState(() {
      busy = true;
      error = null;
    });
    try {
      final t = await api.data('GET', path);
      if (!mounted) return;
      setState(() {
        task = t;
        state = null;
        values = {};
        dirty = false;
        requiresReload = false;
        pending = null;
        pendingKind = null;
        pendingQuestion = null;
        generation++;
      });
    } catch (e) {
      report(e);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<Json?> locate() async {
    String? qr;
    if (task?['qr_policy'] != 'location_only') {
      qr = await scanQr(context, api.base);
      if (qr == null || !mounted) return null;
    }
    final sample = await currentSample();
    return {'sample': sample, 'qr': qr};
  }

  Future<void> start() async {
    if (busy || pending != null || requiresReload) return;
    setState(() {
      busy = true;
      error = null;
    });
    try {
      final location = await locate();
      if (location == null || !mounted) return;
      pending = Mutation('POST', '$path/start', location);
      pendingKind = 'start';
      await deliver();
    } catch (e) {
      report(e);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> openExecution(String execution) async {
    final result = await api.data(
      'GET',
      '${session.tenantPath}/executions/${id(execution)}',
    );
    if (id(result['task_id']) != widget.taskId ||
        !RegExp(r'^[a-f0-9]{64}$').hasMatch(string(result['revision']))) {
      throw const ApiError(0, 'invalid_response');
    }
    // Validate snapshot before rendering; fail closed on unsupported question types.
    for (final q in objects(object(result['snapshot'])['questions'])) {
      id(q['id']);
      if (!const [
        'pass_fail_na',
        'boolean',
        'number',
        'text',
        'textarea',
        'date',
        'single_select',
        'multiple_select',
        'severity',
        'photo',
        'signature',
      ].contains(q['type'])) {
        throw const ApiError(0, 'invalid_response');
      }
    }
    if (mounted)
      setState(() {
        state = result;
        values = object(result['answers']);
        dirty = false;
        requiresReload = false;
        generation++;
      });
  }

  Future<void> deliver() async {
    final op = pending!;
    final kind = pendingKind!;
    final question = pendingQuestion;
    Json response;
    try {
      response = await api.mutate(op);
    } on ApiError catch (e) {
      if (!mounted) return;
      if (!e.uncertain) {
        setState(() {
          pending = null;
          pendingKind = null;
          pendingQuestion = null;
          if (e.status == 403 || e.status == 404 || e.status == 409)
            requiresReload = true;
        });
      }
      report(e);
      return;
    } catch (e) {
      report(e);
      return;
    }
    if (!mounted) return;
    // Mutation acknowledged. Never create a second write on a failed follow-up GET.
    setState(() {
      pending = null;
      pendingKind = null;
      pendingQuestion = null;
      error = null;
    });
    try {
      if (kind == 'start') {
        setState(
          () => task = {
            ...task!,
            'status': 'in_progress',
            'execution_id': response['execution_id'],
          },
        );
        await openExecution(string(response['execution_id']));
      } else if (kind == 'submit') {
        setState(() {
          state = null;
          values = {};
          dirty = false;
          task = {...task!, 'status': 'submitted'};
        });
        if (mounted)
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(
                tr(
                  context,
                  'Pemeriksaan berhasil diajukan.',
                  'Inspection submitted successfully.',
                ),
              ),
            ),
          );
      } else {
        final next = string(response['revision']);
        if (!RegExp(r'^[a-f0-9]{64}$').hasMatch(next))
          throw const ApiError(0, 'invalid_response');
        setState(() {
          state = {...state!, 'revision': next};
          if (kind == 'draft') dirty = false;
          if (kind == 'evidence' && question != null)
            values[question] = response['evidence'];
        });
        if (mounted)
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(
                tr(context, 'Tersimpan di server.', 'Saved on server.'),
              ),
            ),
          );
      }
    } catch (e) {
      if (mounted) setState(() => requiresReload = true);
      report(e);
    }
  }

  Future<void> retry() async {
    if (busy || pending == null) return;
    setState(() => busy = true);
    try {
      await deliver();
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> save() async {
    if (!editable) return;
    setState(() => busy = true);
    try {
      pending = Mutation('PUT', '$executionPath/draft', {
        'revision': revision,
        'answers': scalarAnswers(questions, values),
      });
      pendingKind = 'draft';
      await deliver();
    } catch (e) {
      report(e);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> evidence(Json q, {bool remove = false}) async {
    if (!editable) return;
    if (remove) {
      final yes = await showDialog<bool>(
        context: context,
        builder: (c) => AlertDialog(
          title: Text(
            tr(c, 'Hapus bukti tersimpan?', 'Remove saved evidence?'),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(c, false),
              child: Text(tr(c, 'Batal', 'Cancel')),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(c, true),
              child: Text(tr(c, 'Hapus', 'Remove')),
            ),
          ],
        ),
      );
      if (yes != true || !mounted || !editable) return;
    }
    setState(() => busy = true);
    try {
      String? image;
      if (!remove) {
        image = string(q['type']) == 'photo'
            ? await capturePhoto()
            : await captureSignature(context);
        if (image == null || !mounted) return;
      }
      final qid = id(q['id']);
      pending = Mutation('PUT', '$executionPath/evidence/$qid', {
        'revision': revision,
        'image': image,
      });
      pendingKind = 'evidence';
      pendingQuestion = qid;
      await deliver();
    } catch (e) {
      report(e);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> submit() async {
    if (!editable || dirty) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        title: Text(tr(c, 'Ajukan pemeriksaan?', 'Submit inspection?')),
        content: Text(
          tr(
            c,
            'Jawaban tersimpan akan diperiksa server. Setelah diajukan, tunggu review di portal.',
            'Saved answers will be validated by the server. After submission, wait for review in the portal.',
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(c, false),
            child: Text(tr(c, 'Batal', 'Cancel')),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(c, true),
            child: Text(tr(c, 'Ajukan', 'Submit')),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted || !editable || dirty) return;
    setState(() => busy = true);
    try {
      final location = await locate();
      if (location == null || !mounted) return;
      pending = Mutation('POST', '$executionPath/submit', {
        'revision': revision,
        ...location,
      });
      pendingKind = 'submit';
      await deliver();
    } catch (e) {
      report(e);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> reconcile() async {
    if (busy) return;
    final yes = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        title: Text(tr(c, 'Muat ulang dari server?', 'Reload from server?')),
        content: Text(
          tr(
            c,
            'Perubahan lokal akan dibuang. Cocokkan status sebelum menulis ulang. Operasi yang belum pasti mungkin sudah tersimpan.',
            'Local changes will be discarded. Check status before writing again. An uncertain operation may already be saved.',
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(c, false),
            child: Text(tr(c, 'Batal', 'Cancel')),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(c, true),
            child: Text(tr(c, 'Muat ulang', 'Reload')),
          ),
        ],
      ),
    );
    if (yes == true && mounted) await load();
  }

  @override
  Widget build(BuildContext context) {
    final t = task;
    final asset = t?['asset'] is Map
        ? object(t!['asset'])
        : <String, dynamic>{};
    final canStart =
        t != null && const ['pending', 'in_progress'].contains(t['status']);
    final qs = questions;
    final answered = qs
        .where((q) => questionAnswered(q, values[id(q['id'])]))
        .length;
    final total = qs.length;
    final progress = total == 0 ? 0.0 : answered / total;
    final due = DateTime.tryParse(string(t?['due_at']))?.toLocal();
    return PopScope(
      canPop: !busy && !dirty && pending == null,
      child: Scaffold(
        appBar: AppBar(
          title: Text(tr(context, 'Pemeriksaan', 'Inspection')),
          actions: [
            IconButton(
              onPressed: busy ? null : reconcile,
              tooltip: tr(context, 'Muat ulang', 'Reload'),
              icon: const Icon(Icons.refresh),
            ),
          ],
        ),
        bottomNavigationBar: state == null
            ? null
            : Material(
                color: Colors.white,
                child: SafeArea(
                  top: false,
                  child: Container(
                    padding: const EdgeInsets.fromLTRB(14, 10, 14, 10),
                    decoration: const BoxDecoration(
                      border: Border(top: BorderSide(color: Corporate.line)),
                    ),
                    child: LayoutBuilder(
                      builder: (context, limits) {
                        final saveButton = OutlinedButton.icon(
                          onPressed: editable && dirty ? save : null,
                          icon: const Icon(Icons.save_outlined),
                          label: Text(
                            tr(context, 'Simpan draft', 'Save draft'),
                          ),
                        );
                        final submitButton = FilledButton.icon(
                          onPressed: editable && !dirty ? submit : null,
                          icon: const Icon(Icons.send_outlined),
                          label: Text(tr(context, 'Ajukan', 'Submit')),
                        );
                        if (limits.maxWidth < 315 ||
                            MediaQuery.textScalerOf(context).scale(14) > 19) {
                          return Column(
                            mainAxisSize: MainAxisSize.min,
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [saveButton, submitButton],
                          );
                        }
                        return Row(
                          children: [
                            Expanded(child: saveButton),
                            const SizedBox(width: 10),
                            Expanded(child: submitButton),
                          ],
                        );
                      },
                    ),
                  ),
                ),
              ),
        body: SafeArea(
          bottom: state == null,
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              if (busy) const LinearProgressIndicator(),
              if (t == null && !busy)
                OutlinedButton.icon(
                  onPressed: load,
                  icon: const Icon(Icons.refresh),
                  label: Text(tr(context, 'Coba lagi', 'Retry')),
                ),
              if (error != null) ...[
                ErrorNotice(error!),
                const SizedBox(height: 10),
              ],
              if (pending != null)
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Row(
                          children: [
                            const IconTile(
                              Icons.sync_problem,
                              color: Corporate.amber,
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Text(
                                tr(
                                  context,
                                  'Hasil operasi belum pasti',
                                  'Operation result uncertain',
                                ),
                                style: const TextStyle(
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 8),
                        Text(
                          tr(
                            context,
                            'Ulangi dengan ID operasi yang sama atau muat ulang status.',
                            'Retry with the same operation ID or reload status.',
                          ),
                        ),
                        const SizedBox(height: 10),
                        FilledButton(
                          onPressed: busy ? null : retry,
                          child: Text(
                            tr(context, 'Ulangi operasi', 'Retry operation'),
                          ),
                        ),
                        OutlinedButton(
                          onPressed: busy ? null : reconcile,
                          child: Text(
                            tr(
                              context,
                              'Periksa status server',
                              'Check server status',
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              if (requiresReload)
                OutlinedButton.icon(
                  onPressed: busy ? null : reconcile,
                  icon: const Icon(Icons.sync),
                  label: Text(
                    tr(
                      context,
                      'Muat ulang sebelum melanjutkan',
                      'Reload before continuing',
                    ),
                  ),
                ),
              if (t != null) ...[
                BluePanel(
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const BrandMark(size: 52, inverse: true),
                      const SizedBox(width: 14),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              string(asset['code']),
                              style: const TextStyle(
                                color: Color(0xffdbe9ff),
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                            const SizedBox(height: 5),
                            Text(
                              string(asset['name']),
                              style: const TextStyle(
                                fontSize: 23,
                                fontWeight: FontWeight.w800,
                                color: Colors.white,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 10),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Wrap(
                          spacing: 8,
                          runSpacing: 6,
                          children: [
                            StatusPill.code(context, string(t['status'])),
                            if (t['priority'] != null)
                              StatusPill.code(context, string(t['priority'])),
                          ],
                        ),
                        if (due != null) ...[
                          const SizedBox(height: 10),
                          Row(
                            children: [
                              const Icon(
                                Icons.calendar_today_outlined,
                                size: 16,
                                color: Corporate.blue,
                              ),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  '${tr(context, 'Batas waktu', 'Due')}: ${MaterialLocalizations.of(context).formatCompactDate(due)} ${MaterialLocalizations.of(context).formatTimeOfDay(TimeOfDay.fromDateTime(due))}',
                                  style: const TextStyle(
                                    color: Corporate.muted,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ],
                        if (string(t['instructions']).isNotEmpty) ...[
                          const SizedBox(height: 8),
                          Text(string(t['instructions'])),
                        ],
                      ],
                    ),
                  ),
                ),
              ],
              if (state == null &&
                  canStart &&
                  pending == null &&
                  !requiresReload) ...[
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const IconTile(Icons.location_on_outlined),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Text(
                            t!['qr_policy'] == 'location_only'
                                ? tr(
                                    context,
                                    'Aktifkan GPS dan pastikan berada di lokasi aset.',
                                    'Enable GPS and be at the asset location.',
                                  )
                                : tr(
                                    context,
                                    'Pindai QR aset dan pastikan GPS aktif. Lokasi akan divalidasi server.',
                                    'Scan the asset QR and enable GPS. The server validates location.',
                                  ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                FilledButton.icon(
                  onPressed: busy ? null : start,
                  icon: Icon(
                    t!['qr_policy'] == 'location_only'
                        ? Icons.location_searching
                        : Icons.qr_code_scanner,
                  ),
                  label: Text(
                    t?['status'] == 'in_progress'
                        ? tr(
                            context,
                            'Lanjutkan dengan verifikasi',
                            'Resume with verification',
                          )
                        : tr(context, 'Mulai pemeriksaan', 'Start inspection'),
                  ),
                ),
              ],
              if (state != null) ...[
                SectionTitle(string(object(state!['snapshot'])['title'])),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        if (string(
                          object(state!['snapshot'])['instructions'],
                        ).isNotEmpty) ...[
                          Text(
                            string(object(state!['snapshot'])['instructions']),
                          ),
                          const SizedBox(height: 12),
                        ],
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                tr(
                                  context,
                                  'Kemajuan pengisian',
                                  'Answer progress',
                                ),
                                style: const TextStyle(
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ),
                            Text(
                              '$answered/$total',
                              style: const TextStyle(
                                color: Corporate.blue,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 9),
                        ClipRRect(
                          borderRadius: BorderRadius.circular(9),
                          child: LinearProgressIndicator(
                            value: progress,
                            minHeight: 8,
                          ),
                        ),
                        const SizedBox(height: 12),
                        StatusPill(
                          dirty
                              ? tr(
                                  context,
                                  'Perubahan belum disimpan',
                                  'Unsaved changes',
                                )
                              : tr(context, 'Draft tersimpan', 'Draft saved'),
                          color: dirty ? Corporate.amber : Corporate.green,
                          icon: dirty
                              ? Icons.edit_outlined
                              : Icons.cloud_done_outlined,
                        ),
                      ],
                    ),
                  ),
                ),
                SectionTitle(
                  tr(context, 'Checklist pemeriksaan', 'Inspection checklist'),
                ),
                for (final q in qs)
                  QuestionTile(
                    key: ValueKey('$generation-${q['id']}'),
                    question: q,
                    value: values[id(q['id'])],
                    enabled: editable,
                    onChange: (v) => setState(() {
                      values[id(q['id'])] = v;
                      dirty = true;
                    }),
                    onEvidence: () => evidence(q),
                    onRemove: () => evidence(q, remove: true),
                  ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class QuestionTile extends StatefulWidget {
  final Json question;
  final dynamic value;
  final bool enabled;
  final ValueChanged<dynamic> onChange;
  final VoidCallback onEvidence, onRemove;
  const QuestionTile({
    super.key,
    required this.question,
    required this.value,
    required this.enabled,
    required this.onChange,
    required this.onEvidence,
    required this.onRemove,
  });
  @override
  State<QuestionTile> createState() => _QuestionTileState();
}

class _QuestionTileState extends State<QuestionTile> {
  late final TextEditingController controller;
  Json get config =>
      widget.question['config'] is Map ? object(widget.question['config']) : {};
  String get type => string(widget.question['type']);
  dynamic get value => widget.value;
  @override
  void initState() {
    super.initState();
    controller = TextEditingController(text: string(value));
  }

  @override
  void dispose() {
    controller.dispose();
    super.dispose();
  }

  List<String> get options => switch (type) {
    'pass_fail_na' => [
      'pass',
      'fail',
      if (config['allow_na'] != false &&
          config['allow_na'] != 0 &&
          config['allow_na'] != '0')
        'na',
    ],
    'boolean' => ['yes', 'no'],
    'severity' => ['low', 'medium', 'high', 'critical'],
    'single_select' || 'multiple_select' => string(
      config['options'],
    ).split('\n').map((s) => s.trim()).where((s) => s.isNotEmpty).toList(),
    _ => [],
  };
  String optionLabel(String s) =>
      type == 'single_select' || type == 'multiple_select'
      ? s
      : statusText(context, s);
  Widget input() {
    if (evidenceType(type))
      return Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: Corporate.background,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Row(
              children: [
                IconTile(
                  type == 'photo'
                      ? Icons.photo_camera_outlined
                      : Icons.draw_outlined,
                  color: questionAnswered(widget.question, value)
                      ? Corporate.green
                      : Corporate.blue,
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    questionAnswered(widget.question, value)
                        ? tr(context, 'Bukti tersimpan', 'Evidence saved')
                        : tr(context, 'Belum ada bukti', 'No evidence'),
                  ),
                ),
                if (value is Map)
                  IconButton(
                    onPressed: widget.enabled ? widget.onRemove : null,
                    tooltip: tr(context, 'Hapus bukti', 'Remove evidence'),
                    icon: const Icon(
                      Icons.delete_outline,
                      color: Corporate.red,
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: 8),
          OutlinedButton.icon(
            onPressed: widget.enabled ? widget.onEvidence : null,
            icon: Icon(
              type == 'photo'
                  ? Icons.add_a_photo_outlined
                  : Icons.draw_outlined,
            ),
            label: Text(
              type == 'photo'
                  ? tr(context, 'Ambil foto', 'Take photo')
                  : tr(context, 'Buat tanda tangan', 'Draw signature'),
            ),
          ),
        ],
      );
    if (type == 'multiple_select')
      return Wrap(
        spacing: 8,
        runSpacing: 4,
        children: [
          for (final item in options)
            FilterChip(
              label: Text(item),
              selected: value is List && (value as List).contains(item),
              onSelected: !widget.enabled
                  ? null
                  : (selected) {
                      final selectedItems = value is List
                          ? List<String>.from(value as List)
                          : <String>[];
                      if (selected)
                        selectedItems.add(item);
                      else
                        selectedItems.remove(item);
                      widget.onChange(selectedItems);
                    },
            ),
        ],
      );
    if (options.isNotEmpty)
      return Wrap(
        spacing: 8,
        runSpacing: 4,
        children: [
          for (final item in options)
            ChoiceChip(
              label: Text(optionLabel(item)),
              selected: value == item,
              selectedColor: (type == 'pass_fail_na' || type == 'severity')
                  ? statusColor(item).withAlpha(35)
                  : Corporate.pale,
              onSelected: widget.enabled
                  ? (selected) => widget.onChange(selected ? item : null)
                  : null,
            ),
        ],
      );
    if (type == 'date')
      return Row(
        children: [
          Expanded(
            child: Text(
              value == null
                  ? tr(context, 'Pilih tanggal', 'Choose date')
                  : string(value),
            ),
          ),
          IconButton(
            onPressed: !widget.enabled
                ? null
                : () async {
                    final first = DateTime(1900), last = DateTime(2200);
                    var initial =
                        DateTime.tryParse(string(value)) ?? DateTime.now();
                    if (initial.isBefore(first)) initial = first;
                    if (initial.isAfter(last)) initial = last;
                    final date = await showDatePicker(
                      context: context,
                      initialDate: initial,
                      firstDate: first,
                      lastDate: last,
                    );
                    if (date != null && mounted)
                      widget.onChange(date.toIso8601String().substring(0, 10));
                  },
            tooltip: tr(context, 'Pilih tanggal', 'Choose date'),
            icon: const Icon(Icons.calendar_month),
          ),
          if (value != null)
            IconButton(
              onPressed: widget.enabled ? () => widget.onChange(null) : null,
              tooltip: tr(context, 'Hapus tanggal', 'Clear date'),
              icon: const Icon(Icons.clear),
            ),
        ],
      );
    final length =
        int.tryParse(string(config['max_length'])) ??
        (type == 'text' ? 255 : 5000);
    return TextField(
      controller: controller,
      enabled: widget.enabled,
      maxLength: type == 'number' ? null : length.clamp(1, 5000).toInt(),
      maxLines: type == 'textarea' ? 3 : 1,
      keyboardType: type == 'number'
          ? const TextInputType.numberWithOptions(decimal: true, signed: true)
          : TextInputType.text,
      onChanged: (s) => widget.onChange(s.isEmpty ? null : s),
      decoration: InputDecoration(
        labelText: tr(context, 'Jawaban', 'Answer'),
        suffixText: config['unit']?.toString(),
      ),
    );
  }

  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(15),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              IconTile(
                questionAnswered(widget.question, value)
                    ? Icons.check_circle_outline
                    : Icons.fact_check_outlined,
                color: questionAnswered(widget.question, value)
                    ? Corporate.green
                    : Corporate.blue,
                size: 36,
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '${widget.question['position'] != null ? "${widget.question['position']}. " : ""}${string(widget.question['label'] ?? widget.question['question'] ?? widget.question['title'])}',
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w700,
                        color: Corporate.ink,
                      ),
                    ),
                    if (widget.question['is_required'] == true)
                      Text(
                        tr(context, 'Wajib diisi', 'Required'),
                        style: const TextStyle(
                          fontSize: 11,
                          color: Corporate.amber,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                  ],
                ),
              ),
            ],
          ),
          if (string(widget.question['help_text']).isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: Text(
                string(widget.question['help_text']),
                style: const TextStyle(color: Corporate.muted),
              ),
            ),
          const SizedBox(height: 12),
          input(),
        ],
      ),
    ),
  );
}
