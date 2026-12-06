import 'package:flutter/material.dart';
import '../widgets/scholar_topbar.dart';
import '../widgets/scholar_bottom_nav.dart';
import 'dashboard_screen.dart';
import 'tosubmit_screen.dart';
import 'goscan_screen.dart';
import 'availment_screen.dart';
import 'deployment_screen.dart';
import '../../../services/auth_service.dart';

class ScholarDashboard extends StatefulWidget {
  final int initialIndex;

  const ScholarDashboard({
    super.key, 
    this.initialIndex = 0,
  });

  @override
  State<ScholarDashboard> createState() => _ScholarDashboardState();
}

class _ScholarDashboardState extends State<ScholarDashboard> {
  late int _currentIndex;
  String _userName = "Scholar";

  @override
  void initState() {
    super.initState();
    _currentIndex = widget.initialIndex;
    _loadUserData();
  }

  void _loadUserData() {
    final user = AuthService.currentUser;
    if (user != null) {
      setState(() {
        _userName = user.firstName;
      });
    }
  }

  final List<Widget> _screens = [
    const DashboardScreen(),
    const ToSubmitScreen(),
    const GoScanScreen(),
    const AvailmentScreen(),
    const DeploymentScreen(),
  ];

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: _currentIndex == 0,
      onPopInvokedWithResult: (didPop, result) {
        if (!didPop && _currentIndex != 0) {
          setState(() {
            _currentIndex = 0;
          });
        }
      },
      child: Scaffold(
        backgroundColor: Colors.grey[50],
        body: SafeArea(
          child: Column(
            children: [
              ScholarTopBar(
                userName: _userName,
              ),
              Expanded(
                child: _screens[_currentIndex],
              ),
            ],
          ),
        ),
        bottomNavigationBar: ScholarBottomNav(
          currentIndex: _currentIndex,
          onTap: (index) {
            setState(() {
              _currentIndex = index;
            });
          },
        ),
      ),
    );
  }
}
