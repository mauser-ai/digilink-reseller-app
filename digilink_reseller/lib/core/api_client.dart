import 'dart:convert';
import 'dart:typed_data';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import 'constants.dart';

class ApiClient {
  static String? _token;

  static Future<void> init() async {
    final prefs = await SharedPreferences.getInstance();
    _token = prefs.getString(StorageKeys.token);
  }

  static void setToken(String token) {
    _token = token;
  }

  static void clearToken() {
    _token = null;
  }

  static Map<String, String> get _headers => {
        'Content-Type': 'application/json; charset=utf-8',
        'Accept': 'application/json',
        if (_token != null) 'Authorization': 'Bearer $_token',
      };

  static Future<Map<String, dynamic>> get(String url, {Map<String, String>? params}) async {
    Uri uri = Uri.parse(url);
    if (params != null && params.isNotEmpty) {
      uri = uri.replace(queryParameters: params);
    }
    try {
      final response = await http.get(uri, headers: _headers).timeout(const Duration(seconds: 15));
      return _parse(response);
    } catch (e) {
      return {'success': false, 'error': 'Connessione non disponibile: $e'};
    }
  }

  static Future<Map<String, dynamic>> post(String url, Map<String, dynamic> body) async {
    try {
      final response = await http
          .post(Uri.parse(url), headers: _headers, body: jsonEncode(body))
          .timeout(const Duration(seconds: 20));
      return _parse(response);
    } catch (e) {
      return {'success': false, 'error': 'Connessione non disponibile: $e'};
    }
  }

  static Future<Map<String, dynamic>> patch(String url, Map<String, dynamic> body) async {
    try {
      final request = http.Request('PATCH', Uri.parse(url));
      request.headers.addAll(_headers);
      request.body = jsonEncode(body);
      final streamed = await request.send().timeout(const Duration(seconds: 15));
      final response = await http.Response.fromStream(streamed);
      return _parse(response);
    } catch (e) {
      return {'success': false, 'error': 'Connessione non disponibile: $e'};
    }
  }

  static Future<Map<String, dynamic>> delete(String url, Map<String, dynamic> body) async {
    try {
      final request = http.Request('DELETE', Uri.parse(url));
      request.headers.addAll(_headers);
      request.body = jsonEncode(body);
      final streamed = await request.send().timeout(const Duration(seconds: 15));
      final response = await http.Response.fromStream(streamed);
      return _parse(response);
    } catch (e) {
      return {'success': false, 'error': 'Connessione non disponibile: $e'};
    }
  }

  static Future<Map<String, dynamic>> uploadFile(
    String url,
    Uint8List bytes,
    String filename,
    Map<String, String> fields,
  ) async {
    try {
      final request = http.MultipartRequest('POST', Uri.parse(url));
      if (_token != null) request.headers['Authorization'] = 'Bearer $_token';
      request.fields.addAll(fields);
      request.files.add(http.MultipartFile.fromBytes('file', bytes, filename: filename));
      final streamed = await request.send().timeout(const Duration(seconds: 60));
      final response = await http.Response.fromStream(streamed);
      return _parse(response);
    } catch (e) {
      return {'success': false, 'error': 'Upload non riuscito: $e'};
    }
  }

  static Map<String, dynamic> _parse(http.Response response) {
    try {
      final data = jsonDecode(response.body) as Map<String, dynamic>;
      return data;
    } catch (_) {
      final snippet = response.body.length > 120 ? response.body.substring(0, 120) : response.body;
      return {'success': false, 'error': 'Risposta non valida dal server (${response.statusCode}): $snippet'};
    }
  }
}
