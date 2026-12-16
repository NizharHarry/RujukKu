import 'package:material_ui/material_ui.dart';

import 'screens/auth/auth_flow_screen.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const RujukKuApp());
}

class RujukKuApp extends StatelessWidget {
  const RujukKuApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'RujukKu',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        scaffoldBackgroundColor: const Color(0xFFF8FCFF),
      ),
      home: const AuthFlowScreen(),
    );
  }
}
