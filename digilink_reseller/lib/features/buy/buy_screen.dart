import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:intl/intl.dart';
import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/theme.dart';

class BuyScreen extends StatefulWidget {
  const BuyScreen({super.key});

  @override
  State<BuyScreen> createState() => _BuyScreenState();
}

class _BuyScreenState extends State<BuyScreen> {
  bool _isLoading = true;
  bool _isSubmitting = false;
  Map<String, dynamic> _priceData = {};
  List<Map<String, dynamic>> _paymentMethods = [];
  String? _error;
  final _currFmt = NumberFormat.currency(locale: 'it_IT', symbol: '€', decimalDigits: 2);

  String _selectedType = 'neutral';
  int _quantity = 1;
  int _selectedPmId = 0;

  // Customer
  final _emailCtrl = TextEditingController();

  // Shipping
  final _nameCtrl     = TextEditingController();
  final _surnameCtrl  = TextEditingController();
  final _phoneCtrl    = TextEditingController();
  final _addressCtrl  = TextEditingController();
  final _cityCtrl     = TextEditingController();
  final _provinceCtrl = TextEditingController();
  final _zipCtrl      = TextEditingController();
  String _country = 'IT';

  // Carriers
  bool _loadingCarriers = false;
  List<Map<String, dynamic>> _carriers = [];
  Map<String, dynamic>? _selectedCarrier;
  String? _carriersError;
  String _lastLoadedZip = '';

  final _formKey = GlobalKey<FormState>();

  final _cardTypes = [
    {'id': 'neutral', 'label': 'Card Neutrale',       'desc': 'Dallo stock personale, pronta subito',       'icon': Icons.credit_card_outlined},
    {'id': 'logo',    'label': 'Card con Logo',        'desc': 'Con logo aziendale, richiede spedizione',    'icon': Icons.badge_outlined},
    {'id': 'custom',  'label': 'Card Personalizzata',  'desc': 'Grafica custom, richiede spedizione',        'icon': Icons.brush_outlined},
  ];

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _emailCtrl.dispose();
    _nameCtrl.dispose();
    _surnameCtrl.dispose();
    _phoneCtrl.dispose();
    _addressCtrl.dispose();
    _cityCtrl.dispose();
    _provinceCtrl.dispose();
    _zipCtrl.dispose();
    super.dispose();
  }

  bool get _needsShipping => _selectedType == 'logo' || _selectedType == 'custom';

  Future<void> _load() async {
    setState(() { _isLoading = true; _error = null; });
    final res = await ApiClient.get(ApiConstants.buy);
    if (mounted) {
      if (res['success'] == true) {
        final data = res['data'] as Map<String, dynamic>? ?? {};
        _priceData = data;
        _paymentMethods = List<Map<String, dynamic>>.from(
          (data['payment_methods'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)),
        );
        _selectedPmId = int.tryParse(data['default_payment_method_id']?.toString() ?? '0') ?? 0;
        setState(() => _isLoading = false);
      } else {
        setState(() { _error = res['error'] as String? ?? 'Errore'; _isLoading = false; });
      }
    }
  }

  Future<void> _loadCarriers() async {
    final zip = _zipCtrl.text.trim();
    if (zip.length < 5 || zip == _lastLoadedZip) return;
    setState(() {
      _loadingCarriers = true;
      _carriersError = null;
      _carriers = [];
      _selectedCarrier = null;
    });
    final res = await ApiClient.get(ApiConstants.shipping, params: {'zip': zip, 'country': _country});
    if (!mounted) return;
    if (res['success'] == true) {
      final opts = (res['data']?['options'] as List? ?? [])
          .map((e) => Map<String, dynamic>.from(e as Map))
          .toList();
      setState(() {
        _carriers = opts;
        _selectedCarrier = opts.isNotEmpty ? opts.first : null;
        _loadingCarriers = false;
        _lastLoadedZip = zip;
      });
    } else {
      setState(() {
        _carriersError = res['error'] as String? ?? 'Errore corrieri';
        _loadingCarriers = false;
        _lastLoadedZip = zip;
      });
    }
  }

  double get _unitPrice {
    final prices = _priceData['prices'] as Map? ?? {};
    switch (_selectedType) {
      case 'neutral': return double.tryParse(prices['1']?.toString() ?? '0') ?? 0;
      case 'logo':    return double.tryParse(prices['2']?.toString() ?? '0') ?? 0;
      case 'custom':  return double.tryParse(prices['3']?.toString() ?? '0') ?? 0;
      default:        return 0;
    }
  }

  int get _neutralStock => int.tryParse(_priceData['neutral_stock']?.toString() ?? '0') ?? 0;
  double get _shippingCost => ((_selectedCarrier?['price'] as num?)?.toDouble() ?? 0.0);
  double get _total => _unitPrice * _quantity + (_needsShipping ? _shippingCost : 0);

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;

    if (_needsShipping && _selectedCarrier == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Carica i corrieri inserendo il CAP'), behavior: SnackBarBehavior.floating),
      );
      return;
    }

    if (_selectedPmId == 0 && _paymentMethods.isNotEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Seleziona un metodo di pagamento'), behavior: SnackBarBehavior.floating),
      );
      return;
    }

    setState(() => _isSubmitting = true);

    final body = <String, dynamic>{
      'card_type':         _selectedType,
      'quantity':          _quantity,
      'customer_email':    _emailCtrl.text.trim(),
      'payment_method_id': _selectedPmId,
    };

    if (_needsShipping && _selectedCarrier != null) {
      body['shipping_address'] = {
        'name':            _nameCtrl.text.trim(),
        'surname':         _surnameCtrl.text.trim(),
        'phone':           _phoneCtrl.text.trim(),
        'address':         _addressCtrl.text.trim(),
        'city':            _cityCtrl.text.trim(),
        'province':        _provinceCtrl.text.trim(),
        'zip':             _zipCtrl.text.trim(),
        'country':         _country,
        'carrier_id':      _selectedCarrier!['id'],
        'carrier_name':    _selectedCarrier!['name'],
        'carrier_logo':    _selectedCarrier!['logo'] ?? '',
        'carrier_service': _selectedCarrier!['service'],
        'carrier_eta':     _selectedCarrier!['eta'] ?? '',
        'carrier_price':   _selectedCarrier!['price'],
      };
      body['shipping_amount'] = _selectedCarrier!['price'];
    }

    final res = await ApiClient.post(ApiConstants.buy, body);
    setState(() => _isSubmitting = false);

    if (!mounted) return;
    if (res['success'] == true) {
      await showDialog(
        context: context,
        builder: (_) => AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
          contentPadding: const EdgeInsets.all(28),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 64, height: 64,
                decoration: const BoxDecoration(color: AppColors.successBg, shape: BoxShape.circle),
                child: const Icon(Icons.check_rounded, size: 36, color: AppColors.success),
              ),
              const SizedBox(height: 18),
              const Text('Ordine creato!', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
              const SizedBox(height: 8),
              const Text('La vendita è stata registrata con successo.',
                  textAlign: TextAlign.center, style: TextStyle(color: AppColors.subtext)),
              const SizedBox(height: 20),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: () {
                    Navigator.pop(context);
                    _emailCtrl.clear();
                    _nameCtrl.clear(); _surnameCtrl.clear(); _phoneCtrl.clear();
                    _addressCtrl.clear(); _cityCtrl.clear(); _provinceCtrl.clear(); _zipCtrl.clear();
                    _carriers = [];
                    _selectedCarrier = null;
                    _lastLoadedZip = '';
                    _quantity = 1;
                    _load();
                  },
                  child: const Text('OK'),
                ),
              ),
            ],
          ),
        ),
      );
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(res['error'] as String? ?? 'Errore'),
          backgroundColor: AppColors.error,
          behavior: SnackBarBehavior.floating,
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(title: const Text('Nuovo ordine'), backgroundColor: AppColors.card),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: AppColors.orange))
          : _error != null
              ? Center(child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    const Icon(Icons.error_outline, size: 48, color: AppColors.subtext),
                    const SizedBox(height: 12),
                    Text(_error!, style: const TextStyle(color: AppColors.subtext)),
                    const SizedBox(height: 20),
                    ElevatedButton(onPressed: _load, child: const Text('Riprova')),
                  ],
                ))
              : Form(
                  key: _formKey,
                  child: Column(
                    children: [
                      Expanded(
                        child: ListView(
                          padding: const EdgeInsets.all(16),
                          children: [
                            _buildStockInfo(),
                            const SizedBox(height: 20),
                            _buildStep('1', 'Tipo di card'),
                            const SizedBox(height: 12),
                            ..._cardTypes.map((ct) => _buildCardTypeOption(ct)),
                            const SizedBox(height: 20),
                            _buildStep('2', 'Quantità'),
                            const SizedBox(height: 12),
                            _buildQuantitySelector(),
                            const SizedBox(height: 20),
                            _buildStep('3', 'Dati cliente'),
                            const SizedBox(height: 12),
                            _buildCustomerSection(),
                            if (_needsShipping) ...[
                              const SizedBox(height: 20),
                              _buildStep('4', 'Indirizzo di spedizione'),
                              const SizedBox(height: 12),
                              _buildShippingSection(),
                              const SizedBox(height: 20),
                              _buildStep('5', 'Corriere'),
                              const SizedBox(height: 12),
                              _buildCarrierSection(),
                              if (_paymentMethods.isNotEmpty) ...[
                                const SizedBox(height: 20),
                                _buildStep('6', 'Metodo di pagamento'),
                                const SizedBox(height: 12),
                                ..._paymentMethods.map((pm) => _buildPaymentOption(pm)),
                              ],
                            ] else if (_paymentMethods.isNotEmpty) ...[
                              const SizedBox(height: 20),
                              _buildStep('4', 'Metodo di pagamento'),
                              const SizedBox(height: 12),
                              ..._paymentMethods.map((pm) => _buildPaymentOption(pm)),
                            ],
                            const SizedBox(height: 100),
                          ],
                        ),
                      ),
                      _buildBottomBar(),
                    ],
                  ),
                ),
    );
  }

  Widget _buildStockInfo() {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: _neutralStock > 10 ? AppColors.successBg : AppColors.warningBg,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: _neutralStock > 10 ? AppColors.success.withAlpha(76) : AppColors.orangeSoft),
      ),
      child: Row(
        children: [
          Icon(Icons.inventory_2_outlined, size: 18,
              color: _neutralStock > 10 ? AppColors.success : AppColors.warning),
          const SizedBox(width: 10),
          Expanded(
            child: Text('Stock card neutre disponibili: $_neutralStock',
                style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700,
                    color: _neutralStock > 10 ? AppColors.success : AppColors.warning)),
          ),
        ],
      ),
    ).animate().fadeIn(duration: 400.ms);
  }

  Widget _buildStep(String num, String label) {
    return Row(
      children: [
        Container(
          width: 26, height: 26,
          decoration: BoxDecoration(
            color: AppColors.orangeMuted,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(color: AppColors.orangeSoft),
          ),
          child: Center(
            child: Text(num, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: AppColors.orange)),
          ),
        ),
        const SizedBox(width: 10),
        Text(label, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: AppColors.text)),
      ],
    );
  }

  Widget _buildCardTypeOption(Map ct) {
    final id = ct['id'] as String;
    final isSelected = _selectedType == id;
    return GestureDetector(
      onTap: () => setState(() {
        _selectedType = id;
        _carriers = [];
        _selectedCarrier = null;
        _lastLoadedZip = '';
      }),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        margin: const EdgeInsets.only(bottom: 8),
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: isSelected ? AppColors.orangeMuted : AppColors.card,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: isSelected ? AppColors.orange : AppColors.border, width: isSelected ? 1.5 : 1),
        ),
        child: Row(
          children: [
            Container(
              width: 40, height: 40,
              decoration: BoxDecoration(
                color: isSelected ? AppColors.orange : AppColors.bg,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Icon(ct['icon'] as IconData, color: isSelected ? Colors.white : AppColors.subtext, size: 20),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(ct['label'] as String,
                      style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700,
                          color: isSelected ? AppColors.orange : AppColors.text)),
                  Text(ct['desc'] as String,
                      style: const TextStyle(fontSize: 12, color: AppColors.subtext)),
                ],
              ),
            ),
            if (_unitPrice > 0 && isSelected)
              Text(_currFmt.format(_unitPrice),
                  style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: AppColors.orange)),
            Radio(value: id, groupValue: _selectedType, onChanged: (_) => setState(() => _selectedType = id),
                activeColor: AppColors.orange),
          ],
        ),
      ),
    );
  }

  Widget _buildQuantitySelector() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.border),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          const Text('Quantità', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
          Row(
            children: [
              _QtyBtn(icon: Icons.remove, onTap: _quantity > 1 ? () => setState(() => _quantity--) : null),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: Text('$_quantity',
                    style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: AppColors.orange)),
              ),
              _QtyBtn(icon: Icons.add, onTap: () => setState(() => _quantity++)),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildCustomerSection() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.border),
      ),
      child: TextFormField(
        controller: _emailCtrl,
        keyboardType: TextInputType.emailAddress,
        decoration: const InputDecoration(
          labelText: 'Email cliente',
          hintText: 'cliente@esempio.it',
          prefixIcon: Icon(Icons.email_outlined, size: 20),
          border: InputBorder.none,
          enabledBorder: InputBorder.none,
          focusedBorder: InputBorder.none,
          contentPadding: EdgeInsets.zero,
        ),
        validator: (v) {
          final val = v?.trim() ?? '';
          if (val.isEmpty) return 'Email obbligatoria';
          if (!RegExp(r'^[^@]+@[^@]+\.[^@]+').hasMatch(val)) return 'Email non valida';
          return null;
        },
      ),
    );
  }

  Widget _buildShippingSection() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.card,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        children: [
          Row(
            children: [
              Expanded(child: _field(_nameCtrl, 'Nome', Icons.person_outline, required: true)),
              const SizedBox(width: 12),
              Expanded(child: _field(_surnameCtrl, 'Cognome', Icons.person_outline, required: true)),
            ],
          ),
          const SizedBox(height: 14),
          _field(_phoneCtrl, 'Telefono', Icons.phone_outlined,
              keyboardType: TextInputType.phone, required: true),
          const SizedBox(height: 14),
          _field(_addressCtrl, 'Via e numero civico', Icons.home_outlined, required: true),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(flex: 2, child: _field(_cityCtrl, 'Città', Icons.location_city_outlined, required: true)),
              const SizedBox(width: 12),
              SizedBox(
                width: 72,
                child: _field(_provinceCtrl, 'Prov.', Icons.map_outlined,
                    maxLength: 2, required: true),
              ),
            ],
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              SizedBox(
                width: 120,
                child: _field(
                  _zipCtrl,
                  'CAP',
                  Icons.pin_drop_outlined,
                  keyboardType: TextInputType.number,
                  maxLength: 5,
                  required: true,
                  onEditingComplete: _loadCarriers,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: DropdownButtonFormField<String>(
                  value: _country,
                  decoration: const InputDecoration(
                    labelText: 'Paese',
                    prefixIcon: Icon(Icons.flag_outlined, size: 18),
                    border: OutlineInputBorder(),
                    contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 14),
                  ),
                  items: const [
                    DropdownMenuItem(value: 'IT', child: Text('Italia')),
                    DropdownMenuItem(value: 'CH', child: Text('Svizzera')),
                    DropdownMenuItem(value: 'DE', child: Text('Germania')),
                    DropdownMenuItem(value: 'FR', child: Text('Francia')),
                  ],
                  onChanged: (v) => setState(() { _country = v ?? 'IT'; _lastLoadedZip = ''; }),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          SizedBox(
            width: double.infinity,
            child: TextButton.icon(
              onPressed: _loadCarriers,
              icon: const Icon(Icons.local_shipping_outlined, size: 18),
              label: const Text('Carica corrieri disponibili'),
              style: TextButton.styleFrom(foregroundColor: AppColors.orange),
            ),
          ),
        ],
      ),
    );
  }

  Widget _field(
    TextEditingController ctrl,
    String label,
    IconData icon, {
    TextInputType keyboardType = TextInputType.text,
    int? maxLength,
    bool required = false,
    VoidCallback? onEditingComplete,
  }) {
    return TextFormField(
      controller: ctrl,
      keyboardType: keyboardType,
      maxLength: maxLength,
      onEditingComplete: onEditingComplete,
      decoration: InputDecoration(
        labelText: label,
        prefixIcon: Icon(icon, size: 18),
        border: const OutlineInputBorder(),
        contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
        counterText: '',
      ),
      validator: required
          ? (v) => (v?.trim().isEmpty ?? true) ? 'Campo obbligatorio' : null
          : null,
    );
  }

  Widget _buildCarrierSection() {
    if (_loadingCarriers) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.all(16),
          child: CircularProgressIndicator(color: AppColors.orange, strokeWidth: 2.5),
        ),
      );
    }
    if (_carriersError != null) {
      return Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AppColors.errorBg,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: AppColors.error.withAlpha(76)),
        ),
        child: Row(
          children: [
            const Icon(Icons.error_outline, color: AppColors.error, size: 18),
            const SizedBox(width: 10),
            Expanded(child: Text(_carriersError!, style: const TextStyle(color: AppColors.error, fontSize: 13))),
          ],
        ),
      );
    }
    if (_carriers.isEmpty) {
      return Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AppColors.card,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: AppColors.border, style: BorderStyle.solid),
        ),
        child: const Row(
          children: [
            Icon(Icons.info_outline, color: AppColors.subtext, size: 18),
            SizedBox(width: 10),
            Text('Inserisci il CAP e premi "Carica corrieri"',
                style: TextStyle(color: AppColors.subtext, fontSize: 13)),
          ],
        ),
      );
    }
    return Column(
      children: _carriers.map((carrier) {
        final isSelected = _selectedCarrier?['id'] == carrier['id'];
        return GestureDetector(
          onTap: () => setState(() => _selectedCarrier = carrier),
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 200),
            margin: const EdgeInsets.only(bottom: 8),
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: isSelected ? AppColors.orangeMuted : AppColors.card,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(
                color: isSelected ? AppColors.orange : AppColors.border,
                width: isSelected ? 1.5 : 1,
              ),
            ),
            child: Row(
              children: [
                Container(
                  width: 40, height: 40,
                  decoration: BoxDecoration(
                    color: isSelected ? AppColors.orange : AppColors.bg,
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Icon(Icons.local_shipping_outlined,
                      color: isSelected ? Colors.white : AppColors.subtext, size: 20),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        '${carrier['name'] ?? ''} ${carrier['label'] ?? ''}'.trim(),
                        style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700,
                            color: isSelected ? AppColors.orange : AppColors.text),
                      ),
                      if ((carrier['eta_days'] as int? ?? 0) > 0)
                        Text('~${carrier['eta_days']} gg lavorativi',
                            style: const TextStyle(fontSize: 11, color: AppColors.subtext)),
                    ],
                  ),
                ),
                Text(
                  _currFmt.format(carrier['price'] as num? ?? 0),
                  style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800,
                      color: isSelected ? AppColors.orange : AppColors.text),
                ),
                Radio(
                  value: carrier['id'] as String,
                  groupValue: _selectedCarrier?['id'] as String?,
                  onChanged: (_) => setState(() => _selectedCarrier = carrier),
                  activeColor: AppColors.orange,
                ),
              ],
            ),
          ),
        );
      }).toList(),
    );
  }

  Widget _buildPaymentOption(Map<String, dynamic> pm) {
    final id = int.tryParse(pm['id']?.toString() ?? '0') ?? 0;
    final isSelected = _selectedPmId == id;
    return GestureDetector(
      onTap: () => setState(() => _selectedPmId = id),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        margin: const EdgeInsets.only(bottom: 8),
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: isSelected ? AppColors.orangeMuted : AppColors.card,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: isSelected ? AppColors.orange : AppColors.border, width: isSelected ? 1.5 : 1),
        ),
        child: Row(
          children: [
            Icon(
              pm['provider'] == 'paypal' ? Icons.account_balance_wallet_outlined : Icons.credit_card_outlined,
              color: isSelected ? AppColors.orange : AppColors.subtext, size: 22,
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Text(pm['label'] as String? ?? '',
                  style: TextStyle(fontSize: 14, fontWeight: FontWeight.w600,
                      color: isSelected ? AppColors.orange : AppColors.text)),
            ),
            if (pm['is_default'] == true)
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                decoration: BoxDecoration(color: AppColors.successBg, borderRadius: BorderRadius.circular(6)),
                child: const Text('Default', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: AppColors.success)),
              ),
            Radio(value: id, groupValue: _selectedPmId, onChanged: (_) => setState(() => _selectedPmId = id),
                activeColor: AppColors.orange),
          ],
        ),
      ),
    );
  }

  Widget _buildBottomBar() {
    return Container(
      padding: EdgeInsets.fromLTRB(16, 16, 16, 16 + MediaQuery.of(context).padding.bottom),
      decoration: const BoxDecoration(
        color: AppColors.card,
        border: Border(top: BorderSide(color: AppColors.border)),
      ),
      child: Row(
        children: [
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              const Text('Totale', style: TextStyle(fontSize: 12, color: AppColors.subtext)),
              Text(
                _total > 0 ? _currFmt.format(_total) : '—',
                style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w900, color: AppColors.text),
              ),
              if (_needsShipping && _shippingCost > 0)
                Text('incl. ${_currFmt.format(_shippingCost)} spedizione',
                    style: const TextStyle(fontSize: 10, color: AppColors.subtext)),
            ],
          ),
          const SizedBox(width: 16),
          Expanded(
            child: SizedBox(
              height: 52,
              child: ElevatedButton(
                onPressed: _isSubmitting ? null : _submit,
                style: ElevatedButton.styleFrom(
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                ),
                child: _isSubmitting
                    ? const SizedBox(width: 22, height: 22,
                        child: CircularProgressIndicator(strokeWidth: 2.5, color: Colors.white))
                    : const Text('Crea vendita', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _QtyBtn extends StatelessWidget {
  final IconData icon;
  final VoidCallback? onTap;

  const _QtyBtn({required this.icon, this.onTap});

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 150),
        width: 36, height: 36,
        decoration: BoxDecoration(
          color: onTap != null ? AppColors.orangeMuted : AppColors.bg,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: onTap != null ? AppColors.orangeSoft : AppColors.border),
        ),
        child: Icon(icon, size: 18, color: onTap != null ? AppColors.orange : AppColors.subtext),
      ),
    );
  }
}
