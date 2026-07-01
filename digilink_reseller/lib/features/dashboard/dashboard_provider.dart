import 'package:flutter/foundation.dart';
import '../../core/api_client.dart';
import '../../core/constants.dart';

class DashboardProvider extends ChangeNotifier {
  bool _isLoading = false;
  bool _hasData = false;
  String? _error;
  Map<String, dynamic> _stats = {};
  Map<String, dynamic> _distribution = {};
  List<Map<String, dynamic>> _recentOrders = [];
  int _pendingRequests = 0;
  String _publicLink = '';
  bool _billingComplete = false;
  double _progressWidth = 0;

  bool get isLoading => _isLoading;
  bool get hasData => _hasData;
  String? get error => _error;
  Map<String, dynamic> get stats => _stats;
  Map<String, dynamic> get distribution => _distribution;
  List<Map<String, dynamic>> get recentOrders => _recentOrders;
  int get pendingRequests => _pendingRequests;
  String get publicLink => _publicLink;
  bool get billingComplete => _billingComplete;
  double get progressWidth => _progressWidth;

  int get neutralStock => int.tryParse(_stats['neutral_stock_available']?.toString() ?? '0') ?? 0;
  int get cardsSold => int.tryParse(_stats['month_cards_sold']?.toString() ?? '0') ?? 0;
  double get discountPercent => double.tryParse(_stats['discount_percent']?.toString() ?? '0') ?? 0;
  double get resellerMargin => double.tryParse(_stats['reseller_margin']?.toString() ?? '0') ?? 0;
  double get netDueCompany => double.tryParse(_stats['net_due_company']?.toString() ?? '0') ?? 0;
  int get cardsToNextTier => int.tryParse(_stats['cards_to_next_tier']?.toString() ?? '0') ?? 0;

  Future<void> load({bool silent = false}) async {
    if (!silent) {
      _isLoading = true;
      _error = null;
      notifyListeners();
    }

    final res = await ApiClient.get(ApiConstants.dashboard);

    _isLoading = false;

    if (res['success'] == true) {
      final data = res['data'] as Map<String, dynamic>? ?? {};
      _stats = (data['stats'] as Map<String, dynamic>?) ?? {};
      _distribution = (data['distribution'] as Map<String, dynamic>?) ?? {};
      _recentOrders = List<Map<String, dynamic>>.from(
        (data['recent_orders'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)),
      );
      _pendingRequests = int.tryParse(data['pending_requests']?.toString() ?? '0') ?? 0;
      _publicLink = data['public_link'] as String? ?? '';
      _billingComplete = data['billing_complete'] == true;
      _progressWidth = double.tryParse(data['progress_width']?.toString() ?? '0') ?? 0;
      _hasData = true;
      _error = null;
    } else {
      _error = res['error'] as String? ?? 'Errore nel caricamento';
    }
    notifyListeners();
  }
}
