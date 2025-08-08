import 'dart:io';
import 'package:flutter/material.dart';
import 'package:dio/dio.dart';
import 'package:image_picker/image_picker.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:mobile_flutter/models/order.dart';

class EditOrderScreen extends StatefulWidget {
  final Order order;

  const EditOrderScreen({super.key, required this.order});

  @override
  State<EditOrderScreen> createState() => _EditOrderScreenState();
}

class _EditOrderScreenState extends State<EditOrderScreen> with TickerProviderStateMixin {
  final _formKey = GlobalKey<FormState>();
  late TextEditingController clothingController;
  late TextEditingController noteController;
  late String modelType;
  late String materialSource;
  DateTime? selectedDate;
  File? newDesignFile;
  bool isLoading = false;

  late AnimationController _animationController;
  late AnimationController _formAnimationController;
  late Animation<double> _fadeAnimation;
  late Animation<Offset> _slideAnimation;

  @override
  void initState() {
    super.initState();
    _initData();
    _initAnimations();
    _startAnimations();
  }

  void _initData() {
    modelType = widget.order.modelType;
    materialSource = widget.order.materialSource;
    selectedDate = DateTime.tryParse(widget.order.scheduleDate);
    clothingController = TextEditingController(text: widget.order.clothingType);
    noteController = TextEditingController(text: widget.order.notes ?? '');
  }

  void _initAnimations() {
    _animationController = AnimationController(
      duration: const Duration(milliseconds: 800),
      vsync: this,
    );
    
    _formAnimationController = AnimationController(
      duration: const Duration(milliseconds: 600),
      vsync: this,
    );
    
    _fadeAnimation = Tween<double>(begin: 0.0, end: 1.0).animate(
      CurvedAnimation(parent: _animationController, curve: Curves.easeInOut),
    );
    
    _slideAnimation = Tween<Offset>(
      begin: const Offset(0, 0.3),
      end: Offset.zero,
    ).animate(CurvedAnimation(parent: _formAnimationController, curve: Curves.easeOutBack));
  }

  void _startAnimations() {
    _animationController.forward();
    Future.delayed(const Duration(milliseconds: 200), () {
      _formAnimationController.forward();
    });
  }

  Future<void> _pickDate() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: selectedDate ?? DateTime.now().add(const Duration(days: 1)),
      firstDate: DateTime.now(),
      lastDate: DateTime.now().add(const Duration(days: 365)),
      builder: (context, child) {
        return Theme(
          data: Theme.of(context).copyWith(
            colorScheme: const ColorScheme.dark(
              primary: Color(0xFFBDC3C7),
              onPrimary: Color(0xFF2C3E50),
              surface: Color(0xFF34495E),
              onSurface: Colors.white,
            ),
          ),
          child: child!,
        );
      },
    );
    if (picked != null) {
      setState(() => selectedDate = picked);
    }
  }

  Future<void> _pickImage() async {
    try {
      final picked = await ImagePicker().pickImage(
        source: ImageSource.gallery,
        maxWidth: 1024,
        maxHeight: 1024,
        imageQuality: 85,
      );
      if (picked != null) {
        setState(() => newDesignFile = File(picked.path));
        _showSnackBar(
          'Gambar berhasil dipilih',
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
    if (!_formKey.currentState!.validate()) {
      _showSnackBar(
        'Mohon lengkapi semua field yang wajib diisi',
        const Color(0xFFE67E22),
        Icons.warning_rounded,
      );
      return;
    }

    if (selectedDate == null) {
      _showSnackBar(
        'Mohon pilih tanggal pengukuran',
        const Color(0xFFE67E22),
        Icons.calendar_today_rounded,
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
      dio.options.sendTimeout = const Duration(seconds: 30);

      // Prepare form data
      Map<String, dynamic> formDataMap = {
        'model_type': modelType,
        'clothing_type': clothingController.text.trim(),
        'material_source': materialSource,
        'schedule_date': selectedDate!.toIso8601String().split('T')[0],
        'notes': noteController.text.trim(),
        '_method': 'PUT', // Laravel method spoofing for form-data
      };

      // Add design file if selected
      if (newDesignFile != null) {
        formDataMap['design_file'] = await MultipartFile.fromFile(
          newDesignFile!.path,
          filename: newDesignFile!.path.split('/').last,
        );
      }

      final formData = FormData.fromMap(formDataMap);

      print('🔄 Sending request to update order ${widget.order.id}');
      print('📄 Form data: ${formDataMap.keys.toList()}');

      // Use POST with method spoofing instead of PUT for multipart
      final response = await dio.post(
        'http://192.168.153.191:8000/api/orders/${widget.order.id}',
        data: formData,
        options: Options(
          headers: {
            'Authorization': 'Bearer $token',
            'Accept': 'application/json',
            'Content-Type': 'multipart/form-data',
          },
        ),
      );

      print('✅ Response received: ${response.statusCode}');
      print('📄 Response data: ${response.data}');

      if (response.statusCode == 200 || response.statusCode == 201) {
        _showSnackBar(
          'Pesanan berhasil diperbarui!',
          const Color(0xFF27AE60),
          Icons.check_circle_rounded,
        );
        
        // Delay before navigation to show success message
        await Future.delayed(const Duration(seconds: 1));
        
        if (mounted) {
          Navigator.pop(context, true);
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
      } else if (e.type == DioExceptionType.receiveTimeout) {
        errorMessage = 'Server tidak merespons. Coba lagi nanti.';
      } else if (e.response?.statusCode == 422) {
        // Validation errors
        final errors = e.response?.data['errors'];
        if (errors != null && errors is Map) {
          errorMessage = errors.values.first[0];
        } else {
          errorMessage = e.response?.data['message'] ?? 'Data tidak valid';
        }
      } else if (e.response?.statusCode == 401) {
        errorMessage = 'Sesi berakhir. Silakan login ulang.';
      } else if (e.response?.statusCode == 404) {
        errorMessage = 'Pesanan tidak ditemukan.';
      } else {
        errorMessage = e.response?.data['message'] ?? 'Gagal menghubungi server';
      }
      
      _showSnackBar(
        errorMessage,
        const Color(0xFFE74C3C),
        Icons.error_rounded,
      );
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
    clothingController.dispose();
    noteController.dispose();
    _animationController.dispose();
    _formAnimationController.dispose();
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
              Expanded(
                child: SlideTransition(
                  position: _slideAnimation,
                  child: _buildForm(),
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
                      'Edit Pesanan',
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
                    'Perbarui detail pesanan Anda',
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

  Widget _buildForm() {
    return Form(
      key: _formKey,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(24, 0, 24, 24),
        children: [
          _buildFormSection(
            title: 'Tipe Model',
            icon: Icons.design_services_rounded,
            child: _buildDropdownField(
              value: modelType,
              items: const [
                DropdownMenuItem(value: 'griyajahit', child: Text('Griya Jahit')),
                DropdownMenuItem(value: 'custom', child: Text('Custom (Upload Desain)')),
              ],
              onChanged: (val) => setState(() => modelType = val!),
            ),
          ),
          
          const SizedBox(height: 20),
          
          _buildFormSection(
            title: 'Jenis Pakaian',
            icon: Icons.checkroom_rounded,
            child: _buildTextFormField(
              controller: clothingController,
              hintText: 'Contoh: Baju, Celana, Dress, dll',
              validator: (value) => value!.isEmpty ? 'Jenis pakaian wajib diisi' : null,
            ),
          ),
          
          const SizedBox(height: 20),
          
          _buildFormSection(
            title: 'Sumber Bahan',
            icon: Icons.texture_rounded,
            child: _buildDropdownField(
              value: materialSource,
              items: const [
                DropdownMenuItem(value: 'griyajahit', child: Text('Dari Griya Jahit')),
                DropdownMenuItem(value: 'sendiri', child: Text('Bawa Sendiri')),
              ],
              onChanged: (val) => setState(() => materialSource = val!),
            ),
          ),
          
          const SizedBox(height: 20),
          
          _buildFormSection(
            title: 'Tanggal Pengukuran',
            icon: Icons.calendar_today_rounded,
            child: _buildDateSelector(),
          ),
          
          if (modelType == 'custom') ...[
            const SizedBox(height: 20),
            _buildFormSection(
              title: 'Desain Custom',
              icon: Icons.image_rounded,
              child: _buildDesignSection(),
            ),
          ],
          
          const SizedBox(height: 20),
          
          _buildFormSection(
            title: 'Catatan Tambahan',
            icon: Icons.note_add_rounded,
            child: _buildTextFormField(
              controller: noteController,
              hintText: 'Tambahkan catatan khusus untuk pesanan Anda',
              maxLines: 4,
              isRequired: false,
            ),
          ),
          
          const SizedBox(height: 32),
          
          _buildSubmitButton(),
        ],
      ),
    );
  }

  Widget _buildFormSection({
    required String title,
    required IconData icon,
    required Widget child,
  }) {
    return TweenAnimationBuilder<double>(
      duration: const Duration(milliseconds: 600),
      tween: Tween(begin: 0.0, end: 1.0),
      builder: (context, value, _) {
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
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withOpacity(0.1),
                    blurRadius: 10,
                    offset: const Offset(0, 5),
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
                        child: Icon(
                          icon,
                          size: 20,
                          color: const Color(0xFFBDC3C7),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Text(
                        title,
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                          color: Colors.white.withOpacity(0.9),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  child,
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  Widget _buildDropdownField({
    required String value,
    required List<DropdownMenuItem<String>> items,
    required Function(String?) onChanged,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      decoration: BoxDecoration(
        color: Colors.white.withOpacity(0.1),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: Colors.white.withOpacity(0.2),
          width: 1,
        ),
      ),
      child: DropdownButtonHideUnderline(
        child: DropdownButton<String>(
          value: value,
          isExpanded: true,
          dropdownColor: const Color(0xFF34495E),
          style: const TextStyle(color: Colors.white),
          icon: Icon(
            Icons.keyboard_arrow_down_rounded,
            color: Colors.white.withOpacity(0.7),
          ),
          items: items.map((item) {
            return DropdownMenuItem<String>(
              value: item.value,
              child: Text(
                (item.child as Text).data!,
                style: const TextStyle(color: Colors.white),
              ),
            );
          }).toList(),
          onChanged: onChanged,
        ),
      ),
    );
  }

  Widget _buildTextFormField({
    required TextEditingController controller,
    required String hintText,
    String? Function(String?)? validator,
    int maxLines = 1,
    bool isRequired = true,
  }) {
    return TextFormField(
      controller: controller,
      maxLines: maxLines,
      style: const TextStyle(color: Colors.white),
      decoration: InputDecoration(
        hintText: hintText,
        hintStyle: TextStyle(color: Colors.white.withOpacity(0.5)),
        filled: true,
        fillColor: Colors.white.withOpacity(0.1),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: Colors.white.withOpacity(0.2)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: Colors.white.withOpacity(0.2)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: Color(0xFFBDC3C7), width: 2),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: Color(0xFFE74C3C), width: 2),
        ),
        contentPadding: const EdgeInsets.all(16),
      ),
      validator: isRequired ? validator : null,
    );
  }

  Widget _buildDateSelector() {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white.withOpacity(0.1),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: Colors.white.withOpacity(0.2),
          width: 1,
        ),
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: _pickDate,
          borderRadius: BorderRadius.circular(12),
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              children: [
                Icon(
                  Icons.calendar_today_rounded,
                  color: Colors.white.withOpacity(0.7),
                  size: 20,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    selectedDate == null
                        ? 'Pilih tanggal pengukuran'
                        : 'Tanggal: ${selectedDate!.day}/${selectedDate!.month}/${selectedDate!.year}',
                    style: TextStyle(
                      color: selectedDate == null 
                          ? Colors.white.withOpacity(0.5)
                          : Colors.white,
                      fontSize: 16,
                    ),
                  ),
                ),
                Icon(
                  Icons.arrow_forward_ios_rounded,
                  color: Colors.white.withOpacity(0.5),
                  size: 16,
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildDesignSection() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Show existing design if available and no new file selected
        if (widget.order.designFile != null && newDesignFile == null) ...[
          Text(
            'Desain Saat Ini:',
            style: TextStyle(
              color: Colors.white.withOpacity(0.7),
              fontSize: 14,
              fontWeight: FontWeight.w500,
            ),
          ),
          const SizedBox(height: 8),
          ClipRRect(
            borderRadius: BorderRadius.circular(12),
            child: Container(
              width: double.infinity,
              height: 180,
              decoration: BoxDecoration(
                color: Colors.white.withOpacity(0.1),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Image.network(
                'http://192.168.153.191:8000/storage/${widget.order.designFile}',
                fit: BoxFit.cover,
                errorBuilder: (ctx, _, __) => Container(
                  decoration: BoxDecoration(
                    color: Colors.white.withOpacity(0.05),
                    borderRadius: BorderRadius.circular(12),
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
                        'Gagal memuat desain lama',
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
          const SizedBox(height: 16),
        ],

        // File upload button/status
        Container(
          decoration: BoxDecoration(
            color: Colors.white.withOpacity(0.1),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(
              color: Colors.white.withOpacity(0.2),
              width: 1,
            ),
          ),
          child: Material(
            color: Colors.transparent,
            child: InkWell(
              onTap: _pickImage,
              borderRadius: BorderRadius.circular(12),
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  children: [
                    if (newDesignFile == null) ...[
                      Icon(
                        Icons.cloud_upload_rounded,
                        color: Colors.white.withOpacity(0.7),
                        size: 32,
                      ),
                      const SizedBox(height: 8),
                      Text(
                        widget.order.designFile != null
                            ? 'Tap untuk mengganti desain'
                            : 'Tap untuk upload gambar desain',
                        style: TextStyle(
                          color: Colors.white.withOpacity(0.7),
                          fontSize: 14,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        'Format: JPG, PNG',
                        style: TextStyle(
                          color: Colors.white.withOpacity(0.5),
                          fontSize: 12,
                        ),
                      ),
                    ] else ...[
                      Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.all(8),
                            decoration: BoxDecoration(
                              color: const Color(0xFF27AE60).withOpacity(0.2),
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: const Icon(
                              Icons.check_circle_rounded,
                              color: Color(0xFF27AE60),
                              size: 20,
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  'Desain baru dipilih:',
                                  style: TextStyle(
                                    color: Colors.white.withOpacity(0.7),
                                    fontSize: 12,
                                  ),
                                ),
                                Text(
                                  newDesignFile!.path.split('/').last,
                                  style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 14,
                                    fontWeight: FontWeight.w500,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          TextButton(
                            onPressed: () => setState(() => newDesignFile = null),
                            child: const Text(
                              'Hapus',
                              style: TextStyle(color: Color(0xFFE74C3C)),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildSubmitButton() {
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
                      ? const SizedBox(
                          width: 24,
                          height: 24,
                          child: CircularProgressIndicator(
                            valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                            strokeWidth: 2,
                          ),
                        )
                      : Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const Icon(
                              Icons.save_rounded,
                              color: Colors.white,
                              size: 20,
                            ),
                            const SizedBox(width: 8),
                            const Text(
                              'Simpan Perubahan',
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