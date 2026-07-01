import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../../core/api_client.dart';
import '../../core/constants.dart';

class AuthProvider extends ChangeNotifier {
  bool _isAuthenticated = false;
  bool _isLoading = false;
  String? _error;
  Map<String, dynamic>? _user;

  bool get isAuthenticated => _isAuthenticated;
  bool get isLoading => _isLoading;
  String? get error => _error;
  Map<String, dynamic>? get user => _user;

  int get tipologia => (_user?['tipologia'] as num?)?.toInt() ?? 0;
  bool get isReseller => tipologia == 2;
  bool get isAdmin => tipologia == 3;

  String get displayName {
    final rs = _user?['ragione_sociale'] as String? ?? '';
    if (rs.isNotEmpty) return rs;
    final nome    = _user?['nome']    as String? ?? '';
    final cognome = _user?['cognome'] as String? ?? '';
    return '$nome $cognome'.trim().isEmpty ? (_user?['email'] ?? '') : '$nome $cognome'.trim();
  }

  Future<void> checkAuth() async {
    final prefs = await SharedPreferences.getInstance();
    final token = prefs.getString(StorageKeys.token);
    if (token == null) return;
    ApiClient.setToken(token);
    final res = await ApiClient.get(ApiConstants.userAccount);
    if (res['success'] == true) {
      final data = res['data'] as Map<String, dynamic>? ?? {};
      _user = data['user'] as Map<String, dynamic>?;
      _isAuthenticated = true;
      notifyListeners();
    }
  }

  Future<bool> login(String email, String password) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    final res = await ApiClient.post(ApiConstants.login, {
      'email': email.trim(),
      'password': password,
    });

    _isLoading = false;

    if (res['success'] == true) {
      final data  = res['data'] as Map<String, dynamic>? ?? {};
      final token = data['token'] as String? ?? '';
      _user = data['user'] as Map<String, dynamic>?;
      ApiClient.setToken(token);
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(StorageKeys.token, token);
      await prefs.setInt(StorageKeys.tipologia, tipologia);
      _isAuthenticated = true;
      notifyListeners();
      return true;
    } else {
      _error = res['error'] as String? ?? 'Errore di accesso';
      notifyListeners();
      return false;
    }
  }

  Future<void> logout() async {
    await ApiClient.post(ApiConstants.logout, {});
    ApiClient.clearToken();
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(StorageKeys.token);
    await prefs.remove(StorageKeys.tipologia);
    _isAuthenticated = false;
    _user = null;
    notifyListeners();
  }
}
