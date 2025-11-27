import 'package:flutter/material.dart';
import '../../data/models/employee_model.dart';
import '../pages/employee_detail_page.dart';

class EmployeeListItem extends StatelessWidget {
  final EmployeeModel employee;

  const EmployeeListItem({super.key, required this.employee});

  @override
  Widget build(BuildContext context) {
    return ListTile(
      leading: CircleAvatar(
        child: Text(employee.initials),
      ),
      title: Text(employee.fullName),
      subtitle: Text(
        'PNr: ${employee.personnelNumber ?? "N/A"}',
      ),
      trailing: const Icon(Icons.chevron_right),
      onTap: () {
        Navigator.of(context).push(
          MaterialPageRoute(
            builder: (_) => EmployeeDetailPage(employee: employee),
          ),
        );
      },
    );
  }
}
