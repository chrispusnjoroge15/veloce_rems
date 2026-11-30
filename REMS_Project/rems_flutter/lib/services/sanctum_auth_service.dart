import 'dart:convert';
import 'dart:io';
import 'package:dio/dio.dart';
import 'package:path_provider/path_provider.dart';
import 'rems_analytics_api.dart';

class SanctumSession {
  const SanctumSession({
    required this.baseUrl,
    required this.token,
    this.tenantId,
    this.userName,
    this.userEmail,
  });

  final String baseUrl;
  final String token;
  final String? tenantId;
  final String? userName;
  final String? userEmail;

  Map toJson() {
    return {
      'baseUrl': baseUrl,
      'token': token,
      'tenantId': tenantId,
      'userName': userName,
      'userEmail': userEmail,
    };
  }

  factory SanctumSession.fromMap(Map json) {
    return SanctumSession(
      baseUrl: (json['baseUrl'] ?? '').toString(),
      token: (json['token'] ?? '').toString(),
      tenantId: json['tenantId']?.toString(),
      userName: json['userName']?.toString(),
      userEmail: json['userEmail']?.toString(),
    );
  }
}

class SanctumAuthService {
  SanctumAuthService({
    this.defaultBaseUrl = 'http://127.0.0.1:8000',
    this.loginPath = '/api/auth/login',
  });

  final String defaultBaseUrl;
  final String loginPath;

  Future _sessionFile() async {
    final dir = await getApplicationSupportDirectory();
    return File('${dir.path}/rems_sanctum_session.json');
  }

  String? _extractToken(Map body) {
    final direct = body['token'] ?? body['plainTextToken'];
    if (direct != null && direct.toString().isNotEmpty) {
      return direct.toString();
    }

    final nested = body['data'];
    if (nested is Map) {
      final nestedToken = nested['token'] ?? nested['plainTextToken'];
      if (nestedToken != null && nestedToken.toString().isNotEmpty) {
        return nestedToken.toString();
      }
    }

    return null;
  }

  Map _extractUser(Map body) {
    if (body['user'] is Map) {
      return body['user'] as Map;
    }

    final nested = body['data'];
    if (nested is Map && nested['user'] is Map) {
      return nested['user'] as Map;
    }

    return {};
  }

  Future login({
    required String email,
    required String password,
    String? baseUrl,
    String? tenantId,
    String deviceName = 'flutter-rems-client',
  }) async {
    final resolvedBase = (baseUrl == null || baseUrl.trim().isEmpty)
        ? defaultBaseUrl
        : baseUrl.trim();

    final dio = Dio(
      BaseOptions(
        baseUrl: resolvedBase,
        connectTimeout: const Duration(seconds: 15),
        receiveTimeout: const Duration(seconds: 20),
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          if (tenantId != null && tenantId.trim().isNotEmpty)
            'X-Tenant': tenantId.trim(),
        },
      ),
    );

    final response = await dio.post(
      loginPath,
      data: {
        'email': email.trim(),
        'password': password,
        'device_name': deviceName,
        if (tenantId != null && tenantId.trim().isNotEmpty)
          'tenant_id': tenantId.trim(),
      },
    );

    final rawData = response.data;
    final body = rawData is Map ? rawData : {};
    final token = _extractToken(body);

    if (token == null || token.isEmpty) {
      throw StateError(
        'Sanctum login succeeded but no token was returned in response.',
      );
    }

    final userMap = _extractUser(body);

    final session = SanctumSession(
      baseUrl: resolvedBase,
      token: token,
      tenantId: (tenantId != null && tenantId.trim().isNotEmpty)
          ? tenantId.trim()
          : body['tenant_id']?.toString(),
      userName: userMap['name']?.toString(),
      userEmail: userMap['email']?.toString() ?? email.trim(),
    );

    await saveSession(session);
    return session;
  }

  Future saveSession(SanctumSession session) async {
    final File file = await _sessionFile();
    await file.writeAsString(jsonEncode(session.toJson()), flush: true);
  }

  Future loadSession() async {
    final File file = await _sessionFile();
    if (!await file.exists()) {
      return null;
    }
    final raw = await file.readAsString();
    if (raw.trim().isEmpty) {
      return null;
    }
    final decoded = jsonDecode(raw);
    if (decoded is! Map) {
      return null;
    }
    final session = SanctumSession.fromMap(decoded);
    return session.token.isEmpty ? null : session;
  }

  Future clearSession() async {
    final File file = await _sessionFile();
    if (await file.exists()) {
      await file.delete();
    }
  }

  RemsAnalyticsApi createAnalyticsClient(SanctumSession session) {
    return RemsAnalyticsApi(
      baseUrl: session.baseUrl,
      bearerToken: session.token,
      tenantId: session.tenantId,
    );
  }
}