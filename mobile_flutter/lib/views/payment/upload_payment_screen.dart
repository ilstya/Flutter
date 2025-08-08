import 'dart:io';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:dio/dio.dart';
import 'package:shared_preferences/shared_preferences.dart';

class UploadPaymentScreen extends StatefulWidget {
  final int orderId;
  
  const UploadPaymentScreen({super.key, required this.orderId});

  @override
  State<UploadPaymentScreen> createState() => _UploadPaymentScreenState();
}

class _UploadPaymentScreenState extends State<UploadPaymentScreen> with TickerProviderStateMixin {
  File? _paymentProof;
  bool isLoading = false;
  bool isCheckingInvoice = true;
  Map<String, dynamic>? invoiceData;
  
  late AnimationController _animationController;
  late AnimationController _cardAnimationController;
  late Animation<double> _fadeAnimation;
  late Animation<Offset> _slideAnimation;
  late Animation<double> _scaleAnimation;

  @override
  void initState() {
    super.initState();
    _initAnimations();
    _startAnimations();
    _checkInvoiceStatus(); // Add this line to check invoice status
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

  // Add this function to check invoice status
  Future<void> _checkInvoiceStatus() async {
    try {
      SharedPreferences prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('token');
      
      if (token == null) {
        throw Exception('Token tidak ditemukan. Silakan login ulang.');
      }

      final dio = Dio();
      dio.options.connectTimeout = const Duration(seconds: 30);
      dio.options.receiveTimeout = const Duration(seconds: 30);

      print('🔄 Checking invoice status for order ${widget.orderId}');

      final response = await dio.get(
        'http://192.168.153.191:8000/api/orders/${widget.orderId}/payment/status',
        options: Options(
          headers: {
            'Authorization': 'Bearer $token',
            'Accept': 'application/json',
          },
        ),
      );

      print('✅ Invoice check response: ${response.statusCode}');
      print('📄 Full Invoice data: ${response.data}');

      if (response.statusCode == 200 && response.data['success'] == true) {
        final data = response.data['data'];
        
        // Debug print untuk melihat data yang diterima
        print('🔍 Debug - Estimated finish date: ${data['estimated_finish_date']}');
        print('🔍 Debug - Measurement data: ${data['measurement']}');
        print('🔍 Debug - Debug info: ${data['debug_info']}');
        
        setState(() {
          invoiceData = data;
          isCheckingInvoice = false;
        });
      } else {
        throw Exception('Server mengembalikan status ${response.statusCode}');
      }
    } on DioException catch (e) {
      print('❌ Dio Exception: ${e.type}');
      print('📄 Error response: ${e.response?.data}');
      
      String errorMessage;
      if (e.response?.statusCode == 404) {
        errorMessage = e.response?.data['message'] ?? 'Invoice belum dibuat oleh admin. Hubungi admin terlebih dahulu.';
        setState(() {
          invoiceData = null;
          isCheckingInvoice = false;
        });
      } else if (e.response?.statusCode == 401) {
        errorMessage = 'Sesi berakhir. Silakan login ulang.';
        setState(() {
          isCheckingInvoice = false;
        });
      } else {
        errorMessage = 'Gagal memeriksa status invoice: ${e.response?.data['message'] ?? 'Kesalahan jaringan'}';
        setState(() {
          isCheckingInvoice = false;
        });
      }
      
      _showSnackBar(errorMessage, const Color(0xFFE74C3C), Icons.error_rounded);
    } catch (e) {
      print('❌ General Exception: $e');
      setState(() {
        isCheckingInvoice = false;
      });
      _showSnackBar(
        'Terjadi kesalahan: ${e.toString()}',
        const Color(0xFFE74C3C),
        Icons.error_rounded,
      );
    }
  }

  Future<void> _pickImage() async {
    try {
      final ImagePicker picker = ImagePicker();
      final XFile? picked = await picker.pickImage(
        source: ImageSource.gallery,
        maxWidth: 1024,
        maxHeight: 1024,
        imageQuality: 85,
      );
      
      if (picked != null) {
        setState(() {
          _paymentProof = File(picked.path);
        });
        
        _showSnackBar(
          'Bukti pembayaran berhasil dipilih',
          const Color(0xFF27AE60),
          Icons.check_circle_rounded,
        );
      }
    } catch (e) {
      _showSnackBar(
        'Gagal memilih gambar: ${e.toString()}',
        const Color(0xFFE74C3C),
        Icons.error_rounded,
      );
    }
  }

  Future<void> _submit() async {
    // Check if invoice exists and has price
    if (invoiceData == null || invoiceData!['raw_price'] == null) {
      _showSnackBar(
        'Invoice belum dibuat oleh admin. Hubungi admin terlebih dahulu.',
        const Color(0xFFE67E22),
        Icons.warning_rounded,
      );
      return;
    }

    if (_paymentProof == null) {
      _showSnackBar(
        'Silakan pilih bukti pembayaran terlebih dahulu',
        const Color(0xFFE67E22),
        Icons.warning_rounded,
      );
      return;
    }

    setState(() => isLoading = true);

    try {
      SharedPreferences prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('token');
      
      if (token == null) {
        throw Exception('Token tidak ditemukan. Silakan login ulang.');
      }

      final dio = Dio();
      
      // Setup timeout
      dio.options.connectTimeout = const Duration(seconds: 30);
      dio.options.receiveTimeout = const Duration(seconds: 30);
      dio.options.sendTimeout = const Duration(seconds: 60); // Longer timeout for file upload

      // Get file extension
      String fileName = _paymentProof!.path.split('/').last;
      String fileExtension = fileName.split('.').last.toLowerCase();
      
      // Validate file type
      if (!['jpg', 'jpeg', 'png'].contains(fileExtension)) {
        throw Exception('Format file tidak didukung. Gunakan JPG, JPEG, atau PNG.');
      }

      // Check file size (max 2MB - sesuai dengan backend validation)
      int fileSize = await _paymentProof!.length();
      if (fileSize > 2 * 1024 * 1024) {
        throw Exception('Ukuran file terlalu besar. Maksimal 2MB.');
      }

      final formData = FormData.fromMap({
        'proof_file': await MultipartFile.fromFile(
          _paymentProof!.path,
          filename: 'payment_proof_${widget.orderId}_${DateTime.now().millisecondsSinceEpoch}.$fileExtension',
        ),
      });

      print('🔄 Uploading payment proof for order ${widget.orderId}');
      print('📄 File: $fileName (${(fileSize / 1024).toStringAsFixed(1)} KB)');

      final response = await dio.post(
        'http://192.168.153.191:8000/api/orders/${widget.orderId}/payment/upload',
        data: formData,
        options: Options(
          headers: {
            'Authorization': 'Bearer $token',
            'Accept': 'application/json',
            'Content-Type': 'multipart/form-data',
          },
        ),
        onSendProgress: (sent, total) {
          print('📤 Upload progress: ${(sent / total * 100).toStringAsFixed(1)}%');
        },
      );

      print('✅ Upload response: ${response.statusCode}');
      print('📄 Response data: ${response.data}');

      if (response.statusCode == 200 || response.statusCode == 201) {
        if (response.data['success'] == true) {
          _showSnackBar(
            response.data['message'] ?? 'Bukti pembayaran berhasil diunggah!',
            const Color(0xFF27AE60),
            Icons.check_circle_rounded,
          );
          
          // Delay before navigation to show success message
          await Future.delayed(const Duration(seconds: 1));
          
          if (mounted) {
            Navigator.pop(context, true);
          }
        } else {
          throw Exception(response.data['message'] ?? 'Upload gagal');
        }
      } else {
        throw Exception('Server mengembalikan status ${response.statusCode}');
      }
    } on DioException catch (e) {
      print('❌ Dio Exception: ${e.type}');
      print('📄 Error response: ${e.response?.data}');
      
      String errorMessage;
      if (e.type == DioExceptionType.connectionTimeout) {
        errorMessage = 'Koneksi timeout. Periksa koneksi internet Anda.';
      } else if (e.type == DioExceptionType.sendTimeout) {
        errorMessage = 'Upload timeout. File mungkin terlalu besar atau koneksi lambat.';
      } else if (e.type == DioExceptionType.receiveTimeout) {
        errorMessage = 'Server tidak merespons. Coba lagi nanti.';
      } else if (e.response?.statusCode == 413 || e.response?.statusCode == 422) {
        // Handle file too large or validation error
        if (e.response?.data['errors'] != null) {
          final errors = e.response?.data['errors'];
          if (errors is Map && errors.containsKey('proof_file')) {
            errorMessage = errors['proof_file'][0];
          } else {
            errorMessage = e.response?.data['message'] ?? 'File tidak valid.';
          }
        } else {
          errorMessage = e.response?.data['message'] ?? 'File terlalu besar. Maksimal 2MB.';
        }
      } else if (e.response?.statusCode == 400) {
        // Handle business logic errors (like invoice not created)
        errorMessage = e.response?.data['message'] ?? 'Invoice belum dibuat admin. Hubungi admin terlebih dahulu.';
      } else if (e.response?.statusCode == 404) {
        errorMessage = 'Pesanan tidak ditemukan atau Anda tidak memiliki akses.';
      } else if (e.response?.statusCode == 401) {
        errorMessage = 'Sesi berakhir. Silakan login ulang.';
      } else {
        errorMessage = e.response?.data['message'] ?? 'Gagal menghubungi server';
      }
      
      _showSnackBar(errorMessage, const Color(0xFFE74C3C), Icons.error_rounded);
    } catch (e) {
      print('❌ General Exception: $e');
      _showSnackBar(
        'Terjadi kesalahan: ${e.toString()}',
        const Color(0xFFE74C3C),
        Icons.error_rounded,
      );
    } finally {
      if (mounted) {
        setState(() => isLoading = false);
      }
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

  @override
  void dispose() {
    _animationController.dispose();
    _cardAnimationController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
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
          child: Column(
            children: [
              _buildHeader(),
              if (isCheckingInvoice)
                Expanded(
                  child: Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        const CircularProgressIndicator(
                          valueColor: AlwaysStoppedAnimation<Color>(Color(0xFFBDC3C7)),
                        ),
                        const SizedBox(height: 16),
                        Text(
                          'Memeriksa status invoice...',
                          style: TextStyle(
                            color: Colors.white.withOpacity(0.7),
                            fontSize: 16,
                          ),
                        ),
                      ],
                    ),
                  ),
                )
              else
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
                      'Upload Pembayaran',
                      style: TextStyle(
                        fontSize: 24,
                        fontWeight: FontWeight.bold,
                        color: Colors.white,
                        letterSpacing: 0.8,
                      ),
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    'Unggah bukti pembayaran Anda',
                    style: TextStyle(
                      fontSize: 14,
                      color: Colors.white.withOpacity(0.7),
                      fontWeight: FontWeight.w300,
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

  Widget _buildContent() {
    return ListView(
      padding: const EdgeInsets.fromLTRB(24, 0, 24, 24),
      children: [
        _buildOrderInfoCard(),
        const SizedBox(height: 20),
        // Show invoice info card if invoice data exists
        if (invoiceData != null) ...[
          _buildInvoiceInfoCard(),
          const SizedBox(height: 20),
        ],
        _buildImageUploadCard(),
        const SizedBox(height: 20),
        _buildInstructionsCard(),
        const SizedBox(height: 32),
        _buildUploadButton(),
      ],
    );
  }

  Widget _buildOrderInfoCard() {
    return ScaleTransition(
      scale: _scaleAnimation,
      child: Container(
        padding: const EdgeInsets.all(24),
        decoration: BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [
              const Color(0xFF17A2B8),
              const Color(0xFF138496),
            ],
          ),
          borderRadius: BorderRadius.circular(20),
          boxShadow: [
            BoxShadow(
              color: const Color(0xFF17A2B8).withOpacity(0.3),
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
              child: const Icon(
                Icons.receipt_long_rounded,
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
                    'Pesanan',
                    style: TextStyle(
                      fontSize: 14,
                      color: Colors.white.withOpacity(0.9),
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    '#${widget.orderId}',
                    style: const TextStyle(
                      fontSize: 24,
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

  Widget _buildInvoiceInfoCard() {
    return TweenAnimationBuilder<double>(
      duration: const Duration(milliseconds: 500),
      tween: Tween(begin: 0.0, end: 1.0),
      builder: (context, value, child) {
        return Transform.translate(
          offset: Offset(0, 30 * (1 - value)),
          child: Opacity(
            opacity: value,
            child: Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [
                    const Color(0xFF2ECC71),
                    const Color(0xFF27AE60),
                  ],
                ),
                borderRadius: BorderRadius.circular(16),
                boxShadow: [
                  BoxShadow(
                    color: const Color(0xFF27AE60).withOpacity(0.3),
                    blurRadius: 15,
                    offset: const Offset(0, 8),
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
                          color: Colors.white.withOpacity(0.2),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Icon(
                          Icons.receipt_long_rounded,
                          color: Colors.white,
                          size: 20,
                        ),
                      ),
                      const SizedBox(width: 12),
                      const Text(
                        'Detail Pesanan & Invoice',
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                          color: Colors.white,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  
                  // Order Basic Info
                  if (invoiceData!['clothing_type'] != null && invoiceData!['clothing_type'] != 'Tidak ditentukan') ...[
                    _buildInfoRow('Jenis Pakaian', invoiceData!['clothing_type']),
                    const SizedBox(height: 8),
                  ],
                  
                  if (invoiceData!['estimated_finish_date'] != null) ...[
                    _buildInfoRow('Estimasi Selesai', invoiceData!['estimated_finish_date']),
                    const SizedBox(height: 8),
                  ] else ...[
                    // Debug: tampilkan jika tidak ada estimasi
                    _buildInfoRow('Estimasi Selesai', 'Belum ditentukan'),
                    const SizedBox(height: 8),
                  ],
                  
                  if (invoiceData!['raw_price'] != null) ...[
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          'Total Pembayaran:',
                          style: TextStyle(
                            color: Colors.white.withOpacity(0.9),
                            fontSize: 14,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                        Text(
                          'Rp ${invoiceData!['price']}',
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 18,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          'Status Verifikasi:',
                          style: TextStyle(
                            color: Colors.white.withOpacity(0.9),
                            fontSize: 14,
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                          decoration: BoxDecoration(
                            color: (invoiceData!['is_verified'] == true) 
                                ? Colors.white.withOpacity(0.2)
                                : Colors.orange.withOpacity(0.3),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Text(
                            (invoiceData!['is_verified'] == true) ? 'Terverifikasi' : 'Belum Verifikasi',
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 12,
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                        ),
                      ],
                    ),
                    
                    // Measurement Info
                    if (invoiceData!['measurement'] != null && invoiceData!['measurement']['has_measurements'] == true) ...[
                      const SizedBox(height: 16),
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: Colors.white.withOpacity(0.1),
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(
                            color: Colors.white.withOpacity(0.2),
                            width: 1,
                          ),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Icon(
                                  Icons.straighten_rounded,
                                  color: Colors.white.withOpacity(0.9),
                                  size: 16,
                                ),
                                const SizedBox(width: 8),
                                Text(
                                  'Ukuran Tubuh',
                                  style: TextStyle(
                                    color: Colors.white.withOpacity(0.9),
                                    fontSize: 14,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 8),
                            Wrap(
                              spacing: 12,
                              runSpacing: 4,
                              children: [
                                if (invoiceData!['measurement']['chest'] != null)
                                  _buildMeasurementChip('Dada', '${invoiceData!['measurement']['chest']} cm'),
                                if (invoiceData!['measurement']['waist'] != null)
                                  _buildMeasurementChip('Pinggang', '${invoiceData!['measurement']['waist']} cm'),
                                if (invoiceData!['measurement']['hips'] != null)
                                  _buildMeasurementChip('Pinggul', '${invoiceData!['measurement']['hips']} cm'),
                                if (invoiceData!['measurement']['length'] != null)
                                  _buildMeasurementChip('Panjang', '${invoiceData!['measurement']['length']} cm'),
                                if (invoiceData!['measurement']['sleeve_length'] != null)
                                  _buildMeasurementChip('Lengan', '${invoiceData!['measurement']['sleeve_length']} cm'),
                              ],
                            ),
                            if (invoiceData!['measurement']['notes'] != null && 
                                invoiceData!['measurement']['notes'].isNotEmpty) ...[
                              const SizedBox(height: 8),
                              Text(
                                'Catatan: ${invoiceData!['measurement']['notes']}',
                                style: TextStyle(
                                  color: Colors.white.withOpacity(0.8),
                                  fontSize: 12,
                                  fontStyle: FontStyle.italic,
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                    ] else if (invoiceData!['measurement'] == null) ...[
                      // Tampilkan info jika measurement belum ada
                      const SizedBox(height: 16),
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: Colors.orange.withOpacity(0.2),
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(
                            color: Colors.orange.withOpacity(0.3),
                            width: 1,
                          ),
                        ),
                        child: Row(
                          children: [
                            const Icon(
                              Icons.straighten_rounded,
                              color: Colors.orange,
                              size: 16,
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                'Ukuran tubuh belum diambil oleh admin',
                                style: TextStyle(
                                  color: Colors.white.withOpacity(0.9),
                                  fontSize: 13,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                    
                    if (invoiceData!['proof_file'] != null) ...[
                      const SizedBox(height: 12),
                      Row(
                        children: [
                          Icon(
                            Icons.check_circle_rounded,
                            color: Colors.white.withOpacity(0.9),
                            size: 16,
                          ),
                          const SizedBox(width: 8),
                          Text(
                            'Bukti pembayaran sudah diunggah',
                            style: TextStyle(
                              color: Colors.white.withOpacity(0.9),
                              fontSize: 14,
                            ),
                          ),
                        ],
                      ),
                    ],
                  ] else ...[
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: Colors.orange.withOpacity(0.2),
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(
                          color: Colors.orange.withOpacity(0.3),
                          width: 1,
                        ),
                      ),
                      child: Row(
                        children: [
                          const Icon(
                            Icons.warning_rounded,
                            color: Colors.orange,
                            size: 20,
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              'Invoice belum dibuat oleh admin. Hubungi admin untuk membuat invoice terlebih dahulu.',
                              style: TextStyle(
                                color: Colors.white.withOpacity(0.9),
                                fontSize: 13,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  Widget _buildInfoRow(String label, String value) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          '$label:',
          style: TextStyle(
            color: Colors.white.withOpacity(0.9),
            fontSize: 14,
          ),
        ),
        Text(
          value,
          style: const TextStyle(
            color: Colors.white,
            fontSize: 14,
            fontWeight: FontWeight.w600,
          ),
        ),
      ],
    );
  }

  Widget _buildMeasurementChip(String label, String value) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: Colors.white.withOpacity(0.15),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Text(
        '$label: $value',
        style: TextStyle(
          color: Colors.white.withOpacity(0.9),
          fontSize: 11,
          fontWeight: FontWeight.w500,
        ),
      ),
    );
  }

  Widget _buildImageUploadCard() {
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
                          Icons.image_rounded,
                          size: 20,
                          color: Color(0xFFBDC3C7),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Text(
                        'Bukti Pembayaran',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w600,
                          color: Colors.white.withOpacity(0.9),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 20),
                  
                  // Image preview or placeholder
                  Container(
                    width: double.infinity,
                    height: 200,
                    decoration: BoxDecoration(
                      color: Colors.white.withOpacity(0.05),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                        color: Colors.white.withOpacity(0.1),
                        width: 1,
                      ),
                    ),
                    child: _paymentProof != null
                        ? ClipRRect(
                            borderRadius: BorderRadius.circular(16),
                            child: Image.file(
                              _paymentProof!,
                              fit: BoxFit.cover,
                              errorBuilder: (context, error, stackTrace) => Container(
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
                          )
                        : Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(
                                Icons.add_photo_alternate_rounded,
                                size: 48,
                                color: Colors.white.withOpacity(0.5),
                              ),
                              const SizedBox(height: 12),
                              Text(
                                'Belum ada bukti yang dipilih',
                                style: TextStyle(
                                  color: Colors.white.withOpacity(0.7),
                                  fontSize: 16,
                                  fontWeight: FontWeight.w500,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                'Tap tombol di bawah untuk memilih',
                                style: TextStyle(
                                  color: Colors.white.withOpacity(0.5),
                                  fontSize: 14,
                                ),
                              ),
                            ],
                          ),
                  ),
                  
                  const SizedBox(height: 20),
                  
                  // Pick image button
                  Container(
                    width: double.infinity,
                    height: 56,
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        colors: [
                          const Color(0xFF17A2B8),
                          const Color(0xFF138496),
                        ],
                      ),
                      borderRadius: BorderRadius.circular(16),
                      boxShadow: [
                        BoxShadow(
                          color: const Color(0xFF17A2B8).withOpacity(0.3),
                          blurRadius: 12,
                          offset: const Offset(0, 6),
                        ),
                      ],
                    ),
                    child: Material(
                      color: Colors.transparent,
                      child: InkWell(
                        onTap: _pickImage,
                        borderRadius: BorderRadius.circular(16),
                        child: Center(
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              const Icon(
                                Icons.photo_library_rounded,
                                color: Colors.white,
                                size: 20,
                              ),
                              const SizedBox(width: 8),
                              Text(
                                _paymentProof != null ? 'Ganti Gambar' : 'Pilih dari Galeri',
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 16,
                                  fontWeight: FontWeight.w600,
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

  Widget _buildInstructionsCard() {
    return TweenAnimationBuilder<double>(
      duration: const Duration(milliseconds: 700),
      tween: Tween(begin: 0.0, end: 1.0),
      builder: (context, value, child) {
        return Transform.translate(
          offset: Offset(0, 30 * (1 - value)),
          child: Opacity(
            opacity: value,
            child: Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                color: Colors.white.withOpacity(0.05),
                borderRadius: BorderRadius.circular(16),
                border: Border.all(
                  color: Colors.white.withOpacity(0.1),
                  width: 1,
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(6),
                        decoration: BoxDecoration(
                          color: const Color(0xFFE67E22).withOpacity(0.2),
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: const Icon(
                          Icons.info_outline_rounded,
                          size: 16,
                          color: Color(0xFFE67E22),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Text(
                        'Panduan Upload',
                        style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w600,
                          color: Colors.white.withOpacity(0.9),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Text(
                    '• Format yang didukung: JPG, JPEG, PNG\n'
                    '• Maksimal ukuran file: 2MB\n'
                    '• Pastikan gambar jelas dan mudah dibaca\n'
                    '• Invoice harus sudah dibuat oleh admin\n'
                    '• Sertakan informasi pesanan dalam screenshot',
                    style: TextStyle(
                      color: Colors.white.withOpacity(0.7),
                      fontSize: 13,
                      height: 1.5,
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

  Widget _buildUploadButton() {
    return TweenAnimationBuilder<double>(
      duration: const Duration(milliseconds: 800),
      tween: Tween(begin: 0.0, end: 1.0),
      builder: (context, value, child) {
        return Transform.scale(
          scale: value,
          child: Container(
            width: double.infinity,
            height: 56,
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: [
                  const Color(0xFF27AE60),
                  const Color(0xFF229954),
                ],
              ),
              borderRadius: BorderRadius.circular(16),
              boxShadow: [
                BoxShadow(
                  color: const Color(0xFF27AE60).withOpacity(0.3),
                  blurRadius: 12,
                  offset: const Offset(0, 6),
                ),
              ],
            ),
            child: Material(
              color: Colors.transparent,
              child: InkWell(
                onTap: isLoading ? null : _submit,
                borderRadius: BorderRadius.circular(16),
                child: Center(
                  child: isLoading
                      ? Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const SizedBox(
                              width: 20,
                              height: 20,
                              child: CircularProgressIndicator(
                                valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                                strokeWidth: 2,
                              ),
                            ),
                            const SizedBox(width: 12),
                            Text(
                              'Mengupload...',
                              style: TextStyle(
                                color: Colors.white.withOpacity(0.8),
                                fontSize: 16,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                        )
                      : Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const Icon(
                              Icons.cloud_upload_rounded,
                              color: Colors.white,
                              size: 20,
                            ),
                            const SizedBox(width: 8),
                            const Text(
                              'Upload Sekarang',
                              style: TextStyle(
                                color: Colors.white,
                                fontSize: 16,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                        ),
                ),
              ),
            ),
          ),
        );
      },
    );
  }
}