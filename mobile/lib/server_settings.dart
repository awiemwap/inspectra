import 'package:flutter/material.dart';
import 'api.dart';
import 'session.dart';
import 'l10n.dart';
import 'theme.dart';

/// Accept a hostname, HTTPS origin or exact API base. No arbitrary paths, credentials,
/// query/fragment, cleartext, redirects or invalid/trailing-dot hostnames.
Uri runtimeApiBase(String input) {
  final value = input.trim();
  if (value.isEmpty || value.length > 200 || RegExp(r'\s').hasMatch(value)) {
    throw const ApiError(0, 'invalid_base');
  }
  final text = value.contains('://') ? value : 'https://$value';
  final u = Uri.tryParse(text);
  if (u == null ||
      u.scheme != 'https' ||
      !u.hasAuthority ||
      u.authority.contains('@') ||
      u.hasQuery ||
      u.hasFragment ||
      !const ['', '/', '/api/v1', '/api/v1/'].contains(u.path) ||
      u.port < 1 ||
      u.port > 65535) {
    throw const ApiError(0, 'invalid_base');
  }
  final labels = u.host.split('.');
  final label = RegExp(r'^[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?$');
  if (labels.length < 2 ||
      u.host.length > 253 ||
      labels.any((part) => !label.hasMatch(part))) {
    throw const ApiError(0, 'invalid_base');
  }
  return validatedBase(u.replace(path: '/api/v1').toString());
}

class ServerPreference {
  final Vault storage;
  final Uri Function() defaultBase;
  ServerPreference(this.storage, {this.defaultBase = configuredApiBase});
  Future<Uri> read() async {
    final value = await storage.read();
    if (value == null) return defaultBase();
    // Never silently switch origins on a damaged stored configuration.
    return runtimeApiBase(value);
  }

  Future<void> save(Uri base) =>
      storage.write(runtimeApiBase(base.toString()).toString());
}

Future<void> probeServer(Uri base) async {
  final api = Api(base);
  try {
    await api.probe();
  } finally {
    api.close();
  }
}

class ServerSettingsPage extends StatefulWidget {
  final Uri? current;
  final Future<void> Function(Uri) onSave;
  final Future<void> Function(Uri) probe;
  const ServerSettingsPage({
    super.key,
    required this.current,
    required this.onSave,
    this.probe = probeServer,
  });
  @override
  State<ServerSettingsPage> createState() => _ServerSettingsPageState();
}

class _ServerSettingsPageState extends State<ServerSettingsPage> {
  late final TextEditingController address = TextEditingController(
    text: widget.current?.origin ?? Uri.parse(productionApiBase).origin,
  );
  bool busy = false;
  Uri? verified;
  Object? error;
  Uri candidate() => runtimeApiBase(address.text);
  Future<void> check() async {
    if (busy) return;
    setState(() {
      busy = true;
      error = null;
      verified = null;
    });
    try {
      final base = candidate();
      await widget.probe(base);
      if (mounted) setState(() => verified = base);
    } catch (e) {
      if (mounted) setState(() => error = e);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> save() async {
    if (busy || verified == null) return;
    setState(() {
      busy = true;
      error = null;
    });
    try {
      final base = candidate();
      if (base != verified) throw const ApiError(0, 'invalid_base');
      final confirm = await showDialog<bool>(
        context: context,
        builder: (c) => AlertDialog(
          title: Text(tr(c, 'Gunakan server ini?', 'Use this server?')),
          content: Text(
            '${base.origin}\n\n${tr(c, 'Sesi lokal lama akan dihapus. Pastikan alamat ini diberikan oleh administrator Anda. Masuk kembali pada server baru. Token server lama yang belum dicabut mungkin masih aktif.', 'The old local session will be cleared. Verify this address with your administrator. Sign in again on the new server. Any unrevoked old server token may remain active.')}',
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(c, false),
              child: Text(tr(c, 'Batal', 'Cancel')),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(c, true),
              child: Text(tr(c, 'Gunakan', 'Use')),
            ),
          ],
        ),
      );
      if (confirm != true || !mounted) return;
      await widget.onSave(base);
      if (mounted) Navigator.pop(context, true);
    } catch (e) {
      if (mounted) setState(() => error = e);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  void dispose() {
    address.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: Text(tr(context, 'Pengaturan server', 'Server settings')),
    ),
    body: SafeArea(
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          BluePanel(
            child: Row(
              children: [
                const Icon(Icons.dns_outlined, color: Colors.white, size: 38),
                const SizedBox(width: 16),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        tr(context, 'Alamat INSPECTRA', 'INSPECTRA address'),
                        style: const TextStyle(
                          fontSize: 22,
                          fontWeight: FontWeight.w800,
                          color: Colors.white,
                        ),
                      ),
                      Text(
                        tr(
                          context,
                          'Ganti server tanpa memasang ulang aplikasi.',
                          'Change servers without reinstalling the app.',
                        ),
                        style: const TextStyle(color: Colors.white70),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          TextField(
            controller: address,
            enabled: !busy,
            keyboardType: TextInputType.url,
            autocorrect: false,
            enableSuggestions: false,
            onChanged: (_) => setState(() {
              verified = null;
              error = null;
            }),
            decoration: InputDecoration(
              labelText: tr(
                context,
                'Domain server HTTPS',
                'HTTPS server domain',
              ),
              prefixIcon: const Icon(Icons.language),
              hintText: 'inspect.patroliqr.id',
            ),
          ),
          const SizedBox(height: 10),
          Text(
            tr(
              context,
              'Gunakan hanya domain HTTPS resmi dari administrator. /api/v1 ditambahkan otomatis. Uji koneksi tidak mengirim kredensial.',
              'Use only the administrator-approved HTTPS domain. /api/v1 is added automatically. The probe sends no credentials.',
            ),
            style: const TextStyle(color: Corporate.muted),
          ),
          TextButton.icon(
            onPressed: busy
                ? null
                : () {
                    address.text = Uri.parse(productionApiBase).origin;
                    setState(() {
                      verified = null;
                      error = null;
                    });
                  },
            icon: const Icon(Icons.restart_alt),
            label: Text(
              tr(
                context,
                'Gunakan domain produksi bawaan',
                'Use default production domain',
              ),
            ),
          ),
          if (busy) const LinearProgressIndicator(),
          if (error != null) ...[
            const SizedBox(height: 12),
            ErrorNotice(message(context, error!), code: diagnosticCode(error!)),
          ],
          if (verified != null) ...[
            const SizedBox(height: 12),
            StatusPill(
              tr(
                context,
                'API merespons tanpa autentikasi',
                'API responds without authentication',
              ),
              color: Corporate.green,
              icon: Icons.check_circle_outline,
            ),
          ],
          const SizedBox(height: 14),
          OutlinedButton.icon(
            onPressed: busy ? null : check,
            icon: const Icon(Icons.wifi_tethering),
            label: Text(tr(context, 'Uji koneksi', 'Test connection')),
          ),
          const SizedBox(height: 10),
          FilledButton.icon(
            key: const ValueKey('save-server'),
            onPressed: busy || verified == null ? null : save,
            icon: const Icon(Icons.save_outlined),
            label: Text(
              tr(context, 'Simpan alamat server', 'Save server address'),
            ),
          ),
        ],
      ),
    ),
  );
}
