import 'dart:async';
import 'package:dio/dio.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../models/order.dart';

class ApiService {
  static const String baseUrl = 'http://192.168.153.191:8000/api';
  final Dio _dio = Dio();
  
  // Timer untuk polling otomatis
  Timer? _pollingTimer;
  
  // Stream controller untuk broadcast perubahan status
  final StreamController<List<Order>> _ordersController = StreamController<List<Order>>.broadcast();
  final StreamController<Order> _orderDetailController = StreamController<Order>.broadcast();
  
  // Getters untuk stream
  Stream<List<Order>> get ordersStream => _ordersController.stream;
  Stream<Order> get orderDetailStream => _orderDetailController.stream;
  
  // Cache untuk menyimpan data terakhir
  List<Order>? _cachedOrders;
  Order? _cachedOrderDetail;

  // Constructor untuk setup interceptors
  ApiService() {
    _setupInterceptors();
  }

  void _setupInterceptors() {
    _dio.interceptors.add(InterceptorsWrapper(
      onRequest: (options, handler) {
        print('📤 [${options.method}] ${options.uri}');
        print('📦 Headers: ${options.headers}');
        if (options.data != null && options.data is! FormData) {
          print('📦 Data: ${options.data}');
        }
        handler.next(options);
      },
      onResponse: (response, handler) {
        print('✅ [${response.statusCode}] ${response.requestOptions.uri}');
        print('📦 Response: ${response.data}');
        handler.next(response);
      },
      onError: (error, handler) {
        print('❌ [${error.response?.statusCode}] ${error.requestOptions.uri}');
        print('❌ Error: ${error.response?.data ?? error.message}');
        handler.next(error);
      },
    ));
  }

  // FIXED: Ambil daftar semua pesanan user
  Future<List<Order>> getOrders() async {
    try {
      SharedPreferences prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('token');
      
      if (token == null) {
        throw Exception('Token tidak ditemukan. Silakan login kembali.');
      }
      
      final response = await _dio.get(
        '$baseUrl/orders',
        options: Options(
          headers: {
            'Authorization': 'Bearer $token',
            'Accept': 'application/json',
          },
        ),
      );
      
      if (response.statusCode == 200) {
        // PERBAIKAN: Handle struktur response dari PHP
        final responseData = response.data;
        
        // Cek apakah response dalam format {success, message, data}
        if (responseData is Map<String, dynamic>) {
          if (responseData.containsKey('success') && 
              responseData['success'] == true && 
              responseData.containsKey('data')) {
            
            // Ambil data array dari field 'data'
            final List ordersData = responseData['data'];
            final orders = ordersData.map((json) => Order.fromJson(json)).toList();
            
            // Update cache dan broadcast perubahan
            _cachedOrders = orders;
            _ordersController.add(orders);
            
            return orders;
            
          } else {
            // Handle error response
            final message = responseData['message'] ?? 'Gagal memuat daftar pesanan';
            throw Exception(message);
          }
        } 
        // Fallback: jika response langsung berupa array
        else if (responseData is List) {
          final orders = responseData.map((json) => Order.fromJson(json)).toList();
          
          // Update cache dan broadcast perubahan
          _cachedOrders = orders;
          _ordersController.add(orders);
          
          return orders;
        } 
        else {
          throw Exception('Format response tidak valid');
        }
      } else {
        throw Exception('HTTP ${response.statusCode}: Gagal memuat daftar pesanan');
      }
      
    } on DioException catch (e) {
      if (e.response?.statusCode == 401) {
        throw Exception('Sesi telah berakhir. Silakan login kembali.');
      } else if (e.response?.statusCode == 404) {
        // Return empty list jika tidak ada pesanan
        final emptyOrders = <Order>[];
        _cachedOrders = emptyOrders;
        _ordersController.add(emptyOrders);
        return emptyOrders;
      } else {
        final message = e.response?.data is Map<String, dynamic>
            ? e.response?.data['message'] ?? 'Gagal memuat daftar pesanan'
            : 'Tidak dapat terhubung ke server';
        throw Exception(message);
      }
    } catch (e) {
      print('Error dalam getOrders: $e');
      throw Exception('Gagal memuat daftar pesanan: $e');
    }
  }

  // FIXED: Ambil detail pesanan berdasarkan ID
  Future<Order> fetchOrderDetail(int orderId) async {
    try {
      SharedPreferences prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('token');
      
      if (token == null) {
        throw Exception('Token tidak ditemukan. Silakan login kembali.');
      }
      
      final response = await _dio.get(
        '$baseUrl/orders/$orderId',
        options: Options(
          headers: {
            'Authorization': 'Bearer $token',
            'Accept': 'application/json',
          },
        ),
      );
      
      if (response.statusCode == 200) {
        // PERBAIKAN: Handle struktur response dari PHP
        final responseData = response.data;
        
        // Cek apakah response dalam format {success, message, data}
        if (responseData is Map<String, dynamic>) {
          if (responseData.containsKey('success') && 
              responseData['success'] == true && 
              responseData.containsKey('data')) {
            
            // Ambil data order dari field 'data'
            final order = Order.fromJson(responseData['data']);
            
            // Update cache dan broadcast perubahan
            _cachedOrderDetail = order;
            _orderDetailController.add(order);
            
            return order;
            
          } else {
            // Handle error response
            final message = responseData['message'] ?? 'Gagal mengambil detail pesanan';
            throw Exception(message);
          }
        } 
        // Fallback: jika response langsung berupa object order
        else {
          final order = Order.fromJson(responseData);
          
          // Update cache dan broadcast perubahan
          _cachedOrderDetail = order;
          _orderDetailController.add(order);
          
          return order;
        }
      } else {
        throw Exception('HTTP ${response.statusCode}: Gagal mengambil detail pesanan');
      }
      
    } on DioException catch (e) {
      if (e.response?.statusCode == 401) {
        throw Exception('Sesi telah berakhir. Silakan login kembali.');
      } else if (e.response?.statusCode == 404) {
        throw Exception('Pesanan tidak ditemukan atau tidak dapat diakses.');
      } else {
        final message = e.response?.data is Map<String, dynamic>
            ? e.response?.data['message'] ?? 'Gagal mengambil detail pesanan'
            : 'Tidak dapat terhubung ke server';
        throw Exception(message);
      }
    } catch (e) {
      print('Error dalam fetchOrderDetail: $e');
      throw Exception('Gagal mengambil detail pesanan: $e');
    }
  }

  // FIXED: Ambil status pembayaran
  Future<Map<String, dynamic>> getPaymentStatus(int orderId) async {
    try {
      SharedPreferences prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('token');
      
      if (token == null) {
        throw Exception('Token tidak ditemukan. Silakan login kembali.');
      }
      
      final response = await _dio.get(
        '$baseUrl/orders/$orderId/payment-status',
        options: Options(
          headers: {
            'Authorization': 'Bearer $token',
            'Accept': 'application/json',
          },
        ),
      );
      
      if (response.statusCode == 200) {
        final responseData = response.data;
        
        // Handle response structure
        if (responseData is Map<String, dynamic>) {
          if (responseData.containsKey('success') && 
              responseData['success'] == true && 
              responseData.containsKey('data')) {
            
            return responseData['data'];
          } else {
            final message = responseData['message'] ?? 'Gagal mengambil status pembayaran';
            throw Exception(message);
          }
        } else {
          return responseData;
        }
      } else {
        throw Exception('HTTP ${response.statusCode}: Gagal mengambil status pembayaran');
      }
      
    } on DioException catch (e) {
      if (e.response?.statusCode == 401) {
        throw Exception('Sesi telah berakhir. Silakan login kembali.');
      } else if (e.response?.statusCode == 404) {
        throw Exception('Data pembayaran tidak ditemukan.');
      } else {
        final message = e.response?.data is Map<String, dynamic>
            ? e.response?.data['message'] ?? 'Gagal mengambil status pembayaran'
            : 'Tidak dapat terhubung ke server';
        throw Exception(message);
      }
    } catch (e) {
      print('Error dalam getPaymentStatus: $e');
      throw Exception('Gagal mengambil status pembayaran: $e');
    }
  }

  // Mulai polling otomatis untuk order tertentu
  void startOrderPolling(int orderId, {Duration interval = const Duration(seconds: 30)}) {
    stopPolling(); // Stop polling sebelumnya jika ada
    
    _pollingTimer = Timer.periodic(interval, (timer) async {
      try {
        await fetchOrderDetail(orderId);
      } catch (e) {
        print('Error saat polling order detail: $e');
        // Jangan throw error saat polling untuk menghindari crash
      }
    });
  }

  // Mulai polling otomatis untuk daftar orders
  void startOrdersPolling({Duration interval = const Duration(seconds: 60)}) {
    stopPolling(); // Stop polling sebelumnya jika ada
    
    _pollingTimer = Timer.periodic(interval, (timer) async {
      try {
        await getOrders();
      } catch (e) {
        print('Error saat polling orders: $e');
        // Jangan throw error saat polling untuk menghindari crash
      }
    });
  }

  // Stop polling
  void stopPolling() {
    _pollingTimer?.cancel();
    _pollingTimer = null;
  }

  // Refresh manual dengan loading indicator
  Future<void> refreshOrderDetail(int orderId) async {
    try {
      await fetchOrderDetail(orderId);
    } catch (e) {
      rethrow;
    }
  }

  // Refresh manual untuk daftar orders
  Future<void> refreshOrders() async {
    try {
      await getOrders();
    } catch (e) {
      rethrow;
    }
  }

  // Check apakah ada perubahan status
  bool hasOrderStatusChanged(Order newOrder) {
    if (_cachedOrderDetail == null) return true;
    
    return _cachedOrderDetail!.status != newOrder.status ||
           _cachedOrderDetail!.payment?.isVerified != newOrder.payment?.isVerified;
  }

  // Method untuk cek update terbaru tanpa polling
  Future<bool> checkForUpdates(int orderId) async {
    try {
      final newOrder = await fetchOrderDetail(orderId);
      return hasOrderStatusChanged(newOrder);
    } catch (e) {
      return false;
    }
  }

  // Buat pesanan baru
  Future<Map<String, dynamic>> createOrder(
    Map<String, dynamic> data, [
    String? filePath,
  ]) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('token');
      
      if (token == null) {
        throw Exception('Token tidak ditemukan. Silakan login kembali.');
      }
      
      final formData = FormData.fromMap({
        ...data,
        if (filePath != null)
          'design_file': await MultipartFile.fromFile(filePath, filename: 'design.jpg'),
      });
      
      final response = await _dio.post(
        '$baseUrl/orders',
        data: formData,
        options: Options(
          headers: {
            'Authorization': 'Bearer $token',
            'Accept': 'application/json',
          },
        ),
      );
      
      // Refresh orders setelah membuat pesanan baru
      await refreshOrders();
      
      return {
        'success': true,
        'data': response.data,
      };
    } on DioException catch (e) {
      final message = e.response?.data is Map<String, dynamic>
          ? e.response?.data['message'] ?? 'Gagal membuat pesanan'
          : 'Gagal membuat pesanan';
      
      return {
        'success': false,
        'message': message,
      };
    } catch (e) {
      return {
        'success': false,
        'message': 'Gagal membuat pesanan: $e',
      };
    }
  }

  // Batalkan pesanan
  Future<void> cancelOrder(int orderId) async {
    try {
      SharedPreferences prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('token');
      
      if (token == null) {
        throw Exception('Token tidak ditemukan. Silakan login kembali.');
      }
      
      await _dio.post(
        '$baseUrl/orders/$orderId/cancel',
        options: Options(
          headers: {
            'Authorization': 'Bearer $token',
            'Accept': 'application/json',
          },
        ),
      );
      
      // Refresh data setelah membatalkan pesanan
      await refreshOrderDetail(orderId);
      await refreshOrders();
      
    } on DioException catch (e) {
      final message = e.response?.data is Map<String, dynamic>
          ? e.response?.data['message'] ?? 'Gagal membatalkan pesanan'
          : 'Gagal membatalkan pesanan';
      throw Exception(message);
    } catch (e) {
      throw Exception('Gagal membatalkan pesanan: $e');
    }
  }

  // Upload bukti pembayaran
  Future<Map<String, dynamic>> uploadPaymentProof(int orderId, String filePath) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('token');
      
      if (token == null) {
        throw Exception('Token tidak ditemukan. Silakan login kembali.');
      }
      
      final formData = FormData.fromMap({
        'proof_file': await MultipartFile.fromFile(filePath, filename: 'payment_proof.jpg'),
      });
      
      final response = await _dio.post(
        '$baseUrl/orders/$orderId/upload-payment',
        data: formData,
        options: Options(
          headers: {
            'Authorization': 'Bearer $token',
            'Accept': 'application/json',
          },
        ),
      );
      
      // Refresh data setelah upload
      await refreshOrderDetail(orderId);
      await refreshOrders();
      
      return {
        'success': true,
        'data': response.data,
      };
      
    } on DioException catch (e) {
      final message = e.response?.data is Map<String, dynamic>
          ? e.response?.data['message'] ?? 'Gagal upload bukti pembayaran'
          : 'Gagal upload bukti pembayaran';
      
      return {
        'success': false,
        'message': message,
      };
    } catch (e) {
      return {
        'success': false,
        'message': 'Gagal upload bukti pembayaran: $e',
      };
    }
  }

  // Get cached orders (untuk offline access)
  List<Order>? getCachedOrders() {
    return _cachedOrders;
  }

  // Get cached order detail (untuk offline access)
  Order? getCachedOrderDetail() {
    return _cachedOrderDetail;
  }

  // Clear cache
  void clearCache() {
    _cachedOrders = null;
    _cachedOrderDetail = null;
  }

  // Dispose resources
  void dispose() {
    stopPolling();
    _ordersController.close();
    _orderDetailController.close();
  }
}