import 'dart:async';
import 'dart:convert';
import 'dart:math';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

typedef Json = Map<String, dynamic>;

const productionApiBase = 'https://inspect.patroliqr.id/api/v1';

Json object(dynamic value) {
  if (value is! Map) throw const ApiError(0, 'invalid_response');
  return Map<String, dynamic>.from(value);
}

List<Json> objects(dynamic value) {
  if (value is! List) throw const ApiError(0, 'invalid_response');
  return value.map(object).toList();
}

String string(dynamic v) => v?.toString() ?? '';
final _ulid = RegExp(r'^[0-7][0-9A-HJKMNP-TV-Z]{25}$', caseSensitive: false);
String id(dynamic v) {
  final s = string(v);
  if (!_ulid.hasMatch(s)) throw const ApiError(0, 'invalid_response');
  return s;
}

class ApiError implements Exception {
  final int status;
  final String code;
  final Json details;
  const ApiError(this.status, this.code, [this.details = const {}]);
  bool get uncertain =>
      status == 0 || status == 408 || status == 429 || status >= 500;
  // No raw body, URL, bearer, GPS, or evidence in exceptions/logs.
  @override
  String toString() => 'ApiError($status, $code)';
}

bool _privateHost(String h) {
  if (h == 'localhost' || h == '::1') return true;
  final parts = h.split('.');
  if (parts.length != 4) return false;
  final p = parts.map(int.tryParse).toList();
  if (p.any((x) => x == null || x < 0 || x > 255)) return false;
  return p[0] == 10 ||
      p[0] == 127 ||
      (p[0] == 192 && p[1] == 168) ||
      (p[0] == 172 && p[1]! >= 16 && p[1]! <= 31);
}

Uri validatedBase(String input, {bool allowDebugHttp = false}) {
  final u = Uri.tryParse(input.trim());
  if (u == null ||
      !u.hasAuthority ||
      u.host.isEmpty ||
      u.userInfo.isNotEmpty ||
      u.hasQuery ||
      u.hasFragment ||
      u.path != '/api/v1' ||
      !(u.scheme == 'https' ||
          (allowDebugHttp && u.scheme == 'http' && _privateHost(u.host)))) {
    throw const ApiError(0, 'invalid_base');
  }
  return u;
}

/// Build default for first install or explicit reset. Runtime edits are HTTPS only.
Uri configuredApiBase() => validatedBase(
  const String.fromEnvironment(
    'INSPECTRA_API_BASE',
    defaultValue: productionApiBase,
  ),
  allowDebugHttp:
      kDebugMode && const bool.fromEnvironment('INSPECTRA_ALLOW_DEV_HTTP'),
);

String operationId() {
  final random = Random.secure();
  final b = List<int>.generate(16, (_) => random.nextInt(256));
  b[6] = (b[6] & 0x0f) | 0x40;
  b[8] = (b[8] & 0x3f) | 0x80;
  final h = b.map((v) => v.toRadixString(16).padLeft(2, '0')).join();
  return '${h.substring(0, 8)}-${h.substring(8, 12)}-${h.substring(12, 16)}-${h.substring(16, 20)}-${h.substring(20)}';
}

bool validQr(String qr, Uri base) {
  if (qr.length > 512) return false;
  if (RegExp(r'^inspectra:v1:[a-f0-9]{64}$').hasMatch(qr)) return true;
  final prefix = '${base.origin}/asset-qr/';
  if (!qr.startsWith(prefix)) return false;
  final parts = qr.substring(prefix.length).split('/');
  return parts.length == 2 &&
      _ulid.hasMatch(parts[0]) &&
      RegExp(r'^[a-f0-9]{64}$').hasMatch(parts[1]);
}

/// Immutable, in-memory, exact request replay after uncertain delivery.
class Mutation {
  final String method;
  final String path;
  final String encoded;
  Mutation(this.method, this.path, Json values)
    : encoded = jsonEncode({...values, 'operation_id': operationId()});
}

class Api {
  final Uri base;
  final http.Client _client;
  String? token;
  Future<void> Function()? onUnauthorized;
  Api(this.base, {http.Client? client}) : _client = client ?? http.Client();
  factory Api.configured() => Api(configuredApiBase());

  Future<Json> request(
    String method,
    String path, {
    Json? body,
    String? encoded,
    bool authenticated = true,
    Map<String, String>? query,
    bool invalidateOnUnauthorized = true,
  }) async {
    // All paths are composed from fixed endpoint names and validated IDs.
    if (!path.startsWith('/') ||
        path.startsWith('//') ||
        path.contains('..') ||
        path.contains('?') ||
        path.contains('#')) {
      throw const ApiError(0, 'invalid_path');
    }
    final uri = base.replace(path: base.path + path, queryParameters: query);
    final req = http.Request(method, uri)
      ..followRedirects = false
      ..headers['Accept'] = 'application/json';
    final requestToken = authenticated ? token : null;
    if (authenticated) {
      final bearer = requestToken;
      if (bearer == null) throw const ApiError(401, 'unauthenticated');
      req.headers['Authorization'] = 'Bearer $bearer';
    }
    if (body != null || encoded != null) {
      req.headers['Content-Type'] = 'application/json';
      req.body = encoded ?? jsonEncode(body);
    }
    http.Response r;
    try {
      r = await (() async {
        final streamed = await _client.send(req);
        return http.Response.fromStream(streamed);
      })().timeout(const Duration(seconds: 35));
    } on TimeoutException {
      throw const ApiError(0, 'timeout');
    } catch (_) {
      throw const ApiError(0, 'network');
    }
    if (authenticated && token != requestToken) {
      throw const ApiError(401, 'session_changed');
    }
    if (r.statusCode == 401 &&
        authenticated &&
        invalidateOnUnauthorized &&
        onUnauthorized != null) {
      await onUnauthorized!();
    }
    if (r.statusCode >= 300 && r.statusCode < 400) {
      throw const ApiError(0, 'redirect_blocked');
    }
    dynamic parsed;
    try {
      parsed = jsonDecode(utf8.decode(r.bodyBytes));
    } catch (_) {
      throw ApiError(
        r.statusCode >= 200 && r.statusCode < 300 ? 0 : r.statusCode,
        'invalid_response',
      );
    }
    if (r.statusCode < 200 || r.statusCode >= 300) {
      final err = parsed is Map && parsed['error'] is Map
          ? object(parsed['error'])
          : const <String, dynamic>{};
      throw ApiError(
        r.statusCode,
        string(err['code']).isEmpty ? 'request_failed' : string(err['code']),
        err['details'] is Map ? object(err['details']) : const {},
      );
    }
    return object(parsed);
  }

  /// A single anonymous request: proves the API route responds and still requires auth.
  /// Never includes a password, bearer or tenant identifier.
  Future<void> probe() async {
    try {
      await request('GET', '/me', authenticated: false);
    } on ApiError catch (e) {
      if (e.status == 401 && e.code == 'unauthenticated') return;
      rethrow;
    }
    throw const ApiError(0, 'unexpected_public_me');
  }

  Future<Json> data(
    String method,
    String path, {
    Json? body,
    bool authenticated = true,
    bool invalidateOnUnauthorized = true,
  }) async => object(
    (await request(
      method,
      path,
      body: body,
      authenticated: authenticated,
      invalidateOnUnauthorized: invalidateOnUnauthorized,
    ))['data'],
  );
  Future<Json> mutate(Mutation mutation) async => object(
    (await request(
      mutation.method,
      mutation.path,
      encoded: mutation.encoded,
    ))['data'],
  );
  void close() => _client.close();
}
