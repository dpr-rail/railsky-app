import 'package:flutter/material.dart';
import '../../data/models/employee_model.dart';

class EmployeeDetailPage extends StatelessWidget {
  final EmployeeModel employee;

  const EmployeeDetailPage({super.key, required this.employee});

  @override
  Widget build(BuildContext context) {
    // According to the spec, the employee detail view should be a tabbed view.
    return DefaultTabController(
      length: 5, // Number of tabs
      child: Scaffold(
        appBar: AppBar(
          title: Text(employee.fullName),
          bottom: const TabBar(
            isScrollable: true,
            tabs: [
              Tab(text: 'Allgemein'),
              Tab(text: 'Qualifikationen'),
              Tab(text: 'Untersuchungen'),
              Tab(text: 'Überwachungen'),
              Tab(text: 'Dokumente'),
            ],
          ),
        ),
        body: TabBarView(
          children: [
            // General Details Tab
            _GeneralDetailsTab(employee: employee),

            // Placeholder for other tabs
            const Center(child: Text('Qualifikationen (in Kürze)')),
            const Center(
                child: Text('Med. & Psych. Untersuchungen (in Kürze)')),
            const Center(child: Text('Überwachungen (in Kürze)')),
            const Center(child: Text('Dokumente (in Kürze)')),
          ],
        ),
      ),
    );
  }
}

/// Tab for general employee details.
class _GeneralDetailsTab extends StatelessWidget {
  final EmployeeModel employee;

  const _GeneralDetailsTab({required this.employee});

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(16.0),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16.0),
            child: Column(
              children: [
                CircleAvatar(
                  radius: 40,
                  child: Text(employee.initials,
                      style: const TextStyle(fontSize: 32)),
                ),
                const SizedBox(height: 16),
                Text(
                  employee.fullName,
                  style: Theme.of(context).textTheme.headlineSmall,
                ),
                const SizedBox(height: 4),
                Text(
                  'PNr: ${employee.personnelNumber}',
                  style: Theme.of(context).textTheme.bodyMedium,
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 16),
        _buildDetailRow(
          context,
          icon: Icons.email_outlined,
          label: 'E-Mail',
          value: employee.email ?? 'N/A',
        ),
        _buildDetailRow(
          context,
          icon: Icons.phone_outlined,
          label: 'Telefon',
          value: employee.phone ?? 'N/A',
        ),
        _buildDetailRow(
          context,
          icon: Icons.business_center_outlined,
          label: 'Betriebsteil',
          value: employee.operatingUnitName ?? 'N/A',
        ),
        _buildDetailRow(
          context,
          icon: Icons.location_on_outlined,
          label: 'Einsatzstelle',
          value: employee.divisionName ?? 'N/A',
        ),
      ],
    );
  }

  Widget _buildDetailRow(BuildContext context,
      {required IconData icon, required String label, required String value}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8.0),
      child: Row(
        children: [
          Icon(icon, color: Theme.of(context).colorScheme.primary, size: 20),
          const SizedBox(width: 16),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(label, style: Theme.of(context).textTheme.bodySmall),
                Text(value, style: Theme.of(context).textTheme.bodyLarge),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
