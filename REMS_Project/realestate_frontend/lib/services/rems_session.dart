import 'package:material_ui/material_ui.dart';

class RemsSession extends ChangeNotifier {
  String baseUrl;
  String token;
  String tenantId;
  String userName;
  String userEmail;
  bool isOfflineDemo;

  RemsSession({
    this.baseUrl = 'http://127.0.0.1:8000',
    this.token = '',
    this.tenantId = '',
    this.userName = '',
    this.userEmail = '',
    this.isOfflineDemo = false,
  });

  bool get isAuthenticated => token.isNotEmpty || isOfflineDemo;

  void setSession({
    required String baseUrl,
    required String token,
    required String tenantId,
    required String userName,
    required String userEmail,
    bool isOfflineDemo = false,
  }) {
    this.baseUrl = _normalizeBaseUrl(baseUrl);
    this.token = token;
    this.tenantId = tenantId;
    this.userName = userName;
    this.userEmail = userEmail;
    this.isOfflineDemo = isOfflineDemo;
    notifyListeners();
  }

  void updateBaseUrl(String url) {
    baseUrl = _normalizeBaseUrl(url);
    notifyListeners();
  }

  void clear() {
    token = '';
    tenantId = '';
    userName = '';
    userEmail = '';
    isOfflineDemo = false;
    notifyListeners();
  }

  static String _normalizeBaseUrl(String raw) {
    final trimmed = raw.trim();
    if (trimmed.isEmpty) return 'http://127.0.0.1:8000';
    return trimmed.endsWith('/') ? trimmed.substring(0, trimmed.length - 1) : trimmed;
  }
}

final remsSession = RemsSession();