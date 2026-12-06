import 'package:flutter/material.dart';
import '../../../services/api_service.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../../../services/auth_service.dart';

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({super.key});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  bool _isLoading = true;
  Map<String, dynamic>? _analytics;
  String _classification = '';
  String _currentAvailment = '';
  String _currentStatus = '';
  String _spesStatus = ''; // Added _spesStatus
  bool _isProgramCompleted = false;
  Map<String, dynamic>? _renewalInfo;
  String? _renewalDecision;
  String? _decisionKey; // spes_batch|district
  List<Map<String, dynamic>> _announcements = [];

  @override
  void initState() {
    super.initState();
    _loadDashboardAnalytics();
    _loadAnnouncements();
  }

  Future<void> _loadDashboardAnalytics() async {
    try {
      final user = AuthService.currentUser;
      if (user == null) {
        print('No user logged in');
        setState(() {
          _isLoading = false;
        });
        return;
      }

      final response = await ApiService.get('/scholar/dashboard-analytics?email=${Uri.encodeComponent(user.email)}');
      
      if (response['success'] == true) {
        setState(() {
          _classification = response['data']['classification'] ?? '';
          _currentAvailment = response['data']['current_availment'] ?? '';
          _currentStatus = response['data']['current_status'] ?? '';
          _spesStatus = response['data']['spes_status'] ?? ''; // Set _spesStatus
          _isProgramCompleted = response['data']['is_program_completed'] ?? false;
          _analytics = response['data']['analytics'] ?? {};
          _renewalInfo = response['data']['renewal_info'];
          _renewalDecision = response['data']['renewal_decision'];
          _isLoading = false;
        });

        // Sync local per-batch decision so each new batch asks again
        await _syncLocalDecisionKey();
        
        // Debug: Print current availment and renewal info
        print('Current Availment: "$_currentAvailment"');
        print('Renewal Info: $_renewalInfo');
        print('Has Renewal Data: ${_renewalInfo != null && _renewalInfo!['has_renewal'] == true}');
        print('Will show renewal section: ${(_currentAvailment == '2nd Availment' || _currentAvailment == '3rd Availment' || _currentAvailment == '4th Availment') && _renewalInfo != null && _renewalInfo!['has_renewal'] == true}');
      } else {
        _showError('Failed to load analytics: ${response['message']}');
        setState(() {
          _isLoading = false;
        });
      }
    } catch (e) {
      _showError('Error loading analytics: $e');
      setState(() {
        _isLoading = false;
      });
    }
  }

  Future<void> _loadAnnouncements() async {
    try {
      final user = AuthService.currentUser;
      if (user == null) {
        print('No user logged in');
        return;
      }

      final response = await ApiService.get('/scholar/announcements?email=${Uri.encodeComponent(user.email)}');
      
      if (response['success'] == true) {
        setState(() {
          _announcements = List<Map<String, dynamic>>.from(response['data']['announcements'] ?? []);
        });
      } else {
        print('Failed to load announcements: ${response['message']}');
      }
    } catch (e) {
      print('Error loading announcements: $e');
    }
  }

  void _showError(String message) {
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(message),
          backgroundColor: Colors.red,
        ),
      );
    }
  }

  void _showSuccess(String message) {
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(message),
          backgroundColor: Colors.green,
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return const Center(
        child: CircularProgressIndicator(),
      );
    }

    return SingleChildScrollView(
      padding: const EdgeInsets.all(20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Hi, ${AuthService.currentUser?.firstName ?? 'Scholar'}',
            style: const TextStyle(
              fontFamily: 'Poppins',
              fontSize: 24,
              fontWeight: FontWeight.bold,
              color: Color(0xFF1F2937),
            ),
          ),
          const SizedBox(height: 8),
          Text(
            'Welcome back to PESO GoScan Application',
            style: TextStyle(
              fontFamily: 'Inter',
              fontSize: 16,
              color: Colors.grey[600],
            ),
          ),
          const SizedBox(height: 20),
          // Check if scholar has completed their final availment
          if (_isProgramCompleted) ...[
            _buildCompletionMessage(),
            const SizedBox(height: 20),
          ] else ...[
            // Current Availment Title
            Text(
              _currentStatus.isNotEmpty 
                  ? '$_classification - $_currentAvailment ($_currentStatus)'
                  : '$_classification - $_currentAvailment',
              style: const TextStyle(
                fontFamily: 'Poppins',
                fontSize: 20,
                fontWeight: FontWeight.w600,
                color: Color(0xFF1F2937),
              ),
            ),
            const SizedBox(height: 20),
          ],
          
          // Renewal Application Section (only show for 2nd, 3rd, 4th availments AND if renewal dates exist)
          if ((_currentAvailment == '2nd Availment' || 
               _currentAvailment == '3rd Availment' || 
               _currentAvailment == '4th Availment') &&
              _renewalInfo != null && 
              _renewalInfo!['has_renewal'] == true)
            _buildRenewalSection(),
          
          // Renewal Progress Tracker
          if (_spesStatus == 'Continued Renewal' || 
              _spesStatus == 'For Verification' || 
              _spesStatus == 'Contract Signing' || 
              _spesStatus == 'Contract Signed') ...[
            const SizedBox(height: 16),
            _buildRenewalProgress(),
          ],

          const SizedBox(height: 20),
          
          // Scholar Analytics (temporarily hidden)
          /*
          Row(
            children: [
              Expanded(
                child: _buildStatCard(
                  title: 'No. of Deployments',
                  value: '${_analytics?['deployments_count'] ?? 0}',
                  icon: Icons.work_outline,
                  color: const Color(0xFF10B981),
                ),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: _buildStatCard(
                  title: 'Scanned Documents',
                  value: '${_analytics?['scanned_documents'] ?? 0}',
                  icon: Icons.document_scanner,
                  color: const Color(0xFF2563EB),
                ),
              ),
            ],
          ),
          */
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: _buildStatCard(
                  title: 'Incomplete Documents',
                  value: '${_analytics?['incomplete_documents'] ?? 0}',
                  icon: Icons.pending_actions,
                  color: const Color(0xFFF59E0B),
                ),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: _buildStatCard(
                  title: 'Complete Documents',
                  value: '${_analytics?['complete_documents'] ?? 0}',
                  icon: Icons.check_circle,
                  color: const Color(0xFF059669),
                ),
              ),
            ],
          ),
          const SizedBox(height: 32),
          // Announcements
          const Text(
            'Announcements',
            style: TextStyle(
              fontFamily: 'Poppins',
              fontSize: 20,
              fontWeight: FontWeight.w600,
              color: Color(0xFF1F2937),
            ),
          ),
          const SizedBox(height: 16),
          ..._buildAnnouncementsList(),
        ],
      ),
    );
  }

  Widget _buildRenewalProgress() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text(
          'Renewal Progress',
          style: TextStyle(
            fontFamily: 'Poppins',
            fontSize: 20,
            fontWeight: FontWeight.w600,
            color: Color(0xFF1F2937),
          ),
        ),
        const SizedBox(height: 16),
        
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(20),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(16),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withOpacity(0.05),
                blurRadius: 10,
                offset: const Offset(0, 2),
              ),
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              _buildProgressStep(
                title: 'Renewal Requirements',
                description: _spesStatus == 'Continued Renewal'
                    ? 'Submit required documents'
                    : 'Completed',
                isCompleted: _spesStatus != 'Continued Renewal',
                isActive: _spesStatus == 'Continued Renewal',
              ),
              _buildProgressStep(
                title: 'Verification',
                description: _spesStatus == 'For Verification'
                    ? 'Under review by PESO'
                    : _spesStatus == 'Contract Signing' || _spesStatus == 'Contract Signed'
                        ? 'Verified'
                        : 'Pending verification',
                isCompleted: _spesStatus == 'Contract Signing' || _spesStatus == 'Contract Signed',
                isActive: _spesStatus == 'For Verification',
              ),
              _buildProgressStep(
                title: 'Contract Signing',
                description: _spesStatus == 'Contract Signing'
                    ? 'Visit PESO office to sign contract'
                    : _spesStatus == 'Contract Signed'
                        ? 'Contract Signed'
                        : 'Pending approval',
                isCompleted: _spesStatus == 'Contract Signed',
                isActive: _spesStatus == 'Contract Signing',
                isLast: true,
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildProgressStep({
    required String title,
    required String description,
    required bool isCompleted,
    required bool isActive,
    bool isLast = false,
  }) {
    return Padding(
      padding: EdgeInsets.only(bottom: isLast ? 0 : 16),
      child: Row(
        children: [
          Container(
            width: 32,
            height: 32,
            decoration: BoxDecoration(
              color: isCompleted 
                  ? const Color(0xFF2563EB) 
                  : isActive 
                      ? const Color(0xFF2563EB) 
                      : Colors.grey[300],
              borderRadius: BorderRadius.circular(16),
            ),
            child: Center(
              child: Icon(
                isCompleted ? Icons.check : Icons.radio_button_unchecked,
                color: isCompleted || isActive ? Colors.white : Colors.grey[600],
                size: 16,
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    fontFamily: 'Poppins',
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                    color: isCompleted || isActive 
                        ? const Color(0xFF1F2937) 
                        : Colors.grey[600],
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  description,
                  style: TextStyle(
                    fontFamily: 'Inter',
                    fontSize: 12,
                    color: Colors.grey[600],
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStatCard({
    required String title,
    required String value,
    required IconData icon,
    required Color color,
  }) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.05),
            blurRadius: 10,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: color.withOpacity(0.1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(
              icon,
              color: color,
              size: 20,
            ),
          ),
          const SizedBox(height: 12),
          Text(
            value,
            style: TextStyle(
              fontFamily: 'Poppins',
              fontSize: 24,
              fontWeight: FontWeight.bold,
              color: color,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            title,
            style: TextStyle(
              fontFamily: 'Inter',
              fontSize: 12,
              color: Colors.grey[600],
            ),
          ),
        ],
      ),
    );
  }

  List<Widget> _buildAnnouncementsList() {
    if (_announcements.isEmpty) {
      return [
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(20),
          decoration: BoxDecoration(
            color: Colors.grey[50],
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: Colors.grey[200]!),
          ),
          child: Column(
            children: [
              Icon(
                Icons.campaign_outlined,
                size: 48,
                color: Colors.grey[400],
              ),
              const SizedBox(height: 12),
              Text(
                'No Announcements',
                style: TextStyle(
                  fontFamily: 'Poppins',
                  fontSize: 16,
                  fontWeight: FontWeight.w600,
                  color: Colors.grey[600],
                ),
              ),
              const SizedBox(height: 4),
              Text(
                'Check back later for updates',
                style: TextStyle(
                  fontFamily: 'Inter',
                  fontSize: 14,
                  color: Colors.grey[500],
                ),
              ),
            ],
          ),
        ),
      ];
    }

    List<Widget> announcementWidgets = [];
    for (int i = 0; i < _announcements.length; i++) {
      final announcement = _announcements[i];
      announcementWidgets.add(
        _buildAnnouncementCard(
          title: announcement['title'] ?? 'No Title',
          content: announcement['content'] ?? 'No Description',
          date: announcement['created_at'] ?? 'No Date',
          isNew: announcement['is_new'] ?? false,
        ),
      );
      
      // Add spacing between cards (except for the last one)
      if (i < _announcements.length - 1) {
        announcementWidgets.add(const SizedBox(height: 12));
      }
    }
    
    return announcementWidgets;
  }

  Widget _buildAnnouncementCard({
    required String title,
    required String content,
    required String date,
    required bool isNew,
  }) {
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: isNew ? Border.all(color: const Color(0xFF2563EB), width: 1) : null,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.05),
            blurRadius: 10,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  title,
                  style: const TextStyle(
                    fontFamily: 'Poppins',
                    fontSize: 16,
                    fontWeight: FontWeight.w600,
                    color: Color(0xFF1F2937),
                  ),
                ),
              ),
              if (isNew) ...[
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: const Color(0xFF2563EB),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: const Text(
                    'NEW',
                    style: TextStyle(
                      fontFamily: 'Inter',
                      fontSize: 10,
                      fontWeight: FontWeight.w600,
                      color: Colors.white,
                    ),
                  ),
                ),
              ],
            ],
          ),
          const SizedBox(height: 8),
          Text(
            content,
            style: TextStyle(
              fontFamily: 'Inter',
              fontSize: 14,
              color: Colors.grey[700],
              height: 1.4,
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Icon(
                Icons.access_time,
                size: 16,
                color: Colors.grey[500],
              ),
              const SizedBox(width: 4),
              Text(
                date,
                style: TextStyle(
                  fontFamily: 'Inter',
                  fontSize: 12,
                  color: Colors.grey[500],
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildRenewalSection() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.05),
            blurRadius: 10,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(
                Icons.refresh_rounded,
                color: Colors.blue[600],
                size: 20,
              ),
              const SizedBox(width: 8),
              Text(
                'Renewal Application',
                style: TextStyle(
                  fontFamily: 'Poppins',
                  fontSize: 16,
                  fontWeight: FontWeight.w600,
                  color: Colors.grey[800],
                ),
              ),
              const Spacer(),
              if (_renewalDecision != null) Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: const Color(0xFFF3F4F6),
                  borderRadius: BorderRadius.circular(999),
                  border: Border.all(color: const Color(0xFFE5E7EB)),
                ),
                child: Text(
                  _renewalDecision!,
                  style: const TextStyle(
                    fontFamily: 'Inter',
                    fontSize: 11,
                    color: Color(0xFF374151),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          if (_renewalInfo == null)
            _buildNoRenewalMessage()
          else if (_renewalInfo!['has_renewal'] == false)
            _buildNoRenewalMessage()
          else
            _buildRenewalDates(),
        ],
      ),
    );
  }

  Widget _buildNoRenewalMessage() {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.grey[50],
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: Colors.grey[200]!),
      ),
      child: Row(
        children: [
          Icon(
            Icons.info_outline,
            color: Colors.grey[500],
            size: 18,
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              _renewalInfo?['message'] ?? 'You are in your first availment. Renewal will be available after completion.',
              style: TextStyle(
                fontFamily: 'Inter',
                fontSize: 13,
                color: Colors.grey[600],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildRenewalDates() {
    final renewalDates = List<Map<String, dynamic>>.from(
      _renewalInfo!['renewal_dates'] ?? []
    );

    return Column(
      children: renewalDates.map((renewal) {
              final status = renewal['status'] ?? 'Closed';
              final isOpen = status == 'Open';
              final showButtons = isOpen && (_renewalDecision == null || _renewalDecision == 'For Renewal');

        return Container(
          margin: const EdgeInsets.only(bottom: 12),
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(12),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Header row: title/dates on left, status badge on right
              Row(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          '${renewal['batch']} - ${renewal['district']}',
                          style: TextStyle(
                            fontFamily: 'Poppins',
                            fontSize: 14,
                            fontWeight: FontWeight.w600,
                            color: Colors.grey[800],
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          '${renewal['from_date']} - ${renewal['to_date']}',
                          style: TextStyle(
                            fontFamily: 'Inter',
                            fontSize: 12,
                            color: Colors.grey[600],
                          ),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: isOpen ? const Color(0xFFD1FAE5) : const Color(0xFFF3F4F6),
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      status,
                      style: TextStyle(
                        fontFamily: 'Inter',
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                        color: isOpen ? const Color(0xFF065F46) : const Color(0xFF374151),
                      ),
                    ),
                  ),
                ],
              ),

              // Decision info banner for Continued Renewal
              if (_renewalDecision == 'Continued Renewal') ...[
                const SizedBox(height: 10),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: const Color(0xFFEEF2FF),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Icon(
                        Icons.info_outline,
                        size: 18,
                        color: const Color(0xFF4F46E5),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'You have already applied for renewal for this SPES batch.',
                          style: TextStyle(
                            fontFamily: 'Inter',
                            fontSize: 12,
                            color: const Color(0xFF374151),
                            height: 1.4,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],

              // Decision info banner for Paused Renewal
              if (_renewalDecision == 'Paused Renewal') ...[
                const SizedBox(height: 10),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF3F4F6),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Icon(
                        Icons.pause_circle_outline,
                        size: 18,
                        color: const Color(0xFF6B7280),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'You have paused your renewal for this SPES batch. You can decide again on the next SPES batch.',
                          style: TextStyle(
                            fontFamily: 'Inter',
                            fontSize: 12,
                            color: const Color(0xFF374151),
                            height: 1.4,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],

              if (showButtons) ...[
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: _buildDecisionButton(
                        label: 'Continue Renewal',
                        color: const Color(0xFF2563EB),
                        onPressed: () => _confirmAndSubmitDecision('Continued Renewal'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: _buildDecisionButton(
                        label: 'Pause Renewal',
                        color: const Color(0xFF6B7280),
                        onPressed: () => _confirmAndSubmitDecision('Paused Renewal'),
                      ),
                    ),
                  ],
                ),
              ],
            ],
          ),
        );
      }).toList(),
    );
  }

  Widget _buildDecisionButton({required String label, required Color color, required VoidCallback onPressed}) {
    return ElevatedButton(
      onPressed: onPressed,
      style: ElevatedButton.styleFrom(
        backgroundColor: color,
        foregroundColor: Colors.white,
        elevation: 0,
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
      ),
      child: Text(
        label,
        style: const TextStyle(fontFamily: 'Inter', fontSize: 12, fontWeight: FontWeight.w600),
      ),
    );
  }

  Future<void> _confirmAndSubmitDecision(String decision) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) {
        return AlertDialog(
          title: const Text('Confirm Decision'),
          content: Text('Are you sure you want to ${decision == 'Continued Renewal' ? 'continue your renewal' : 'pause your renewal'}?'),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(false),
              child: const Text('Cancel'),
            ),
            ElevatedButton(
              onPressed: () => Navigator.of(ctx).pop(true),
              style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF2563EB)),
              child: const Text('Yes'),
            ),
          ],
        );
      },
    );

    if (confirmed != true) return;

    try {
      final user = AuthService.currentUser;
      if (user == null) return;
      final resp = await ApiService.post(
        '/scholar/renewal-decision',
        {
          'email': user.email,
          'decision': decision,
        },
      );
      if (resp['success'] == true) {
        // Persist per-batch decision locally
        final first = (_renewalInfo?['renewal_dates'] as List?)?.isNotEmpty == true
            ? Map<String, dynamic>.from(_renewalInfo!['renewal_dates'][0])
            : null;
        final key = first != null ? '${first['spes_batch'] ?? ''}|${first['district'] ?? ''}' : null;
        if (key != null) {
          final prefs = await SharedPreferences.getInstance();
          await prefs.setString('spes_renewal_decision_key', key);
          await prefs.setString('spes_renewal_decision_value', decision);
          _decisionKey = key;
        }
        setState(() {
          _renewalDecision = decision;
        });
        _showSuccess('Saved: $decision');
      } else {
        _showError(resp['message'] ?? 'Failed to save decision');
      }
    } catch (e) {
      _showError('Error: $e');
    }
  }

  Future<void> _syncLocalDecisionKey() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final storedKey = prefs.getString('spes_renewal_decision_key');
      final storedValue = prefs.getString('spes_renewal_decision_value');
      final first = (_renewalInfo?['renewal_dates'] as List?)?.isNotEmpty == true
          ? Map<String, dynamic>.from(_renewalInfo!['renewal_dates'][0])
          : null;
      final currentKey = first != null ? '${first['spes_batch'] ?? ''}|${first['district'] ?? ''}' : null;
      _decisionKey = storedKey;

      // If batch changed, forget prior local decision so it asks again
      if (currentKey != null && storedKey != currentKey) {
        await prefs.remove('spes_renewal_decision_key');
        await prefs.remove('spes_renewal_decision_value');
        _decisionKey = null;
        // Do not overwrite server decision; buttons logic will compare keys
      } else if (storedKey == currentKey && storedValue != null) {
        // Keep local state aligned if needed
        setState(() {
          _renewalDecision = _renewalDecision ?? storedValue;
        });
      }
    } catch (_) {}
  }


  /**
   * Build the completion congratulatory message
   */
  Widget _buildCompletionMessage() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(24),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [
            Color(0xFF10B981), // Green
            Color(0xFF059669), // Darker green
          ],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF10B981).withOpacity(0.3),
            blurRadius: 20,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      child: Column(
        children: [
          // Success Icon
          Container(
            width: 80,
            height: 80,
            decoration: BoxDecoration(
              color: Colors.white.withOpacity(0.2),
              borderRadius: BorderRadius.circular(40),
            ),
            child: const Icon(
              Icons.celebration,
              size: 40,
              color: Colors.white,
            ),
          ),
          const SizedBox(height: 20),
          
          // Congratulations Title
          const Text(
            'Congratulations!',
            style: TextStyle(
              fontFamily: 'Poppins',
              fontSize: 28,
              fontWeight: FontWeight.bold,
              color: Colors.white,
            ),
          ),
          const SizedBox(height: 12),
          
          // Completion Message
          Text(
            'You have successfully completed your $_classification SPES scholarship program!',
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontFamily: 'Inter',
              fontSize: 16,
              color: Colors.white,
              height: 1.5,
            ),
          ),
          const SizedBox(height: 16),
          
          // Achievement Badge
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            decoration: BoxDecoration(
              color: Colors.white.withOpacity(0.2),
              borderRadius: BorderRadius.circular(20),
            ),
            child: const Text(
              'Program Completed',
              style: TextStyle(
                fontFamily: 'Inter',
                fontSize: 14,
                fontWeight: FontWeight.w600,
                color: Colors.white,
              ),
            ),
          ),
        ],
      ),
    );
  }

}
