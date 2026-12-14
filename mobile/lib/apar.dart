import 'dart:convert';
import 'package:flutter/material.dart';
import 'api.dart';
import 'session.dart';
import 'checklist.dart';
import 'field_tools.dart';
import 'l10n.dart';
import 'theme.dart';

/// Types are tenant-defined. No substring match or assumption that CO2/DCP means APAR.
class AparRepository {
  final Session session;
  AparRepository(this.session);
  Future<List<Json>> types() async {
    final types = <Json>[];
    for (var page = 1; page <= 10; page++) {
      Json r;
      try {
        r = await session.api.request(
          'GET',
          '${session.tenantPath}/asset-types',
          query: {'page': '$page', 'per_page': '100'},
        );
      } on ApiError catch (e) {
        if (e.status == 404) throw const ApiError(404, 'apar_backend_required');
        rethrow;
      }
      final rows = objects(r['data']);
      for (final row in rows) {
        id(row['id']);
      }
      types.addAll(rows);
      if (object(r['meta'])['has_more'] == false) return types;
      if (object(r['meta'])['has_more'] != true)
        throw const ApiError(0, 'invalid_response');
    }
    throw const ApiError(0, 'asset_types_limit');
  }

  Future<Json> tasks(
    Set<String> types, {
    String? assetId,
    String? status,
    int page = 1,
  }) async {
    if (types.isEmpty || types.length > 25)
      throw const ApiError(0, 'apar_type_required');
    final selected = types.map(id).toList()..sort();
    final result = await session.api.request(
      'GET',
      '${session.tenantPath}/tasks',
      query: {
        'asset_type_ids': selected.join(','),
        'page': '$page',
        'per_page': '25',
        if (assetId != null) 'asset_id': id(assetId),
        if (status != null) 'status': status,
      },
    );
    // Fail closed even against an older server that ignores the new filters.
    for (final row in objects(result['data'])) {
      id(row['id']);
      final asset = object(row['asset']);
      if (!types.contains(id(asset['asset_type_id'])) ||
          asset['active'] != true ||
          (assetId != null && id(asset['id']) != assetId) ||
          (status != null && row['status'] != status)) {
        throw const ApiError(0, 'apar_filter_mismatch');
      }
    }
    if (object(result['meta'])['has_more'] is! bool)
      throw const ApiError(0, 'invalid_response');
    return result;
  }

  Future<Json> resolve(String qr, Set<String> types) async {
    final a = await session.api.data(
      'POST',
      '${session.tenantPath}/qr/resolve',
      body: {'qr': qr},
    );
    id(a['id']);
    if (!types.contains(id(a['asset_type_id'])) || a['active'] != true)
      throw const ApiError(0, 'apar_wrong_type');
    return a;
  }
}

class AparTypePreference {
  final Vault vault;
  AparTypePreference(this.vault);
  factory AparTypePreference.forSession(Session session) {
    final key = base64Url.encode(
      utf8.encode(
        '${session.api.base}|${session.tenant}|${object(session.profile!['user'])['id']}',
      ),
    );
    return AparTypePreference(
      SecureVault(key: 'inspectra.mobile.apar.types.v1.$key'),
    );
  }
  Future<Set<String>> read() async {
    final data = await vault.read();
    if (data == null) return {};
    final decoded = jsonDecode(data);
    if (decoded is! List || decoded.length > 25)
      throw const ApiError(0, 'invalid_response');
    return decoded.map(id).toSet();
  }

  Future<void> save(Set<String> types) async {
    if (types.length > 25) throw const ApiError(0, 'apar_type_required');
    await vault.write(jsonEncode(types.map(id).toList()..sort()));
  }
}

class AparPage extends StatefulWidget {
  final Session session;
  final AparTypePreference? preference;
  const AparPage({super.key, required this.session, this.preference});
  @override
  State<AparPage> createState() => _AparPageState();
}

class _AparPageState extends State<AparPage> {
  late final repo = AparRepository(widget.session);
  late final prefs =
      widget.preference ?? AparTypePreference.forSession(widget.session);
  List<Json> types = [], rows = [];
  Set<String> selected = {};
  bool busy = false, typesReady = false, more = false;
  int page = 1;
  String? status;
  Json? scannedAsset;
  Object? error;
  bool prefFailed = false;
  @override
  void initState() {
    super.initState();
    if (widget.session.profile != null && widget.session.role == 'inspector')
      initialize();
  }

  Future<void> initialize() async {
    if (busy) return;
    setState(() {
      busy = true;
      error = null;
      typesReady = false;
      rows = [];
      scannedAsset = null;
    });
    try {
      final result = await repo.types();
      var chosen = <String>{};
      try {
        chosen = await prefs.read();
      } catch (_) {
        if (mounted) setState(() => prefFailed = true);
      }
      if (!mounted || widget.session.profile == null) return;
      setState(() {
        types = result;
        selected = chosen.intersection(result.map((r) => id(r['id'])).toSet());
        typesReady = true;
      });
    } catch (e) {
      if (mounted) setState(() => error = e);
    } finally {
      if (mounted) setState(() => busy = false);
    }
    if (mounted &&
        typesReady &&
        selected.isNotEmpty &&
        widget.session.profile != null)
      await load();
  }

  Future<void> chooseTypes() async {
    if (busy || !typesReady) return;
    final choice = await showDialog<Set<String>>(
      context: context,
      builder: (c) => _TypePicker(types: types, current: selected),
    );
    if (choice == null || !mounted || widget.session.profile == null) return;
    setState(() {
      selected = choice;
      scannedAsset = null;
      rows = [];
      more = false;
      error = null;
      prefFailed = false;
      busy = true;
    });
    try {
      await prefs.save(choice);
    } catch (_) {
      if (mounted) setState(() => prefFailed = true);
    } finally {
      if (mounted) setState(() => busy = false);
    }
    if (mounted && choice.isNotEmpty && widget.session.profile != null)
      await load();
  }

  Future<void> load({bool append = false}) async {
    if (busy ||
        !typesReady ||
        selected.isEmpty ||
        widget.session.profile == null)
      return;
    setState(() {
      busy = true;
      error = null;
      if (!append) {
        rows = [];
        page = 1;
        more = false;
      }
    });
    try {
      final next = append ? page + 1 : 1;
      final r = await repo.tasks(
        selected,
        assetId: scannedAsset == null ? null : id(scannedAsset!['id']),
        status: status,
        page: next,
      );
      if (mounted)
        setState(() {
          rows = [...rows, ...objects(r['data'])];
          more = object(r['meta'])['has_more'] == true;
          page = next;
        });
    } catch (e) {
      if (mounted) setState(() => error = e);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> scan() async {
    if (busy || selected.isEmpty) return;
    setState(() {
      busy = true;
      error = null;
    });
    var resolved = false;
    try {
      final qr = await scanQr(context, widget.session.api.base);
      if (qr == null || !mounted || widget.session.profile == null) return;
      final a = await repo.resolve(qr, selected);
      if (mounted) {
        setState(() {
          scannedAsset = a;
          status = null;
          rows = [];
          more = false;
        });
        resolved = true;
      }
    } catch (e) {
      if (mounted) setState(() => error = e);
    } finally {
      if (mounted) setState(() => busy = false);
    }
    if (mounted && resolved && widget.session.profile != null) await load();
  }

  Future<void> open(Json row) async {
    if (busy || widget.session.profile == null) return;
    await Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) =>
            TaskPage(session: widget.session, taskId: id(row['id'])),
      ),
    );
    if (mounted && widget.session.profile != null) await load();
  }

  String name(Json type) => '${string(type['name'])} (${string(type['code'])})';
  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: Text(
        tr(context, 'Inspeksi APAR', 'Fire extinguisher inspections'),
      ),
    ),
    body: SafeArea(
      child: RefreshIndicator(
        onRefresh: () => typesReady ? load() : initialize(),
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(16),
          children: [
            BluePanel(
              child: Row(
                children: [
                  const Icon(
                    Icons.fire_extinguisher,
                    color: Colors.white,
                    size: 46,
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          tr(
                            context,
                            'Inspeksi APAR',
                            'Extinguisher inspections',
                          ),
                          style: const TextStyle(
                            fontSize: 23,
                            fontWeight: FontWeight.w800,
                            color: Colors.white,
                          ),
                        ),
                        Text(
                          tr(
                            context,
                            'Tugas pemeriksaan yang ditugaskan kepada Anda.',
                            'Inspection tasks assigned to you.',
                          ),
                          style: const TextStyle(color: Colors.white70),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            if (widget.session.profile == null ||
                widget.session.role != 'inspector') ...[
              const SizedBox(height: 14),
              ErrorNotice(
                tr(
                  context,
                  'Hanya Inspector yang dapat melaksanakan tugas. Owner dapat mengatur penugasan di web.',
                  'Only inspectors can perform tasks. Owners can assign tasks in the web portal.',
                ),
              ),
            ] else ...[
              if (busy) const LinearProgressIndicator(),
              if (error != null) ...[
                const SizedBox(height: 12),
                ErrorNotice(
                  message(context, error!),
                  code: diagnosticCode(error!),
                ),
                TextButton.icon(
                  onPressed: busy
                      ? null
                      : (typesReady ? () => load() : initialize),
                  icon: const Icon(Icons.refresh),
                  label: Text(tr(context, 'Coba lagi', 'Retry')),
                ),
              ],
              if (typesReady) ...[
                SectionTitle(tr(context, 'Jenis APAR', 'Extinguisher types')),
                Card(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Padding(
                        padding: const EdgeInsets.all(14),
                        child: Text(
                          selected.isEmpty
                              ? tr(
                                  context,
                                  'Pilih jenis aset yang merupakan APAR di tenant Anda (mis. CO₂, Foam, DCP).',
                                  'Select asset types representing extinguishers in your organization (e.g. CO₂, Foam, DCP).',
                                )
                              : types
                                    .where((t) => selected.contains(t['id']))
                                    .map(name)
                                    .join(', '),
                        ),
                      ),
                      if (types.isEmpty)
                        Padding(
                          padding: const EdgeInsets.all(14),
                          child: Text(
                            tr(
                              context,
                              'Belum ada jenis aset aktif di server. Tambahkan melalui web.',
                              'No active asset types on the server. Add them in the web portal.',
                            ),
                          ),
                        ),
                      if (types.isNotEmpty)
                        Padding(
                          padding: const EdgeInsets.fromLTRB(12, 0, 12, 12),
                          child: OutlinedButton.icon(
                            onPressed: busy ? null : chooseTypes,
                            icon: const Icon(Icons.tune),
                            label: Text(
                              tr(
                                context,
                                'Pilih jenis APAR',
                                'Choose extinguisher types',
                              ),
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
                if (prefFailed)
                  Text(
                    tr(
                      context,
                      'Pilihan jenis tidak dapat disimpan atau dibaca. Pilih kembali bila diperlukan.',
                      'Type selection could not be saved or loaded. Choose again if needed.',
                    ),
                    style: const TextStyle(color: Corporate.amber),
                  ),
                if (selected.isNotEmpty) ...[
                  const SizedBox(height: 10),
                  FilledButton.icon(
                    onPressed: busy ? null : scan,
                    icon: const Icon(Icons.qr_code_scanner),
                    label: Text(
                      tr(context, 'Pindai QR APAR', 'Scan extinguisher QR'),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    tr(
                      context,
                      'Pemindaian ini mencari tugas aset. Verifikasi QR dan GPS saat mulai/kirim tetap berlaku sesuai kebijakan.',
                      'This scan finds asset tasks. Required QR and GPS checks still apply when starting/submitting.',
                    ),
                    style: const TextStyle(
                      color: Corporate.muted,
                      fontSize: 12,
                    ),
                  ),
                  if (scannedAsset != null)
                    Card(
                      child: ListTile(
                        leading: const IconTile(
                          Icons.fire_extinguisher,
                          color: Corporate.red,
                        ),
                        title: Text(string(scannedAsset!['name'])),
                        subtitle: Text(string(scannedAsset!['code'])),
                        trailing: IconButton(
                          onPressed: busy
                              ? null
                              : () {
                                  setState(() => scannedAsset = null);
                                  load();
                                },
                          icon: const Icon(Icons.close),
                          tooltip: tr(
                            context,
                            'Hapus filter aset',
                            'Clear asset filter',
                          ),
                        ),
                      ),
                    ),
                  SectionTitle(
                    tr(context, 'Tugas APAR saya', 'My extinguisher tasks'),
                    subtitle:
                        '${tr(context, 'Data dimuat', 'Loaded tasks')}: ${rows.length}',
                  ),
                  DropdownButtonFormField<String>(
                    key: ValueKey(status ?? 'all'),
                    initialValue: status ?? 'all',
                    decoration: InputDecoration(
                      labelText: tr(context, 'Status', 'Status'),
                      prefixIcon: const Icon(Icons.filter_list),
                    ),
                    items:
                        [
                              'all',
                              'pending',
                              'in_progress',
                              'submitted',
                              'completed',
                              'cancelled',
                            ]
                            .map(
                              (v) => DropdownMenuItem(
                                value: v,
                                child: Text(
                                  v == 'all'
                                      ? tr(context, 'Semua', 'All')
                                      : statusText(context, v),
                                ),
                              ),
                            )
                            .toList(),
                    onChanged: busy
                        ? null
                        : (v) {
                            setState(() => status = v == 'all' ? null : v);
                            load();
                          },
                  ),
                  const SizedBox(height: 12),
                  if (rows.isEmpty && !busy && error == null)
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(18),
                        child: Text(
                          tr(
                            context,
                            'Tidak ada tugas sesuai filter. Pastikan template, jadwal atau tugas manual serta penugasan Inspector sudah dibuat oleh Owner/Manager di web.',
                            'No tasks match. Confirm the template, schedule or manual task, and inspector assignment exist in the web portal.',
                          ),
                        ),
                      ),
                    ),
                  for (final row in rows)
                    Card(
                      child: ListTile(
                        contentPadding: const EdgeInsets.all(14),
                        leading: const IconTile(
                          Icons.fire_extinguisher,
                          color: Corporate.red,
                          size: 46,
                        ),
                        title: Text(
                          string(object(row['asset'])['name']),
                          style: const TextStyle(fontWeight: FontWeight.w700),
                        ),
                        subtitle: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(string(object(row['asset'])['code'])),
                            if (DateTime.tryParse(string(row['due_at'])) !=
                                null)
                              Text(
                                '${tr(context, 'Jatuh tempo', 'Due')}: ${MaterialLocalizations.of(context).formatCompactDate(DateTime.parse(string(row['due_at'])).toLocal())}',
                              ),
                            const SizedBox(height: 6),
                            Wrap(
                              spacing: 6,
                              runSpacing: 6,
                              children: [
                                StatusPill.code(context, string(row['status'])),
                                StatusPill.code(
                                  context,
                                  string(row['priority']),
                                ),
                              ],
                            ),
                          ],
                        ),
                        trailing: const Icon(Icons.chevron_right),
                        onTap: busy ? null : () => open(row),
                      ),
                    ),
                  if (more)
                    OutlinedButton.icon(
                      onPressed: busy ? null : () => load(append: true),
                      icon: const Icon(Icons.expand_more),
                      label: Text(tr(context, 'Muat lagi', 'Load more')),
                    ),
                ],
              ],
            ],
          ],
        ),
      ),
    ),
  );
}

class _TypePicker extends StatefulWidget {
  final List<Json> types;
  final Set<String> current;
  const _TypePicker({required this.types, required this.current});
  @override
  State<_TypePicker> createState() => _TypePickerState();
}

class _TypePickerState extends State<_TypePicker> {
  late final selected = <String>{...widget.current};
  String search = '';
  @override
  Widget build(BuildContext context) => AlertDialog(
    title: Text(tr(context, 'Pilih jenis APAR', 'Choose extinguisher types')),
    content: SizedBox(
      width: 420,
      height: 380,
      child: Column(
        children: [
          TextField(
            onChanged: (v) => setState(() => search = v.toLowerCase().trim()),
            decoration: InputDecoration(
              labelText: tr(
                context,
                'Cari jenis / kategori',
                'Search type / category',
              ),
              prefixIcon: const Icon(Icons.search),
            ),
          ),
          const SizedBox(height: 8),
          Text('${selected.length}/25'),
          Expanded(
            child: ListView(
              children: [
                for (final t in widget.types)
                  if ('${t['name']} ${t['code']} ${t['category'] ?? ''}'
                      .toLowerCase()
                      .contains(search))
                    CheckboxListTile(
                      contentPadding: EdgeInsets.zero,
                      value: selected.contains(t['id']),
                      title: Text(string(t['name'])),
                      subtitle: Text(
                        [t['code'], t['category']]
                            .where((v) => v != null && string(v).isNotEmpty)
                            .map(string)
                            .join(' · '),
                      ),
                      onChanged:
                          selected.length >= 25 && !selected.contains(t['id'])
                          ? null
                          : (v) => setState(() {
                              final key = id(t['id']);
                              if (v == true) {
                                selected.add(key);
                              } else {
                                selected.remove(key);
                              }
                            }),
                    ),
              ],
            ),
          ),
        ],
      ),
    ),
    actions: [
      TextButton(
        onPressed: () => Navigator.pop(context),
        child: Text(tr(context, 'Batal', 'Cancel')),
      ),
      FilledButton(
        onPressed: () => Navigator.pop(context, selected),
        child: Text(tr(context, 'Terapkan', 'Apply')),
      ),
    ],
  );
}
