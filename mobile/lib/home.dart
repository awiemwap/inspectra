import 'package:flutter/material.dart';
import 'api.dart';
import 'session.dart';
import 'l10n.dart';
import 'field_tools.dart';
import 'checklist.dart';
import 'theme.dart';
import 'apar.dart';

class HomePage extends StatefulWidget {
  final Session session;
  final VoidCallback onLogout, onLanguage;
  const HomePage({
    super.key,
    required this.session,
    required this.onLogout,
    required this.onLanguage,
  });
  @override
  State<HomePage> createState() => _HomePageState();
}

class _HomePageState extends State<HomePage> {
  int selected = 0;
  bool scanning = false;
  Future<void> scanFromHome() async {
    if (scanning) return;
    setState(() => scanning = true);
    try {
      final qr = await scanQr(context, widget.session.api.base);
      if (qr == null || !mounted || widget.session.profile == null) return;
      final a = await widget.session.api.data(
        'POST',
        '${widget.session.tenantPath}/qr/resolve',
        body: {'qr': qr},
      );
      if (mounted && widget.session.profile != null)
        await Navigator.push(
          context,
          MaterialPageRoute(
            builder: (_) => DetailPage(
              session: widget.session,
              kind: 'assets',
              recordId: id(a['id']),
            ),
          ),
        );
    } catch (e) {
      if (mounted && widget.session.profile != null)
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text(message(context, e))));
    } finally {
      if (mounted) setState(() => scanning = false);
    }
  }

  void apar() {
    Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => AparPage(session: widget.session)),
    );
  }

  void orders() {
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (c) => Scaffold(
          appBar: AppBar(title: Text(tr(c, 'Perintah kerja', 'Work orders'))),
          body: RecordList(session: widget.session, kind: 'work-orders'),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final s = widget.session,
        tenant = object(s.profile!['tenant']),
        user = object(s.profile!['user']);
    final names = [
      tr(context, 'Beranda', 'Home'),
      tr(context, 'Aset', 'Assets'),
      tr(context, 'Temuan', 'Findings'),
      tr(context, 'Profil', 'Profile'),
    ];
    return Scaffold(
      appBar: AppBar(
        toolbarHeight: 66,
        title: Row(
          children: [
            const BrandMark(size: 37, inverse: true),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'INSPECTRA',
                    style: TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
                      letterSpacing: .5,
                      color: Colors.white,
                    ),
                  ),
                  Text(
                    string(tenant['name']),
                    style: const TextStyle(
                      fontSize: 12,
                      color: Color(0xffd8e6fa),
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
          ],
        ),
        actions: [
          TextButton.icon(
            onPressed: widget.onLanguage,
            style: TextButton.styleFrom(foregroundColor: Colors.white),
            icon: const Icon(Icons.language, size: 17),
            label: Text(tr(context, 'EN', 'ID')),
          ),
        ],
      ),
      body: SafeArea(
        child: switch (selected) {
          0 => TaskList(
            key: const ValueKey('tasks'),
            session: s,
            user: string(user['name']),
            onScan: scanning ? null : scanFromHome,
            onAssets: () => setState(() => selected = 1),
            onFindings: () => setState(() => selected = 2),
            onOrders: orders,
            onApar: apar,
          ),
          1 => RecordList(
            key: const ValueKey('assets'),
            session: s,
            kind: 'assets',
          ),
          2 => RecordList(
            key: const ValueKey('findings'),
            session: s,
            kind: 'findings',
          ),
          _ => ProfilePage(session: s, onLogout: widget.onLogout),
        },
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: selected,
        onDestinationSelected: (i) => setState(() => selected = i),
        destinations: [
          NavigationDestination(
            icon: const Icon(Icons.home_outlined),
            selectedIcon: const Icon(Icons.home_rounded),
            label: names[0],
          ),
          NavigationDestination(
            icon: const Icon(Icons.inventory_2_outlined),
            selectedIcon: const Icon(Icons.inventory_2),
            label: names[1],
          ),
          NavigationDestination(
            icon: const Icon(Icons.flag_outlined),
            selectedIcon: const Icon(Icons.flag),
            label: names[2],
          ),
          NavigationDestination(
            icon: const Icon(Icons.person_outline),
            selectedIcon: const Icon(Icons.person),
            label: names[3],
          ),
        ],
      ),
    );
  }
}

class TaskList extends StatefulWidget {
  final Session session;
  final String user;
  final VoidCallback? onScan;
  final VoidCallback onAssets, onFindings, onOrders;
  final VoidCallback? onApar;
  const TaskList({
    super.key,
    required this.session,
    required this.user,
    required this.onScan,
    required this.onAssets,
    required this.onFindings,
    required this.onOrders,
    this.onApar,
  });
  @override
  State<TaskList> createState() => _TaskListState();
}

class _TaskListState extends State<TaskList> {
  List<Json> rows = [];
  bool busy = false, more = false;
  String? status;
  int page = 1;
  Object? error;
  @override
  void initState() {
    super.initState();
    if (widget.session.role == 'inspector') load();
  }

  Future<void> load({bool append = false}) async {
    if (busy || widget.session.role != 'inspector') return;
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
      final result = await widget.session.api.request(
        'GET',
        '${widget.session.tenantPath}/tasks',
        query: {
          'page': '$next',
          'per_page': '25',
          if (status != null) 'status': status!,
        },
      );
      if (mounted)
        setState(() {
          rows = [...rows, ...objects(result['data'])];
          page = next;
          more = object(result['meta'])['has_more'] == true;
        });
    } catch (e) {
      if (mounted) setState(() => error = e);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  String dueLabel(Json row) {
    final date = DateTime.tryParse(string(row['due_at']))?.toLocal();
    if (date == null) return '';
    return MaterialLocalizations.of(context).formatCompactDate(date);
  }

  int count(String value) => rows.where((r) => r['status'] == value).length;
  @override
  Widget build(BuildContext context) => RefreshIndicator(
    onRefresh: load,
    child: ListView(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
      physics: const AlwaysScrollableScrollPhysics(),
      children: [
        BluePanel(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          tr(context, 'Selamat datang', 'Welcome'),
                          style: const TextStyle(
                            color: Color(0xffdbe9ff),
                            fontSize: 13,
                          ),
                        ),
                        const SizedBox(height: 5),
                        Text(
                          widget.user,
                          style: const TextStyle(
                            fontSize: 24,
                            fontWeight: FontWeight.w800,
                            color: Colors.white,
                          ),
                          maxLines: 3,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 12),
                  const BrandMark(inverse: true, size: 56),
                ],
              ),
              const SizedBox(height: 16),
              Row(
                children: [
                  const Icon(
                    Icons.fact_check_outlined,
                    color: Colors.white,
                    size: 20,
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      tr(context, 'Inspeksi lapangan', 'Field inspection'),
                      style: const TextStyle(
                        color: Colors.white,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
        SectionTitle(tr(context, 'Akses cepat', 'Quick access')),
        if (widget.session.role == 'inspector' && widget.onApar != null)
          Card(
            child: ListTile(
              contentPadding: const EdgeInsets.all(14),
              leading: const IconTile(
                Icons.fire_extinguisher,
                color: Corporate.red,
                size: 50,
              ),
              title: Text(
                tr(context, 'Inspeksi APAR', 'Fire extinguisher inspections'),
                style: const TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.w800,
                ),
              ),
              subtitle: Text(
                tr(
                  context,
                  'Pindai dan buka tugas pemeriksaan APAR',
                  'Scan and open assigned extinguisher tasks',
                ),
              ),
              trailing: const Icon(Icons.chevron_right, color: Corporate.blue),
              onTap: widget.onApar,
            ),
          ),
        LayoutBuilder(
          builder: (context, box) {
            final width = (box.maxWidth - 10) / 2;
            return Wrap(
              spacing: 10,
              runSpacing: 10,
              children: [
                SizedBox(
                  width: width,
                  child: ActionTile(
                    icon: Icons.qr_code_scanner,
                    label: tr(context, 'Pindai QR', 'Scan QR'),
                    onTap: widget.onScan,
                  ),
                ),
                SizedBox(
                  width: width,
                  child: ActionTile(
                    icon: Icons.inventory_2_outlined,
                    label: tr(context, 'Manajemen aset', 'Asset registry'),
                    onTap: widget.onAssets,
                  ),
                ),
                SizedBox(
                  width: width,
                  child: ActionTile(
                    icon: Icons.flag_outlined,
                    label: tr(context, 'Temuan', 'Findings'),
                    color: Corporate.amber,
                    onTap: widget.onFindings,
                  ),
                ),
                SizedBox(
                  width: width,
                  child: ActionTile(
                    icon: Icons.build_circle_outlined,
                    label: tr(context, 'Perintah kerja', 'Work orders'),
                    color: Corporate.green,
                    onTap: widget.onOrders,
                  ),
                ),
              ],
            );
          },
        ),
        SectionTitle(tr(context, 'Tugas saya', 'My tasks')),
        if (widget.session.role != 'inspector')
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Row(
                children: [
                  const IconTile(Icons.lock_outline),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      tr(
                        context,
                        'Pemeriksaan hanya untuk Inspector. Fitur baca mengikuti hak akses Anda.',
                        'Inspections are for Inspectors. Read functions follow your access.',
                      ),
                    ),
                  ),
                ],
              ),
            ),
          )
        else ...[
          DropdownButtonFormField<String>(
            initialValue: status ?? 'all',
            decoration: InputDecoration(
              labelText: tr(context, 'Filter status', 'Filter status'),
              prefixIcon: const Icon(Icons.filter_list_rounded),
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
          const SizedBox(height: 10),
          if (busy) const LinearProgressIndicator(),
          if (error != null) ErrorBox(error: error!, onRetry: load),
          if (!busy && error == null)
            Card(
              child: Padding(
                padding: const EdgeInsets.all(14),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '${tr(context, 'Tugas yang dimuat', 'Loaded tasks')} · ${rows.length}',
                      style: const TextStyle(
                        color: Corporate.muted,
                        fontWeight: FontWeight.w600,
                        fontSize: 12,
                      ),
                    ),
                    const SizedBox(height: 12),
                    Wrap(
                      runSpacing: 8,
                      spacing: 8,
                      children: [
                        StatusPill(
                          '${count('pending')} ${statusText(context, 'pending')}',
                          color: Corporate.amber,
                          icon: Icons.schedule,
                        ),
                        StatusPill(
                          '${count('in_progress')} ${statusText(context, 'in_progress')}',
                          icon: Icons.play_circle_outline,
                        ),
                        StatusPill(
                          '${count('completed')} ${statusText(context, 'completed')}',
                          color: Corporate.green,
                          icon: Icons.check_circle_outline,
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          if (rows.isEmpty && !busy && error == null)
            EmptyBox(
              icon: Icons.assignment_turned_in_outlined,
              label: tr(
                context,
                'Tidak ada tugas pada status ini.',
                'No tasks for this status.',
              ),
            ),
          for (final task in rows)
            Card(
              child: ListTile(
                contentPadding: const EdgeInsets.all(14),
                leading: const IconTile(Icons.fact_check_outlined, size: 46),
                title: Text(
                  string(
                    task['asset'] is Map
                        ? object(task['asset'])['name']
                        : task['id'],
                  ),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
                subtitle: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const SizedBox(height: 4),
                    Text(
                      string(
                        task['asset'] is Map
                            ? object(task['asset'])['code']
                            : '',
                      ),
                      style: const TextStyle(color: Corporate.muted),
                    ),
                    if (dueLabel(task).isNotEmpty)
                      Padding(
                        padding: const EdgeInsets.only(top: 4),
                        child: Text(
                          '${tr(context, 'Jatuh tempo', 'Due')}: ${dueLabel(task)}',
                          style: const TextStyle(
                            fontSize: 12,
                            color: Corporate.muted,
                          ),
                        ),
                      ),
                    const SizedBox(height: 8),
                    Wrap(
                      spacing: 6,
                      runSpacing: 5,
                      children: [
                        StatusPill.code(context, string(task['status'])),
                        StatusPill.code(context, string(task['priority'])),
                      ],
                    ),
                  ],
                ),
                trailing: const Icon(
                  Icons.chevron_right,
                  color: Corporate.muted,
                ),
                onTap: () async {
                  await Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (_) => TaskPage(
                        session: widget.session,
                        taskId: id(task['id']),
                      ),
                    ),
                  );
                  if (mounted && widget.session.profile != null) await load();
                },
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
    ),
  );
}

class EmptyBox extends StatelessWidget {
  final IconData icon;
  final String label;
  const EmptyBox({super.key, required this.icon, required this.label});
  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.all(30),
    child: Column(
      children: [
        IconTile(icon, size: 58),
        const SizedBox(height: 12),
        Text(label, textAlign: TextAlign.center),
      ],
    ),
  );
}

class ErrorBox extends StatelessWidget {
  final Object error;
  final VoidCallback onRetry;
  const ErrorBox({super.key, required this.error, required this.onRetry});
  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      ErrorNotice(message(context, error), code: diagnosticCode(error)),
      TextButton.icon(
        onPressed: onRetry,
        icon: const Icon(Icons.refresh),
        label: Text(tr(context, 'Coba lagi', 'Retry')),
      ),
    ],
  );
}

class RecordList extends StatefulWidget {
  final Session session;
  final String kind;
  const RecordList({super.key, required this.session, required this.kind});
  @override
  State<RecordList> createState() => _RecordListState();
}

class _RecordListState extends State<RecordList> {
  List<Json> rows = [];
  bool busy = false, more = false;
  int page = 1;
  Object? error;
  String get path => '${widget.session.tenantPath}/${widget.kind}';
  bool get assets => widget.kind == 'assets';
  bool get orders => widget.kind == 'work-orders';
  String search = '';
  IconData get listIcon => assets
      ? Icons.inventory_2_outlined
      : orders
      ? Icons.build_outlined
      : Icons.flag_outlined;
  String titleOf(Json r) => string(
    assets
        ? r['name']
        : orders
        ? r['title']
        : r['asset_name'],
  );
  String codeOf(Json r) => string(
    assets
        ? r['code']
        : orders
        ? r['number']
        : r['asset_code'],
  );
  List<Json> get visibleRows => rows
      .where(
        (r) => '${titleOf(r)} ${codeOf(r)}'.toLowerCase().contains(
          search.trim().toLowerCase(),
        ),
      )
      .toList();
  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load({bool append = false}) async {
    if (busy) return;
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
      final r = await widget.session.api.request(
        'GET',
        path,
        query: orders ? null : {'page': '$next', 'per_page': '25'},
      );
      if (mounted)
        setState(() {
          rows = [...rows, ...objects(r['data'])];
          page = next;
          more = !orders && object(r['meta'])['has_more'] == true;
        });
    } catch (e) {
      if (mounted) setState(() => error = e);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> detail(String recordId) async {
    if (!mounted) return;
    await Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => DetailPage(
          session: widget.session,
          kind: widget.kind,
          recordId: recordId,
        ),
      ),
    );
  }

  Future<void> scan() async {
    final qr = await scanQr(context, widget.session.api.base);
    if (qr == null || !mounted) return;
    setState(() => busy = true);
    try {
      final a = await widget.session.api.data(
        'POST',
        '${widget.session.tenantPath}/qr/resolve',
        body: {'qr': qr},
      );
      if (mounted) await detail(id(a['id']));
    } catch (e) {
      if (mounted) setState(() => error = e);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => RefreshIndicator(
    onRefresh: load,
    child: ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.all(16),
      children: [
        BluePanel(
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      assets
                          ? tr(context, 'Manajemen aset', 'Asset registry')
                          : orders
                          ? tr(context, 'Perintah kerja', 'Work orders')
                          : tr(
                              context,
                              'Temuan pemeriksaan',
                              'Inspection findings',
                            ),
                      style: const TextStyle(
                        fontSize: 23,
                        fontWeight: FontWeight.w800,
                        color: Colors.white,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      orders
                          ? tr(
                              context,
                              'Hanya baca • maksimal 100',
                              'Read only • up to 100',
                            )
                          : tr(
                              context,
                              'Data organisasi Anda',
                              'Your organization records',
                            ),
                      style: const TextStyle(color: Color(0xffdbe9ff)),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 10),
              Container(
                width: 58,
                height: 58,
                decoration: BoxDecoration(
                  color: Colors.white.withAlpha(30),
                  borderRadius: BorderRadius.circular(16),
                ),
                child: Icon(listIcon, size: 30, color: Colors.white),
              ),
            ],
          ),
        ),
        if (assets) ...[
          const SizedBox(height: 12),
          FilledButton.icon(
            onPressed: busy ? null : scan,
            icon: const Icon(Icons.qr_code_scanner),
            label: Text(tr(context, 'Pindai QR aset', 'Scan asset QR')),
          ),
        ],
        SectionTitle(
          assets
              ? tr(context, 'Daftar aset', 'Assets')
              : orders
              ? tr(context, 'Daftar perintah kerja', 'Work orders')
              : tr(context, 'Daftar temuan', 'Findings'),
          subtitle:
              '${tr(context, 'Data dimuat', 'Loaded records')}: ${rows.length}',
        ),
        TextField(
          onChanged: (v) => setState(() => search = v),
          decoration: InputDecoration(
            labelText: tr(
              context,
              'Cari data yang dimuat',
              'Search loaded records',
            ),
            prefixIcon: const Icon(Icons.search),
          ),
        ),
        const SizedBox(height: 12),
        if (busy) const LinearProgressIndicator(),
        if (error != null) ErrorBox(error: error!, onRetry: load),
        if (!busy && visibleRows.isEmpty && error == null)
          EmptyBox(
            icon: listIcon,
            label: rows.isEmpty
                ? tr(context, 'Belum ada data.', 'No records.')
                : tr(
                    context,
                    'Tidak ada hasil pada data yang dimuat.',
                    'No matches in loaded records.',
                  ),
          ),
        for (final r in visibleRows)
          Card(
            child: ListTile(
              contentPadding: const EdgeInsets.symmetric(
                horizontal: 14,
                vertical: 8,
              ),
              leading: IconTile(
                listIcon,
                color: orders
                    ? Corporate.green
                    : assets
                    ? Corporate.blue
                    : Corporate.amber,
                size: 46,
              ),
              title: Text(
                titleOf(r),
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
              subtitle: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const SizedBox(height: 3),
                  Text(
                    codeOf(r),
                    style: const TextStyle(color: Corporate.muted),
                  ),
                  if (!assets && r['status'] != null) ...[
                    const SizedBox(height: 7),
                    StatusPill.code(context, string(r['status'])),
                  ],
                ],
              ),
              trailing: const Icon(Icons.chevron_right, color: Corporate.muted),
              onTap: () => detail(id(r['id'])),
            ),
          ),
        if (more)
          OutlinedButton.icon(
            onPressed: busy ? null : () => load(append: true),
            icon: const Icon(Icons.expand_more),
            label: Text(tr(context, 'Muat lagi', 'Load more')),
          ),
      ],
    ),
  );
}

class DetailPage extends StatefulWidget {
  final Session session;
  final String kind, recordId;
  const DetailPage({
    super.key,
    required this.session,
    required this.kind,
    required this.recordId,
  });
  @override
  State<DetailPage> createState() => _DetailPageState();
}

class _DetailPageState extends State<DetailPage> {
  Json? data;
  Object? error;
  bool busy = false;
  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load() async {
    setState(() {
      busy = true;
      error = null;
    });
    try {
      final r = await widget.session.api.data(
        'GET',
        '${widget.session.tenantPath}/${widget.kind}/${id(widget.recordId)}',
      );
      if (mounted) setState(() => data = r);
    } catch (e) {
      if (mounted) setState(() => error = e);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final r = data ?? {};
    final fields = <String, dynamic>{
      tr(context, 'Kode', 'Code'): r['code'] ?? r['asset_code'] ?? r['number'],
      tr(context, 'Nama', 'Name'): r['name'] ?? r['asset_name'] ?? r['title'],
      tr(context, 'Status', 'Status'): r['status'] == null
          ? null
          : statusText(context, string(r['status'])),
      tr(context, 'Prioritas', 'Priority'): r['priority'] == null
          ? null
          : statusText(context, string(r['priority'])),
      tr(context, 'Keparahan', 'Severity'): r['severity'] == null
          ? null
          : statusText(context, string(r['severity'])),
      tr(context, 'Dibuka (UTC)', 'Opened (UTC)'): r['opened_at'],
      tr(context, 'Aktif', 'Active'): r['active'] == null
          ? null
          : (r['active'] == true
                ? tr(context, 'Ya', 'Yes')
                : tr(context, 'Tidak', 'No')),
    };
    final icons = [
      Icons.tag,
      Icons.label_outline,
      Icons.info_outline,
      Icons.bolt_outlined,
      Icons.flag_outlined,
      Icons.calendar_today_outlined,
      Icons.toggle_on_outlined,
    ];
    return Scaffold(
      appBar: AppBar(title: Text(tr(context, 'Rincian', 'Details'))),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            if (busy) const LinearProgressIndicator(),
            if (error != null) ErrorBox(error: error!, onRetry: load),
            if (data != null) ...[
              BluePanel(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const BrandMark(size: 50, inverse: true),
                    const SizedBox(height: 12),
                    Text(
                      string(r['name'] ?? r['asset_name'] ?? r['title']),
                      style: const TextStyle(
                        fontSize: 24,
                        fontWeight: FontWeight.w800,
                        color: Colors.white,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      string(r['code'] ?? r['asset_code'] ?? r['number']),
                      style: const TextStyle(
                        color: Color(0xffdce9ff),
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ],
                ),
              ),
              SectionTitle(tr(context, 'Informasi', 'Information')),
              Card(
                child: Column(
                  children: [
                    for (final (i, field) in fields.entries.indexed)
                      if (field.value != null) ...[
                        ListTile(
                          leading: IconTile(icons[i], size: 38),
                          title: Text(
                            field.key,
                            style: const TextStyle(
                              fontSize: 12,
                              color: Corporate.muted,
                            ),
                          ),
                          subtitle: Text(
                            string(field.value),
                            style: const TextStyle(
                              fontWeight: FontWeight.w700,
                              color: Corporate.ink,
                            ),
                          ),
                        ),
                        if (i != fields.length - 1)
                          const Divider(indent: 16, endIndent: 16),
                      ],
                  ],
                ),
              ),
            ],
            if (r['items'] is List) ...[
              SectionTitle(tr(context, 'Item pekerjaan', 'Work items')),
              for (final item in objects(r['items']))
                Card(
                  child: ListTile(
                    leading: const IconTile(Icons.task_alt),
                    title: Text(statusText(context, string(item['status']))),
                    subtitle: Text(string(item['sla_state'])),
                  ),
                ),
            ],
          ],
        ),
      ),
    );
  }
}

class ProfilePage extends StatefulWidget {
  final Session session;
  final VoidCallback onLogout;
  const ProfilePage({super.key, required this.session, required this.onLogout});
  @override
  State<ProfilePage> createState() => _ProfilePageState();
}

class _ProfilePageState extends State<ProfilePage> {
  bool busy = false;
  Object? error;
  Future<void> logout({bool all = false}) async {
    if (busy) return;
    final yes = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        title: Text(
          all
              ? tr(
                  c,
                  'Keluar dari semua perangkat tenant?',
                  'Sign out all tenant devices?',
                )
              : tr(c, 'Keluar?', 'Sign out?'),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(c, false),
            child: Text(tr(c, 'Batal', 'Cancel')),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(c, true),
            child: Text(tr(c, 'Keluar', 'Sign out')),
          ),
        ],
      ),
    );
    if (yes != true || !mounted) return;
    setState(() => busy = true);
    try {
      await widget.session.logout(all: all);
      if (mounted) widget.onLogout();
    } catch (e) {
      if (mounted) {
        if (widget.session.profile == null) {
          widget.onLogout();
        } else {
          setState(() => error = e);
        }
      }
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = object(widget.session.profile!['user']),
        tenant = object(widget.session.profile!['tenant']);
    final subscription = object(widget.session.profile!['subscription']);
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        BluePanel(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const BrandMark(size: 60, inverse: true),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          string(user['name']),
                          style: const TextStyle(
                            fontSize: 22,
                            fontWeight: FontWeight.w800,
                            color: Colors.white,
                          ),
                        ),
                        Text(
                          string(user['email']),
                          style: const TextStyle(color: Color(0xffdce9ff)),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              Text(
                string(tenant['name']),
                style: const TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                '${tr(context, 'Peran', 'Role')}: ${widget.session.role}',
                style: const TextStyle(color: Color(0xffdce9ff)),
              ),
            ],
          ),
        ),
        SectionTitle(tr(context, 'Akun & langganan', 'Account & subscription')),
        Card(
          child: ListTile(
            leading: const IconTile(Icons.workspace_premium_outlined),
            title: Text(tr(context, 'Status langganan', 'Subscription status')),
            subtitle: Text(string(subscription['state'])),
          ),
        ),
        SectionTitle(tr(context, 'Pengaturan', 'Settings')),
        if (error != null)
          ErrorBox(error: error!, onRetry: () => setState(() => error = null)),
        Card(
          child: Column(
            children: [
              ListTile(
                leading: const IconTile(Icons.devices),
                title: Text(tr(context, 'Perangkat aktif', 'Active devices')),
                trailing: const Icon(Icons.chevron_right),
                onTap: busy
                    ? null
                    : () => Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (_) => DevicePage(session: widget.session),
                        ),
                      ),
              ),
              ListTile(
                leading: const IconTile(Icons.build_outlined),
                title: Text(tr(context, 'Perintah kerja', 'Work orders')),
                trailing: const Icon(Icons.chevron_right),
                onTap: busy
                    ? null
                    : () => Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (c) => Scaffold(
                            appBar: AppBar(
                              title: Text(
                                tr(c, 'Perintah kerja', 'Work orders'),
                              ),
                            ),
                            body: RecordList(
                              session: widget.session,
                              kind: 'work-orders',
                            ),
                          ),
                        ),
                      ),
              ),
              ListTile(
                leading: const IconTile(Icons.dns_outlined),
                title: Text(tr(context, 'Alamat server', 'Server address')),
                subtitle: Text(
                  '${widget.session.api.base.origin}\n${tr(context, 'Keluar untuk mengganti server', 'Sign out to change server')}',
                ),
                trailing: const Icon(Icons.chevron_right),
                onTap: busy ? null : () => logout(),
              ),
              ListTile(
                leading: const IconTile(Icons.logout, color: Corporate.red),
                title: Text(tr(context, 'Keluar', 'Sign out')),
                onTap: busy ? null : () => logout(),
              ),
              ListTile(
                leading: const IconTile(
                  Icons.phonelink_erase,
                  color: Corporate.red,
                ),
                title: Text(
                  tr(
                    context,
                    'Keluar semua perangkat tenant',
                    'Sign out all tenant devices',
                  ),
                ),
                onTap: busy ? null : () => logout(all: true),
              ),
            ],
          ),
        ),
        if (busy) const LinearProgressIndicator(),
      ],
    );
  }
}

class DevicePage extends StatefulWidget {
  final Session session;
  const DevicePage({super.key, required this.session});
  @override
  State<DevicePage> createState() => _DevicePageState();
}

class _DevicePageState extends State<DevicePage> {
  List<Json> devices = [];
  Object? error;
  bool busy = false;
  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load() async {
    if (busy) return;
    setState(() {
      busy = true;
      error = null;
    });
    try {
      final r = await widget.session.api.request('GET', '/auth/devices');
      if (mounted) setState(() => devices = objects(r['data']));
    } catch (e) {
      if (mounted) setState(() => error = e);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> revoke(Json d) async {
    if (d['current'] == true || busy) return;
    final yes = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        title: Text(tr(c, 'Cabut perangkat ini?', 'Revoke this device?')),
        content: Text(string(d['device_name'])),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(c, false),
            child: Text(tr(c, 'Batal', 'Cancel')),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(c, true),
            child: Text(tr(c, 'Cabut', 'Revoke')),
          ),
        ],
      ),
    );
    if (yes != true || !mounted) return;
    setState(() => busy = true);
    try {
      await widget.session.api.data('DELETE', '/auth/devices/${id(d['id'])}');
    } catch (e) {
      if (mounted) setState(() => error = e);
      return;
    } finally {
      if (mounted) setState(() => busy = false);
    }
    if (mounted) await load();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: Text(tr(context, 'Perangkat aktif', 'Active devices')),
    ),
    body: ListView(
      padding: const EdgeInsets.all(16),
      children: [
        if (busy) const LinearProgressIndicator(),
        if (error != null) ErrorBox(error: error!, onRetry: load),
        for (final d in devices)
          Card(
            child: ListTile(
              leading: const IconTile(Icons.smartphone),
              title: Text(string(d['device_name'])),
              subtitle: Text(
                d['current'] == true
                    ? tr(context, 'Perangkat ini', 'This device')
                    : string(d['expires_at']),
              ),
              trailing: d['current'] == true
                  ? const Icon(Icons.check_circle)
                  : IconButton(
                      onPressed: busy ? null : () => revoke(d),
                      tooltip: tr(context, 'Cabut', 'Revoke'),
                      icon: const Icon(Icons.remove_circle_outline),
                    ),
            ),
          ),
      ],
    ),
  );
}
