<?php

namespace App\Http\Resources\Api\V1;

/**
 * @OA\Schema(
 *     schema="Employee",
 *     type="object",
 *     title="Employee",
 *     description="Employee model",
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="tenant_id", type="integer", example=1),
 *     @OA\Property(property="personnel_number", type="string", example="EMP-001"),
 *     @OA\Property(property="first_name", type="string", example="John"),
 *     @OA\Property(property="last_name", type="string", example="Doe"),
 *     @OA\Property(property="date_of_birth", type="string", format="date", example="1990-01-15"),
 *     @OA\Property(property="place_of_birth", type="string", example="Berlin"),
 *     @OA\Property(property="nationality_id", type="integer", example=1),
 *     @OA\Property(property="gender", type="string", enum={"male", "female", "diverse"}, example="male"),
 *     @OA\Property(property="marital_status", type="string", enum={"single", "married", "divorced", "widowed"}, example="single"),
 *     @OA\Property(property="hire_date", type="string", format="date", example="2020-01-15"),
 *     @OA\Property(property="termination_date", type="string", format="date", nullable=true, example=null),
 *     @OA\Property(property="employment_status", type="string", enum={"active", "inactive", "terminated"}, example="active"),
 *     @OA\Property(property="supervisor_id", type="integer", nullable=true, example=2),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, example=null)
 * )
 *
 * @OA\Schema(
 *     schema="EmployeeQualification",
 *     type="object",
 *     title="Employee Qualification",
 *     description="Employee qualification record",
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="tenant_id", type="integer", example=1),
 *     @OA\Property(property="employee_id", type="integer", example=1),
 *     @OA\Property(property="qualification_type_id", type="integer", example=1),
 *     @OA\Property(property="obtained_at", type="string", format="date", example="2020-05-15"),
 *     @OA\Property(property="expires_at", type="string", format="date", nullable=true, example="2023-05-15"),
 *     @OA\Property(property="certificate_number", type="string", nullable=true, example="CERT-12345"),
 *     @OA\Property(property="issuing_authority", type="string", nullable=true, example="Railway Authority"),
 *     @OA\Property(property="notes", type="string", nullable=true, example="Refresher training completed"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, example=null)
 * )
 *
 * @OA\Schema(
 *     schema="DrivingLicense",
 *     type="object",
 *     title="Driving License",
 *     description="Train driver's license (Triebfahrzeugführerschein)",
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="tenant_id", type="integer", example=1),
 *     @OA\Property(property="employee_id", type="integer", example=1),
 *     @OA\Property(property="license_number", type="string", example="TFL-2024-001"),
 *     @OA\Property(property="issued_at", type="string", format="date", example="2024-01-15"),
 *     @OA\Property(property="expires_at", type="string", format="date", example="2029-01-15"),
 *     @OA\Property(property="issuing_authority", type="string", example="EBA - Eisenbahn-Bundesamt"),
 *     @OA\Property(property="categories", type="array", @OA\Items(type="string"), example={"A", "B"}),
 *     @OA\Property(property="restrictions", type="string", nullable=true, example="Glasses required"),
 *     @OA\Property(property="status", type="string", enum={"active", "expired", "suspended", "revoked"}, example="active"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, example=null)
 * )
 *
 * @OA\Schema(
 *     schema="AdditionalCertificate",
 *     type="object",
 *     title="Additional Certificate",
 *     description="Additional certificate (Zusatzbescheinigung) for infrastructure and vehicle knowledge",
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="tenant_id", type="integer", example=1),
 *     @OA\Property(property="employee_id", type="integer", example=1),
 *     @OA\Property(property="certificate_number", type="string", example="ZB-2024-001"),
 *     @OA\Property(property="issued_at", type="string", format="date", example="2024-01-15"),
 *     @OA\Property(property="expires_at", type="string", format="date", example="2029-01-15"),
 *     @OA\Property(property="issuing_authority", type="string", example="Railway Company XYZ"),
 *     @OA\Property(property="class_authorization", type="object",
 *         @OA\Property(property="class_a", type="boolean", example=true),
 *         @OA\Property(property="class_b_variant", type="string", enum={"B", "B1", "B2"}, nullable=true, example="B")
 *     ),
 *     @OA\Property(property="language_skills", type="array",
 *
 *         @OA\Items(
 *             type="object",
 *
 *             @OA\Property(property="language", type="string", example="DE"),
 *             @OA\Property(property="level", type="string", enum={"A1", "A2", "B1", "B2", "C1", "C2"}, example="C1")
 *         ),
 *         example={{"language": "DE", "level": "C1"}, {"language": "EN", "level": "B2"}}
 *     ),
 *     @OA\Property(property="additional_info", type="string", nullable=true, example="Authorized for night shifts"),
 *     @OA\Property(property="restrictions", type="string", nullable=true, example="Limited to specific routes"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, example=null)
 * )
 *
 * @OA\Schema(
 *     schema="MedicalExamination",
 *     type="object",
 *     title="Medical Examination",
 *     description="Medical examination record for employee",
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="tenant_id", type="integer", example=1),
 *     @OA\Property(property="employee_id", type="integer", example=1),
 *     @OA\Property(property="medical_examination_type_id", type="integer", example=1),
 *     @OA\Property(property="examination_date", type="string", format="date", example="2024-03-15"),
 *     @OA\Property(property="valid_until", type="string", format="date", example="2027-03-15"),
 *     @OA\Property(property="result", type="string", enum={"passed", "failed", "conditional"}, example="passed"),
 *     @OA\Property(property="examining_physician", type="string", example="Dr. med. Schmidt"),
 *     @OA\Property(property="notes", type="string", nullable=true, example="All parameters within normal range"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, example=null)
 * )
 *
 * @OA\Schema(
 *     schema="EmployeeMonitoring",
 *     type="object",
 *     title="Employee Monitoring",
 *     description="Employee monitoring record (Mitarbeiterüberwachung)",
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="tenant_id", type="integer", example=1),
 *     @OA\Property(property="employee_id", type="integer", example=1),
 *     @OA\Property(property="monitoring_event_type_id", type="integer", example=1),
 *     @OA\Property(property="scheduled_date", type="string", format="date", example="2025-06-15"),
 *     @OA\Property(property="status", type="string", enum={"scheduled", "in_progress", "completed", "cancelled"}, example="scheduled"),
 *     @OA\Property(property="assigned_to_user_id", type="integer", nullable=true, example=5),
 *     @OA\Property(property="notes", type="string", nullable=true, example="Annual performance review"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, example=null)
 * )
 *
 * @OA\Schema(
 *     schema="EmployeeSuspension",
 *     type="object",
 *     title="Employee Suspension",
 *     description="Employee suspension/blocking record (Mitarbeitersperre)",
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="tenant_id", type="integer", example=1),
 *     @OA\Property(property="employee_id", type="integer", example=1),
 *     @OA\Property(property="reason", type="string", example="Expired medical certificate"),
 *     @OA\Property(property="suspended_from", type="string", format="date", example="2025-01-15"),
 *     @OA\Property(property="suspended_until", type="string", format="date", nullable=true, example="2025-02-15"),
 *     @OA\Property(property="status", type="string", enum={"active", "lifted", "expired"}, example="active"),
 *     @OA\Property(property="lifting_reason", type="string", nullable=true, example="New certificate obtained"),
 *     @OA\Property(property="created_by_user_id", type="integer", example=5),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, example=null)
 * )
 *
 * @OA\Schema(
 *     schema="SecurityEvent",
 *     type="object",
 *     title="Security Event",
 *     description="CSM ASLP security event (Sicherheitsrelevantes Ereignis)",
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="tenant_id", type="integer", example=1),
 *     @OA\Property(property="event_type_id", type="integer", example=1),
 *     @OA\Property(property="event_date", type="string", format="date-time", example="2025-01-15T14:30:00Z"),
 *     @OA\Property(property="location", type="string", example="Platform 3, Main Station"),
 *     @OA\Property(property="description", type="string", example="Signal passed at danger"),
 *     @OA\Property(property="severity", type="string", enum={"low", "medium", "high", "critical"}, example="high"),
 *     @OA\Property(property="status", type="string", enum={"reported", "under_investigation", "resolved", "closed"}, example="under_investigation"),
 *     @OA\Property(property="reported_by_user_id", type="integer", example=5),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, example=null)
 * )
 *
 * @OA\Schema(
 *     schema="ActionPlan",
 *     type="object",
 *     title="Action Plan",
 *     description="Employee action plan for suspension resolution",
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="tenant_id", type="integer", example=1),
 *     @OA\Property(property="employee_suspension_id", type="integer", example=1),
 *     @OA\Property(property="title", type="string", example="Medical certificate renewal plan"),
 *     @OA\Property(property="description", type="string", nullable=true, example="Steps to obtain new medical certificate"),
 *     @OA\Property(property="status", type="string", enum={"planned", "in_progress", "completed", "cancelled"}, example="in_progress"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, example=null)
 * )
 *
 * @OA\Schema(
 *     schema="EmployeeDivisionAssignment",
 *     type="object",
 *     title="Employee Division Assignment",
 *     description="Assignment of employee to a division/operating unit",
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="tenant_id", type="integer", example=1),
 *     @OA\Property(property="employee_id", type="integer", example=1),
 *     @OA\Property(property="operational_division_id", type="integer", example=1),
 *     @OA\Property(property="valid_from", type="string", format="date", example="2024-01-15"),
 *     @OA\Property(property="valid_until", type="string", format="date", nullable=true, example=null),
 *     @OA\Property(property="is_primary", type="boolean", example=true),
 *     @OA\Property(property="notes", type="string", nullable=true, example="Main assignment"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, example=null)
 * )
 *
 * @OA\Schema(
 *     schema="EmployeeFunctionAssignment",
 *     type="object",
 *     title="Employee Function Assignment",
 *     description="Assignment of employee to a function/role",
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="tenant_id", type="integer", example=1),
 *     @OA\Property(property="employee_id", type="integer", example=1),
 *     @OA\Property(property="employee_function_id", type="integer", example=1),
 *     @OA\Property(property="valid_from", type="string", format="date", example="2024-01-15"),
 *     @OA\Property(property="valid_until", type="string", format="date", nullable=true, example=null),
 *     @OA\Property(property="is_primary", type="boolean", example=true),
 *     @OA\Property(property="notes", type="string", nullable=true, example="Primary function"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, example=null)
 * )
 *
 * @OA\Schema(
 *     schema="LanguageSkill",
 *     type="object",
 *     title="Language Skill",
 *     description="Employee language proficiency record",
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="tenant_id", type="integer", example=1),
 *     @OA\Property(property="employee_id", type="integer", example=1),
 *     @OA\Property(property="language_code", type="string", example="DE"),
 *     @OA\Property(property="language_name", type="string", example="German"),
 *     @OA\Property(property="proficiency_level", type="string", enum={"A1", "A2", "B1", "B2", "C1", "C2"}, example="C1"),
 *     @OA\Property(property="notes", type="string", nullable=true, example="Native speaker"),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, example=null)
 * )
 *
 * @OA\Schema(
 *     schema="ActionPlanTask",
 *     type="object",
 *     title="Action Plan Task",
 *     description="Task within an action plan",
 *
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="tenant_id", type="integer", example=1),
 *     @OA\Property(property="action_plan_id", type="integer", example=1),
 *     @OA\Property(property="task_type_id", type="integer", example=1),
 *     @OA\Property(property="title", type="string", example="Schedule medical appointment"),
 *     @OA\Property(property="description", type="string", nullable=true, example="Contact Dr. Schmidt for appointment"),
 *     @OA\Property(property="due_date", type="string", format="date", nullable=true, example="2025-02-01"),
 *     @OA\Property(property="status", type="string", enum={"pending", "in_progress", "completed", "cancelled"}, example="pending"),
 *     @OA\Property(property="progress_percentage", type="integer", example=0),
 *     @OA\Property(property="assigned_to_user_id", type="integer", nullable=true, example=5),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2025-01-15T10:00:00Z"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, example=null)
 * )
 */
class PersonnelSchemas
{
    // This class only serves as a container for OpenAPI schema annotations
}
