import 'package:dio/dio.dart';
import 'package:shared_preferences/shared_preferences.dart';

class AuthService {
  static const String baseUrl = 'http://192.168.153.191:8000/api'; // Ganti dengan IP backend kamu
  final Dio _dio = Dio();

  // REGISTER
  Future<Map<String, dynamic>> register(Map<String, dynamic> data) async {
    try {
      print("📤 [REGISTER] Mengirim data ke: $baseUrl/auth/register");
      print("📦 Data: $data");

      final response = await _dio.post(
        '$baseUrl/auth/register',
        data: data,
        options: Options(
          headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
          },
        ),
      );

      print("✅ [REGISTER] Respons: ${response.data}");

      return {
        'success': true,
        'data': response.data,
      };
    } on DioException catch (e) {
      print("❌ [REGISTER] Gagal: ${e.response?.data ?? e.message}");

      final message = e.response?.data is Map<String, dynamic>
          ? e.response?.data['message'] ?? 'Register failed'
          : 'Register failed';

      return {
        'success': false,
        'message': message,
      };
    }
  }

  // LOGIN
  Future<Map<String, dynamic>> login(String email, String password) async {
    try {
      print("📤 [LOGIN] Mengirim data ke: $baseUrl/auth/login");
      print("📦 Email: $email, Password: $password");

      final response = await _dio.post(
        '$baseUrl/auth/login',
        data: {
          'email': email,
          'password': password,
        },
        options: Options(
          headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
          },
        ),
      );

      final token = response.data['token'];
      print("✅ [LOGIN] Respons: $token");

      if (token == null) {
        return {
          'success': false,
          'message': 'Token tidak ditemukan dalam respons',
        };
      }

      // Simpan token ke shared_preferences
      SharedPreferences prefs = await SharedPreferences.getInstance();
      await prefs.setString('token', token);

      return {
        'success': true,
        'data': response.data,
      };
    } on DioException catch (e) {
      print("❌ [LOGIN] Gagal: ${e.response?.data ?? e.message}");

      final message = e.response?.data is Map<String, dynamic>
          ? e.response?.data['message'] ?? 'Login failed'
          : 'Login failed';

      return {
        'success': false,
        'message': message,
      };
    }
  }

  // LOGOUT
  Future<void> logout() async {
    SharedPreferences prefs = await SharedPreferences.getInstance();
    await prefs.remove('token');
    print("🔓 [LOGOUT] Token dihapus");
  }

  // AMBIL TOKEN
  Future<String?> getToken() async {
    SharedPreferences prefs = await SharedPreferences.getInstance();
    return prefs.getString('token');
  }
}
