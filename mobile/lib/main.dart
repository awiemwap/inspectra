import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'api.dart';
import 'session.dart';
import 'l10n.dart';
import 'home.dart';
import 'field_tools.dart';
import 'theme.dart';
import 'server_settings.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await discardLostCameraResult();
  runApp(const InspectraApp());
}

class InspectraApp extends StatefulWidget {
  const InspectraApp({super.key});
  @override
  State<InspectraApp> createState() => _InspectraAppState();
}

class _InspectraAppState extends State<InspectraApp> {
  final nav = GlobalKey<NavigatorState>();
  Session? session;
  final servers = ServerPreference(
    SecureVault(key: 'inspectra.mobile.server.v1'),
  );
  bool loading = true;
  bool storageBlocked = false;
  Object? restoreError;
  Locale locale = const Locale('id');
  @override
  void initState() {
    super.initState();
    initialize();
  }

  Session bind(Uri base) {
    final api = Api(base);
    final s = Session(api, SecureVault());
    api.onUnauthorized = () async {
      if (!identical(session, s)) return;
      try {
        await s.clear();
      } catch (e) {
        if (identical(session, s)) {
          storageBlocked = true;
          restoreError = const ApiError(0, 'secure_storage_failed');
        }
      }
      if (mounted && identical(session, s)) {
        nav.currentState?.popUntil((r) => r.isFirst);
        setState(() => loading = false);
      }
    };
    return s;
  }

  Future<void> initialize() async {
    try {
      final base = await servers.read();
      if (!mounted) return;
      session = bind(base);
      await restore();
    } catch (e) {
      if (mounted)
        setState(() {
          loading = false;
          storageBlocked = true;
          restoreError = e;
        });
    }
  }

  void openServerSettings() {
    if (session?.profile != null || loading) return;
    nav.currentState?.push(
      MaterialPageRoute(
        builder: (_) => ServerSettingsPage(
          current: session?.api.base,
          onSave: switchServer,
        ),
      ),
    );
  }

  Future<void> switchServer(Uri base) async {
    if (session?.profile != null || loading)
      throw const ApiError(0, 'session_mismatch');
    // Clear old local credentials BEFORE committing the new origin. Never reuse tokens.
    final old = session;
    try {
      if (old == null) {
        await SecureVault().clear();
      } else {
        await old.clear();
      }
      await servers.save(base);
    } catch (_) {
      throw const ApiError(0, 'secure_storage_failed');
    }
    if (!mounted) return;
    old?.api.close();
    setState(() {
      session = bind(base);
      loading = false;
      storageBlocked = false;
      restoreError = null;
    });
  }

  Future<void> restore() async {
    if (session == null) return;
    if (mounted)
      setState(() {
        loading = true;
        restoreError = null;
      });
    try {
      await session!.restore();
      storageBlocked = false;
    } catch (e) {
      storageBlocked = true;
      restoreError = e;
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  void changed() {
    if (mounted) setState(() {});
  }

  Future<void> forget() async {
    try {
      await session!.clear();
      if (mounted)
        setState(() {
          storageBlocked = false;
          restoreError = null;
        });
    } catch (_) {
      if (mounted)
        setState(() {
          storageBlocked = true;
          restoreError = const ApiError(0, 'secure_storage_failed');
        });
    }
  }

  @override
  void dispose() {
    session?.api.close();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => MaterialApp(
    navigatorKey: nav,
    debugShowCheckedModeBanner: false,
    title: 'INSPECTRA',
    locale: locale,
    supportedLocales: const [Locale('id'), Locale('en')],
    localizationsDelegates: GlobalMaterialLocalizations.delegates,
    theme: corporateTheme(),
    home: Builder(
      builder: (c) {
        void flip() => setState(
          () => locale = Locale(locale.languageCode == 'id' ? 'en' : 'id'),
        );
        if (loading)
          return const Scaffold(
            body: Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  BrandMark(size: 72),
                  SizedBox(height: 22),
                  Text(
                    'INSPECTRA',
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      fontSize: 22,
                      color: Corporate.navy,
                    ),
                  ),
                  SizedBox(height: 24),
                  CircularProgressIndicator(),
                ],
              ),
            ),
          );
        if (session == null || storageBlocked) {
          return Scaffold(
            appBar: AppBar(
              title: const Text('INSPECTRA'),
              actions: [
                TextButton(
                  onPressed: flip,
                  style: TextButton.styleFrom(foregroundColor: Colors.white),
                  child: Text(locale.languageCode == 'id' ? 'EN' : 'ID'),
                ),
              ],
            ),
            body: SafeArea(
              child: Center(
                child: SingleChildScrollView(
                  padding: const EdgeInsets.all(22),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Center(child: BrandMark(size: 64)),
                      const SizedBox(height: 16),
                      Text(
                        tr(
                          c,
                          'Sesi perlu diperiksa',
                          'Session needs attention',
                        ),
                        style: Theme.of(c).textTheme.headlineSmall,
                        textAlign: TextAlign.center,
                      ),
                      const SizedBox(height: 12),
                      ErrorNotice(
                        restoreError == null
                            ? tr(
                                c,
                                'Sesi tidak dapat diverifikasi.',
                                'Session could not be verified.',
                              )
                            : message(c, restoreError!),
                        code: restoreError == null
                            ? null
                            : diagnosticCode(restoreError!),
                      ),
                      if (session != null) ...[
                        const SizedBox(height: 12),
                        FilledButton.icon(
                          onPressed: restore,
                          icon: const Icon(Icons.refresh),
                          label: Text(tr(c, 'Coba lagi', 'Retry')),
                        ),
                        OutlinedButton(
                          onPressed: () async {
                            final yes = await showDialog<bool>(
                              context: c,
                              builder: (d) => AlertDialog(
                                title: Text(
                                  tr(
                                    d,
                                    'Hapus sesi lokal?',
                                    'Forget local session?',
                                  ),
                                ),
                                content: Text(
                                  tr(
                                    d,
                                    'Token server mungkin masih aktif. Cabut perangkat dari perangkat lain atau administrator.',
                                    'Server token may remain active. Revoke it from another device or ask an administrator.',
                                  ),
                                ),
                                actions: [
                                  TextButton(
                                    onPressed: () => Navigator.pop(d, false),
                                    child: Text(tr(d, 'Batal', 'Cancel')),
                                  ),
                                  FilledButton(
                                    onPressed: () => Navigator.pop(d, true),
                                    child: Text(tr(d, 'Hapus', 'Forget')),
                                  ),
                                ],
                              ),
                            );
                            if (yes == true) await forget();
                          },
                          child: Text(
                            tr(c, 'Lupakan sesi lokal', 'Forget local session'),
                          ),
                        ),
                      ],
                      if (session == null)
                        FilledButton.icon(
                          onPressed: () async {
                            setState(() => loading = true);
                            await initialize();
                          },
                          icon: const Icon(Icons.refresh),
                          label: Text(tr(c, 'Coba lagi', 'Retry')),
                        ),
                      const SizedBox(height: 12),
                      OutlinedButton.icon(
                        onPressed: openServerSettings,
                        icon: const Icon(Icons.dns_outlined),
                        label: Text(
                          tr(c, 'Pengaturan server', 'Server settings'),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          );
        }
        if (session!.profile == null)
          return LoginPage(
            key: ValueKey(session!.api.base.toString()),
            session: session!,
            onLogin: changed,
            onLanguage: flip,
            onServerSettings: openServerSettings,
          );
        return HomePage(
          key: ValueKey(
            '${session!.tenant}:${object(session!.profile!['user'])['id']}',
          ),
          session: session!,
          onLogout: changed,
          onLanguage: flip,
        );
      },
    ),
  );
}

class LoginPage extends StatefulWidget {
  final Session session;
  final VoidCallback onLogin, onLanguage;
  final VoidCallback? onServerSettings;
  const LoginPage({
    super.key,
    required this.session,
    required this.onLogin,
    required this.onLanguage,
    this.onServerSettings,
  });
  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  final form = GlobalKey<FormState>();
  final email = TextEditingController(),
      password = TextEditingController(),
      device = TextEditingController(text: 'INSPECTRA Android'),
      manualTenant = TextEditingController();
  bool busy = false, obscure = true, testing = false, manualSelection = false;
  bool? connected;
  Object? error, connectionError;
  List<Json> tenants = [];
  String? selection;
  Future<void> submit() async {
    if (busy || testing || form.currentState?.validate() != true) return;
    FocusScope.of(context).unfocus();
    setState(() {
      busy = true;
      error = null;
    });
    try {
      final target = manualSelection ? id(manualTenant.text.trim()) : selection;
      await widget.session.login(
        email.text.trim(),
        password.text,
        device.text.trim(),
        tenant: target,
      );
      password.clear();
      if (mounted) widget.onLogin();
    } on ApiError catch (e) {
      if (!mounted) return;
      if (e.code == 'tenant_selection_required') {
        try {
          final options = e.details['tenants'];
          setState(() {
            tenants = options is List ? objects(options) : [];
            manualSelection = tenants.isEmpty;
            selection = null;
            error = null;
          });
        } catch (_) {
          setState(() => error = const ApiError(0, 'invalid_response'));
        }
      } else {
        setState(() => error = e);
        password.clear();
      }
    } catch (e) {
      if (mounted) setState(() => error = e);
      password.clear();
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> testConnection() async {
    if (busy || testing) return;
    setState(() {
      testing = true;
      connected = null;
      connectionError = null;
    });
    try {
      await widget.session.api.probe();
      if (mounted) setState(() => connected = true);
    } catch (e) {
      if (mounted)
        setState(() {
          connected = false;
          connectionError = e;
        });
    } finally {
      if (mounted) setState(() => testing = false);
    }
  }

  void resetTenants() {
    if (tenants.isNotEmpty || manualSelection)
      setState(() {
        tenants = [];
        selection = null;
        manualSelection = false;
        manualTenant.clear();
      });
  }

  @override
  void dispose() {
    email.dispose();
    password.dispose();
    device.dispose();
    manualTenant.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: Corporate.navy,
    appBar: AppBar(
      backgroundColor: Corporate.navy,
      actions: [
        Padding(
          padding: const EdgeInsets.only(right: 8),
          child: TextButton.icon(
            onPressed: widget.onLanguage,
            style: TextButton.styleFrom(foregroundColor: Colors.white),
            icon: const Icon(Icons.language, size: 18),
            label: Text(tr(context, 'EN', 'ID')),
          ),
        ),
      ],
    ),
    body: SafeArea(
      child: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(18, 8, 18, 22),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 480),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                BluePanel(
                  padding: const EdgeInsets.fromLTRB(22, 24, 22, 28),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const BrandMark(size: 64, inverse: true),
                      const SizedBox(height: 16),
                      const Text(
                        'INSPECTRA',
                        style: TextStyle(
                          fontSize: 30,
                          letterSpacing: .6,
                          fontWeight: FontWeight.w900,
                          color: Colors.white,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        tr(
                          context,
                          'Inspeksi & keselamatan aset',
                          'Asset inspection & safety',
                        ),
                        style: const TextStyle(
                          color: Color(0xffdeebff),
                          fontSize: 15,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 14),
                Container(
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(22),
                  ),
                  padding: const EdgeInsets.all(20),
                  child: Form(
                    key: form,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Text(
                          tr(context, 'Selamat datang', 'Welcome back'),
                          style: const TextStyle(
                            fontSize: 23,
                            fontWeight: FontWeight.w800,
                            color: Corporate.ink,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          tr(
                            context,
                            'Masuk dengan akun INSPECTRA Anda.',
                            'Sign in with your INSPECTRA account.',
                          ),
                          style: const TextStyle(color: Corporate.muted),
                        ),
                        const SizedBox(height: 20),
                        TextFormField(
                          controller: email,
                          enabled: !busy,
                          onChanged: (_) => resetTenants(),
                          keyboardType: TextInputType.emailAddress,
                          autocorrect: false,
                          textInputAction: TextInputAction.next,
                          validator: (s) =>
                              s == null ||
                                  s.trim().isEmpty ||
                                  !s.contains('@') ||
                                  s.trim().length > 254
                              ? tr(
                                  context,
                                  'Masukkan email yang valid.',
                                  'Enter a valid email.',
                                )
                              : null,
                          decoration: InputDecoration(
                            labelText: tr(context, 'Email', 'Email'),
                            prefixIcon: const Icon(Icons.mail_outline),
                          ),
                        ),
                        const SizedBox(height: 12),
                        TextFormField(
                          controller: password,
                          enabled: !busy,
                          obscureText: obscure,
                          autocorrect: false,
                          enableSuggestions: false,
                          textInputAction: TextInputAction.done,
                          onFieldSubmitted: (_) => submit(),
                          validator: (s) =>
                              s == null ||
                                  s.isEmpty ||
                                  utf8.encode(s).length > 72
                              ? tr(
                                  context,
                                  'Masukkan kata sandi (maksimal 72 byte).',
                                  'Enter your password (up to 72 bytes).',
                                )
                              : null,
                          decoration: InputDecoration(
                            labelText: tr(context, 'Kata sandi', 'Password'),
                            prefixIcon: const Icon(Icons.lock_outline),
                            suffixIcon: IconButton(
                              onPressed: () =>
                                  setState(() => obscure = !obscure),
                              tooltip: tr(
                                context,
                                'Tampilkan/sembunyikan',
                                'Show/hide',
                              ),
                              icon: Icon(
                                obscure
                                    ? Icons.visibility_outlined
                                    : Icons.visibility_off_outlined,
                              ),
                            ),
                          ),
                        ),
                        if (tenants.isNotEmpty) ...[
                          const SizedBox(height: 12),
                          Text(
                            tr(
                              context,
                              'Pilih organisasi untuk melanjutkan.',
                              'Choose an organization to continue.',
                            ),
                            style: const TextStyle(
                              color: Corporate.blue,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          const SizedBox(height: 8),
                          DropdownButtonFormField<String>(
                            decoration: InputDecoration(
                              labelText: tr(
                                context,
                                'Organisasi',
                                'Organization',
                              ),
                              prefixIcon: const Icon(Icons.business_outlined),
                            ),
                            initialValue: selection,
                            items: tenants
                                .map(
                                  (t) => DropdownMenuItem(
                                    value: id(t['id']),
                                    child: Text(
                                      string(t['name']),
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                  ),
                                )
                                .toList(),
                            validator: (v) => v == null
                                ? tr(
                                    context,
                                    'Pilih organisasi.',
                                    'Choose an organization.',
                                  )
                                : null,
                            onChanged: busy
                                ? null
                                : (v) => setState(() => selection = v),
                            isExpanded: true,
                          ),
                        ],
                        if (manualSelection) ...[
                          const SizedBox(height: 12),
                          Text(
                            tr(
                              context,
                              'Masukkan ID tenant yang diberikan administrator.',
                              'Enter the tenant ID provided by the administrator.',
                            ),
                            style: const TextStyle(
                              color: Corporate.blue,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          const SizedBox(height: 8),
                          TextFormField(
                            controller: manualTenant,
                            enabled: !busy,
                            autocorrect: false,
                            decoration: InputDecoration(
                              labelText: tr(context, 'ID tenant', 'Tenant ID'),
                              prefixIcon: const Icon(Icons.business_outlined),
                            ),
                            validator: (v) {
                              try {
                                id(v?.trim());
                                return null;
                              } catch (_) {
                                return tr(
                                  context,
                                  'Masukkan ID tenant yang valid dari administrator.',
                                  'Enter a valid tenant ID from the administrator.',
                                );
                              }
                            },
                          ),
                        ],
                        const SizedBox(height: 12),
                        TextFormField(
                          controller: device,
                          enabled: !busy,
                          maxLength: 80,
                          validator: (s) =>
                              s == null ||
                                  s.trim().isEmpty ||
                                  s.trim().length > 80
                              ? tr(
                                  context,
                                  'Nama perangkat diperlukan.',
                                  'Device name is required.',
                                )
                              : null,
                          decoration: InputDecoration(
                            labelText: tr(
                              context,
                              'Nama perangkat',
                              'Device name',
                            ),
                            prefixIcon: const Icon(Icons.smartphone_outlined),
                            counterText: '',
                          ),
                        ),
                        if (error != null) ...[
                          const SizedBox(height: 14),
                          ErrorNotice(
                            message(context, error!),
                            code: diagnosticCode(error!),
                          ),
                        ],
                        const SizedBox(height: 18),
                        FilledButton.icon(
                          onPressed: busy || testing ? null : submit,
                          icon: busy
                              ? const SizedBox(
                                  width: 18,
                                  height: 18,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                  ),
                                )
                              : const Icon(Icons.login),
                          label: Text(
                            busy
                                ? tr(
                                    context,
                                    'Memeriksa akun…',
                                    'Checking account…',
                                  )
                                : tr(context, 'Masuk', 'Sign in'),
                          ),
                        ),
                        const SizedBox(height: 18),
                        const Divider(),
                        const SizedBox(height: 12),
                        Row(
                          children: [
                            const Icon(
                              Icons.dns_outlined,
                              color: Corporate.blue,
                              size: 18,
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                widget.session.api.base.authority,
                                style: const TextStyle(
                                  fontWeight: FontWeight.w600,
                                  fontSize: 12,
                                  color: Corporate.muted,
                                ),
                              ),
                            ),
                            if (connected == true)
                              const Icon(
                                Icons.check_circle,
                                color: Corporate.green,
                                size: 19,
                              ),
                          ],
                        ),
                        TextButton.icon(
                          onPressed: busy || testing ? null : testConnection,
                          icon: testing
                              ? const SizedBox(
                                  width: 16,
                                  height: 16,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                  ),
                                )
                              : const Icon(Icons.wifi_tethering, size: 18),
                          label: Text(
                            testing
                                ? tr(
                                    context,
                                    'Memeriksa server…',
                                    'Checking server…',
                                  )
                                : tr(
                                    context,
                                    'Uji koneksi server',
                                    'Test server connection',
                                  ),
                          ),
                        ),
                        if (connected == true)
                          Text(
                            tr(
                              context,
                              'Server API terjangkau. Login masih diperlukan.',
                              'API is reachable. Sign-in is still required.',
                            ),
                            style: const TextStyle(
                              color: Corporate.green,
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        if (connectionError != null)
                          ErrorNotice(
                            message(context, connectionError!),
                            code: diagnosticCode(connectionError!),
                          ),
                        if (widget.onServerSettings != null)
                          OutlinedButton.icon(
                            onPressed: busy || testing
                                ? null
                                : widget.onServerSettings,
                            icon: const Icon(Icons.settings_outlined),
                            label: Text(
                              tr(
                                context,
                                'Pengaturan server',
                                'Server settings',
                              ),
                            ),
                          ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 18),
                Text(
                  'INSPECTRA • v0.15.2',
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    color: Color(0xffd6e5fa),
                    fontSize: 12,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    ),
  );
}
