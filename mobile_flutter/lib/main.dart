import 'package:flutter/material.dart';
import 'views/auth/register_screen.dart';
import 'views/auth/login_screen.dart';
import 'views/home/home_screen.dart';
import 'views/order/orders_screen.dart';
import 'views/order/create_order_screen.dart';
import 'views/order/order_detail_screen.dart';
import 'views/order/edit_order_screen.dart';
import 'models/order.dart';

void main() {
  runApp(const MyApp());
}

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Griya Jahit App',
      theme: ThemeData(primarySwatch: Colors.teal),
      debugShowCheckedModeBanner: false,
      initialRoute: '/login',
      routes: {
        '/register': (context) => const RegisterScreen(),
        '/login': (context) => const LoginScreen(),
        '/home': (context) => const HomeScreen(),
        '/orders': (context) => const OrdersScreen(),
      },
      // Tambahkan route dinamis di bawah ini:
      onGenerateRoute: (settings) {
        switch (settings.name) {
          case '/create-order':
            return MaterialPageRoute(builder: (_) => const CreateOrderScreen());

          case '/order-detail':
            if (settings.arguments is Order) {
              final order = settings.arguments as Order;
              return MaterialPageRoute(
                builder: (_) => OrderDetailScreen(order: order),
              );
            }
            return _errorRoute();

          case '/edit-order':
            if (settings.arguments is Order) {
              final order = settings.arguments as Order;
              return MaterialPageRoute(
                builder: (_) => EditOrderScreen(order: order),
              );
            }
            return _errorRoute();

          default:
            return _errorRoute();
        }
      },
    );
  }

  Route _errorRoute() {
    return MaterialPageRoute(
      builder: (_) => Scaffold(
        appBar: AppBar(title: const Text('Error')),
        body: const Center(child: Text('Halaman tidak ditemukan atau parameter tidak valid')),
      ),
    );
  }
}
