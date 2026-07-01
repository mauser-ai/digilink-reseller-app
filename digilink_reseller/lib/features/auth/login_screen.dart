import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:provider/provider.dart';
import '../../core/api_client.dart';
import '../../core/constants.dart';
import '../../core/theme.dart';
import 'auth_provider.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _emailCtrl = TextEditingController();
  final _passCtrl  = TextEditingController();
  final _formKey   = GlobalKey<FormState>();
  bool _obscure   = true;
  bool _checking  = false;

  // 0 = regular user (indigo), 2 = reseller (orange), null = unknown (indigo)
  int _tipologia = 0;

  Timer? _debounce;

  // ── Dynamic palette ──────────────────────────────────────────────────────
  bool get _isReseller => _tipologia == 2;

  Color get _primary     => _isReseller ? AppColors.orange      : AppColors.indigo;
  Color get _primarySoft => _isReseller ? AppColors.orangeSoft  : AppColors.indigoSoft;
  Color get _primaryMuted => _isReseller ? AppColors.orangeMuted : AppColors.indigoMuted;

  static const _animDuration = Duration(milliseconds: 400);

  @override
  void dispose() {
    _debounce?.cancel();
    _emailCtrl.dispose();
    _passCtrl.dispose();
    super.dispose();
  }

  // ── Email change → detect reseller ───────────────────────────────────────
  void _onEmailChanged(String value) {
    _debounce?.cancel();
    // reset if email looks incomplete
    if (!value.contains('@') || !value.contains('.')) {
      if (_tipologia != 0) setState(() { _tipologia = 0; _checking = false; });
      return;
    }
    setState(() => _checking = true);
    _debounce = Timer(const Duration(milliseconds: 600), () => _checkEmail(value.trim()));
  }

  Future<void> _checkEmail(String email) async {
    final res = await ApiClient.get(ApiConstants.checkEmail, params: {'email': email});
    if (!mounted) return;
    final t = (res['success'] == true)
        ? (res['data']?['tipologia'] as num?)?.toInt() ?? 0
        : 0;
    setState(() { _tipologia = t; _checking = false; });
  }

  // ── Submit ────────────────────────────────────────────────────────────────
  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    final auth = context.read<AuthProvider>();
    final ok   = await auth.login(_emailCtrl.text.trim(), _passCtrl.text);
    if (!ok && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(auth.error ?? 'Errore'),
          backgroundColor: AppColors.error,
          behavior: SnackBarBehavior.floating,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
      );
    }
  }

  // ── Build ─────────────────────────────────────────────────────────────────
  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    return Scaffold(
      backgroundColor: AppColors.bg,
      body: Stack(
        children: [
          _buildBackground(),
          SafeArea(
            child: SingleChildScrollView(
              padding: const EdgeInsets.symmetric(horizontal: 28),
              child: ConstrainedBox(
                constraints: BoxConstraints(
                  minHeight: MediaQuery.of(context).size.height - MediaQuery.of(context).padding.top,
                ),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const SizedBox(height: 60),
                    _buildLogo(),
                    const SizedBox(height: 48),
                    _buildForm(auth),
                    const SizedBox(height: 60),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  // ── Background blobs (animated color) ─────────────────────────────────────
  Widget _buildBackground() {
    return Stack(
      children: [
        Positioned(
          top: -80, right: -80,
          child: AnimatedContainer(
            duration: _animDuration,
            curve: Curves.easeInOut,
            width: 280, height: 280,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: _primary.withOpacity(0.08),
            ),
          ),
        ),
        Positioned(
          bottom: -120, left: -60,
          child: AnimatedContainer(
            duration: _animDuration,
            curve: Curves.easeInOut,
            width: 360, height: 360,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: _primarySoft.withOpacity(0.25),
            ),
          ),
        ),
        Positioned(
          top: 200, left: -30,
          child: AnimatedContainer(
            duration: _animDuration,
            curve: Curves.easeInOut,
            width: 100, height: 100,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: _primary.withOpacity(0.05),
            ),
          ),
        ),
      ],
    );
  }

  // ── Logo ──────────────────────────────────────────────────────────────────
  Widget _buildLogo() {
    return Column(
      children: [
        TweenAnimationBuilder<Color?>(
          tween: ColorTween(end: _primary),
          duration: _animDuration,
          curve: Curves.easeInOut,
          builder: (_, color, __) {
            final c = color ?? _primary;
            return Container(
              width: 80, height: 80,
              decoration: BoxDecoration(
                color: AppColors.card,
                borderRadius: BorderRadius.circular(24),
                border: Border.all(color: AppColors.border),
                boxShadow: [
                  BoxShadow(
                    color: c.withOpacity(0.18),
                    blurRadius: 28,
                    offset: const Offset(0, 8),
                  ),
                ],
              ),
              child: ClipRRect(
                borderRadius: BorderRadius.circular(23),
                child: SvgPicture.asset(
                  'assets/images/logomark.svg',
                  colorFilter: ColorFilter.mode(c, BlendMode.srcIn),
                  fit: BoxFit.cover,
                ),
              ),
            );
          },
        )
            .animate()
            .fadeIn(duration: 600.ms)
            .slideY(begin: -0.3, curve: Curves.easeOut),
        const SizedBox(height: 20),
        Text(
          'DigiLink',
          style: TextStyle(fontSize: 32, fontWeight: FontWeight.w900, color: AppColors.text, letterSpacing: -0.5),
        ).animate(delay: 100.ms).fadeIn(duration: 500.ms),
        const SizedBox(height: 10),
        AnimatedSwitcher(
          duration: _animDuration,
          child: Text(
            _isReseller ? 'Accesso Reseller' : 'Accedi al tuo account',
            key: ValueKey(_isReseller),
            style: TextStyle(fontSize: 14, color: _isReseller ? AppColors.orange : AppColors.subtext),
          ),
        ),
      ],
    );
  }

  // ── Form ──────────────────────────────────────────────────────────────────
  Widget _buildForm(AuthProvider auth) {
    return Form(
      key: _formKey,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Email field
          TextFormField(
            controller: _emailCtrl,
            keyboardType: TextInputType.emailAddress,
            textInputAction: TextInputAction.next,
            autofillHints: const [AutofillHints.email],
            onChanged: _onEmailChanged,
            decoration: InputDecoration(
              labelText: 'Email',
              prefixIcon: const Icon(Icons.email_outlined, size: 20),
              suffixIcon: _checking
                  ? const Padding(
                      padding: EdgeInsets.all(14),
                      child: SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2)),
                    )
                  : null,
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(14),
                borderSide: BorderSide(color: _primary, width: 1.5),
              ),
            ),
            validator: (v) {
              if (v == null || v.trim().isEmpty) return 'Inserisci l\'email';
              if (!v.contains('@')) return 'Email non valida';
              return null;
            },
          ).animate(delay: 350.ms).fadeIn(duration: 400.ms).slideY(begin: 0.2),
          const SizedBox(height: 14),
          // Password field
          TextFormField(
            controller: _passCtrl,
            obscureText: _obscure,
            textInputAction: TextInputAction.done,
            autofillHints: const [AutofillHints.password],
            onFieldSubmitted: (_) => _submit(),
            decoration: InputDecoration(
              labelText: 'Password',
              prefixIcon: const Icon(Icons.lock_outline, size: 20),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(14),
                borderSide: BorderSide(color: _primary, width: 1.5),
              ),
              suffixIcon: IconButton(
                icon: Icon(
                  _obscure ? Icons.visibility_outlined : Icons.visibility_off_outlined,
                  size: 20, color: AppColors.subtext,
                ),
                onPressed: () => setState(() => _obscure = !_obscure),
              ),
            ),
            validator: (v) {
              if (v == null || v.isEmpty) return 'Inserisci la password';
              return null;
            },
          ).animate(delay: 420.ms).fadeIn(duration: 400.ms).slideY(begin: 0.2),
          const SizedBox(height: 28),
          // Submit button
          SizedBox(
            height: 52,
            child: AnimatedContainer(
              duration: _animDuration,
              curve: Curves.easeInOut,
              decoration: BoxDecoration(
                color: (auth.isLoading) ? _primary.withOpacity(0.6) : _primary,
                borderRadius: BorderRadius.circular(16),
              ),
              child: Material(
                color: Colors.transparent,
                child: InkWell(
                  borderRadius: BorderRadius.circular(16),
                  onTap: auth.isLoading ? null : _submit,
                  child: Center(
                    child: auth.isLoading
                        ? const SizedBox(
                            width: 22, height: 22,
                            child: CircularProgressIndicator(strokeWidth: 2.5, color: Colors.white),
                          )
                        : const Text(
                            'Accedi',
                            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: Colors.white),
                          ),
                  ),
                ),
              ),
            ),
          ).animate(delay: 500.ms).fadeIn(duration: 400.ms).slideY(begin: 0.2),
        ],
      ),
    );
  }
}
