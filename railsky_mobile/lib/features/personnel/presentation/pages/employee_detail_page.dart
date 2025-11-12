import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import '../../data/models/employee_model.dart';
import '../../data/models/employee_function_assignment_model.dart';
import '../../data/models/employee_qualification_model.dart';
import '../../data/models/medical_examination_model.dart';
import '../../data/models/security_event_model.dart';
import '../../data/models/employee_suspension_model.dart';
import '../providers/employee_details_provider.dart';

class EmployeeDetailPage extends ConsumerWidget {
  final EmployeeModel employee;

  const EmployeeDetailPage({super.key, required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    // According to the spec, the employee detail view should be a tabbed view.
    return DefaultTabController(
      length: 10, // Number of tabs - matching Laravel app
      child: Scaffold(
        appBar: AppBar(
          title: Text(employee.fullName),
          bottom: const TabBar(
            isScrollable: true,
            tabs: [
              Tab(icon: Icon(Icons.person), text: 'Info'),
              Tab(icon: Icon(Icons.work), text: 'Rollen'),
              Tab(icon: Icon(Icons.school), text: 'Quali.'),
              Tab(icon: Icon(Icons.local_hospital), text: 'Medizin'),
              Tab(icon: Icon(Icons.language), text: 'Sprachen'),
              Tab(icon: Icon(Icons.assessment), text: 'Monitor'),
              Tab(icon: Icon(Icons.warning), text: 'Events'),
              Tab(icon: Icon(Icons.block), text: 'Sperren'),
              Tab(icon: Icon(Icons.checklist), text: 'Aktionen'),
              Tab(icon: Icon(Icons.badge), text: 'Zert.'),
            ],
          ),
        ),
        body: TabBarView(
          children: [
            // 1. Info Tab
            _GeneralDetailsTab(employee: employee),

            // 2. Roles/Functions Tab
            _FunctionAssignmentsTab(employee: employee),

            // 3. Qualifications Tab
            _QualificationsTab(employee: employee),

            // 4. Medical Examinations Tab
            _MedicalExaminationsTab(employee: employee),

            // 5. Language Skills Tab
            _LanguageSkillsTab(employee: employee),

            // 6. Monitorings Tab
            _MonitoringsTab(employee: employee),

            // 7. Security Events Tab
            _SecurityEventsTab(employee: employee),

            // 8. Suspensions/Blocks Tab
            _SuspensionsTab(employee: employee),

            // 9. Action Plans Tab
            _ActionPlansTab(employee: employee),

            // 10. Certificates & Driving Licenses Tab
            _CertificatesTab(employee: employee),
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
                  child: Text(
                    employee.initials,
                    style: const TextStyle(fontSize: 32),
                  ),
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
          icon: Icons.cake_outlined,
          label: 'Geburtsdatum',
          value: employee.birthDate ?? 'N/A',
        ),
        _buildDetailRow(
          context,
          icon: Icons.flag_outlined,
          label: 'Nationalität',
          value: employee.nationality ?? 'N/A',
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
        _buildDetailRow(
          context,
          icon: Icons.work_outline,
          label: 'Beschäftigungsstatus',
          value: employee.employmentStatus,
        ),
        _buildDetailRow(
          context,
          icon: Icons.calendar_today_outlined,
          label: 'Eintrittsdatum',
          value: employee.employmentStartDate ?? 'N/A',
        ),
      ],
    );
  }

  Widget _buildDetailRow(
    BuildContext context, {
    required IconData icon,
    required String label,
    required String value,
  }) {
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

/// Tab for function assignments (roles)
class _FunctionAssignmentsTab extends ConsumerWidget {
  final EmployeeModel employee;

  const _FunctionAssignmentsTab({required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final functionsAsync = ref.watch(employeeFunctionAssignmentsProvider(employee.employeeId));

    return functionsAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (err, stack) => Center(child: Text('Fehler: $err')),
      data: (functions) {
        if (functions.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(16.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.work, size: 64, color: Colors.grey),
                  SizedBox(height: 16),
                  Text(
                    'Keine Funktionszuweisungen',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          );
        }

        return ListView.builder(
          padding: const EdgeInsets.all(16.0),
          itemCount: functions.length,
          itemBuilder: (context, index) {
            final function = functions[index];
            return Card(
              margin: const EdgeInsets.only(bottom: 12.0),
              child: ListTile(
                leading: CircleAvatar(
                  backgroundColor: function.isActive
                      ? Colors.green
                      : Colors.grey,
                  child: const Icon(Icons.work, color: Colors.white),
                ),
                title: Text(function.functionName ?? 'Unbekannte Funktion'),
                subtitle: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (function.assignedAt != null)
                      Text(
                        'Zugewiesen: ${DateFormat.yMd().format(function.assignedAt!)}',
                      ),
                    if (function.validUntil != null)
                      Text(
                        'Gültig bis: ${DateFormat.yMd().format(function.validUntil!)}',
                      ),
                  ],
                ),
                trailing: function.isActive
                    ? const Chip(
                        label: Text('Aktiv'),
                        backgroundColor: Colors.green,
                        labelStyle: TextStyle(color: Colors.white),
                      )
                    : const Chip(
                        label: Text('Inaktiv'),
                        backgroundColor: Colors.grey,
                      ),
              ),
            );
          },
        );
      },
    );
  }
}

/// Tab for qualifications
class _QualificationsTab extends ConsumerWidget {
  final EmployeeModel employee;

  const _QualificationsTab({required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final qualificationsAsync = ref.watch(employeeQualificationsProvider(employee.employeeId));

    return qualificationsAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (err, stack) => Center(child: Text('Fehler: $err')),
      data: (qualifications) {
        if (qualifications.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(16.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.school, size: 64, color: Colors.grey),
                  SizedBox(height: 16),
                  Text(
                    'Keine Qualifikationen',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          );
        }

        return ListView.builder(
          padding: const EdgeInsets.all(16.0),
          itemCount: qualifications.length,
          itemBuilder: (context, index) {
            final qual = qualifications[index];
            final isExpired = qual.isExpired;
            final isActive = qual.isActive;

            return Card(
              margin: const EdgeInsets.only(bottom: 12.0),
              child: ListTile(
                leading: CircleAvatar(
                  backgroundColor: isExpired
                      ? Colors.red
                      : isActive
                          ? Colors.green
                          : Colors.orange,
                  child: const Icon(Icons.school, color: Colors.white),
                ),
                title: Text(qual.qualificationTypeName ?? 'Qualifikation'),
                subtitle: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (qual.certificateNumber != null)
                      Text('Zert.-Nr.: ${qual.certificateNumber}'),
                    if (qual.issueDate != null)
                      Text(
                        'Ausgestellt: ${DateFormat.yMd().format(qual.issueDate!)}',
                      ),
                    if (qual.expiryDate != null)
                      Text(
                        'Läuft ab: ${DateFormat.yMd().format(qual.expiryDate!)}',
                        style: TextStyle(
                          color: isExpired ? Colors.red : null,
                          fontWeight: isExpired ? FontWeight.bold : null,
                        ),
                      ),
                  ],
                ),
                trailing: isExpired
                    ? const Chip(
                        label: Text('Abgelaufen'),
                        backgroundColor: Colors.red,
                        labelStyle: TextStyle(color: Colors.white),
                      )
                    : isActive
                        ? const Chip(
                            label: Text('Gültig'),
                            backgroundColor: Colors.green,
                            labelStyle: TextStyle(color: Colors.white),
                          )
                        : null,
              ),
            );
          },
        );
      },
    );
  }
}

/// Tab for medical examinations
class _MedicalExaminationsTab extends ConsumerWidget {
  final EmployeeModel employee;

  const _MedicalExaminationsTab({required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final medicalExamsAsync = ref.watch(employeeMedicalExaminationsProvider(employee.employeeId));

    return medicalExamsAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (err, stack) => Center(child: Text('Fehler: $err')),
      data: (exams) {
        if (exams.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(16.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.local_hospital, size: 64, color: Colors.grey),
                  SizedBox(height: 16),
                  Text(
                    'Keine medizinischen Untersuchungen',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          );
        }

        return ListView.builder(
          padding: const EdgeInsets.all(16.0),
          itemCount: exams.length,
          itemBuilder: (context, index) {
            final exam = exams[index];
            return Card(
              margin: const EdgeInsets.only(bottom: 12.0),
              child: ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Colors.blue,
                  child: Icon(Icons.local_hospital, color: Colors.white),
                ),
                title: Text(exam.examinationTypeName ?? 'Med. Untersuchung'),
                subtitle: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (exam.examinationDate != null)
                      Text(
                        'Datum: ${DateFormat.yMd().format(exam.examinationDate!)}',
                      ),
                    if (exam.nextExaminationDate != null)
                      Text(
                        'Nächste: ${DateFormat.yMd().format(exam.nextExaminationDate!)}',
                      ),
                    if (exam.result != null) Text('Ergebnis: ${exam.result}'),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }
}

/// Tab for language skills
class _LanguageSkillsTab extends ConsumerWidget {
  final EmployeeModel employee;

  const _LanguageSkillsTab({required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final languageSkillsAsync = ref.watch(employeeLanguageSkillsProvider(employee.employeeId));

    return languageSkillsAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (err, stack) => Center(child: Text('Fehler: $err')),
      data: (skills) {
        if (skills.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(16.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.language, size: 64, color: Colors.grey),
                  SizedBox(height: 16),
                  Text(
                    'Keine Sprachkenntnisse erfasst',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          );
        }

        return ListView.builder(
          padding: const EdgeInsets.all(16.0),
          itemCount: skills.length,
          itemBuilder: (context, index) {
            final skill = skills[index];
            return Card(
              margin: const EdgeInsets.only(bottom: 12.0),
              child: ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Colors.purple,
                  child: Icon(Icons.language, color: Colors.white),
                ),
                title: Text(skill.languageName ?? 'Sprache'),
                subtitle: Text('Niveau: ${skill.proficiencyLevel ?? "N/A"}'),
              ),
            );
          },
        );
      },
    );
  }
}

/// Tab for monitorings
class _MonitoringsTab extends ConsumerWidget {
  final EmployeeModel employee;

  const _MonitoringsTab({required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final monitoringsAsync = ref.watch(employeeMonitoringEventsProvider(employee.employeeId));

    return monitoringsAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (err, stack) => Center(child: Text('Fehler: $err')),
      data: (events) {
        if (events.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(16.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.assessment, size: 64, color: Colors.grey),
                  SizedBox(height: 16),
                  Text(
                    'Keine Überwachungen',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          );
        }

        return ListView.builder(
          padding: const EdgeInsets.all(16.0),
          itemCount: events.length,
          itemBuilder: (context, index) {
            final event = events[index];
            return Card(
              margin: const EdgeInsets.only(bottom: 12.0),
              child: ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Colors.teal,
                  child: Icon(Icons.assessment, color: Colors.white),
                ),
                title: Text('Überwachung'),
                subtitle: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (event.plannedDate != null)
                      Text(
                        'Geplant: ${DateFormat.yMd().add_Hm().format(event.plannedDate!)}',
                      ),
                    if (event.status != null) Text('Status: ${event.status}'),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }
}

/// Tab for security events
class _SecurityEventsTab extends ConsumerWidget {
  final EmployeeModel employee;

  const _SecurityEventsTab({required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final securityEventsAsync = ref.watch(employeeSecurityEventsProvider(employee.employeeId));

    return securityEventsAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (err, stack) => Center(child: Text('Fehler: $err')),
      data: (events) {
        if (events.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(16.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.warning, size: 64, color: Colors.grey),
                  SizedBox(height: 16),
                  Text(
                    'Keine Sicherheitsereignisse',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          );
        }

        return ListView.builder(
          padding: const EdgeInsets.all(16.0),
          itemCount: events.length,
          itemBuilder: (context, index) {
            final event = events[index];
            return Card(
              margin: const EdgeInsets.only(bottom: 12.0),
              child: ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Colors.orange,
                  child: Icon(Icons.warning, color: Colors.white),
                ),
                title: Text(event.title ?? 'Sicherheitsereignis'),
                subtitle: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (event.eventDate != null)
                      Text(
                        'Datum: ${DateFormat.yMd().format(event.eventDate!)}',
                      ),
                    if (event.status != null) Text('Status: ${event.status}'),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }
}

/// Tab for suspensions/blocks
class _SuspensionsTab extends ConsumerWidget {
  final EmployeeModel employee;

  const _SuspensionsTab({required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final suspensionsAsync = ref.watch(employeeSuspensionsProvider(employee.employeeId));

    return suspensionsAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (err, stack) => Center(child: Text('Fehler: $err')),
      data: (suspensions) {
        if (suspensions.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(16.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.block, size: 64, color: Colors.grey),
                  SizedBox(height: 16),
                  Text(
                    'Keine Sperrungen',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          );
        }

        return ListView.builder(
          padding: const EdgeInsets.all(16.0),
          itemCount: suspensions.length,
          itemBuilder: (context, index) {
            final suspension = suspensions[index];
            return Card(
              margin: const EdgeInsets.only(bottom: 12.0),
              child: ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Colors.red,
                  child: Icon(Icons.block, color: Colors.white),
                ),
                title: Text('Sperrung'),
                subtitle: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (suspension.startDate != null)
                      Text(
                        'Von: ${DateFormat.yMd().format(suspension.startDate!)}',
                      ),
                    if (suspension.endDate != null)
                      Text(
                        'Bis: ${DateFormat.yMd().format(suspension.endDate!)}',
                      ),
                    if (suspension.reason != null)
                      Text('Grund: ${suspension.reason}'),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }
}

/// Tab for action plans
class _ActionPlansTab extends ConsumerWidget {
  final EmployeeModel employee;

  const _ActionPlansTab({required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final actionPlansAsync = ref.watch(employeeActionPlansProvider(employee.employeeId));

    return actionPlansAsync.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (err, stack) => Center(child: Text('Fehler: $err')),
      data: (plans) {
        if (plans.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(16.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.checklist, size: 64, color: Colors.grey),
                  SizedBox(height: 16),
                  Text(
                    'Keine Aktionspläne',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          );
        }

        return ListView.builder(
          padding: const EdgeInsets.all(16.0),
          itemCount: plans.length,
          itemBuilder: (context, index) {
            final plan = plans[index];
            return Card(
              margin: const EdgeInsets.only(bottom: 12.0),
              child: ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Colors.indigo,
                  child: Icon(Icons.checklist, color: Colors.white),
                ),
                title: Text(plan.title ?? 'Aktionsplan'),
                subtitle: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (plan.status != null) Text('Status: ${plan.status}'),
                    if (plan.deadline != null)
                      Text(
                        'Frist: ${DateFormat.yMd().format(plan.deadline!)}',
                      ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }
}

/// Tab for certificates and driving licenses
class _CertificatesTab extends ConsumerWidget {
  final EmployeeModel employee;

  const _CertificatesTab({required this.employee});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final certificatesAsync = ref.watch(employeeAdditionalCertificatesProvider(employee.employeeId));
    final licensesAsync = ref.watch(employeeDrivingLicensesProvider(employee.employeeId));

    return SingleChildScrollView(
      padding: const EdgeInsets.all(16.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Driving Licenses Section
          Text(
            'Führerscheine',
            style: Theme.of(context).textTheme.titleLarge,
          ),
          const SizedBox(height: 8),
          licensesAsync.when(
            loading: () => const Center(child: CircularProgressIndicator()),
            error: (err, stack) => Text('Fehler: $err'),
            data: (licenses) {
              if (licenses.isEmpty) {
                return const Card(
                  child: Padding(
                    padding: EdgeInsets.all(16.0),
                    child: Center(
                      child: Text('Keine Führerscheine erfasst'),
                    ),
                  ),
                );
              }

              return Column(
                children: licenses.map((license) {
                  return Card(
                    margin: const EdgeInsets.only(bottom: 8.0),
                    child: ListTile(
                      leading: const CircleAvatar(
                        backgroundColor: Colors.blue,
                        child: Icon(Icons.credit_card, color: Colors.white),
                      ),
                      title: Text('FS-Nr.: ${license.licenseNumber ?? "N/A"}'),
                      subtitle: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if (license.issueDate != null)
                            Text(
                              'Ausgestellt: ${DateFormat.yMd().format(license.issueDate!)}',
                            ),
                          if (license.expiryDate != null)
                            Text(
                              'Läuft ab: ${DateFormat.yMd().format(license.expiryDate!)}',
                            ),
                        ],
                      ),
                    ),
                  );
                }).toList(),
              );
            },
          ),
          const SizedBox(height: 24),

          // Additional Certificates Section
          Text(
            'Zusatzbescheinigungen',
            style: Theme.of(context).textTheme.titleLarge,
          ),
          const SizedBox(height: 8),
          certificatesAsync.when(
            loading: () => const Center(child: CircularProgressIndicator()),
            error: (err, stack) => Text('Fehler: $err'),
            data: (certificates) {
              if (certificates.isEmpty) {
                return const Card(
                  child: Padding(
                    padding: EdgeInsets.all(16.0),
                    child: Center(
                      child: Text('Keine Zusatzbescheinigungen erfasst'),
                    ),
                  ),
                );
              }

              return Column(
                children: certificates.map((cert) {
                  return Card(
                    margin: const EdgeInsets.only(bottom: 8.0),
                    child: ListTile(
                      leading: const CircleAvatar(
                        backgroundColor: Colors.green,
                        child: Icon(Icons.badge, color: Colors.white),
                      ),
                      title: Text('Zert.-Nr.: ${cert.certificateNumber ?? "N/A"}'),
                      subtitle: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if (cert.issueDate != null)
                            Text(
                              'Ausgestellt: ${DateFormat.yMd().format(cert.issueDate!)}',
                            ),
                          if (cert.status != null) Text('Status: ${cert.status}'),
                        ],
                      ),
                    ),
                  );
                }).toList(),
              );
            },
          ),
        ],
      ),
    );
  }
}
