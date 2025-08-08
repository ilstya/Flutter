import 'package:flutter/material.dart';
import 'dart:async';
import 'package:mobile_flutter/models/order.dart';
import 'package:mobile_flutter/views/order/edit_order_screen.dart';
import 'package:mobile_flutter/services/api_service.dart';
import 'package:mobile_flutter/views/payment/upload_payment_screen.dart';

class OrderDetailScreen extends StatefulWidget {
  final Order order;

  const OrderDetailScreen({super.key, required this.order});

  @override
  State<OrderDetailScreen> createState() => _OrderDetailScreenState();
}

class _OrderDetailScreenState extends State<OrderDetailScreen> 
    with TickerProviderStateMixin, WidgetsBindingObserver {
  late AnimationController _animationController;
  late AnimationController _cardAnimationController;
  late Animation<double> _fadeAnimation;
  late Animation<Offset> _slideAnimation;
  late Animation<double> _scaleAnimation;
  
  // Real-time update variables
  late Order _currentOrder;
  final ApiService _apiService = ApiService();
  StreamSubscription<Order>? _orderStreamSubscription;
  bool _isRefreshing = false;
  Timer? _backgroundRefreshTimer;

  @override
  void initState() {
    super.initState();
    _currentOrder = widget.order;
    _initAnimations();
    _startAnimations();
    _setupRealTimeUpdates();
    
    // Add app lifecycle observer
    WidgetsBinding.instance.addObserver(this);
  }

  void _setupRealTimeUpdates() {
    // Subscribe to order detail stream
    _orderStreamSubscription = _apiService.orderDetailStream.listen((updatedOrder) {
      if (updatedOrder.id == _currentOrder.id && mounted) {
        setState(() {
          final oldStatus = _currentOrder.status;
          final oldPaymentStatus = _currentOrder.payment?.isVerified;
          
          _currentOrder = updatedOrder;
          
          // Show notification jika ada perubahan status penting
          if (oldStatus != updatedOrder.status) {
            _showStatusUpdateNotification(oldStatus, updatedOrder.status);
          }
          
          // Show notification jika pembayaran telah diverifikasi
          if (oldPaymentStatus != true && updatedOrder.payment?.isVerified == true) {
            _showPaymentVerifiedNotification();
          }
        });
      }
    });
    
    // Start polling untuk order ini
    _apiService.startOrderPolling(_currentOrder.id, interval: const Duration(seconds: 30));
    
    // Setup background refresh timer yang lebih jarang
    _backgroundRefreshTimer = Timer.periodic(const Duration(minutes: 2), (_) {
      if (mounted && !_isRefreshing) {
        _refreshOrderSilently();
      }
    });
  }

  void _showStatusUpdateNotification(String oldStatus, String newStatus) {
    String message = 'Status pesanan diperbarui: ${_formatStatus(newStatus)}';
    Color color = _getStatusColor(newStatus);
    
    _showSnackBar(message, color, Icons.update_rounded);
  }

  void _showPaymentVerifiedNotification() {
    _showSnackBar(
      'Pembayaran Anda telah diverifikasi! ✅',
      const Color(0xFF27AE60),
      Icons.verified_rounded,
    );
  }

  Future<void> _refreshOrderSilently() async {
    try {
      await _apiService.refreshOrderDetail(_currentOrder.id);
    } catch (e) {
      // Silent refresh, tidak perlu show error
      print('Silent refresh error: $e');
    }
  }

  Future<void> _refreshOrder() async {
    if (_isRefreshing) return;
    
    setState(() {
      _isRefreshing = true;
    });
    
    try {
      await _apiService.refreshOrderDetail(_currentOrder.id);
      _showSnackBar(
        'Data berhasil diperbarui',
        const Color(0xFF27AE60),
        Icons.refresh_rounded,
      );
    } catch (e) {
      _showSnackBar(
        'Gagal memperbarui data: ${e.toString()}',
        const Color(0xFFE74C3C),
        Icons.error_rounded,
      );
    } finally {
      if (mounted) {
        setState(() {
          _isRefreshing = false;
        });
      }
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    super.didChangeAppLifecycleState(state);
    
    switch (state) {
      case AppLifecycleState.resumed:
        // App kembali ke foreground, refresh data
        _refreshOrderSilently();
        _apiService.startOrderPolling(_currentOrder.id);
        break;
      case AppLifecycleState.paused:
        // App di background, stop polling untuk hemat battery
        _apiService.stopPolling();
        break;
      default:
        break;
    }
  }

  void _initAnimations() {
    _animationController = AnimationController(
      duration: const Duration(milliseconds: 800),
      vsync: this,
    );
    
    _cardAnimationController = AnimationController(
      duration: const Duration(milliseconds: 600),
      vsync: this,
    );
    
    _fadeAnimation = Tween<double>(begin: 0.0, end: 1.0).animate(
      CurvedAnimation(parent: _animationController, curve: Curves.easeInOut),
    );
    
    _slideAnimation = Tween<Offset>(
      begin: const Offset(0, 0.3),
      end: Offset.zero,
    ).animate(CurvedAnimation(parent: _cardAnimationController, curve: Curves.easeOutBack));
    
    _scaleAnimation = Tween<double>(begin: 0.8, end: 1.0).animate(
      CurvedAnimation(parent: _cardAnimationController, curve: Curves.elasticOut),
    );
  }

  void _startAnimations() {
    _animationController.forward();
    Future.delayed(const Duration(milliseconds: 200), () {
      _cardAnimationController.forward();
    });
  }

  void _cancelOrder(BuildContext context) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: const Color(0xFF2C3E50),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: Colors.red.withOpacity(0.2),
                borderRadius: BorderRadius.circular(8),
              ),
              child: const Icon(Icons.warning_rounded, color: Colors.red, size: 24),
            ),
            const SizedBox(width: 12),
            const Text(
              'Konfirmasi Pembatalan',
              style: TextStyle(color: Colors.white, fontSize: 18),
            ),
          ],
        ),
        content: const Text(
          'Apakah Anda yakin ingin membatalkan pesanan ini? Tindakan ini tidak dapat dibatalkan.',
          style: TextStyle(color: Colors.white70),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Tidak', style: TextStyle(color: Color(0xFFBDC3C7))),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.red[600],
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
            ),
            child: const Text('Ya, Batalkan', style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );

    if (confirmed != true) return;

    try {
      await _apiService.cancelOrder(_currentOrder.id);
      _showSnackBar(
        'Pesanan berhasil dibatalkan',
        const Color(0xFF27AE60),
        Icons.check_circle_rounded,
      );
      Navigator.pop(context, true);
    } catch (e) {
      _showSnackBar(
        'Gagal membatalkan: ${e.toString()}',
        const Color(0xFFE74C3C),
        Icons.error_rounded,
      );
    }
  }

  void _showSnackBar(String message, Color color, IconData icon) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(6),
              decoration: BoxDecoration(
                color: Colors.white.withOpacity(0.2),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Icon(icon, color: Colors.white, size: 20),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Text(
                message,
                style: const TextStyle(fontWeight: FontWeight.w500),
              ),
            ),
          ],
        ),
        backgroundColor: color,
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        duration: const Duration(seconds: 4),
      ),
    );
  }

  Color _getStatusColor(String status) {
    switch (status) {
      case 'schedule_requested':
        return const Color(0xFFE67E22);
      case 'waiting_payment':
        return const Color(0xFFF39C12);
      case 'on_progress':
        return const Color(0xFF3498DB);
      case 'finished':
        return const Color(0xFF27AE60);
      case 'cancelled':
        return const Color(0xFFE74C3C);
      default:
        return const Color(0xFF95A5A6);
    }
  }

  IconData _getStatusIcon(String status) {
    switch (status) {
      case 'schedule_requested':
        return Icons.schedule_rounded;
      case 'waiting_payment':
        return Icons.payment_rounded;
      case 'on_progress':
        return Icons.build_rounded;
      case 'finished':
        return Icons.check_circle_rounded;
      case 'cancelled':
        return Icons.cancel_rounded;
      default:
        return Icons.info_outline_rounded;
    }
  }

  String _formatStatus(String status) {
    switch (status) {
      case 'schedule_requested':
        return 'Menunggu Jadwal';
      case 'waiting_payment':
        return 'Menunggu Pembayaran';
      case 'cancelled':
        return 'Dibatalkan';
      case 'finished':
        return 'Selesai';
      case 'on_progress':
        return 'Sedang Dikerjakan';
      default:
        return status;
    }
  }

  @override
  void dispose() {
    _animationController.dispose();
    _cardAnimationController.dispose();
    _orderStreamSubscription?.cancel();
    _backgroundRefreshTimer?.cancel();
    _apiService.stopPolling();
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final isCancelable = _currentOrder.status != 'cancelled' && _currentOrder.status != 'finished';
    final canUploadPayment = _currentOrder.status == 'waiting_payment' || 
                            _currentOrder.status == 'schedule_requested' || 
                            _currentOrder.status == 'on_progress';

    return Scaffold(
      body: Container(
        decoration: BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [
              const Color(0xFF2C3E50),
              const Color(0xFF34495E),
              const Color(0xFF4A5568),
              const Color(0xFF2D3748),
            ],
            stops: const [0.0, 0.3, 0.7, 1.0],
          ),
        ),
        child: SafeArea(
          child: RefreshIndicator(
            onRefresh: _refreshOrder,
            color: const Color(0xFF3498DB),
            backgroundColor: const Color(0xFF2C3E50),
            child: Column(
              children: [
                _buildHeader(),
                Expanded(
                  child: SlideTransition(
                    position: _slideAnimation,
                    child: _buildContent(),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildHeader() {
    return FadeTransition(
      opacity: _fadeAnimation,
      child: Container(
        padding: const EdgeInsets.all(24),
        child: Row(
          children: [
            Container(
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: Colors.white.withOpacity(0.1),
                border: Border.all(
                  color: Colors.white.withOpacity(0.2),
                  width: 1,
                ),
              ),
              child: IconButton(
                onPressed: () => Navigator.pop(context),
                icon: const Icon(
                  Icons.arrow_back_ios_rounded,
                  color: Colors.white,
                ),
              ),
            ),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  ShaderMask(
                    shaderCallback: (bounds) => LinearGradient(
                      colors: [
                        const Color(0xFFBDC3C7),
                        const Color(0xFF95A5A6),
                        const Color(0xFFBDC3C7),
                      ],
                    ).createShader(bounds),
                    child: const Text(
                      'Detail Pesanan',
                      style: TextStyle(
                        fontSize: 24,
                        fontWeight: FontWeight.bold,
                        color: Colors.white,
                        letterSpacing: 0.8,
                      ),
                    ),
                  ),
                  const SizedBox(height: 4),
                  Row(
                    children: [
                      Text(
                        'Informasi lengkap pesanan Anda',
                        style: TextStyle(
                          fontSize: 14,
                          color: Colors.white.withOpacity(0.7),
                          fontWeight: FontWeight.w300,
                        ),
                      ),
                      if (_isRefreshing) ...[
                        const SizedBox(width: 8),
                        SizedBox(
                          width: 12,
                          height: 12,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            valueColor: AlwaysStoppedAnimation<Color>(
                              Colors.white.withOpacity(0.7),
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),
                ],
              ),
            ),
            // Manual refresh button
            Container(
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: Colors.white.withOpacity(0.1),
                border: Border.all(
                  color: Colors.white.withOpacity(0.2),
                  width: 1,
                ),
              ),
              child: IconButton(
                onPressed: _isRefreshing ? null : _refreshOrder,
                icon: AnimatedRotation(
                  turns: _isRefreshing ? 1 : 0,
                  duration: const Duration(milliseconds: 1000),
                  child: Icon(
                    Icons.refresh_rounded,
                    color: _isRefreshing 
                        ? Colors.white.withOpacity(0.5)
                        : Colors.white,
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildContent() {
    return ListView(
      padding: const EdgeInsets.fromLTRB(24, 0, 24, 24),
      children: [
        _buildStatusCard(),
        const SizedBox(height: 20),
        _buildOrderInfoCard(),
        const SizedBox(height: 20),
        if (_currentOrder.payment != null) ...[
          _buildPaymentInfoCard(),
          const SizedBox(height: 20),
        ],
        if (_currentOrder.designFile != null && _currentOrder.modelType == 'custom') ...[
          _buildDesignCard(),
          const SizedBox(height: 20),
        ],
        _buildActionButtons(),
      ],
    );
  }

  Widget _buildStatusCard() {
    return ScaleTransition(
      scale: _scaleAnimation,
      child: Container(
        padding: const EdgeInsets.all(24),
        decoration: BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [
              _getStatusColor(_currentOrder.status),
              _getStatusColor(_currentOrder.status).withOpacity(0.8),
            ],
          ),
          borderRadius: BorderRadius.circular(20),
          boxShadow: [
            BoxShadow(
              color: _getStatusColor(_currentOrder.status).withOpacity(0.3),
              blurRadius: 20,
              offset: const Offset(0, 10),
            ),
          ],
        ),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.white.withOpacity(0.2),
                borderRadius: BorderRadius.circular(16),
              ),
              child: Icon(
                _getStatusIcon(_currentOrder.status),
                size: 32,
                color: Colors.white,
              ),
            ),
            const SizedBox(width: 20),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Status Pesanan',
                    style: TextStyle(
                      fontSize: 14,
                      color: Colors.white.withOpacity(0.9),
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    _formatStatus(_currentOrder.status),
                    style: const TextStyle(
                      fontSize: 20,
                      color: Colors.white,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildPaymentInfoCard() {
    final payment = _currentOrder.payment!;
    
    return TweenAnimationBuilder<double>(
      duration: const Duration(milliseconds: 650),
      tween: Tween(begin: 0.0, end: 1.0),
      builder: (context, value, child) {
        return Transform.translate(
          offset: Offset(0, 30 * (1 - value)),
          child: Opacity(
            opacity: value,
            child: Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                color: Colors.white.withOpacity(0.05),
                borderRadius: BorderRadius.circular(20),
                border: Border.all(
                  color: payment.isVerified 
                      ? const Color(0xFF27AE60).withOpacity(0.3)
                      : Colors.white.withOpacity(0.1),
                  width: 1,
                ),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withOpacity(0.2),
                    blurRadius: 20,
                    offset: const Offset(0, 10),
                  ),
                ],
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: payment.isVerified 
                              ? const Color(0xFF27AE60).withOpacity(0.2)
                              : Colors.white.withOpacity(0.1),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Icon(
                          payment.isVerified 
                              ? Icons.verified_rounded 
                              : Icons.payment_rounded,
                          size: 20,
                          color: payment.isVerified 
                              ? const Color(0xFF27AE60)
                              : const Color(0xFFBDC3C7),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Text(
                        'Informasi Pembayaran',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w600,
                          color: Colors.white.withOpacity(0.9),
                        ),
                      ),
                      if (payment.isVerified) ...[
                        const SizedBox(width: 8),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                          decoration: BoxDecoration(
                            color: const Color(0xFF27AE60),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: const Text(
                            'TERVERIFIKASI',
                            style: TextStyle(
                              color: Colors.white,
                              fontSize: 10,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),
                  const SizedBox(height: 20),
                  if (payment.price != null)
                    _buildDetailRow(Icons.attach_money_rounded, 'Harga', 'Rp ${payment.price!.toString().replaceAllMapped(RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (Match m) => '${m[1]}.')}'),
                  if (payment.paymentMethod != null)
                    _buildDetailRow(Icons.credit_card_rounded, 'Metode Pembayaran', payment.paymentMethod!),
                  if (payment.verifiedAt != null)
                    _buildDetailRow(Icons.check_circle_rounded, 'Diverifikasi pada', payment.verifiedAt!),
                  if (payment.invoiceNotes != null && payment.invoiceNotes!.isNotEmpty)
                    _buildDetailRow(Icons.note_rounded, 'Catatan Invoice', payment.invoiceNotes!),
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  Widget _buildOrderInfoCard() {
    return TweenAnimationBuilder<double>(
      duration: const Duration(milliseconds: 600),
      tween: Tween(begin: 0.0, end: 1.0),
      builder: (context, value, child) {
        return Transform.translate(
          offset: Offset(0, 30 * (1 - value)),
          child: Opacity(
            opacity: value,
            child: Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                color: Colors.white.withOpacity(0.05),
                borderRadius: BorderRadius.circular(20),
                border: Border.all(
                  color: Colors.white.withOpacity(0.1),
                  width: 1,
                ),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withOpacity(0.2),
                    blurRadius: 20,
                    offset: const Offset(0, 10),
                  ),
                ],
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: Colors.white.withOpacity(0.1),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Icon(
                          Icons.info_outline_rounded,
                          size: 20,
                          color: Color(0xFFBDC3C7),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Text(
                        'Informasi Pesanan',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w600,
                          color: Colors.white.withOpacity(0.9),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 20),
                  _buildDetailRow(Icons.checkroom_rounded, 'Jenis Pakaian', _currentOrder.clothingType),
                  _buildDetailRow(
                    Icons.design_services_rounded,
                    'Model',
                    _currentOrder.modelType == 'custom' ? 'Custom (Upload Desain)' : 'Griya Jahit',
                  ),
                  _buildDetailRow(
                    Icons.texture_rounded,
                    'Sumber Bahan',
                    _currentOrder.materialSource == 'sendiri' ? 'Bawa Sendiri' : 'Dari Griya Jahit',
                  ),
                  _buildDetailRow(Icons.calendar_today_rounded, 'Tanggal Pengukuran', _currentOrder.scheduleDate),
                  if (_currentOrder.notes != null && _currentOrder.notes!.isNotEmpty)
                    _buildDetailRow(Icons.note_rounded, 'Catatan', _currentOrder.notes!),
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  Widget _buildDetailRow(IconData icon, String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 16),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.all(6),
            decoration: BoxDecoration(
              color: Colors.white.withOpacity(0.1),
              borderRadius: BorderRadius.circular(6),
            ),
            child: Icon(
              icon,
              size: 16,
              color: const Color(0xFFBDC3C7),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: TextStyle(
                    fontSize: 12,
                    color: Colors.white.withOpacity(0.6),
                    fontWeight: FontWeight.w400,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  value,
                  style: const TextStyle(
                    fontSize: 15,
                    color: Colors.white,
                    fontWeight: FontWeight.w500,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDesignCard() {
    return TweenAnimationBuilder<double>(
      duration: const Duration(milliseconds: 700),
      tween: Tween(begin: 0.0, end: 1.0),
      builder: (context, value, child) {
        return Transform.translate(
          offset: Offset(0, 30 * (1 - value)),
          child: Opacity(
            opacity: value,
            child: Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                color: Colors.white.withOpacity(0.05),
                borderRadius: BorderRadius.circular(20),
                border: Border.all(
                  color: Colors.white.withOpacity(0.1),
                  width: 1,
                ),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withOpacity(0.2),
                    blurRadius: 20,
                    offset: const Offset(0, 10),
                  ),
                ],
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: Colors.white.withOpacity(0.1),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Icon(
                          Icons.image_rounded,
                          size: 20,
                          color: Color(0xFFBDC3C7),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Text(
                        'Desain Custom',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w600,
                          color: Colors.white.withOpacity(0.9),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(16),
                    child: Container(
                      width: double.infinity,
                      height: 200,
                      decoration: BoxDecoration(
                        color: Colors.white.withOpacity(0.1),
                        borderRadius: BorderRadius.circular(16),
                      ),
                      child: Image.network(
                        'http://192.168.153.191:8000/storage/${_currentOrder.designFile}',
                        fit: BoxFit.cover,
                        loadingBuilder: (context, child, loadingProgress) {
                          if (loadingProgress == null) return child;
                          return Center(
                            child: CircularProgressIndicator(
                              valueColor: const AlwaysStoppedAnimation<Color>(Color(0xFFBDC3C7)),
                              value: loadingProgress.expectedTotalBytes != null
                                  ? loadingProgress.cumulativeBytesLoaded / loadingProgress.expectedTotalBytes!
                                  : null,
                            ),
                          );
                        },
                        errorBuilder: (ctx, error, stack) => Container(
                          decoration: BoxDecoration(
                            color: Colors.white.withOpacity(0.05),
                            borderRadius: BorderRadius.circular(16),
                          ),
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(
                                Icons.broken_image_rounded,
                                size: 48,
                                color: Colors.white.withOpacity(0.6),
                              ),
                              const SizedBox(height: 8),
                              Text(
                                'Gagal memuat gambar',
                                style: TextStyle(
                                  color: Colors.white.withOpacity(0.6),
                                  fontSize: 14,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  Widget _buildActionButtons() {
    final isCancelable = _currentOrder.status != 'cancelled' && _currentOrder.status != 'finished';
    final canUploadPayment = _currentOrder.status == 'waiting_payment' || 
                            _currentOrder.status == 'schedule_requested' || 
                            _currentOrder.status == 'on_progress';

    return TweenAnimationBuilder<double>(
      duration: const Duration(milliseconds: 800),
      tween: Tween(begin: 0.0, end: 1.0),
      builder: (context, value, child) {
        return Transform.translate(
          offset: Offset(0, 30 * (1 - value)),
          child: Opacity(
            opacity: value,
            child: Column(
              children: [
                if (canUploadPayment) ...[
                  _buildActionButton(
                    icon: Icons.payment_rounded,
                    title: 'Upload Bukti Pembayaran',
                    gradient: LinearGradient(
                      colors: [
                        const Color(0xFF17A2B8),
                        const Color(0xFF138496),
                      ],
                    ),
                    onPressed: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (_) => UploadPaymentScreen(orderId: _currentOrder.id),
                        ),
                      );
                    },
                  ),
                  const SizedBox(height: 16),
                ],
                Row(
                  children: [
                    Expanded(
                      child: _buildActionButton(
                        icon: Icons.edit_rounded,
                        title: 'Edit Pesanan',
                        gradient: LinearGradient(
                          colors: [
                            const Color(0xFFE67E22),
                            const Color(0xFFD35400),
                          ],
                        ),
                        onPressed: () {
                          Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (_) => EditOrderScreen(order: _currentOrder),
                            ),
                          );
                        },
                      ),
                    ),
                    if (isCancelable) ...[
                      const SizedBox(width: 16),
                      Expanded(
                        child: _buildActionButton(
                          icon: Icons.cancel_rounded,
                          title: 'Batalkan',
                          gradient: LinearGradient(
                            colors: [
                              const Color(0xFFE74C3C),
                              const Color(0xFFC0392B),
                            ],
                          ),
                          onPressed: () => _cancelOrder(context),
                        ),
                      ),
                    ],
                  ],
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildActionButton({
    required IconData icon,
    required String title,
    required LinearGradient gradient,
    required VoidCallback onPressed,
  }) {
    return Container(
      height: 56,
      decoration: BoxDecoration(
        gradient: gradient,
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(
            color: gradient.colors[0].withOpacity(0.3),
            blurRadius: 12,
            offset: const Offset(0, 6),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onPressed,
          borderRadius: BorderRadius.circular(16),
          child: Center(
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(icon, color: Colors.white, size: 20),
                const SizedBox(width: 8),
                Text(
                  title,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}