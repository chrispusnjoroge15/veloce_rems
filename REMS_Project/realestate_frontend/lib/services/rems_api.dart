import 'dart:convert';
import 'dart:typed_data';
import 'package:http/http.dart' as http;
import 'rems_session.dart';

class ApiException implements Exception {
  final String message;
  final int? statusCode;
  ApiException(this.message, {this.statusCode});

  @override
  String toString() => statusCode != null ? 'HTTP $statusCode: $message' : message;
}

class RemsApi {
  final RemsSession session;
  final http.Client _client;

  RemsApi({RemsSession? session, http.Client? client})
      : session = session ?? remsSession,
        _client = client ?? http.Client();

  Map<String, String> headers({String accept = 'application/json', bool jsonBody = false}) {
    final map = <String, String>{'Accept': accept};
    if (jsonBody) map['Content-Type'] = 'application/json';
    if (session.token.isNotEmpty) map['Authorization'] = 'Bearer ${session.token}';
    if (session.tenantId.isNotEmpty) map['X-Tenant'] = session.tenantId;
    return map;
  }

  Uri uri(String path, [Map<String, String>? query]) {
    final cleanPath = path.startsWith('/') ? path : '/$path';
    final base = Uri.parse('${session.baseUrl}$cleanPath');
    if (query == null || query.isEmpty) return base;
    return base.replace(queryParameters: {...base.queryParameters, ...query});
  }

  Future<dynamic> getJson(String path, {Map<String, String>? query}) async {
    final res = await _client.get(uri(path, query), headers: headers());
    return _decodeJsonResponse(res);
  }

  Future<dynamic> postJson(String path, Map<String, dynamic> body) async {
    final res = await _client.post(uri(path), headers: headers(jsonBody: true), body: jsonEncode(body));
    return _decodeJsonResponse(res);
  }

  Future<dynamic> putJson(String path, Map<String, dynamic> body) async {
    final res = await _client.put(uri(path), headers: headers(jsonBody: true), body: jsonEncode(body));
    return _decodeJsonResponse(res);
  }

  Future<void> deletePath(String path) async {
    final res = await _client.delete(uri(path), headers: headers());
    if (res.statusCode < 200 || res.statusCode >= 300) {
      throw ApiException(_extractError(res.body), statusCode: res.statusCode);
    }
  }

  Future<Uint8List> getBytes(String path, {Map<String, String>? query, String accept = '*/*'}) async {
    final res = await _client.get(uri(path, query), headers: headers(accept: accept));
    if (res.statusCode < 200 || res.statusCode >= 300) {
      throw ApiException(_extractError(res.body), statusCode: res.statusCode);
    }
    return res.bodyBytes;
  }

  dynamic _decodeJsonResponse(http.Response res) {
    if (res.statusCode < 200 || res.statusCode >= 300) {
      throw ApiException(_extractError(res.body), statusCode: res.statusCode);
    }
    if (res.body.trim().isEmpty) return <String, dynamic>{};
    return jsonDecode(res.body);
  }

  String _extractError(String body) {
    if (body.trim().isEmpty) return 'Empty error response from server.';
    try {
      final decoded = jsonDecode(body);
      if (decoded is Map<String, dynamic>) {
        if (decoded['message'] != null) return decoded['message'].toString();
        if (decoded['error'] != null) return decoded['error'].toString();
      }
    } catch (_) {}
    return body.length > 200 ? '${body.substring(0, 200)}...' : body;
  }

  static double parseDouble(dynamic value, [double fallback = 0.0]) {
    if (value == null) return fallback;
    if (value is num) return value.toDouble();
    return double.tryParse(value.toString().replaceAll(',', '').trim()) ?? fallback;
  }

  static int parseInt(dynamic value, [int fallback = 0]) {
    if (value == null) return fallback;
    if (value is int) return value;
    if (value is num) return value.toInt();
    return int.tryParse(value.toString().trim()) ?? fallback;
  }

  static String formatKes(num amount) {
    final fixed = amount.toStringAsFixed(2);
    final parts = fixed.split('.');
    final whole = parts[0];
    final dec = parts[1];
    final neg = whole.startsWith('-');
    final digits = neg ? whole.substring(1) : whole;
    final buf = StringBuffer();
    for (var i = 0; i < digits.length; i++) {
      if (i > 0 && (digits.length - i) % 3 == 0) buf.write(',');
      buf.write(digits[i]);
    }
    return 'KES ${neg ? '-' : ''}$buf.$dec';
  }

  static Map<String, dynamic> asMap(dynamic value) {
    if (value is Map<String, dynamic>) return value;
    if (value is Map) return value.map((k, v) => MapEntry(k.toString(), v));
    return <String, dynamic>{};
  }

  static List asMapList(dynamic value) {
    if (value is! List) return const [];
    return value.map((item) => asMap(item)).toList();
  }
  Future<dynamic> patchJson(String path, Map<String, dynamic> body) async {
    return putJson(path, body);
  }

  Future<dynamic> deleteJson(String path) async {
    final res = await _client.delete(uri(path), headers: headers());
    return _decodeJsonResponse(res);
  }
}
