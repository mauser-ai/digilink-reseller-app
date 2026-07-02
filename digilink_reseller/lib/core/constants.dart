class ApiConstants {
  static const String platformBase = 'https://digilink.cards/app';
  static const String resellerBase = 'https://app.digilink.cards/api/reseller';
  static const String userBase = 'https://app.digilink.cards/api/user';

  // Unified auth (works for all user types)
  static const String login = '$userBase/login.php';
  static const String logout = '$userBase/logout.php';
  static const String checkEmail = '$userBase/check_email.php';

  // Reseller-only endpoints
  static const String dashboard = '$resellerBase/dashboard.php';
  static const String orders = '$resellerBase/orders.php';
  static const String requests = '$resellerBase/requests.php';
  static const String buy = '$resellerBase/buy.php';
  static const String account = '$resellerBase/account.php';
  static const String cards = '$resellerBase/cards.php';
  static const String shipping = '$resellerBase/shipping.php';
  static const String paymentMethods = '$resellerBase/payment_methods.php';

  // Super admin endpoints
  static const String adminBase = 'https://app.digilink.cards/api/admin';
  static const String adminResellers = '$adminBase/resellers.php';
  static const String adminAssignCards = '$adminBase/assign_cards.php';
  static const String adminSupplyDdt = '$adminBase/supply_ddt.php';

  // User endpoints (regular users)
  static const String userAccount = '$userBase/account.php';
  static const String userCards = '$userBase/cards.php';
  static const String userCardDetail = '$userBase/card_detail.php';
  static const String publicCard = '$userBase/card_public.php';
  static const String userOrders = '$userBase/orders.php';
  static const String userUpload = '$userBase/upload.php';
}

class StorageKeys {
  static const String token = 'auth_token';
  static const String tipologia = 'user_tipologia';
  static const String userId = 'user_id';
  static const String userName = 'user_name';
  static const String userEmail = 'user_email';
  static const String ragioneSociale = 'ragione_sociale';
}
