CREATE TABLE IF NOT EXISTS "migrations"(
  "id" integer primary key autoincrement not null,
  "migration" varchar not null,
  "batch" integer not null
);
CREATE TABLE IF NOT EXISTS "password_reset_tokens"(
  "email" varchar not null,
  "token" varchar not null,
  "created_at" datetime,
  primary key("email")
);
CREATE TABLE IF NOT EXISTS "sessions"(
  "id" varchar not null,
  "user_id" integer,
  "ip_address" varchar,
  "user_agent" text,
  "payload" text not null,
  "last_activity" integer not null,
  primary key("id")
);
CREATE INDEX "sessions_user_id_index" on "sessions"("user_id");
CREATE INDEX "sessions_last_activity_index" on "sessions"("last_activity");
CREATE TABLE IF NOT EXISTS "cache"(
  "key" varchar not null,
  "value" text not null,
  "expiration" integer not null,
  primary key("key")
);
CREATE TABLE IF NOT EXISTS "cache_locks"(
  "key" varchar not null,
  "owner" varchar not null,
  "expiration" integer not null,
  primary key("key")
);
CREATE TABLE IF NOT EXISTS "jobs"(
  "id" integer primary key autoincrement not null,
  "queue" varchar not null,
  "payload" text not null,
  "attempts" integer not null,
  "reserved_at" integer,
  "available_at" integer not null,
  "created_at" integer not null
);
CREATE INDEX "jobs_queue_index" on "jobs"("queue");
CREATE TABLE IF NOT EXISTS "job_batches"(
  "id" varchar not null,
  "name" varchar not null,
  "total_jobs" integer not null,
  "pending_jobs" integer not null,
  "failed_jobs" integer not null,
  "failed_job_ids" text not null,
  "options" text,
  "cancelled_at" integer,
  "created_at" integer not null,
  "finished_at" integer,
  primary key("id")
);
CREATE TABLE IF NOT EXISTS "failed_jobs"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "connection" text not null,
  "queue" text not null,
  "payload" text not null,
  "exception" text not null,
  "failed_at" datetime not null default CURRENT_TIMESTAMP
);
CREATE UNIQUE INDEX "failed_jobs_uuid_unique" on "failed_jobs"("uuid");
CREATE TABLE IF NOT EXISTS "operational_divisions"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "code" varchar,
  "type" varchar check("type" in('eiu', 'evu')) not null,
  "description" text,
  "address" text,
  "contact_email" varchar,
  "contact_phone" varchar,
  "is_primary" tinyint(1) not null default '0',
  "status" varchar check("status" in('active', 'inactive')) not null default 'active',
  "settings" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "street" varchar,
  "house_number" varchar,
  "postal_code" varchar,
  "city" varchar,
  "country" varchar not null default 'Deutschland'
);
CREATE TABLE IF NOT EXISTS "user_operational_divisions"(
  "id" integer primary key autoincrement not null,
  "user_id" integer not null,
  "operational_division_id" integer not null,
  "role" varchar,
  "permissions" text,
  "is_manager" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("user_id") references "users"("id") on delete cascade,
  foreign key("operational_division_id") references "operational_divisions"("id") on delete cascade
);
CREATE UNIQUE INDEX "user_operating_units_user_id_operating_unit_id_unique" on "user_operational_divisions"(
  "user_id",
  "operational_division_id"
);
CREATE INDEX "user_operating_units_operating_unit_id_is_manager_index" on "user_operational_divisions"(
  "operational_division_id",
  "is_manager"
);
CREATE TABLE IF NOT EXISTS "permissions"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "guard_name" varchar not null,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "permissions_name_guard_name_unique" on "permissions"(
  "name",
  "guard_name"
);
CREATE TABLE IF NOT EXISTS "roles"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "guard_name" varchar not null,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "roles_name_guard_name_unique" on "roles"(
  "name",
  "guard_name"
);
CREATE TABLE IF NOT EXISTS "model_has_permissions"(
  "permission_id" integer not null,
  "model_type" varchar not null,
  "model_id" integer not null,
  foreign key("permission_id") references "permissions"("id") on delete cascade,
  primary key("permission_id", "model_id", "model_type")
);
CREATE INDEX "model_has_permissions_model_id_model_type_index" on "model_has_permissions"(
  "model_id",
  "model_type"
);
CREATE TABLE IF NOT EXISTS "model_has_roles"(
  "role_id" integer not null,
  "model_type" varchar not null,
  "model_id" integer not null,
  foreign key("role_id") references "roles"("id") on delete cascade,
  primary key("role_id", "model_id", "model_type")
);
CREATE INDEX "model_has_roles_model_id_model_type_index" on "model_has_roles"(
  "model_id",
  "model_type"
);
CREATE TABLE IF NOT EXISTS "role_has_permissions"(
  "permission_id" integer not null,
  "role_id" integer not null,
  foreign key("permission_id") references "permissions"("id") on delete cascade,
  foreign key("role_id") references "roles"("id") on delete cascade,
  primary key("permission_id", "role_id")
);
CREATE TABLE IF NOT EXISTS "operational_points"(
  "id" integer primary key autoincrement not null,
  "tenant_id" integer not null,
  "operational_point_id" varchar not null,
  "name" varchar not null,
  "description" varchar,
  "type" varchar not null,
  "uic_code" varchar,
  "latitude" numeric,
  "longitude" numeric,
  "country_code" varchar,
  "time_zone" varchar,
  "status" varchar not null,
  "operational_type" varchar,
  "infrastructure_manager" varchar,
  "metadata" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime
);
CREATE UNIQUE INDEX "operational_points_tenant_id_operational_point_id_unique" on "operational_points"(
  "tenant_id",
  "operational_point_id"
);
CREATE INDEX "operational_points_tenant_id_type_index" on "operational_points"(
  "tenant_id",
  "type"
);
CREATE INDEX "operational_points_tenant_id_status_index" on "operational_points"(
  "tenant_id",
  "status"
);
CREATE INDEX "operational_points_operational_point_id_index" on "operational_points"(
  "operational_point_id"
);
CREATE TABLE IF NOT EXISTS "tracks"(
  "id" integer primary key autoincrement not null,
  "tenant_id" integer not null,
  "track_id" varchar not null,
  "name" varchar not null,
  "description" text,
  "track_type" varchar not null,
  "length" numeric,
  "gauge" varchar,
  "max_speed" integer,
  "electrification_type" varchar,
  "status" varchar not null,
  "operational_point_from" integer,
  "operational_point_to" integer,
  "geometry" text,
  "metadata" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("operational_point_from") references "operational_points"("id") on delete set null,
  foreign key("operational_point_to") references "operational_points"("id") on delete set null
);
CREATE UNIQUE INDEX "tracks_tenant_id_track_id_unique" on "tracks"(
  "tenant_id",
  "track_id"
);
CREATE INDEX "tracks_tenant_id_track_type_index" on "tracks"(
  "tenant_id",
  "track_type"
);
CREATE INDEX "tracks_tenant_id_status_index" on "tracks"(
  "tenant_id",
  "status"
);
CREATE INDEX "tracks_track_id_index" on "tracks"("track_id");
CREATE TABLE IF NOT EXISTS "notifications"(
  "id" varchar not null,
  "type" varchar not null,
  "notifiable_type" varchar not null,
  "notifiable_id" integer not null,
  "data" text not null,
  "read_at" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  primary key("id")
);
CREATE INDEX "notifications_notifiable_type_notifiable_id_index" on "notifications"(
  "notifiable_type",
  "notifiable_id"
);
CREATE TABLE IF NOT EXISTS "qualification_types"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "name" varchar not null,
  "name_de" varchar not null,
  "description" text,
  "category" varchar not null,
  "validity_months" integer,
  "requires_medical" tinyint(1) not null default '0',
  "requires_exam" tinyint(1) not null default '0',
  "requirements" text,
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "additional_certificate_section" varchar check("additional_certificate_section" in('vehicles', 'infrastructure'))
);
CREATE UNIQUE INDEX "qualification_types_code_unique" on "qualification_types"(
  "code"
);
CREATE TABLE IF NOT EXISTS "language_skills"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "language" varchar not null,
  "level" varchar check("level" in('A1', 'A2', 'B1', 'B2', 'C1', 'C2', 'native')) not null,
  "certificate" varchar,
  "certificate_date" date,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("employee_id") references "employees"("id") on delete cascade
);
CREATE INDEX "language_skills_employee_id_index" on "language_skills"(
  "employee_id"
);
CREATE TABLE IF NOT EXISTS "work_accidents"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "accident_date" datetime not null,
  "location" varchar not null,
  "description" text not null,
  "severity" varchar check("severity" in('minor', 'moderate', 'severe', 'fatal')) not null,
  "reported_to_authorities" tinyint(1) not null default '0',
  "report_date" date,
  "report_number" varchar,
  "days_lost" integer not null default '0',
  "return_to_work_date" date,
  "witnesses" text,
  "measures_taken" text,
  "prevention_measures" text,
  "document_path" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("employee_id") references "employees"("id") on delete cascade
);
CREATE INDEX "work_accidents_employee_id_accident_date_index" on "work_accidents"(
  "employee_id",
  "accident_date"
);
CREATE INDEX "work_accidents_severity_index" on "work_accidents"("severity");
CREATE TABLE IF NOT EXISTS "safety_instructions"(
  "id" integer primary key autoincrement not null,
  "tenant_id" integer not null,
  "name" varchar not null,
  "description" text not null,
  "type" varchar check("type" in('general', 'workplace', 'equipment', 'hazardous', 'emergency')) not null,
  "validity_months" integer not null,
  "is_mandatory" tinyint(1) not null default '1',
  "target_groups" text,
  "document_path" varchar,
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "name_de" varchar,
  "description_de" text
);
CREATE INDEX "safety_instructions_tenant_id_type_index" on "safety_instructions"(
  "tenant_id",
  "type"
);
CREATE TABLE IF NOT EXISTS "employee_safety_instructions"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "safety_instruction_id" integer not null,
  "instruction_date" date not null,
  "next_instruction_date" date not null,
  "instructor_name" varchar not null,
  "format" varchar check("format" in('in_person', 'online', 'written', 'practical')) not null,
  "passed" tinyint(1) not null default '1',
  "notes" text,
  "certificate_path" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("employee_id") references "employees"("id") on delete cascade,
  foreign key("safety_instruction_id") references "safety_instructions"("id") on delete cascade
);
CREATE INDEX "employee_safety_instructions_employee_id_next_instruction_date_index" on "employee_safety_instructions"(
  "employee_id",
  "next_instruction_date"
);
CREATE UNIQUE INDEX "employee_safety_instructions_employee_id_safety_instruction_id_instruction_date_unique" on "employee_safety_instructions"(
  "employee_id",
  "safety_instruction_id",
  "instruction_date"
);
CREATE TABLE IF NOT EXISTS "shift_models"(
  "id" integer primary key autoincrement not null,
  "tenant_id" integer not null,
  "name" varchar not null,
  "code" varchar not null,
  "description" text,
  "start_time" time not null,
  "end_time" time not null,
  "break_minutes" integer not null default '0',
  "hours" numeric not null,
  "type" varchar check("type" in('early', 'late', 'night', 'split', 'flexible')) not null,
  "weekdays" text,
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "name_de" varchar,
  "description_de" text
);
CREATE INDEX "shift_models_tenant_id_type_index" on "shift_models"(
  "tenant_id",
  "type"
);
CREATE UNIQUE INDEX "shift_models_code_unique" on "shift_models"("code");
CREATE TABLE IF NOT EXISTS "duty_rosters"(
  "id" integer primary key autoincrement not null,
  "tenant_id" integer not null,
  "operating_unit_id" integer not null,
  "name" varchar not null,
  "valid_from" date not null,
  "valid_to" date not null,
  "status" varchar check("status" in('draft', 'published', 'approved', 'archived')) not null,
  "created_by" integer,
  "approved_by" integer,
  "approved_at" datetime,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("operating_unit_id") references "operational_divisions"("id") on delete cascade,
  foreign key("created_by") references "users"("id") on delete set null,
  foreign key("approved_by") references "users"("id") on delete set null
);
CREATE INDEX "duty_rosters_tenant_id_status_index" on "duty_rosters"(
  "tenant_id",
  "status"
);
CREATE INDEX "duty_rosters_operating_unit_id_valid_from_valid_to_index" on "duty_rosters"(
  "operating_unit_id",
  "valid_from",
  "valid_to"
);
CREATE TABLE IF NOT EXISTS "duty_roster_entries"(
  "id" integer primary key autoincrement not null,
  "duty_roster_id" integer not null,
  "employee_id" integer not null,
  "shift_model_id" integer,
  "date" date not null,
  "start_time" time not null,
  "end_time" time not null,
  "planned_hours" numeric not null,
  "position" varchar,
  "location" varchar,
  "status" varchar check("status" in('scheduled', 'confirmed', 'started', 'completed', 'cancelled')) not null,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("duty_roster_id") references "duty_rosters"("id") on delete cascade,
  foreign key("employee_id") references "employees"("id") on delete cascade,
  foreign key("shift_model_id") references "shift_models"("id") on delete set null
);
CREATE INDEX "duty_roster_entries_duty_roster_id_date_index" on "duty_roster_entries"(
  "duty_roster_id",
  "date"
);
CREATE INDEX "duty_roster_entries_employee_id_date_index" on "duty_roster_entries"(
  "employee_id",
  "date"
);
CREATE UNIQUE INDEX "duty_roster_entries_duty_roster_id_employee_id_date_start_time_unique" on "duty_roster_entries"(
  "duty_roster_id",
  "employee_id",
  "date",
  "start_time"
);
CREATE TABLE IF NOT EXISTS "time_trackings"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "duty_roster_entry_id" integer,
  "work_date" date not null,
  "check_in" datetime not null,
  "check_out" datetime,
  "break_minutes" integer not null default '0',
  "worked_hours" numeric,
  "overtime_hours" numeric not null default '0',
  "type" varchar check("type" in('regular', 'overtime', 'on_call', 'training', 'travel', 'sick', 'vacation')) not null,
  "project" varchar,
  "cost_center" varchar,
  "activities" text,
  "status" varchar check("status" in('in_progress', 'completed', 'approved', 'rejected')) not null,
  "approved_by" integer,
  "approved_at" datetime,
  "rejection_reason" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("employee_id") references "employees"("id") on delete cascade,
  foreign key("duty_roster_entry_id") references "duty_roster_entries"("id") on delete set null,
  foreign key("approved_by") references "users"("id") on delete set null
);
CREATE INDEX "time_trackings_employee_id_work_date_index" on "time_trackings"(
  "employee_id",
  "work_date"
);
CREATE INDEX "time_trackings_employee_id_status_index" on "time_trackings"(
  "employee_id",
  "status"
);
CREATE INDEX "time_trackings_duty_roster_entry_id_index" on "time_trackings"(
  "duty_roster_entry_id"
);
CREATE TABLE IF NOT EXISTS "absences"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "type" varchar check("type" in('vacation', 'sick', 'sick_child', 'special_leave', 'unpaid_leave', 'maternity', 'paternity', 'training', 'business_trip', 'home_office')) not null,
  "start_date" date not null,
  "end_date" date not null,
  "half_day_start" tinyint(1) not null default '0',
  "half_day_end" tinyint(1) not null default '0',
  "days" numeric not null,
  "reason" text,
  "certificate_number" varchar,
  "document_path" varchar,
  "status" varchar check("status" in('requested', 'approved', 'rejected', 'cancelled')) not null,
  "approved_by" integer,
  "approved_at" datetime,
  "rejection_reason" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("employee_id") references "employees"("id") on delete cascade,
  foreign key("approved_by") references "users"("id") on delete set null
);
CREATE INDEX "absences_employee_id_status_index" on "absences"(
  "employee_id",
  "status"
);
CREATE INDEX "absences_start_date_end_date_index" on "absences"(
  "start_date",
  "end_date"
);
CREATE TABLE IF NOT EXISTS "vacation_entitlements"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "year" integer not null,
  "entitled_days" integer not null,
  "extra_days" integer not null default '0',
  "taken_days" numeric not null default '0',
  "planned_days" numeric not null default '0',
  "remaining_days" numeric not null,
  "carry_over_deadline" date,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("employee_id") references "employees"("id") on delete cascade
);
CREATE UNIQUE INDEX "vacation_entitlements_employee_id_year_unique" on "vacation_entitlements"(
  "employee_id",
  "year"
);
CREATE INDEX "vacation_entitlements_year_index" on "vacation_entitlements"(
  "year"
);
CREATE TABLE IF NOT EXISTS "training_courses"(
  "id" integer primary key autoincrement not null,
  "tenant_id" integer not null,
  "code" varchar not null,
  "name" varchar not null,
  "description" text,
  "type" varchar check("type" in('internal', 'external', 'online', 'practical')) not null,
  "category" varchar check("category" in('mandatory', 'qualification', 'development', 'safety')) not null,
  "duration_hours" integer not null,
  "cost" numeric,
  "provider" varchar,
  "validity_months" integer,
  "prerequisites" text,
  "target_groups" text,
  "max_participants" integer,
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "name_de" varchar,
  "description_de" text
);
CREATE INDEX "training_courses_tenant_id_category_index" on "training_courses"(
  "tenant_id",
  "category"
);
CREATE UNIQUE INDEX "training_courses_code_unique" on "training_courses"(
  "code"
);
CREATE TABLE IF NOT EXISTS "employee_trainings"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "training_course_id" integer not null,
  "training_date" date not null,
  "expiry_date" date,
  "status" varchar check("status" in('registered', 'in_progress', 'completed', 'failed', 'cancelled')) not null,
  "score" numeric,
  "passed" tinyint(1),
  "certificate_number" varchar,
  "trainer" varchar,
  "location" varchar,
  "cost" numeric,
  "feedback" text,
  "certificate_path" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("employee_id") references "employees"("id") on delete cascade,
  foreign key("training_course_id") references "training_courses"("id") on delete cascade
);
CREATE INDEX "employee_trainings_employee_id_status_index" on "employee_trainings"(
  "employee_id",
  "status"
);
CREATE INDEX "employee_trainings_expiry_date_index" on "employee_trainings"(
  "expiry_date"
);
CREATE TABLE IF NOT EXISTS "document_types"(
  "id" integer primary key autoincrement not null,
  "tenant_id" integer not null,
  "name" varchar not null,
  "name_de" varchar not null,
  "description" text,
  "category" varchar check("category" in('contract', 'personal', 'qualification', 'medical', 'other')) not null,
  "is_required" tinyint(1) not null default '0',
  "retention_years" integer,
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime
);
CREATE INDEX "document_types_tenant_id_category_index" on "document_types"(
  "tenant_id",
  "category"
);
CREATE TABLE IF NOT EXISTS "employee_documents"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "document_type_id" integer not null,
  "title" varchar not null,
  "description" text,
  "file_path" varchar not null,
  "file_name" varchar not null,
  "file_size" varchar not null,
  "mime_type" varchar not null,
  "document_date" date,
  "expiry_date" date,
  "status" varchar check("status" in('valid', 'expired', 'archived')) not null,
  "is_confidential" tinyint(1) not null default '0',
  "uploaded_by" integer,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("employee_id") references "employees"("id") on delete cascade,
  foreign key("document_type_id") references "document_types"("id") on delete cascade,
  foreign key("uploaded_by") references "users"("id") on delete set null
);
CREATE INDEX "employee_documents_employee_id_document_type_id_index" on "employee_documents"(
  "employee_id",
  "document_type_id"
);
CREATE INDEX "employee_documents_expiry_date_index" on "employee_documents"(
  "expiry_date"
);
CREATE TABLE IF NOT EXISTS "employee_notes"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "subject" varchar not null,
  "content" text not null,
  "type" varchar check("type" in('general', 'performance', 'disciplinary', 'medical', 'private')) not null,
  "visibility" varchar check("visibility" in('public', 'hr_only', 'management_only')) not null,
  "is_confidential" tinyint(1) not null default '0',
  "created_by" integer not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("employee_id") references "employees"("id") on delete cascade,
  foreign key("created_by") references "users"("id") on delete cascade
);
CREATE INDEX "employee_notes_employee_id_type_index" on "employee_notes"(
  "employee_id",
  "type"
);
CREATE TABLE IF NOT EXISTS "personnel_audit_logs"(
  "id" integer primary key autoincrement not null,
  "tenant_id" integer not null,
  "user_id" integer,
  "employee_id" integer,
  "model_type" varchar not null,
  "model_id" integer not null,
  "action" varchar check("action" in('create', 'update', 'delete', 'view', 'export')) not null,
  "old_values" text,
  "new_values" text,
  "ip_address" varchar,
  "user_agent" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("user_id") references "users"("id") on delete set null,
  foreign key("employee_id") references "employees"("id") on delete cascade
);
CREATE INDEX "personnel_audit_logs_tenant_id_action_index" on "personnel_audit_logs"(
  "tenant_id",
  "action"
);
CREATE INDEX "personnel_audit_logs_employee_id_action_index" on "personnel_audit_logs"(
  "employee_id",
  "action"
);
CREATE INDEX "personnel_audit_logs_created_at_index" on "personnel_audit_logs"(
  "created_at"
);
CREATE TABLE IF NOT EXISTS "translations"(
  "id" integer primary key autoincrement not null,
  "key" varchar not null,
  "locale" varchar not null,
  "value" text not null,
  "group" varchar,
  "context" text,
  "notes" text,
  "placeholders" text,
  "is_html" tinyint(1) not null default '0',
  "is_system" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "translations_key_locale_unique" on "translations"(
  "key",
  "locale"
);
CREATE INDEX "translations_locale_group_index" on "translations"(
  "locale",
  "group"
);
CREATE INDEX "translations_key_index" on "translations"("key");
CREATE TABLE IF NOT EXISTS "severity_levels"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "code" varchar not null,
  "description" text,
  "color" varchar not null default '#6B7280',
  "level" integer not null default '1',
  "sort_order" integer not null default '0',
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "name_de" varchar,
  "description_de" text
);
CREATE UNIQUE INDEX "severity_levels_code_unique" on "severity_levels"("code");
CREATE TABLE IF NOT EXISTS "monitoring_cycles"(
  "id" integer primary key autoincrement not null,
  "tenant_id" integer not null,
  "name" varchar not null,
  "code" varchar not null,
  "description" text,
  "frequency_months" integer not null,
  "is_active" tinyint(1) not null default '1',
  "settings" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "notification_days_before" integer not null default '30',
  "requires_external_assessor" tinyint(1) not null default '0',
  "min_score_threshold" numeric,
  "max_score_threshold" numeric,
  "template_file" varchar,
  "name_de" varchar,
  "description_de" text
);
CREATE UNIQUE INDEX "monitoring_cycles_code_unique" on "monitoring_cycles"(
  "code"
);
CREATE TABLE IF NOT EXISTS "suspension_reasons"(
  "id" integer primary key autoincrement not null,
  "created_at" datetime,
  "updated_at" datetime,
  "name" varchar not null,
  "code" varchar not null,
  "description" text,
  "category" varchar not null,
  "default_duration_days" integer,
  "max_duration_days" integer,
  "requires_review" tinyint(1) not null default '0',
  "automatic_review_interval_days" integer,
  "appeal_allowed" tinyint(1) not null default '1',
  "appeal_period_days" integer,
  "escalation_authority" varchar,
  "template_action_plan" text,
  "template_conditions" text,
  "severity_level" varchar not null,
  "is_active" tinyint(1) not null default '1',
  "sort_order" integer not null default '0',
  "deleted_at" datetime,
  "name_de" varchar,
  "description_de" text
);
CREATE TABLE IF NOT EXISTS "design_themes"(
  "id" integer primary key autoincrement not null,
  "created_at" datetime,
  "updated_at" datetime,
  "name" varchar not null,
  "description" text,
  "theme_type" varchar not null default 'light',
  "primary_color" varchar,
  "secondary_color" varchar,
  "accent_color" varchar,
  "background_color" varchar,
  "text_color" varchar,
  "sidebar_color" varchar,
  "header_color" varchar,
  "logo_path" varchar,
  "favicon_path" varchar,
  "custom_css" text,
  "is_active" tinyint(1) not null default '1',
  "is_default" tinyint(1) not null default '0'
);
CREATE TABLE IF NOT EXISTS "employee_hierarchies"(
  "id" integer primary key autoincrement not null,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE TABLE IF NOT EXISTS "event_statuses"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "code" varchar not null,
  "description" text,
  "color" varchar not null default '#6B7280',
  "is_active" tinyint(1) not null default '1',
  "is_default" tinyint(1) not null default '0',
  "sort_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "name_de" varchar,
  "description_de" text
);
CREATE UNIQUE INDEX "event_statuses_code_unique" on "event_statuses"("code");
CREATE TABLE IF NOT EXISTS "medical_examination_types"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "code" varchar not null,
  "description" text,
  "type" varchar check("type" in('medical', 'psychological', 'combined')) not null,
  "validity_months" integer not null,
  "renewal_reminder_days" integer not null default '60',
  "required_for_functions" text,
  "age_requirements" text,
  "requires_external_provider" tinyint(1) not null default '1',
  "external_provider_requirements" text,
  "standard_cost" numeric,
  "is_mandatory" tinyint(1) not null default '0',
  "is_active" tinyint(1) not null default '1',
  "sort_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "name_de" varchar,
  "description_de" text
);
CREATE UNIQUE INDEX "medical_examination_types_code_unique" on "medical_examination_types"(
  "code"
);
CREATE TABLE IF NOT EXISTS "employee_functions"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "code" varchar not null,
  "description" text,
  "required_qualifications" text,
  "competencies" text,
  "requires_medical_exam" tinyint(1) not null default '0',
  "required_medical_exam_types" text,
  "is_safety_critical" tinyint(1) not null default '0',
  "is_active" tinyint(1) not null default '1',
  "sort_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "is_driver_function" tinyint(1) not null default '0',
  "name_de" varchar,
  "description_de" text
);
CREATE UNIQUE INDEX "employee_functions_code_unique" on "employee_functions"(
  "code"
);
CREATE TABLE IF NOT EXISTS "competency_types"(
  "id" integer primary key autoincrement not null,
  "employee_function_id" integer not null,
  "code" varchar not null,
  "name" varchar not null,
  "name_de" varchar,
  "description" text,
  "category" varchar,
  "validity_months" integer,
  "requires_medical" tinyint(1) not null default '0',
  "requires_exam" tinyint(1) not null default '0',
  "requirements" text,
  "is_active" tinyint(1) not null default '1',
  "is_mandatory" tinyint(1) not null default '0',
  "sort_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "additional_certificate_section" varchar,
  foreign key("employee_function_id") references "employee_functions"("id") on delete cascade
);
CREATE INDEX "competency_types_employee_function_id_is_active_index" on "competency_types"(
  "employee_function_id",
  "is_active"
);
CREATE INDEX "competency_types_is_mandatory_is_active_index" on "competency_types"(
  "is_mandatory",
  "is_active"
);
CREATE INDEX "competency_types_sort_order_index" on "competency_types"(
  "sort_order"
);
CREATE UNIQUE INDEX "competency_types_code_unique" on "competency_types"(
  "code"
);
CREATE TABLE IF NOT EXISTS "employee_qualifications"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "competency_type_id" integer not null,
  "certificate_number" varchar,
  "issue_date" date not null,
  "expiry_date" date,
  "issuing_authority" varchar,
  "status" varchar not null,
  "last_refresher_date" date,
  "next_refresher_date" date,
  "document_path" varchar,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("employee_id") references employees("id") on delete cascade on update no action,
  foreign key("competency_type_id") references "competency_types"("id") on delete cascade
);
CREATE UNIQUE INDEX "employee_qualifications_employee_id_qualification_type_id_certificate_number_unique" on "employee_qualifications"(
  "employee_id",
  "competency_type_id",
  "certificate_number"
);
CREATE INDEX "employee_qualifications_employee_id_status_index" on "employee_qualifications"(
  "employee_id",
  "status"
);
CREATE INDEX "employee_qualifications_expiry_date_index" on "employee_qualifications"(
  "expiry_date"
);
CREATE TABLE IF NOT EXISTS "deployment_locations"(
  "id" integer primary key autoincrement not null,
  "operational_division_id" integer not null,
  "name" varchar not null,
  "code" varchar not null,
  "description" text,
  "address" varchar,
  "postal_code" varchar,
  "city" varchar,
  "country" varchar not null default 'DE',
  "latitude" numeric,
  "longitude" numeric,
  "supervisor_id" integer,
  "is_active" tinyint(1) not null default '1',
  "sort_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("operational_division_id") references "operational_divisions"("id") on delete cascade,
  foreign key("supervisor_id") references "employees"("id") on delete set null
);
CREATE INDEX "deployment_locations_operational_division_id_is_active_index" on "deployment_locations"(
  "operational_division_id",
  "is_active"
);
CREATE INDEX "deployment_locations_supervisor_id_index" on "deployment_locations"(
  "supervisor_id"
);
CREATE INDEX "deployment_locations_sort_order_index" on "deployment_locations"(
  "sort_order"
);
CREATE UNIQUE INDEX "deployment_locations_code_unique" on "deployment_locations"(
  "code"
);
CREATE TABLE IF NOT EXISTS "event_types"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "code" varchar not null,
  "description" text,
  "color" varchar not null default('#6B7280'),
  "severity_level" varchar not null default('medium'),
  "requires_investigation" tinyint(1) not null default('0'),
  "auto_notify" tinyint(1) not null default('0'),
  "sort_order" integer not null default('0'),
  "is_active" tinyint(1) not null default('1'),
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "name_de" varchar,
  "description_de" text,
  "category" varchar,
  "broader" varchar,
  "csv_id" varchar
);
CREATE UNIQUE INDEX "event_types_code_unique" on "event_types"("code");
CREATE TABLE IF NOT EXISTS "event_factors"(
  "id" integer primary key autoincrement not null,
  "csv_id" varchar not null,
  "code" varchar not null,
  "name" varchar not null,
  "name_de" varchar,
  "definition" text,
  "definition_de" text,
  "type" varchar not null,
  "broader" varchar,
  "top_concept_of" varchar,
  "color" varchar not null default '#6B7280',
  "sort_order" integer not null default '0',
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime
);
CREATE INDEX "event_factors_type_is_active_index" on "event_factors"(
  "type",
  "is_active"
);
CREATE UNIQUE INDEX "event_factors_csv_id_unique" on "event_factors"("csv_id");
CREATE UNIQUE INDEX "event_factors_code_unique" on "event_factors"("code");
CREATE TABLE IF NOT EXISTS "employee_division_assignments"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "operational_division_id" integer not null,
  "deployment_location_id" integer,
  "supervisor_id" integer,
  "role" varchar,
  "fte" numeric not null default '1',
  "start_date" date not null,
  "end_date" date,
  "is_primary" tinyint(1) not null default '0',
  "is_active" tinyint(1) not null default '1',
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("employee_id") references "employees"("id") on delete cascade,
  foreign key("operational_division_id") references "operational_divisions"("id") on delete cascade,
  foreign key("deployment_location_id") references "deployment_locations"("id") on delete set null,
  foreign key("supervisor_id") references "employees"("id") on delete set null
);
CREATE UNIQUE INDEX "unique_employee_division_period" on "employee_division_assignments"(
  "employee_id",
  "operational_division_id",
  "start_date"
);
CREATE INDEX "employee_division_assignments_employee_id_is_active_index" on "employee_division_assignments"(
  "employee_id",
  "is_active"
);
CREATE INDEX "employee_division_assignments_operational_division_id_is_active_index" on "employee_division_assignments"(
  "operational_division_id",
  "is_active"
);
CREATE INDEX "employee_division_assignments_is_primary_is_active_index" on "employee_division_assignments"(
  "is_primary",
  "is_active"
);
CREATE TABLE IF NOT EXISTS "employee_function_assignments"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "employee_function_id" integer not null,
  "assigned_at" date not null,
  "valid_until" date,
  "is_primary" tinyint(1) not null default('0'),
  "is_active" tinyint(1) not null default('1'),
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "operational_division_id" integer,
  foreign key("employee_function_id") references employee_functions("id") on delete cascade on update no action,
  foreign key("employee_id") references employees("id") on delete cascade on update no action,
  foreign key("operational_division_id") references "operational_divisions"("id") on delete cascade
);
CREATE UNIQUE INDEX "unique_employee_function_assignment" on "employee_function_assignments"(
  "employee_id",
  "employee_function_id",
  "assigned_at"
);
CREATE INDEX "employee_function_assignments_employee_id_operational_division_id_is_active_index" on "employee_function_assignments"(
  "employee_id",
  "operational_division_id",
  "is_active"
);
CREATE TABLE IF NOT EXISTS "function_assignment_division_visibility"(
  "id" integer primary key autoincrement not null,
  "employee_function_assignment_id" integer not null,
  "operational_division_id" integer not null,
  "is_active" tinyint(1) not null default '1',
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("employee_function_assignment_id") references "employee_function_assignments"("id") on delete cascade,
  foreign key("operational_division_id") references "operational_divisions"("id") on delete cascade
);
CREATE UNIQUE INDEX "unique_function_division_visibility" on "function_assignment_division_visibility"(
  "employee_function_assignment_id",
  "operational_division_id"
);
CREATE INDEX "function_assignment_division_visibility_employee_function_assignment_id_is_active_index" on "function_assignment_division_visibility"(
  "employee_function_assignment_id",
  "is_active"
);
CREATE INDEX "function_assignment_division_visibility_operational_division_id_is_active_index" on "function_assignment_division_visibility"(
  "operational_division_id",
  "is_active"
);
CREATE TABLE IF NOT EXISTS "employee_monitorings"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "monitoring_type" varchar not null,
  "start_date" date not null,
  "end_date" date,
  "is_active" tinyint(1) not null default('1'),
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "monitoring_cycle_id" integer,
  "status" varchar check("status" in('pending', 'active', 'completed', 'cancelled')) not null default 'pending',
  "supervisor_employee_id" integer,
  "assessment_criteria" text,
  "performance_score" numeric,
  "strengths" text,
  "weaknesses" text,
  "improvement_areas" text,
  "action_plan" text,
  "follow_up_required" tinyint(1) not null default '0',
  "follow_up_date" date,
  "notes" text,
  "attachments" text,
  "completed_at" datetime,
  "completed_by_employee_id" integer,
  foreign key("employee_id") references employees("id") on delete cascade on update no action,
  foreign key("monitoring_cycle_id") references "monitoring_cycles"("id") on delete set null,
  foreign key("supervisor_employee_id") references "employees"("id") on delete set null,
  foreign key("completed_by_employee_id") references "employees"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "monitoring_event_types"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "name" varchar not null,
  "name_de" varchar,
  "description" text,
  "description_de" text,
  "visible_to_roles" text,
  "default_evaluation_criteria" text,
  "requires_location" tinyint(1) not null default '0',
  "requires_documentation" tinyint(1) not null default '0',
  "allows_scoring" tinyint(1) not null default '1',
  "default_max_score" integer not null default '100',
  "is_active" tinyint(1) not null default '1',
  "sort_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "category" varchar,
  "send_authority_email" tinyint(1) not null default '0',
  "icon" varchar
);
CREATE INDEX "monitoring_event_types_is_active_index" on "monitoring_event_types"(
  "is_active"
);
CREATE UNIQUE INDEX "monitoring_event_types_code_unique" on "monitoring_event_types"(
  "code"
);
CREATE INDEX "monitoring_event_types_category_index" on "monitoring_event_types"(
  "category"
);
CREATE TABLE IF NOT EXISTS "monitoring_events"(
  "id" integer primary key autoincrement not null,
  "description" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "monitoring_cycle_id" integer not null,
  "name" varchar not null,
  "is_mandatory" tinyint(1) not null default('0'),
  "evaluation_criteria" text,
  "instructions" text,
  "required_documentation" text,
  "monitoring_event_type_id" integer not null,
  "due_after_days" integer,
  "due_before_days" integer,
  "duration_minutes" integer,
  "allows_early_completion" tinyint(1) not null default '1',
  "reminder_days_before" integer,
  "scheduling_type" varchar check("scheduling_type" in('relative', 'absolute', 'hybrid')) not null default 'relative',
  "absolute_month" integer,
  "absolute_day_type" varchar check("absolute_day_type" in('date', 'weekday', 'relative_weekday')),
  "absolute_day" integer,
  "absolute_weekday" integer,
  "absolute_week_occurrence" integer,
  "absolute_date_rules" text,
  "is_recurring" tinyint(1) not null default '0',
  "recurrence_pattern" varchar check("recurrence_pattern" in('yearly', 'monthly', 'custom')),
  "recurrence_interval" integer,
  "max_occurrences" integer,
  "absolute_window_start_month" integer,
  "absolute_window_start_day_type" varchar,
  "absolute_window_start_day" integer,
  "absolute_window_start_weekday" integer,
  "absolute_window_start_week_occurrence" integer,
  "absolute_window_start_date_rules" text,
  "window_start_type" varchar,
  "window_start_days" integer,
  "window_start_absolute_month" integer,
  "window_start_absolute_day_type" varchar,
  "window_start_absolute_day" integer,
  "window_start_absolute_weekday" integer,
  "window_start_absolute_week_occurrence" integer,
  "observation_templates" text,
  "recommendation_templates" text,
  foreign key("monitoring_event_type_id") references monitoring_event_types("id") on delete cascade on update no action,
  foreign key("monitoring_cycle_id") references monitoring_cycles("id") on delete cascade on update no action
);
CREATE TABLE IF NOT EXISTS "monitoring_event_sequences"(
  "id" integer primary key autoincrement not null,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE TABLE IF NOT EXISTS "function_assignment_division_visibilities"(
  "id" integer primary key autoincrement not null,
  "employee_function_assignment_id" integer not null,
  "operational_division_id" integer not null,
  "is_active" tinyint(1) not null default '1',
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("employee_function_assignment_id") references "employee_function_assignments"("id") on delete cascade,
  foreign key("operational_division_id") references "operational_divisions"("id") on delete cascade
);
CREATE UNIQUE INDEX "func_assign_div_vis_unique" on "function_assignment_division_visibilities"(
  "employee_function_assignment_id",
  "operational_division_id"
);
CREATE TABLE IF NOT EXISTS "security_events"(
  "id" integer primary key autoincrement not null,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "event_number" varchar,
  "title" varchar,
  "description" text,
  "immediate_actions_taken" text,
  "investigation_findings" text,
  "corrective_actions" text,
  "preventive_actions" text,
  "location" varchar,
  "occurrence_time" datetime,
  "occurrence_date" date,
  "follow_up_required" tinyint(1) not null default('0'),
  "follow_up_date" date,
  "closed_at" datetime,
  "attachments" text,
  "witness_statements" text,
  "investigation_notes" text,
  "csm_classification" varchar,
  "reported_by_employee_id" integer,
  "assigned_to_employee_id" integer,
  "closed_by_employee_id" integer,
  "event_type_id" integer,
  "severity_level_id" integer,
  "event_status_id" integer,
  foreign key("closed_by_employee_id") references employees("id") on delete set null on update no action,
  foreign key("assigned_to_employee_id") references employees("id") on delete set null on update no action,
  foreign key("reported_by_employee_id") references employees("id") on delete set null on update no action,
  foreign key("event_type_id") references "event_types"("id") on delete set null,
  foreign key("severity_level_id") references "severity_levels"("id") on delete set null,
  foreign key("event_status_id") references "event_statuses"("id") on delete set null
);
CREATE UNIQUE INDEX "security_events_event_number_unique" on "security_events"(
  "event_number"
);
CREATE TABLE IF NOT EXISTS "security_event_involved_persons"(
  "id" integer primary key autoincrement not null,
  "security_event_id" integer not null,
  "employee_id" integer not null,
  "involvement_type" varchar check("involvement_type" in('directly_involved', 'witness', 'affected', 'responsible', 'supervisor', 'other')) not null,
  "responsibility_level" varchar check("responsibility_level" in('not_responsible', 'partially_responsible', 'fully_responsible', 'unknown')) not null default 'unknown',
  "role_description" text,
  "actions_taken" text,
  "statement" text,
  "statement_verified" tinyint(1) not null default '0',
  "statement_date" datetime,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("security_event_id") references "security_events"("id") on delete cascade,
  foreign key("employee_id") references "employees"("id") on delete cascade
);
CREATE UNIQUE INDEX "sec_event_person_unique" on "security_event_involved_persons"(
  "security_event_id",
  "employee_id"
);
CREATE TABLE IF NOT EXISTS "employee_monitoring_event_executions"(
  "id" integer primary key autoincrement not null,
  "employee_monitoring_id" integer not null,
  "monitoring_event_id" integer not null,
  "executed_at" datetime,
  "executor_employee_id" integer,
  "location" varchar,
  "status" varchar not null default('scheduled'),
  "overall_score" numeric,
  "observations" text,
  "recommendations" text,
  "follow_up_actions" text,
  "attachments" text,
  "is_critical" tinyint(1) not null default('0'),
  "requires_follow_up" tinyint(1) not null default('0'),
  "follow_up_date" date,
  "notes" text,
  "completed_at" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "planned_date" datetime,
  "event_type" varchar,
  "name" varchar,
  "score" numeric,
  "due_date" date,
  "window_start_date" date,
  "window_end_date" date,
  "occurrence_number" integer not null default '1',
  "offline_id" varchar,
  "synced_at" datetime,
  "last_modified_at" datetime,
  "is_synced" tinyint(1) not null default '1',
  foreign key("executor_employee_id") references employees("id") on delete cascade on update no action,
  foreign key("monitoring_event_id") references monitoring_events("id") on delete cascade on update no action,
  foreign key("employee_monitoring_id") references employee_monitorings("id") on delete cascade on update no action
);
CREATE INDEX "employee_monitoring_event_executions_executed_at_index" on "employee_monitoring_event_executions"(
  "executed_at"
);
CREATE INDEX "employee_monitoring_event_executions_status_index" on "employee_monitoring_event_executions"(
  "status"
);
CREATE UNIQUE INDEX "suspension_reasons_code_unique" on "suspension_reasons"(
  "code"
);
CREATE TABLE IF NOT EXISTS "employee_suspensions"(
  "id" integer primary key autoincrement not null,
  "tenant_id" integer not null,
  "employee_id" integer not null,
  "start_date" date not null,
  "end_date" date,
  "description" text,
  "internal_notes" text,
  "created_by" integer not null,
  "approved_by" integer,
  "approved_at" date,
  "status" varchar not null default('pending'),
  "is_active" tinyint(1) not null default('1'),
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "suspension_reason_id" integer,
  "suspended_by_employee_id" integer,
  "lifted_by_employee_id" integer,
  "decision_authority" varchar,
  "suspension_order_number" varchar,
  "severity_level" varchar,
  "underlying_incident" varchar,
  "action_plan" text,
  "conditions_for_reinstatement" text,
  "review_date" date,
  "appeal_period_end" date,
  "document_references" text,
  "notes" text,
  "lifted_date" datetime,
  "lift_reason" text,
  "incident_type" varchar,
  "incident_id" integer,
  foreign key("lifted_by_employee_id") references employees("id") on delete set null on update no action,
  foreign key("suspended_by_employee_id") references employees("id") on delete set null on update no action,
  foreign key("suspension_reason_id") references suspension_reasons("id") on delete set null on update no action,
  foreign key("employee_id") references employees("id") on delete cascade on update no action,
  foreign key("created_by") references users("id") on delete restrict on update no action,
  foreign key("approved_by") references users("id") on delete restrict on update no action
);
CREATE INDEX "employee_suspensions_tenant_id_employee_id_index" on "employee_suspensions"(
  "tenant_id",
  "employee_id"
);
CREATE INDEX "employee_suspensions_tenant_id_status_index" on "employee_suspensions"(
  "tenant_id",
  "status"
);
CREATE INDEX "employee_suspensions_incident_type_incident_id_index" on "employee_suspensions"(
  "incident_type",
  "incident_id"
);
CREATE TABLE IF NOT EXISTS "suspension_workflow_steps"(
  "id" integer primary key autoincrement not null,
  "employee_suspension_id" integer not null,
  "step_name" varchar not null,
  "step_description" text,
  "step_type" varchar not null,
  "step_order" integer not null,
  "responsible_role" varchar not null,
  "assigned_to_employee_id" integer,
  "eligible_approvers" text,
  "status" varchar not null default 'pending',
  "due_date" date,
  "started_at" datetime,
  "completed_at" datetime,
  "completed_by_employee_id" integer,
  "decision" varchar,
  "comments" text,
  "decision_criteria" text,
  "attachments" text,
  "is_required" tinyint(1) not null default '1',
  "can_be_skipped" tinyint(1) not null default '0',
  "skip_conditions" text,
  "escalation_rule" varchar,
  "escalation_days" integer,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("employee_suspension_id") references "employee_suspensions"("id") on delete cascade,
  foreign key("assigned_to_employee_id") references "employees"("id") on delete set null,
  foreign key("completed_by_employee_id") references "employees"("id") on delete set null
);
CREATE INDEX "suspension_workflow_steps_employee_suspension_id_step_order_index" on "suspension_workflow_steps"(
  "employee_suspension_id",
  "step_order"
);
CREATE INDEX "suspension_workflow_steps_assigned_to_employee_id_status_index" on "suspension_workflow_steps"(
  "assigned_to_employee_id",
  "status"
);
CREATE INDEX "suspension_workflow_steps_status_due_date_index" on "suspension_workflow_steps"(
  "status",
  "due_date"
);
CREATE TABLE IF NOT EXISTS "employee_action_plan_task_types"(
  "id" integer primary key autoincrement not null,
  "tenant_id" integer not null,
  "code" varchar not null,
  "name" varchar not null,
  "name_de" varchar,
  "description" text,
  "description_de" text,
  "category" varchar,
  "default_verification_criteria" text,
  "default_estimated_hours" integer,
  "requires_approval_by_default" tinyint(1) not null default '0',
  "responsible_role" varchar,
  "is_active" tinyint(1) not null default '1',
  "sort_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime
);
CREATE INDEX "action_plan_task_types_tenant_id_is_active_index" on "employee_action_plan_task_types"(
  "tenant_id",
  "is_active"
);
CREATE INDEX "action_plan_task_types_tenant_id_category_index" on "employee_action_plan_task_types"(
  "tenant_id",
  "category"
);
CREATE INDEX "action_plan_task_types_sort_order_index" on "employee_action_plan_task_types"(
  "sort_order"
);
CREATE UNIQUE INDEX "action_plan_task_types_code_unique" on "employee_action_plan_task_types"(
  "code"
);
CREATE TABLE IF NOT EXISTS "additional_certificates"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "certificate_number" varchar,
  "issue_date" date not null,
  "expiry_date" date,
  "issuing_authority" varchar,
  "has_class_a" tinyint(1) not null default '0',
  "class_b_type" varchar check("class_b_type" in('B', 'B1', 'B2')),
  "language_skills" text,
  "additional_information" text,
  "restrictions" text,
  "status" varchar check("status" in('valid', 'expiring', 'expired', 'suspended', 'revoked')) not null default 'valid',
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("employee_id") references "employees"("id") on delete cascade
);
CREATE INDEX "additional_certificates_employee_id_status_index" on "additional_certificates"(
  "employee_id",
  "status"
);
CREATE INDEX "additional_certificates_certificate_number_index" on "additional_certificates"(
  "certificate_number"
);
CREATE INDEX "additional_certificates_expiry_date_index" on "additional_certificates"(
  "expiry_date"
);
CREATE TABLE IF NOT EXISTS "additional_certificate_language_skills"(
  "id" integer primary key autoincrement not null,
  "additional_certificate_id" integer not null,
  "language_skill_id" integer not null,
  "level" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("additional_certificate_id") references "additional_certificates"("id") on delete cascade,
  foreign key("language_skill_id") references "language_skills"("id") on delete cascade
);
CREATE UNIQUE INDEX "ac_lang_unique" on "additional_certificate_language_skills"(
  "additional_certificate_id",
  "language_skill_id"
);
CREATE TABLE IF NOT EXISTS "additional_certificate_qualifications"(
  "id" integer primary key autoincrement not null,
  "additional_certificate_id" integer not null,
  "employee_qualification_id" integer not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("additional_certificate_id") references "additional_certificates"("id") on delete cascade,
  foreign key("employee_qualification_id") references "employee_qualifications"("id") on delete cascade
);
CREATE UNIQUE INDEX "ac_qual_unique" on "additional_certificate_qualifications"(
  "additional_certificate_id",
  "employee_qualification_id"
);
CREATE UNIQUE INDEX unique_valid_certificate_per_employee ON additional_certificates(
  employee_id
) WHERE status = 'valid';
CREATE TABLE IF NOT EXISTS "employee_action_plans"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "employee_suspension_id" integer,
  "title" varchar not null,
  "description" text,
  "deadline" date,
  "status" varchar check("status" in('pending', 'in_progress', 'completed', 'failed', 'cancelled')) not null default 'pending',
  "total_tasks" integer not null default '0',
  "completed_tasks" integer not null default '0',
  "created_by_employee_id" integer,
  "notes" text,
  "metadata" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("employee_id") references "employees"("id") on delete cascade,
  foreign key("employee_suspension_id") references "employee_suspensions"("id") on delete set null,
  foreign key("created_by_employee_id") references "employees"("id") on delete set null
);
CREATE INDEX "employee_action_plans_employee_id_status_index" on "employee_action_plans"(
  "employee_id",
  "status"
);
CREATE INDEX "employee_action_plans_deadline_index" on "employee_action_plans"(
  "deadline"
);
CREATE INDEX "employee_monitoring_event_executions_is_synced_last_modified_at_index" on "employee_monitoring_event_executions"(
  "is_synced",
  "last_modified_at"
);
CREATE UNIQUE INDEX "employee_monitoring_event_executions_offline_id_unique" on "employee_monitoring_event_executions"(
  "offline_id"
);
CREATE TABLE IF NOT EXISTS "monitoring_event_criteria_results"(
  "id" integer primary key autoincrement not null,
  "employee_monitoring_event_execution_id" integer not null,
  "criteria_name" varchar not null,
  "criteria_code" varchar,
  "score" numeric,
  "max_score" numeric,
  "note_value" text,
  "additional_data" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "criteria_type" varchar not null default 'score',
  "text_value" text,
  "timestamp_value" datetime,
  "boolean_value" tinyint(1),
  foreign key("employee_monitoring_event_execution_id") references employee_monitoring_event_executions("id") on delete cascade on update no action
);
CREATE INDEX "monitoring_event_criteria_results_criteria_code_index" on "monitoring_event_criteria_results"(
  "criteria_code"
);
CREATE TABLE IF NOT EXISTS "medical_examinations"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "examination_date" date not null,
  "next_examination_date" date not null,
  "result" varchar not null,
  "restrictions" text,
  "examining_doctor" varchar,
  "certificate_number" varchar,
  "document_path" varchar,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "medical_examination_type_id" integer not null,
  foreign key("employee_id") references employees("id") on delete cascade on update no action,
  foreign key("medical_examination_type_id") references medical_examination_types("id") on delete cascade on update no action
);
CREATE INDEX "medical_examinations_next_examination_date_index" on "medical_examinations"(
  "next_examination_date"
);
CREATE TABLE IF NOT EXISTS "driving_licenses"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "license_number" varchar not null,
  "classes" text,
  "issue_date" date not null,
  "expiry_date" date not null,
  "issuing_authority" varchar,
  "adr_license" tinyint(1) not null default('0'),
  "adr_expiry_date" date,
  "document_path" varchar,
  "status" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  "jru_number" varchar,
  foreign key("employee_id") references employees("id") on delete cascade on update no action
);
CREATE INDEX "driving_licenses_employee_id_status_index" on "driving_licenses"(
  "employee_id",
  "status"
);
CREATE INDEX "driving_licenses_expiry_date_index" on "driving_licenses"(
  "expiry_date"
);
CREATE UNIQUE INDEX "driving_licenses_jru_number_unique" on "driving_licenses"(
  "jru_number"
);
CREATE TABLE IF NOT EXISTS "nationalities"(
  "code" varchar not null,
  "name_en" varchar not null,
  "name_de" varchar not null,
  "sort_order" integer not null default '0',
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  primary key("code")
);
CREATE TABLE IF NOT EXISTS "system_settings"(
  "id" integer primary key autoincrement not null,
  "key" varchar not null,
  "value" text,
  "type" varchar not null default 'string',
  "description" text,
  "group" varchar,
  "is_encrypted" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "system_settings_key_unique" on "system_settings"("key");
CREATE INDEX "system_settings_group_index" on "system_settings"("group");
CREATE TABLE IF NOT EXISTS "users"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "email" varchar not null,
  "email_verified_at" datetime,
  "password" varchar not null,
  "remember_token" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  "user_type" varchar not null default('user'),
  "is_active" tinyint(1) not null default('1'),
  "google2fa_secret" varchar,
  "google2fa_enabled" tinyint(1) not null default('0'),
  "last_login_at" datetime,
  "timezone" varchar not null default('Europe/Berlin'),
  "locale" varchar not null default('de'),
  "avatar" varchar,
  "preferences" text,
  "employee_id" integer,
  "signature_path" varchar,
  "tenant_id" integer,
  foreign key("employee_id") references "employees"("id") on delete set null
);
CREATE UNIQUE INDEX "users_email_unique" on "users"("email");
CREATE TABLE IF NOT EXISTS "authority_report_settings"(
  "id" integer primary key autoincrement not null,
  "authority_email" varchar not null,
  "competence_check_interval_months" integer not null default '36',
  "retention_period_years" integer not null default '10',
  "created_at" datetime,
  "updated_at" datetime,
  "employment_declaration_template" varchar,
  "competence_check_template" varchar,
  "certificate_proof_template" varchar,
  "employment_declaration_field_mapping" text,
  "competence_check_field_mapping" text,
  "certificate_proof_field_mapping" text,
  "contact_person_first_name" varchar,
  "contact_person_last_name" varchar,
  "contact_person_phone" varchar,
  "contact_person_mobile" varchar,
  "contact_person_fax" varchar,
  "contact_person_email" varchar
);
CREATE TABLE IF NOT EXISTS "authority_reports"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "additional_certificate_id" integer,
  "employee_function_assignment_id" integer,
  "employee_monitoring_event_execution_id" integer,
  "report_type" varchar not null,
  "status" varchar not null default 'draft',
  "thread_id" varchar,
  "parent_id" integer,
  "direction" varchar not null default 'outgoing',
  "subject" text,
  "body" text,
  "pdf_path" varchar,
  "signature_user_id" integer,
  "timeline_data" text,
  "attachments" text,
  "email_to" varchar,
  "email_from" varchar,
  "sent_at" datetime,
  "sent_by_user_id" integer,
  "error_message" text,
  "retry_count" integer not null default '0',
  "last_retry_at" datetime,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("employee_id") references "employees"("id") on delete cascade,
  foreign key("additional_certificate_id") references "additional_certificates"("id") on delete set null,
  foreign key("employee_function_assignment_id") references "employee_function_assignments"("id") on delete set null,
  foreign key("employee_monitoring_event_execution_id") references "employee_monitoring_event_executions"("id") on delete set null,
  foreign key("parent_id") references "authority_reports"("id") on delete set null,
  foreign key("signature_user_id") references "users"("id") on delete set null,
  foreign key("sent_by_user_id") references "users"("id") on delete set null
);
CREATE INDEX "authority_reports_employee_id_index" on "authority_reports"(
  "employee_id"
);
CREATE INDEX "authority_reports_status_index" on "authority_reports"("status");
CREATE INDEX "authority_reports_report_type_status_index" on "authority_reports"(
  "report_type",
  "status"
);
CREATE INDEX "authority_reports_sent_at_index" on "authority_reports"(
  "sent_at"
);
CREATE INDEX "authority_reports_thread_id_index" on "authority_reports"(
  "thread_id"
);
CREATE TABLE IF NOT EXISTS "personal_access_tokens"(
  "id" integer primary key autoincrement not null,
  "tokenable_type" varchar not null,
  "tokenable_id" integer not null,
  "name" text not null,
  "token" varchar not null,
  "abilities" text,
  "last_used_at" datetime,
  "expires_at" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "device_id" varchar,
  "device_name" varchar,
  "device_bound_at" datetime
);
CREATE INDEX "personal_access_tokens_tokenable_type_tokenable_id_index" on "personal_access_tokens"(
  "tokenable_type",
  "tokenable_id"
);
CREATE UNIQUE INDEX "personal_access_tokens_token_unique" on "personal_access_tokens"(
  "token"
);
CREATE INDEX "personal_access_tokens_expires_at_index" on "personal_access_tokens"(
  "expires_at"
);
CREATE TABLE IF NOT EXISTS "api_request_logs"(
  "id" integer primary key autoincrement not null,
  "user_id" integer,
  "api_key_id" integer,
  "method" varchar not null,
  "endpoint" varchar not null,
  "ip_address" varchar not null,
  "status_code" integer not null,
  "response_time_ms" integer,
  "user_agent" text,
  "request_payload" text,
  "response_payload" text,
  "error_message" text,
  "created_at" datetime not null
);
CREATE INDEX "api_request_logs_user_id_index" on "api_request_logs"("user_id");
CREATE INDEX "api_request_logs_api_key_id_index" on "api_request_logs"(
  "api_key_id"
);
CREATE INDEX "api_request_logs_created_at_index" on "api_request_logs"(
  "created_at"
);
CREATE INDEX "api_request_logs_status_code_index" on "api_request_logs"(
  "status_code"
);
CREATE TABLE IF NOT EXISTS "sync_queue"(
  "id" integer primary key autoincrement not null,
  "tenant_id" integer not null,
  "user_id" integer not null,
  "entity_type" varchar not null,
  "entity_id" integer not null,
  "action" varchar not null,
  "changed_at" datetime not null,
  "is_processed" tinyint(1) not null default '0',
  "processed_at" datetime,
  "change_data" text,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE INDEX "sync_queue_tenant_id_index" on "sync_queue"("tenant_id");
CREATE INDEX "sync_queue_user_id_index" on "sync_queue"("user_id");
CREATE INDEX "sync_queue_tenant_id_user_id_is_processed_index" on "sync_queue"(
  "tenant_id",
  "user_id",
  "is_processed"
);
CREATE INDEX "sync_queue_entity_type_entity_id_index" on "sync_queue"(
  "entity_type",
  "entity_id"
);
CREATE INDEX "sync_queue_changed_at_index" on "sync_queue"("changed_at");
CREATE TABLE IF NOT EXISTS "onboarding_tokens"(
  "id" integer primary key autoincrement not null,
  "user_id" integer not null,
  "token" varchar not null,
  "expires_at" datetime not null,
  "used" tinyint(1) not null default '0',
  "used_at" datetime,
  "used_by_device_id" varchar,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE INDEX "onboarding_tokens_token_expires_at_used_index" on "onboarding_tokens"(
  "token",
  "expires_at",
  "used"
);
CREATE UNIQUE INDEX "onboarding_tokens_token_unique" on "onboarding_tokens"(
  "token"
);
CREATE INDEX "personal_access_tokens_device_id_index" on "personal_access_tokens"(
  "device_id"
);
CREATE TABLE IF NOT EXISTS "employee_field_requirements"(
  "id" integer primary key autoincrement not null,
  "employee_function_id" integer,
  "field_name" varchar not null,
  "requirement_level" varchar check("requirement_level" in('hidden', 'optional', 'required')) not null default 'optional',
  "display_order" integer not null default '0',
  "description" text,
  "validation_rules" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("employee_function_id") references "employee_functions"("id") on delete cascade
);
CREATE UNIQUE INDEX "unique_field_per_scope" on "employee_field_requirements"(
  "field_name",
  "employee_function_id"
);
CREATE INDEX "employee_field_requirements_field_name_index" on "employee_field_requirements"(
  "field_name"
);
CREATE INDEX "employee_field_requirements_employee_function_id_index" on "employee_field_requirements"(
  "employee_function_id"
);
CREATE TABLE IF NOT EXISTS "employee_action_plan_tasks"(
  "id" integer primary key autoincrement not null,
  "employee_action_plan_id" integer not null,
  "title" varchar not null,
  "description" text,
  "task_type" varchar,
  "priority" varchar not null default('medium'),
  "status" varchar not null default('pending'),
  "assigned_to_employee_id" integer,
  "responsible_department_id" integer,
  "supervisor_employee_id" integer,
  "due_date" date,
  "start_date" date,
  "completed_date" date,
  "estimated_hours" integer,
  "actual_hours" integer,
  "requires_approval" tinyint(1) not null default('0'),
  "approval_status" varchar not null default('not_required'),
  "approved_by_employee_id" integer,
  "approved_at" datetime,
  "approval_notes" text,
  "progress_percentage" integer not null default('0'),
  "completion_notes" text,
  "attachments" text,
  "verification_criteria" text,
  "is_verified" tinyint(1) not null default('0'),
  "verified_by_employee_id" integer,
  "verified_at" datetime,
  "sort_order" integer not null default '0',
  "dependencies" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "action_plan_task_type_id" integer,
  foreign key("employee_action_plan_id") references employee_action_plans("id") on delete cascade on update no action,
  foreign key("action_plan_task_type_id") references employee_action_plan_task_types("id") on delete set null on update no action,
  foreign key("assigned_to_employee_id") references employees("id") on delete set null on update no action,
  foreign key("supervisor_employee_id") references employees("id") on delete set null on update no action,
  foreign key("approved_by_employee_id") references employees("id") on delete set null on update no action,
  foreign key("verified_by_employee_id") references employees("id") on delete set null on update no action
);
CREATE INDEX "suspension_action_plan_tasks_action_plan_task_type_id_index" on "employee_action_plan_tasks"(
  "action_plan_task_type_id"
);
CREATE INDEX "suspension_action_plan_tasks_assigned_to_employee_id_status_index" on "employee_action_plan_tasks"(
  "assigned_to_employee_id",
  "status"
);
CREATE INDEX "suspension_action_plan_tasks_due_date_status_index" on "employee_action_plan_tasks"(
  "due_date",
  "status"
);
CREATE INDEX "suspension_action_plan_tasks_employee_suspension_id_status_index" on "employee_action_plan_tasks"(
  "employee_action_plan_id",
  "status"
);
CREATE INDEX "suspension_action_plan_tasks_sort_order_index" on "employee_action_plan_tasks"(
  "sort_order"
);
CREATE TABLE IF NOT EXISTS "function_monitoring_event_type_permissions"(
  "id" integer primary key autoincrement not null,
  "employee_function_id" integer not null,
  "monitoring_event_type_id" integer not null,
  "can_view" tinyint(1) not null default '1',
  "can_execute" tinyint(1) not null default '1',
  "can_plan" tinyint(1) not null default '0',
  "can_plan_for_others" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("employee_function_id") references "employee_functions"("id") on delete cascade,
  foreign key("monitoring_event_type_id") references "monitoring_event_types"("id") on delete cascade
);
CREATE UNIQUE INDEX "func_event_type_unique" on "function_monitoring_event_type_permissions"(
  "employee_function_id",
  "monitoring_event_type_id"
);
CREATE TABLE IF NOT EXISTS "employees"(
  "id" integer primary key autoincrement not null,
  "user_id" integer,
  "operational_division_id" integer not null,
  "employee_number" varchar,
  "first_name" varchar not null,
  "last_name" varchar not null,
  "title" varchar,
  "birth_date" date,
  "birth_place" varchar,
  "nationality_code" varchar,
  "gender" varchar,
  "email" varchar,
  "phone" varchar,
  "mobile" varchar,
  "emergency_contact" varchar,
  "emergency_phone" varchar,
  "street" varchar,
  "house_number" varchar,
  "postal_code" varchar,
  "city" varchar,
  "country" varchar,
  "entry_date" date,
  "exit_date" date,
  "employment_type" varchar,
  "contract_type" varchar,
  "contract_end_date" date,
  "weekly_hours" numeric,
  "vacation_days" integer,
  "department" varchar,
  "position" varchar,
  "supervisor_id" integer,
  "bank_name" varchar,
  "iban" varchar,
  "bic" varchar,
  "social_security_number" varchar,
  "tax_id" varchar,
  "tax_class" varchar,
  "health_insurance" varchar,
  "pension_insurance_number" varchar,
  "status" varchar,
  "notes" text,
  "metadata" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "deployment_location_id" integer,
  "passport_photo" varchar,
  "tenant_id" integer,
  foreign key("nationality_code") references nationalities("code") on delete set null on update no action,
  foreign key("deployment_location_id") references deployment_locations("id") on delete set null on update no action,
  foreign key("user_id") references users("id") on delete set null on update no action,
  foreign key("operational_division_id") references operational_divisions("id") on delete cascade on update no action,
  foreign key("supervisor_id") references employees("id") on delete set null on update no action
);
CREATE INDEX "employees_employee_number_index" on "employees"(
  "employee_number"
);
CREATE INDEX "employees_operating_unit_id_index" on "employees"(
  "operational_division_id"
);
CREATE INDEX "employees_status_index" on "employees"("status");
CREATE UNIQUE INDEX "employees_employee_number_unique" on "employees"(
  "employee_number"
);
CREATE TABLE IF NOT EXISTS "training_content_types"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "code" varchar not null,
  "description" text,
  "measurement_unit" varchar check("measurement_unit" in('hours', 'shifts', 'days', 'count', 'sessions', 'kilometers')) not null default 'hours',
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "minimum_duration" numeric,
  "has_alternative_ratio" tinyint(1) not null default '0',
  "alternative_ratio_label" varchar,
  "alternative_ratio_value" numeric,
  "name_de" varchar,
  "description_de" text
);
CREATE UNIQUE INDEX "training_content_types_code_unique" on "training_content_types"(
  "code"
);
CREATE TABLE IF NOT EXISTS "professional_experience_types"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "code" varchar not null,
  "description" text,
  "sort_order" integer not null default '0',
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "name_de" varchar,
  "description_de" text
);
CREATE UNIQUE INDEX "professional_experience_types_code_unique" on "professional_experience_types"(
  "code"
);
CREATE TABLE IF NOT EXISTS "learning_unit_types"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "code" varchar not null,
  "description" text,
  "category" varchar check("category" in('route', 'location', 'content')) not null default 'content',
  "requires_trainer_confirmation" tinyint(1) not null default '1',
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "name_de" varchar,
  "description_de" text
);
CREATE UNIQUE INDEX "learning_unit_types_code_unique" on "learning_unit_types"(
  "code"
);
CREATE TABLE IF NOT EXISTS "training_content_requirements"(
  "id" integer primary key autoincrement not null,
  "training_content_type_id" integer not null,
  "professional_experience_type_id" integer not null,
  "required_repetitions" integer not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("training_content_type_id") references "training_content_types"("id") on delete cascade,
  foreign key("professional_experience_type_id") references "professional_experience_types"("id") on delete cascade
);
CREATE UNIQUE INDEX "content_experience_unique" on "training_content_requirements"(
  "training_content_type_id",
  "professional_experience_type_id"
);
CREATE TABLE IF NOT EXISTS "training_routes"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "code" varchar not null,
  "description" text,
  "length_km" numeric,
  "metadata" text,
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime
);
CREATE UNIQUE INDEX "training_routes_code_unique" on "training_routes"("code");
CREATE TABLE IF NOT EXISTS "training_route_sections"(
  "id" integer primary key autoincrement not null,
  "training_route_id" integer not null,
  "name" varchar not null,
  "code" varchar not null,
  "sequence" integer not null default '0',
  "length_km" numeric,
  "description" text,
  "metadata" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "sort_order" integer not null default '0',
  foreign key("training_route_id") references "training_routes"("id") on delete cascade
);
CREATE UNIQUE INDEX "route_section_code_unique" on "training_route_sections"(
  "training_route_id",
  "code"
);
CREATE TABLE IF NOT EXISTS "training_locations"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "code" varchar not null,
  "description" text,
  "address" varchar,
  "latitude" numeric,
  "longitude" numeric,
  "metadata" text,
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime
);
CREATE UNIQUE INDEX "training_locations_code_unique" on "training_locations"(
  "code"
);
CREATE TABLE IF NOT EXISTS "deployment_location_route_requirements"(
  "id" integer primary key autoincrement not null,
  "deployment_location_id" integer not null,
  "training_route_id" integer,
  "training_location_id" integer,
  "professional_experience_type_id" integer not null,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("deployment_location_id") references "deployment_locations"("id") on delete cascade,
  foreign key("training_route_id") references "training_routes"("id") on delete set null,
  foreign key("training_location_id") references "training_locations"("id") on delete set null,
  foreign key("professional_experience_type_id") references "professional_experience_types"("id") on delete cascade
);
CREATE TABLE IF NOT EXISTS "training_assignments"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "target_function_id" integer not null,
  "training_manager_id" integer not null,
  "professional_experience_type_id" integer not null,
  "start_date" date not null,
  "expected_completion_date" date,
  "actual_completion_date" date,
  "status" varchar check("status" in('draft', 'active', 'completed', 'cancelled')) not null default 'draft',
  "notes" text,
  "justification_for_reduction" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("employee_id") references "employees"("id") on delete cascade,
  foreign key("target_function_id") references "employee_functions"("id") on delete cascade,
  foreign key("training_manager_id") references "employees"("id") on delete cascade,
  foreign key("professional_experience_type_id") references "professional_experience_types"("id") on delete cascade
);
CREATE TABLE IF NOT EXISTS "training_assignment_content_items"(
  "id" integer primary key autoincrement not null,
  "training_assignment_id" integer not null,
  "training_content_type_id" integer not null,
  "required_repetitions" integer not null,
  "completed_repetitions" integer not null default '0',
  "modification_reason" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("training_assignment_id") references "training_assignments"("id") on delete cascade,
  foreign key("training_content_type_id") references "training_content_types"("id") on delete cascade
);
CREATE TABLE IF NOT EXISTS "training_assignment_route_location_items"(
  "id" integer primary key autoincrement not null,
  "training_assignment_id" integer not null,
  "deployment_location_id" integer not null,
  "training_route_id" integer,
  "training_route_section_id" integer,
  "training_location_id" integer,
  "learning_unit_type_id" integer not null,
  "required_repetitions" integer not null,
  "applies_to_return_trip" tinyint(1) not null default '0',
  "modification_reason" text,
  "created_at" datetime,
  "updated_at" datetime,
  "completed_repetitions_outbound" integer not null default '0',
  "completed_repetitions_return" integer not null default '0',
  foreign key("training_assignment_id") references "training_assignments"("id") on delete cascade,
  foreign key("deployment_location_id") references "deployment_locations"("id") on delete cascade,
  foreign key("training_route_id") references "training_routes"("id") on delete set null,
  foreign key("training_route_section_id") references "training_route_sections"("id") on delete set null,
  foreign key("training_location_id") references "training_locations"("id") on delete set null,
  foreign key("learning_unit_type_id") references "learning_unit_types"("id") on delete cascade
);
CREATE TABLE IF NOT EXISTS "training_content_learning_records"(
  "id" integer primary key autoincrement not null,
  "training_assignment_id" integer not null,
  "training_assignment_content_item_id" integer not null,
  "trainee_employee_id" integer not null,
  "trainer_employee_id" integer,
  "external_trainer_name" varchar,
  "external_trainer_company" varchar,
  "external_trainer_signature" blob,
  "completed_date" date not null,
  "status" varchar check("status" in('pending_confirmation', 'confirmed', 'rejected')) not null default 'pending_confirmation',
  "trainee_notes" text,
  "trainer_notes" text,
  "confirmed_at" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "start_time" time,
  "end_time" time,
  "shift_name" varchar,
  "duration_value" numeric,
  "duration_unit" varchar,
  "used_alternative_ratio" tinyint(1) not null default '0',
  "credited_duration" numeric,
  "rejection_reason" text,
  foreign key("training_assignment_id") references "training_assignments"("id") on delete cascade,
  foreign key("training_assignment_content_item_id") references "training_assignment_content_items"("id") on delete cascade,
  foreign key("trainee_employee_id") references "employees"("id") on delete cascade,
  foreign key("trainer_employee_id") references "employees"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "training_route_location_learning_records"(
  "id" integer primary key autoincrement not null,
  "training_assignment_id" integer not null,
  "training_assignment_route_location_item_id" integer not null,
  "training_route_section_id" integer,
  "trainee_employee_id" integer not null,
  "trainer_employee_id" integer,
  "external_trainer_name" varchar,
  "external_trainer_company" varchar,
  "external_trainer_signature" blob,
  "completed_date" date not null,
  "is_return_trip" tinyint(1) not null default '0',
  "status" varchar check("status" in('pending_confirmation', 'confirmed', 'rejected')) not null default 'pending_confirmation',
  "trainee_notes" text,
  "trainer_notes" text,
  "confirmed_at" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "start_time" time,
  "end_time" time,
  "shift_name" varchar,
  "train_number" varchar,
  "rejection_reason" text,
  foreign key("training_assignment_id") references "training_assignments"("id") on delete cascade,
  foreign key("training_assignment_route_location_item_id") references "training_assignment_route_location_items"("id") on delete cascade,
  foreign key("training_route_section_id") references "training_route_sections"("id") on delete set null,
  foreign key("trainee_employee_id") references "employees"("id") on delete cascade,
  foreign key("trainer_employee_id") references "employees"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "training_feedback_forms"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "description" text,
  "form_type" varchar check("form_type" in('trainee', 'trainer', 'both')) not null default 'both',
  "schema" text not null,
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime
);
CREATE TABLE IF NOT EXISTS "training_content_type_feedback_forms"(
  "id" integer primary key autoincrement not null,
  "training_content_type_id" integer not null,
  "training_feedback_form_id" integer not null,
  "trainee_must_complete" tinyint(1) not null default '0',
  "trainer_must_complete" tinyint(1) not null default '0',
  "trainee_can_see_trainer_feedback" tinyint(1) not null default '0',
  "trainer_can_see_trainee_feedback" tinyint(1) not null default '1',
  "trainer_must_confirm_trainee_feedback" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("training_content_type_id") references "training_content_types"("id") on delete cascade,
  foreign key("training_feedback_form_id") references "training_feedback_forms"("id") on delete cascade
);
CREATE UNIQUE INDEX "content_feedback_unique" on "training_content_type_feedback_forms"(
  "training_content_type_id",
  "training_feedback_form_id"
);
CREATE TABLE IF NOT EXISTS "training_feedback_responses"(
  "id" integer primary key autoincrement not null,
  "training_content_learning_record_id" integer,
  "training_route_location_learning_record_id" integer,
  "training_feedback_form_id" integer not null,
  "submitted_by_employee_id" integer not null,
  "responder_type" varchar check("responder_type" in('trainee', 'trainer')) not null,
  "responses" text not null,
  "uploaded_files" text,
  "has_bad_results" tinyint(1) not null default '0',
  "bad_result_fields" text,
  "status" varchar check("status" in('draft', 'submitted', 'confirmed')) not null default 'submitted',
  "submitted_at" datetime,
  "confirmed_at" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("training_content_learning_record_id") references "training_content_learning_records"("id") on delete cascade,
  foreign key("training_route_location_learning_record_id") references "training_route_location_learning_records"("id") on delete cascade,
  foreign key("training_feedback_form_id") references "training_feedback_forms"("id") on delete cascade,
  foreign key("submitted_by_employee_id") references "employees"("id") on delete cascade
);
CREATE TABLE IF NOT EXISTS "training_manager_function_assignments"(
  "id" integer primary key autoincrement not null,
  "user_id" integer not null,
  "employee_function_id" integer not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("user_id") references "users"("id") on delete cascade,
  foreign key("employee_function_id") references "employee_functions"("id") on delete cascade
);
CREATE UNIQUE INDEX "tm_function_unique" on "training_manager_function_assignments"(
  "user_id",
  "employee_function_id"
);
CREATE TABLE IF NOT EXISTS "exam_types"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "code" varchar not null,
  "description" text,
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "name_de" varchar,
  "description_de" text
);
CREATE UNIQUE INDEX "exam_types_code_unique" on "exam_types"("code");
CREATE TABLE IF NOT EXISTS "exam_type_sequences"(
  "id" integer primary key autoincrement not null,
  "exam_type_id" integer not null,
  "name" varchar not null,
  "code" varchar not null,
  "sequence_order" integer not null,
  "prerequisite_sequence_id" integer,
  "prerequisite_result" varchar check("prerequisite_result" in('passed', 'failed', 'any')) not null default 'any',
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "name_de" varchar,
  foreign key("exam_type_id") references "exam_types"("id") on delete cascade,
  foreign key("prerequisite_sequence_id") references "exam_type_sequences"("id") on delete set null
);
CREATE UNIQUE INDEX "exam_type_sequences_code_unique" on "exam_type_sequences"(
  "code"
);
CREATE TABLE IF NOT EXISTS "exam_registration_forms"(
  "id" integer primary key autoincrement not null,
  "exam_type_id" integer not null,
  "name" varchar not null,
  "description" text,
  "schema" text not null,
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("exam_type_id") references "exam_types"("id") on delete cascade
);
CREATE TABLE IF NOT EXISTS "exam_assessment_forms"(
  "id" integer primary key autoincrement not null,
  "exam_type_id" integer not null,
  "name" varchar not null,
  "description" text,
  "schema" text not null,
  "requires_all_examiners_approval" tinyint(1) not null default '0',
  "requires_manager_approval" tinyint(1) not null default '1',
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("exam_type_id") references "exam_types"("id") on delete cascade
);
CREATE TABLE IF NOT EXISTS "exam_certificate_layouts"(
  "id" integer primary key autoincrement not null,
  "exam_type_id" integer not null,
  "name" varchar not null,
  "description" text,
  "layout_config" text not null,
  "header_html" text,
  "footer_html" text,
  "is_default" tinyint(1) not null default '0',
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "competency_display_config" text,
  foreign key("exam_type_id") references "exam_types"("id") on delete cascade
);
CREATE TABLE IF NOT EXISTS "exam_eligibility_criteria"(
  "id" integer primary key autoincrement not null,
  "exam_type_id" integer not null,
  "exam_type_sequence_id" integer,
  "criterion_type" varchar not null,
  "training_content_type_id" integer,
  "training_route_id" integer,
  "training_location_id" integer,
  "prerequisite_exam_type_id" integer,
  "minimum_completions" integer not null default '1',
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "criterion_reference_id" integer,
  "is_active" tinyint(1) not null default '1',
  foreign key("exam_type_id") references "exam_types"("id") on delete cascade,
  foreign key("exam_type_sequence_id") references "exam_type_sequences"("id") on delete cascade,
  foreign key("training_content_type_id") references "training_content_types"("id") on delete set null,
  foreign key("training_route_id") references "training_routes"("id") on delete set null,
  foreign key("training_location_id") references "training_locations"("id") on delete set null,
  foreign key("prerequisite_exam_type_id") references "exam_types"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "exam_registrations"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "exam_type_id" integer not null,
  "exam_type_sequence_id" integer not null,
  "exam_registration_form_id" integer not null,
  "form_responses" text not null,
  "uploaded_files" text,
  "status" varchar check("status" in('draft', 'submitted', 'approved', 'rejected', 'scheduled', 'completed')) not null default 'draft',
  "reviewed_by_user_id" integer,
  "reviewed_at" datetime,
  "rejection_reason" text,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("employee_id") references "employees"("id") on delete cascade,
  foreign key("exam_type_id") references "exam_types"("id") on delete cascade,
  foreign key("exam_type_sequence_id") references "exam_type_sequences"("id") on delete cascade,
  foreign key("exam_registration_form_id") references "exam_registration_forms"("id") on delete cascade,
  foreign key("reviewed_by_user_id") references "users"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "exam_sessions"(
  "id" integer primary key autoincrement not null,
  "exam_registration_id" integer not null,
  "exam_type_id" integer not null,
  "scheduled_date" datetime not null,
  "location" varchar,
  "status" varchar check("status" in('scheduled', 'in_progress', 'completed', 'cancelled')) not null default 'scheduled',
  "notes" text,
  "created_by_user_id" integer,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("exam_registration_id") references "exam_registrations"("id") on delete cascade,
  foreign key("exam_type_id") references "exam_types"("id") on delete cascade,
  foreign key("created_by_user_id") references "users"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "exam_session_examiners"(
  "id" integer primary key autoincrement not null,
  "exam_session_id" integer not null,
  "examiner_employee_id" integer not null,
  "role" varchar check("role" in('lead', 'co_examiner')) not null default 'co_examiner',
  "has_conflict" tinyint(1) not null default '0',
  "conflict_notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("exam_session_id") references "exam_sessions"("id") on delete cascade,
  foreign key("examiner_employee_id") references "employees"("id") on delete cascade
);
CREATE UNIQUE INDEX "session_examiner_unique" on "exam_session_examiners"(
  "exam_session_id",
  "examiner_employee_id"
);
CREATE TABLE IF NOT EXISTS "exam_assessments"(
  "id" integer primary key autoincrement not null,
  "exam_session_id" integer not null,
  "exam_assessment_form_id" integer not null,
  "created_by_examiner_id" integer not null,
  "assessment_data" text not null,
  "uploaded_files" text,
  "result" varchar check("result" in('passed', 'failed', 'pending')) not null default 'pending',
  "status" varchar check("status" in('draft', 'submitted', 'pending_examiner_approval', 'pending_manager_approval', 'approved', 'rejected')) not null default 'draft',
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("exam_session_id") references "exam_sessions"("id") on delete cascade,
  foreign key("exam_assessment_form_id") references "exam_assessment_forms"("id") on delete cascade,
  foreign key("created_by_examiner_id") references "employees"("id") on delete cascade
);
CREATE TABLE IF NOT EXISTS "exam_assessment_approvals"(
  "id" integer primary key autoincrement not null,
  "exam_assessment_id" integer not null,
  "approver_type" varchar check("approver_type" in('examiner', 'manager')) not null,
  "approver_employee_id" integer,
  "approver_user_id" integer,
  "status" varchar check("status" in('pending', 'approved', 'rejected')) not null default 'pending',
  "comments" text,
  "approved_at" datetime,
  "approval_order" integer not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("exam_assessment_id") references "exam_assessments"("id") on delete cascade,
  foreign key("approver_employee_id") references "employees"("id") on delete set null,
  foreign key("approver_user_id") references "users"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "exam_certificates"(
  "id" integer primary key autoincrement not null,
  "employee_id" integer not null,
  "exam_type_id" integer not null,
  "exam_certificate_layout_id" integer,
  "certificate_number" varchar not null,
  "issue_date" date not null,
  "valid_until" date,
  "included_assessments" text not null,
  "certificate_data" text not null,
  "pdf_path" text,
  "issued_by_user_id" integer,
  "status" varchar check("status" in('draft', 'issued', 'revoked')) not null default 'draft',
  "revocation_reason" text,
  "revoked_at" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("employee_id") references "employees"("id") on delete cascade,
  foreign key("exam_type_id") references "exam_types"("id") on delete cascade,
  foreign key("exam_certificate_layout_id") references "exam_certificate_layouts"("id") on delete set null,
  foreign key("issued_by_user_id") references "users"("id") on delete set null
);
CREATE UNIQUE INDEX "exam_certificates_certificate_number_unique" on "exam_certificates"(
  "certificate_number"
);
CREATE TABLE IF NOT EXISTS "exam_assessment_form_competencies"(
  "id" integer primary key autoincrement not null,
  "exam_assessment_form_id" integer not null,
  "qualification_type_id" integer not null,
  "schema_field_key" varchar,
  "assessment_criteria" text,
  "display_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("exam_assessment_form_id") references "exam_assessment_forms"("id") on delete cascade,
  foreign key("qualification_type_id") references "qualification_types"("id") on delete cascade
);
CREATE UNIQUE INDEX "unique_form_competency" on "exam_assessment_form_competencies"(
  "exam_assessment_form_id",
  "qualification_type_id"
);
CREATE TABLE IF NOT EXISTS "inf_element_types"(
  "id" integer primary key autoincrement not null,
  "parent_id" integer,
  "code" varchar not null,
  "name_de" varchar not null,
  "name_en" varchar,
  "icon" varchar,
  "color" varchar,
  "railml_type" varchar,
  "is_point_element" tinyint(1) not null default '1',
  "is_system_type" tinyint(1) not null default '0',
  "is_active" tinyint(1) not null default '1',
  "sort_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "show_in_vzg" tinyint(1) not null default '0',
  "show_in_timetable" tinyint(1) not null default '0',
  "schematic_type" varchar not null default 'point',
  "symbol_map_svg" text,
  "schematic_point_svg" text,
  "schematic_start_svg" text,
  "schematic_middle_svg" text,
  "schematic_end_svg" text,
  "schematic_value_attribute" varchar,
  "schematic_value_position" varchar,
  "schematic_default_side" varchar not null default 'right',
  "schematic_scale_factor" numeric not null default '1',
  "schematic_base_width_mm" numeric,
  "schematic_base_height_mm" numeric,
  "show_on_geographic" tinyint(1) not null default '1',
  "show_on_schematic" tinyint(1) not null default '1',
  "show_on_geometric" tinyint(1) not null default '0',
  "geometric_layer" varchar,
  "schematic_label_rotated" tinyint(1) not null default '0',
  foreign key("parent_id") references "inf_element_types"("id") on delete set null
);
CREATE UNIQUE INDEX "inf_element_types_code_unique" on "inf_element_types"(
  "code"
);
CREATE INDEX "inf_element_types_parent_id_index" on "inf_element_types"(
  "parent_id"
);
CREATE TABLE IF NOT EXISTS "inf_elements"(
  "id" integer primary key autoincrement not null,
  "line_id" integer not null,
  "element_type_id" integer not null,
  "parent_id" integer,
  "code" varchar not null,
  "name" varchar not null,
  "km_from" numeric,
  "km_to" numeric,
  "latitude" numeric,
  "longitude" numeric,
  "state" varchar not null default 'operational',
  "valid_from" date,
  "valid_to" date,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "is_external_reference" tinyint(1) not null default '0',
  "external_owner_name" varchar,
  "schematic_offset_x" numeric not null default '0',
  "schematic_offset_y" numeric not null default '0',
  "schematic_side_override" varchar,
  "schematic_rotation" numeric not null default '0',
  "schematic_scale_override" numeric,
  "schematic_manually_positioned" tinyint(1) not null default '0',
  "allows_crossing" tinyint(1) not null default '1',
  "allows_overtaking" tinyint(1) not null default '1',
  "reservail_location_id" integer,
  foreign key("line_id") references "inf_lines"("id") on delete cascade,
  foreign key("element_type_id") references "inf_element_types"("id") on delete restrict,
  foreign key("parent_id") references "inf_elements"("id") on delete set null
);
CREATE UNIQUE INDEX "inf_elements_line_id_code_unique" on "inf_elements"(
  "line_id",
  "code"
);
CREATE INDEX "inf_elements_element_type_id_index" on "inf_elements"(
  "element_type_id"
);
CREATE INDEX "inf_elements_parent_id_index" on "inf_elements"("parent_id");
CREATE INDEX "inf_elements_km_from_index" on "inf_elements"("km_from");
CREATE INDEX "inf_elements_latitude_longitude_index" on "inf_elements"(
  "latitude",
  "longitude"
);
CREATE TABLE IF NOT EXISTS "inf_lines"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "name" varchar not null,
  "description" text,
  "infrastructure_manager" varchar,
  "line_category" varchar,
  "line_type" varchar,
  "length_km" numeric,
  "begins_in_op_id" integer,
  "ends_in_op_id" integer,
  "is_active" tinyint(1) not null default('1'),
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "reservail_route_id" integer,
  "travel_time_calculation_method" varchar not null default 'fixed_template',
  "default_allowance_percent" numeric not null default '3',
  "default_engineering_allowance_s" integer not null default '0',
  foreign key("begins_in_op_id") references "inf_elements"("id") on delete set null,
  foreign key("ends_in_op_id") references "inf_elements"("id") on delete set null
);
CREATE UNIQUE INDEX "inf_lines_code_unique" on "inf_lines"("code");
CREATE TABLE IF NOT EXISTS "inf_element_type_attributes"(
  "id" integer primary key autoincrement not null,
  "element_type_id" integer not null,
  "attribute_code" varchar not null,
  "label_de" varchar not null,
  "label_en" varchar,
  "data_type" varchar not null,
  "is_required" tinyint(1) not null default '0',
  "is_system_attribute" tinyint(1) not null default '0',
  "is_railml_attribute" tinyint(1) not null default '0',
  "railml_source" varchar,
  "default_value" text,
  "validation_rules" text,
  "enum_options" text,
  "reference_element_type_id" integer,
  "decimal_places" integer,
  "display_order" integer not null default '0',
  "show_in_list" tinyint(1) not null default '0',
  "show_in_map_popup" tinyint(1) not null default '0',
  "show_in_vzg" tinyint(1) not null default '0',
  "group_name" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("element_type_id") references "inf_element_types"("id") on delete cascade,
  foreign key("reference_element_type_id") references "inf_element_types"("id") on delete set null
);
CREATE UNIQUE INDEX "inf_element_type_attributes_element_type_id_attribute_code_unique" on "inf_element_type_attributes"(
  "element_type_id",
  "attribute_code"
);
CREATE INDEX "inf_element_type_attributes_is_railml_attribute_index" on "inf_element_type_attributes"(
  "is_railml_attribute"
);
CREATE TABLE IF NOT EXISTS "inf_element_attribute_values"(
  "id" integer primary key autoincrement not null,
  "element_id" integer not null,
  "attribute_id" integer not null,
  "value_string" text,
  "value_integer" integer,
  "value_decimal" numeric,
  "value_boolean" tinyint(1),
  "value_date" date,
  "value_datetime" datetime,
  "value_reference" integer,
  "value_json" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("element_id") references "inf_elements"("id") on delete cascade,
  foreign key("attribute_id") references "inf_element_type_attributes"("id") on delete cascade,
  foreign key("value_reference") references "inf_elements"("id") on delete set null
);
CREATE UNIQUE INDEX "inf_element_attribute_values_element_id_attribute_id_unique" on "inf_element_attribute_values"(
  "element_id",
  "attribute_id"
);
CREATE INDEX "inf_element_attribute_values_attribute_id_index" on "inf_element_attribute_values"(
  "attribute_id"
);
CREATE INDEX "inf_element_attribute_values_value_reference_index" on "inf_element_attribute_values"(
  "value_reference"
);
CREATE TABLE IF NOT EXISTS "inf_user_line_assignments"(
  "id" integer primary key autoincrement not null,
  "user_id" integer not null,
  "line_id" integer not null,
  "role" varchar not null default 'viewer',
  "assigned_at" datetime not null default CURRENT_TIMESTAMP,
  "assigned_by_id" integer,
  "created_at" datetime,
  "updated_at" datetime,
  "notes" text,
  foreign key("user_id") references "users"("id") on delete cascade,
  foreign key("line_id") references "inf_lines"("id") on delete cascade,
  foreign key("assigned_by_id") references "users"("id") on delete set null
);
CREATE UNIQUE INDEX "inf_user_line_assignments_user_id_line_id_unique" on "inf_user_line_assignments"(
  "user_id",
  "line_id"
);
CREATE INDEX "inf_user_line_assignments_line_id_index" on "inf_user_line_assignments"(
  "line_id"
);
CREATE TABLE IF NOT EXISTS "inf_speed_restrictions"(
  "id" integer primary key autoincrement not null,
  "line_id" integer not null,
  "element_id" integer,
  "code" varchar,
  "direction" varchar not null default 'both',
  "km_from" numeric not null,
  "km_to" numeric not null,
  "speed_kmh" integer,
  "restriction_type" varchar not null default 'speed',
  "description" text,
  "reason" text,
  "icon_code" varchar,
  "status" varchar not null default 'draft',
  "valid_from" date,
  "valid_to" date,
  "created_by_id" integer,
  "approved_by_id" integer,
  "approved_at" datetime,
  "lifted_by_id" integer,
  "lifted_at" datetime,
  "lift_reason" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "is_signaled" tinyint(1) not null default '1',
  foreign key("line_id") references "inf_lines"("id") on delete cascade,
  foreign key("element_id") references "inf_elements"("id") on delete set null,
  foreign key("created_by_id") references "users"("id") on delete set null,
  foreign key("approved_by_id") references "users"("id") on delete set null,
  foreign key("lifted_by_id") references "users"("id") on delete set null
);
CREATE INDEX "inf_speed_restrictions_line_id_direction_index" on "inf_speed_restrictions"(
  "line_id",
  "direction"
);
CREATE INDEX "inf_speed_restrictions_status_index" on "inf_speed_restrictions"(
  "status"
);
CREATE INDEX "inf_speed_restrictions_km_from_km_to_index" on "inf_speed_restrictions"(
  "km_from",
  "km_to"
);
CREATE TABLE IF NOT EXISTS "inf_restriction_icons"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "name_de" varchar not null,
  "name_en" varchar,
  "svg_content" text,
  "base64_image" text,
  "category" varchar,
  "is_system_icon" tinyint(1) not null default '0',
  "sort_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "inf_restriction_icons_code_unique" on "inf_restriction_icons"(
  "code"
);
CREATE TABLE IF NOT EXISTS "inf_speed_chart_versions"(
  "id" integer primary key autoincrement not null,
  "line_id" integer not null,
  "direction" varchar not null,
  "version_code" varchar not null,
  "valid_from" date not null,
  "valid_to" date,
  "status" varchar not null default 'draft',
  "generated_data" text,
  "generated_at" datetime,
  "generated_by_id" integer,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("line_id") references "inf_lines"("id") on delete cascade,
  foreign key("generated_by_id") references "users"("id") on delete set null
);
CREATE UNIQUE INDEX "inf_speed_chart_versions_line_id_direction_version_code_unique" on "inf_speed_chart_versions"(
  "line_id",
  "direction",
  "version_code"
);
CREATE INDEX "inf_speed_chart_versions_status_valid_from_index" on "inf_speed_chart_versions"(
  "status",
  "valid_from"
);
CREATE TABLE IF NOT EXISTS "inf_symbol_library"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "name_de" varchar not null,
  "name_en" varchar,
  "category" varchar not null,
  "subcategory" varchar,
  "svg_content" text not null,
  "viewbox_width" numeric not null default '100',
  "viewbox_height" numeric not null default '100',
  "anchor_x_percent" numeric not null default '50',
  "anchor_y_percent" numeric not null default '100',
  "value_x_percent" numeric,
  "value_y_percent" numeric,
  "value_font_size" numeric,
  "standard_reference" varchar,
  "is_system_symbol" tinyint(1) not null default '0',
  "is_active" tinyint(1) not null default '1',
  "linear_part" varchar,
  "description_de" text,
  "description_en" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime
);
CREATE INDEX "inf_symbol_library_category_index" on "inf_symbol_library"(
  "category"
);
CREATE INDEX "inf_symbol_library_subcategory_index" on "inf_symbol_library"(
  "subcategory"
);
CREATE INDEX "inf_symbol_library_is_system_symbol_index" on "inf_symbol_library"(
  "is_system_symbol"
);
CREATE UNIQUE INDEX "inf_symbol_library_code_unique" on "inf_symbol_library"(
  "code"
);
CREATE TABLE IF NOT EXISTS "inf_inspection_cycles"(
  "id" integer primary key autoincrement not null,
  "element_type_id" integer not null,
  "line_id" integer,
  "code" varchar not null,
  "name" varchar not null,
  "description" text,
  "warning_days_before" integer not null default '30',
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "cycle_duration_months" integer not null default '12',
  "name_de" varchar,
  "description_de" text,
  foreign key("element_type_id") references "inf_element_types"("id") on delete cascade,
  foreign key("line_id") references "inf_lines"("id") on delete set null
);
CREATE UNIQUE INDEX "inf_inspection_cycles_element_type_id_line_id_code_unique" on "inf_inspection_cycles"(
  "element_type_id",
  "line_id",
  "code"
);
CREATE INDEX "inf_inspection_cycles_element_type_id_index" on "inf_inspection_cycles"(
  "element_type_id"
);
CREATE INDEX "inf_inspection_cycles_line_id_index" on "inf_inspection_cycles"(
  "line_id"
);
CREATE INDEX "inf_inspection_cycles_is_active_index" on "inf_inspection_cycles"(
  "is_active"
);
CREATE TABLE IF NOT EXISTS "inf_inspection_events"(
  "id" integer primary key autoincrement not null,
  "inspection_cycle_id" integer not null,
  "code" varchar not null,
  "name" varchar not null,
  "description" text,
  "is_mandatory" tinyint(1) not null default '1',
  "evaluation_criteria" text,
  "instructions" text,
  "required_documentation" text,
  "duration_minutes" integer,
  "sort_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "window_start_month" integer not null default '0',
  "window_end_month" integer not null default '12',
  "name_de" varchar,
  "description_de" text,
  foreign key("inspection_cycle_id") references "inf_inspection_cycles"("id") on delete cascade
);
CREATE UNIQUE INDEX "inf_inspection_events_inspection_cycle_id_code_unique" on "inf_inspection_events"(
  "inspection_cycle_id",
  "code"
);
CREATE INDEX "inf_inspection_events_inspection_cycle_id_index" on "inf_inspection_events"(
  "inspection_cycle_id"
);
CREATE TABLE IF NOT EXISTS "inf_inspection_criteria_results"(
  "id" integer primary key autoincrement not null,
  "inspection_execution_id" integer not null,
  "criteria_name" varchar not null,
  "criteria_code" varchar,
  "criteria_type" varchar not null,
  "score" numeric,
  "max_score" numeric,
  "text_value" text,
  "boolean_value" tinyint(1),
  "timestamp_value" datetime,
  "note_value" text,
  "additional_data" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("inspection_execution_id") references "inf_inspection_executions"("id") on delete cascade
);
CREATE INDEX "inf_inspection_criteria_results_inspection_execution_id_index" on "inf_inspection_criteria_results"(
  "inspection_execution_id"
);
CREATE TABLE IF NOT EXISTS "inf_defects"(
  "id" integer primary key autoincrement not null,
  "element_id" integer,
  "line_id" integer not null,
  "inspection_execution_id" integer,
  "code" varchar,
  "title" varchar not null,
  "description" text,
  "km_location" numeric,
  "latitude" numeric,
  "longitude" numeric,
  "severity" varchar not null default 'minor',
  "status" varchar not null default 'open',
  "due_date" date,
  "reported_by_id" integer,
  "assigned_to_id" integer,
  "resolved_at" datetime,
  "resolved_by_id" integer,
  "photos" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "user_notes" text,
  "sensor_code" varchar,
  "km_from" numeric,
  "km_to" numeric,
  "section_length_m" numeric,
  "value_min" numeric,
  "value_max" numeric,
  foreign key("element_id") references "inf_elements"("id") on delete set null,
  foreign key("line_id") references "inf_lines"("id"),
  foreign key("inspection_execution_id") references "inf_inspection_executions"("id") on delete set null,
  foreign key("reported_by_id") references "users"("id") on delete set null,
  foreign key("assigned_to_id") references "users"("id") on delete set null,
  foreign key("resolved_by_id") references "users"("id") on delete set null
);
CREATE INDEX "inf_defects_line_id_status_index" on "inf_defects"(
  "line_id",
  "status"
);
CREATE INDEX "inf_defects_severity_index" on "inf_defects"("severity");
CREATE INDEX "inf_defects_assigned_to_id_index" on "inf_defects"(
  "assigned_to_id"
);
CREATE INDEX "inf_defects_element_id_index" on "inf_defects"("element_id");
CREATE INDEX "inf_defects_inspection_execution_id_index" on "inf_defects"(
  "inspection_execution_id"
);
CREATE TABLE IF NOT EXISTS "inf_defect_severity_types"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "label" varchar not null,
  "color" varchar not null default 'gray',
  "sort_order" integer not null default '0',
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "inf_defect_severity_types_code_unique" on "inf_defect_severity_types"(
  "code"
);
CREATE TABLE IF NOT EXISTS "inf_zuglaufmeldung_types"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "label" varchar not null,
  "use_for_regular" tinyint(1) not null default '0',
  "use_for_crossing" tinyint(1) not null default '0',
  "use_for_overtaking" tinyint(1) not null default '0',
  "sort_order" integer not null default '0',
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "zmb_code" varchar,
  "is_station_release" tinyint(1) not null default '0'
);
CREATE UNIQUE INDEX "inf_zuglaufmeldung_types_code_unique" on "inf_zuglaufmeldung_types"(
  "code"
);
CREATE TABLE IF NOT EXISTS "inf_railway_operators"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "short_code" varchar,
  "address" text,
  "contact_person" varchar,
  "email" varchar,
  "phone" varchar,
  "license_number" varchar,
  "notes" text,
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "reservail_company_id" integer
);
CREATE TABLE IF NOT EXISTS "inf_stop_types"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "label_de" varchar not null,
  "label_en" varchar,
  "show_in_buchfahrplan" tinyint(1) not null default '1',
  "sort_order" integer not null default '0',
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "inf_stop_types_code_unique" on "inf_stop_types"("code");
CREATE TABLE IF NOT EXISTS "inf_travel_times"(
  "id" integer primary key autoincrement not null,
  "line_id" integer not null,
  "from_element_id" integer not null,
  "to_element_id" integer not null,
  "travel_time_minutes" integer not null,
  "travel_time_freight_minutes" integer,
  "valid_from" date not null,
  "valid_to" date,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("line_id") references "inf_lines"("id") on delete cascade,
  foreign key("from_element_id") references "inf_elements"("id") on delete cascade,
  foreign key("to_element_id") references "inf_elements"("id") on delete cascade
);
CREATE INDEX "inf_travel_times_line_id_index" on "inf_travel_times"("line_id");
CREATE INDEX "inf_travel_times_from_element_id_to_element_id_index" on "inf_travel_times"(
  "from_element_id",
  "to_element_id"
);
CREATE TABLE IF NOT EXISTS "inf_line_sections"(
  "id" integer primary key autoincrement not null,
  "line_id" integer not null,
  "from_element_id" integer not null,
  "to_element_id" integer not null,
  "is_single_track" tinyint(1) not null default '1',
  "length_km" numeric,
  "sort_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("line_id") references "inf_lines"("id") on delete cascade,
  foreign key("from_element_id") references "inf_elements"("id") on delete cascade,
  foreign key("to_element_id") references "inf_elements"("id") on delete cascade
);
CREATE INDEX "inf_line_sections_line_id_index" on "inf_line_sections"(
  "line_id"
);
CREATE TABLE IF NOT EXISTS "inf_timetable_prices"(
  "id" integer primary key autoincrement not null,
  "line_id" integer not null,
  "train_type" varchar,
  "price_per_km" numeric not null,
  "valid_from" date not null,
  "valid_to" date,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("line_id") references "inf_lines"("id") on delete cascade
);
CREATE INDEX "inf_timetable_prices_line_id_index" on "inf_timetable_prices"(
  "line_id"
);
CREATE TABLE IF NOT EXISTS "inf_timetable_location_messages"(
  "id" integer primary key autoincrement not null,
  "element_id" integer not null,
  "zuglaufmeldung_type_id" integer not null,
  "direction" varchar not null,
  "sort_order" integer not null default '0',
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("element_id") references "inf_elements"("id") on delete cascade,
  foreign key("zuglaufmeldung_type_id") references "inf_zuglaufmeldung_types"("id") on delete cascade
);
CREATE INDEX "inf_timetable_location_messages_element_id_index" on "inf_timetable_location_messages"(
  "element_id"
);
CREATE TABLE IF NOT EXISTS "inf_train_path_orders"(
  "id" integer primary key autoincrement not null,
  "line_id" integer not null,
  "railway_operator_id" integer not null,
  "order_number" varchar not null,
  "title" varchar not null,
  "status" varchar not null default 'draft',
  "requested_at" datetime,
  "confirmed_at" datetime,
  "notes" text,
  "created_by_id" integer,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "reservail_order_id" integer,
  "reservail_source" tinyint(1) not null default '0',
  "reservail_no_offer" tinyint(1) not null default '0',
  foreign key("line_id") references "inf_lines"("id") on delete cascade,
  foreign key("railway_operator_id") references "inf_railway_operators"("id") on delete cascade,
  foreign key("created_by_id") references "users"("id") on delete set null
);
CREATE UNIQUE INDEX "inf_train_path_orders_order_number_unique" on "inf_train_path_orders"(
  "order_number"
);
CREATE INDEX "inf_train_path_orders_line_id_index" on "inf_train_path_orders"(
  "line_id"
);
CREATE TABLE IF NOT EXISTS "inf_train_path_operating_days"(
  "id" integer primary key autoincrement not null,
  "train_path_id" integer not null,
  "operating_date" date not null,
  foreign key("train_path_id") references "inf_train_paths"("id") on delete cascade
);
CREATE UNIQUE INDEX "inf_train_path_operating_days_train_path_id_operating_date_unique" on "inf_train_path_operating_days"(
  "train_path_id",
  "operating_date"
);
CREATE INDEX "inf_train_path_operating_days_operating_date_index" on "inf_train_path_operating_days"(
  "operating_date"
);
CREATE TABLE IF NOT EXISTS "inf_train_path_stops"(
  "id" integer primary key autoincrement not null,
  "train_path_id" integer not null,
  "element_id" integer not null,
  "track_element_id" integer,
  "sort_order" integer not null default '0',
  "arrival_time" time,
  "departure_time" time,
  "stop_type_id" integer,
  "km_position" numeric,
  "platform" varchar,
  "vor_trapeztafel" tinyint(1) not null default '0',
  "zuglaufmeldung_type_id" integer,
  "bemerkung" text,
  "notes" text,
  "runtime_from_prev_minutes" integer,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("train_path_id") references "inf_train_paths"("id") on delete cascade,
  foreign key("element_id") references "inf_elements"("id") on delete cascade,
  foreign key("track_element_id") references "inf_elements"("id") on delete set null,
  foreign key("stop_type_id") references "inf_stop_types"("id") on delete set null,
  foreign key("zuglaufmeldung_type_id") references "inf_zuglaufmeldung_types"("id") on delete set null
);
CREATE INDEX "inf_train_path_stops_train_path_id_sort_order_index" on "inf_train_path_stops"(
  "train_path_id",
  "sort_order"
);
CREATE INDEX "inf_train_path_stops_element_id_index" on "inf_train_path_stops"(
  "element_id"
);
CREATE TABLE IF NOT EXISTS "inf_timetable_stop_defaults"(
  "id" integer primary key autoincrement not null,
  "line_id" integer not null,
  "element_id" integer not null,
  "direction" varchar not null default 'both',
  "stop_type_id" integer,
  "default_platform" varchar,
  "is_active" tinyint(1) not null default '1',
  "sort_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("line_id") references "inf_lines"("id") on delete cascade,
  foreign key("element_id") references "inf_elements"("id") on delete cascade,
  foreign key("stop_type_id") references "inf_stop_types"("id") on delete set null
);
CREATE INDEX "inf_timetable_stop_defaults_line_id_element_id_direction_index" on "inf_timetable_stop_defaults"(
  "line_id",
  "element_id",
  "direction"
);
CREATE TABLE IF NOT EXISTS "inf_train_path_day_variations"(
  "id" integer primary key autoincrement not null,
  "train_path_id" integer not null,
  "operating_date" date not null,
  "stops_json" text not null,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("train_path_id") references "inf_train_paths"("id") on delete cascade
);
CREATE UNIQUE INDEX "inf_train_path_day_variations_train_path_id_operating_date_unique" on "inf_train_path_day_variations"(
  "train_path_id",
  "operating_date"
);
CREATE INDEX "inf_train_path_day_variations_train_path_id_index" on "inf_train_path_day_variations"(
  "train_path_id"
);
CREATE TABLE IF NOT EXISTS "email_logs"(
  "id" integer primary key autoincrement not null,
  "mailable_type" varchar,
  "subject" varchar not null,
  "recipient_email" varchar not null,
  "recipient_name" varchar,
  "related_type" varchar,
  "related_id" integer,
  "body_preview" text,
  "attachment_names" text,
  "status" varchar check("status" in('sent', 'failed')) not null default 'sent',
  "error_message" text,
  "sent_by_id" integer,
  "sent_at" datetime not null default CURRENT_TIMESTAMP,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE INDEX "email_logs_related_type_related_id_index" on "email_logs"(
  "related_type",
  "related_id"
);
CREATE INDEX "email_logs_sent_at_index" on "email_logs"("sent_at");
CREATE INDEX "email_logs_status_index" on "email_logs"("status");
CREATE INDEX "email_logs_recipient_email_index" on "email_logs"(
  "recipient_email"
);
CREATE TABLE IF NOT EXISTS "inf_train_path_umlaeufe"(
  "id" integer primary key autoincrement not null,
  "line_id" integer not null,
  "name" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("line_id") references "inf_lines"("id") on delete cascade
);
CREATE INDEX "inf_train_path_umlaeufe_line_id_index" on "inf_train_path_umlaeufe"(
  "line_id"
);
CREATE TABLE IF NOT EXISTS "zlb_configurations"(
  "id" integer primary key autoincrement not null,
  "inf_line_id" integer,
  "name" varchar not null,
  "zugleiter_standort" varchar,
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("inf_line_id") references "inf_lines"("id") on delete set null
);
CREATE INDEX "zlb_configurations_inf_line_id_index" on "zlb_configurations"(
  "inf_line_id"
);
CREATE TABLE IF NOT EXISTS "zlb_station_configs"(
  "id" integer primary key autoincrement not null,
  "zlb_configuration_id" integer not null,
  "inf_element_id" integer,
  "sort_order" integer not null default '0',
  "is_staffed" tinyint(1) not null default '1',
  "section_operation_mode_to_next" varchar check("section_operation_mode_to_next" in('zlb', 'zmb')) not null default 'zlb',
  "has_ril408_interface" tinyint(1) not null default '0',
  "is_start_station" tinyint(1) not null default '0',
  "is_end_station" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("zlb_configuration_id") references "zlb_configurations"("id") on delete cascade,
  foreign key("inf_element_id") references "inf_elements"("id") on delete set null
);
CREATE INDEX "zlb_station_configs_zlb_configuration_id_index" on "zlb_station_configs"(
  "zlb_configuration_id"
);
CREATE INDEX "zlb_station_configs_inf_element_id_index" on "zlb_station_configs"(
  "inf_element_id"
);
CREATE TABLE IF NOT EXISTS "zlb_books"(
  "id" integer primary key autoincrement not null,
  "zlb_configuration_id" integer not null,
  "date" date not null,
  "zugleiter_user_id" integer,
  "started_at" datetime,
  "closed_at" datetime,
  "status" varchar check("status" in('open', 'closed')) not null default 'open',
  "pdf_path" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("zlb_configuration_id") references "zlb_configurations"("id") on delete cascade,
  foreign key("zugleiter_user_id") references "users"("id") on delete set null
);
CREATE INDEX "zlb_books_zlb_configuration_id_date_index" on "zlb_books"(
  "zlb_configuration_id",
  "date"
);
CREATE INDEX "zlb_books_zlb_configuration_id_index" on "zlb_books"(
  "zlb_configuration_id"
);
CREATE INDEX "zlb_books_zugleiter_user_id_index" on "zlb_books"(
  "zugleiter_user_id"
);
CREATE TABLE IF NOT EXISTS "zlb_entry_messages"(
  "id" integer primary key autoincrement not null,
  "zlb_entry_id" integer not null,
  "zlb_station_config_id" integer not null,
  "message_type" varchar check("message_type" in('Fe', 'Ak', 'Ve', 'As', 'FsE', 'Rueckmeldung', 'sonstige')) not null,
  "time_hour" integer,
  "time_minute" integer,
  "recorded_by_user_id" integer,
  "notes" text,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "track_code" varchar,
  foreign key("zlb_entry_id") references "zlb_entries"("id") on delete cascade,
  foreign key("zlb_station_config_id") references "zlb_station_configs"("id") on delete cascade,
  foreign key("recorded_by_user_id") references "users"("id") on delete set null
);
CREATE INDEX "zlb_entry_messages_zlb_entry_id_index" on "zlb_entry_messages"(
  "zlb_entry_id"
);
CREATE INDEX "zlb_entry_messages_zlb_station_config_id_index" on "zlb_entry_messages"(
  "zlb_station_config_id"
);
CREATE INDEX "zlb_entry_messages_recorded_by_user_id_index" on "zlb_entry_messages"(
  "recorded_by_user_id"
);
CREATE TABLE IF NOT EXISTS "zlb_entry_ril408"(
  "id" integer primary key autoincrement not null,
  "zlb_entry_id" integer not null,
  "zlb_station_config_id" integer not null,
  "side" varchar check("side" in('left', 'right')) not null,
  "annahme_h" integer,
  "annahme_m" integer,
  "gemeldete_abfahrt_h" integer,
  "gemeldete_abfahrt_m" integer,
  "abfahrt_h" integer,
  "abfahrt_m" integer,
  "rueckmeldung_h" integer,
  "rueckmeldung_m" integer,
  foreign key("zlb_entry_id") references "zlb_entries"("id") on delete cascade,
  foreign key("zlb_station_config_id") references "zlb_station_configs"("id") on delete cascade
);
CREATE UNIQUE INDEX "zlb_entry_ril408_zlb_entry_id_zlb_station_config_id_side_unique" on "zlb_entry_ril408"(
  "zlb_entry_id",
  "zlb_station_config_id",
  "side"
);
CREATE INDEX "zlb_entry_ril408_zlb_entry_id_index" on "zlb_entry_ril408"(
  "zlb_entry_id"
);
CREATE INDEX "zlb_entry_ril408_zlb_station_config_id_index" on "zlb_entry_ril408"(
  "zlb_station_config_id"
);
CREATE TABLE IF NOT EXISTS "zlb_remarks"(
  "id" integer primary key autoincrement not null,
  "zlb_entry_id" integer not null,
  "remark_text" text not null,
  "recorded_by_user_id" integer,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  foreign key("zlb_entry_id") references "zlb_entries"("id") on delete cascade,
  foreign key("recorded_by_user_id") references "users"("id") on delete set null
);
CREATE INDEX "zlb_remarks_zlb_entry_id_index" on "zlb_remarks"("zlb_entry_id");
CREATE INDEX "zlb_remarks_recorded_by_user_id_index" on "zlb_remarks"(
  "recorded_by_user_id"
);
CREATE TABLE IF NOT EXISTS "zlb_section_locks"(
  "id" integer primary key autoincrement not null,
  "zlb_book_id" integer not null,
  "zlb_station_config_id" integer not null,
  "lock_type" varchar check("lock_type" in('Ereignis', 'Baugleis', 'Inspektion', 'technische_Stoerung', 'sonstige')) not null,
  "reason_text" text,
  "locked_from" datetime not null,
  "locked_until" datetime,
  "requires_elevated_permission" tinyint(1) not null default '0',
  "locked_by_user_id" integer not null,
  "unlocked_by_user_id" integer,
  "unlocked_at" datetime,
  "status" varchar check("status" in('active', 'lifted')) not null default 'active',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("zlb_book_id") references "zlb_books"("id") on delete cascade,
  foreign key("zlb_station_config_id") references "zlb_station_configs"("id") on delete cascade,
  foreign key("locked_by_user_id") references "users"("id") on delete restrict,
  foreign key("unlocked_by_user_id") references "users"("id") on delete set null
);
CREATE INDEX "zlb_section_locks_zlb_book_id_index" on "zlb_section_locks"(
  "zlb_book_id"
);
CREATE INDEX "zlb_section_locks_zlb_station_config_id_index" on "zlb_section_locks"(
  "zlb_station_config_id"
);
CREATE INDEX "zlb_section_locks_locked_by_user_id_index" on "zlb_section_locks"(
  "locked_by_user_id"
);
CREATE INDEX "zlb_section_locks_unlocked_by_user_id_index" on "zlb_section_locks"(
  "unlocked_by_user_id"
);
CREATE TABLE IF NOT EXISTS "zlb_section_lock_logs"(
  "id" integer primary key autoincrement not null,
  "zlb_section_lock_id" integer not null,
  "action" varchar check("action" in('locked', 'unlocked', 'modified')) not null,
  "action_by_user_id" integer not null,
  "action_at" datetime not null default CURRENT_TIMESTAMP,
  "reason_note" text,
  foreign key("zlb_section_lock_id") references "zlb_section_locks"("id") on delete cascade,
  foreign key("action_by_user_id") references "users"("id") on delete restrict
);
CREATE INDEX "zlb_section_lock_logs_zlb_section_lock_id_index" on "zlb_section_lock_logs"(
  "zlb_section_lock_id"
);
CREATE INDEX "zlb_section_lock_logs_action_by_user_id_index" on "zlb_section_lock_logs"(
  "action_by_user_id"
);
CREATE TABLE IF NOT EXISTS "zlb_telephone_books"(
  "id" integer primary key autoincrement not null,
  "zlb_configuration_id" integer not null,
  "zlb_station_config_id" integer not null,
  "date" date not null,
  "obffdl_user_id" integer,
  "started_at" datetime,
  "closed_at" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("zlb_configuration_id") references "zlb_configurations"("id") on delete cascade,
  foreign key("zlb_station_config_id") references "zlb_station_configs"("id") on delete cascade,
  foreign key("obffdl_user_id") references "users"("id") on delete set null
);
CREATE INDEX "zlb_telephone_books_zlb_station_config_id_date_index" on "zlb_telephone_books"(
  "zlb_station_config_id",
  "date"
);
CREATE INDEX "zlb_telephone_books_zlb_configuration_id_index" on "zlb_telephone_books"(
  "zlb_configuration_id"
);
CREATE INDEX "zlb_telephone_books_zlb_station_config_id_index" on "zlb_telephone_books"(
  "zlb_station_config_id"
);
CREATE INDEX "zlb_telephone_books_obffdl_user_id_index" on "zlb_telephone_books"(
  "obffdl_user_id"
);
CREATE TABLE IF NOT EXISTS "zlb_telephone_entries"(
  "id" integer primary key autoincrement not null,
  "zlb_telephone_book_id" integer not null,
  "sequence_number" integer not null,
  "time_hour" integer not null,
  "time_minute" integer not null,
  "conversation_partner" varchar not null,
  "zug_or_rf" varchar,
  "zuglaufstelle" varchar,
  "message_type" varchar check("message_type" in('Fe', 'Ak', 'Ve', 'As', 'FsE', 'sonstige')) not null,
  "message_text" text not null,
  "notes" text,
  "status" varchar check("status" in('valid', 'invalidated')) not null default 'valid',
  "invalidated_at" datetime,
  "invalidated_by_user_id" integer,
  "invalidation_reason" text,
  "created_by_user_id" integer,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "updated_at" datetime,
  foreign key("zlb_telephone_book_id") references "zlb_telephone_books"("id") on delete cascade,
  foreign key("invalidated_by_user_id") references "users"("id") on delete set null,
  foreign key("created_by_user_id") references "users"("id") on delete set null
);
CREATE INDEX "zlb_telephone_entries_zlb_telephone_book_id_index" on "zlb_telephone_entries"(
  "zlb_telephone_book_id"
);
CREATE INDEX "zlb_telephone_entries_invalidated_by_user_id_index" on "zlb_telephone_entries"(
  "invalidated_by_user_id"
);
CREATE INDEX "zlb_telephone_entries_created_by_user_id_index" on "zlb_telephone_entries"(
  "created_by_user_id"
);
CREATE TABLE IF NOT EXISTS "zlb_telephone_entry_logs"(
  "id" integer primary key autoincrement not null,
  "zlb_telephone_entry_id" integer not null,
  "action" varchar check("action" in('created', 'invalidated', 'restored')) not null,
  "action_by_user_id" integer not null,
  "action_at" datetime not null default CURRENT_TIMESTAMP,
  "note" text,
  foreign key("zlb_telephone_entry_id") references "zlb_telephone_entries"("id") on delete cascade,
  foreign key("action_by_user_id") references "users"("id") on delete restrict
);
CREATE INDEX "zlb_telephone_entry_logs_zlb_telephone_entry_id_index" on "zlb_telephone_entry_logs"(
  "zlb_telephone_entry_id"
);
CREATE INDEX "zlb_telephone_entry_logs_action_by_user_id_index" on "zlb_telephone_entry_logs"(
  "action_by_user_id"
);
CREATE TABLE IF NOT EXISTS "zlb_station_location_messages"(
  "id" integer primary key autoincrement not null,
  "zlb_station_config_id" integer not null,
  "message_text" text not null,
  "sort_order" integer not null default '0',
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("zlb_station_config_id") references "zlb_station_configs"("id") on delete cascade
);
CREATE INDEX "zlb_station_location_messages_zlb_station_config_id_is_active_index" on "zlb_station_location_messages"(
  "zlb_station_config_id",
  "is_active"
);
CREATE TABLE IF NOT EXISTS "zlb_entries"(
  "id" integer primary key autoincrement not null,
  "zlb_book_id" integer not null,
  "sequence_number" integer not null,
  "train_number" varchar not null,
  "inf_train_path_id" integer,
  "direction" varchar not null default('outbound'),
  "is_carryover" tinyint(1) not null default('0'),
  "entry_type" varchar not null default('regular'),
  "drive_request_at" datetime,
  "section_status_overview" text,
  "created_at" datetime,
  "updated_at" datetime,
  "start_station_config_id" integer,
  "end_station_config_id" integer,
  foreign key("inf_train_path_id") references inf_train_paths("id") on delete set null on update no action,
  foreign key("zlb_book_id") references zlb_books("id") on delete cascade on update no action,
  foreign key("start_station_config_id") references "zlb_station_configs"("id") on delete set null,
  foreign key("end_station_config_id") references "zlb_station_configs"("id") on delete set null
);
CREATE INDEX "zlb_entries_inf_train_path_id_index" on "zlb_entries"(
  "inf_train_path_id"
);
CREATE INDEX "zlb_entries_zlb_book_id_index" on "zlb_entries"("zlb_book_id");
CREATE INDEX "zlb_entries_zlb_book_id_sequence_number_index" on "zlb_entries"(
  "zlb_book_id",
  "sequence_number"
);
CREATE TABLE IF NOT EXISTS "inf_level_crossings"(
  "id" integer primary key autoincrement not null,
  "inf_line_id" integer not null,
  "inf_element_id" integer,
  "bu_number" varchar,
  "sort_order" integer not null default '0',
  "is_private_way" tinyint(1) not null default '0',
  "designation" varchar,
  "km_position" numeric not null,
  "km_ldb" numeric,
  "km_rdb" numeric,
  "veue_ri_kmh" integer,
  "veue_geri_kmh" integer,
  "is_in_braking_distance" tinyint(1) not null default '0',
  "blocking_distance_ldb_m" numeric,
  "blocking_distance_rdb_m" numeric,
  "grade_ldb_pct" numeric,
  "grade_rdb_pct" numeric,
  "visibility_reason" text,
  "vehicle_traffic_k" numeric,
  "traffic_load_category" varchar,
  "ebo_par11_relevant" tinyint(1) not null default '0',
  "photo_1_path" varchar,
  "photo_2_path" varchar,
  "photo_3_path" varchar,
  "photo_4_path" varchar,
  "site_plan_path" varchar,
  "last_inspection_date" date,
  "last_inspector" varchar,
  "last_inspection_findings" text,
  "last_inspection_measures" text,
  "remarks" text,
  "notes" text,
  "is_active" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "braking_table_m" integer not null default '700',
  "crossing_angle_deg" numeric not null default '90',
  foreign key("inf_line_id") references "inf_lines"("id") on delete cascade,
  foreign key("inf_element_id") references "inf_elements"("id") on delete set null
);
CREATE INDEX "inf_level_crossings_inf_line_id_km_position_index" on "inf_level_crossings"(
  "inf_line_id",
  "km_position"
);
CREATE TABLE IF NOT EXISTS "inf_level_crossing_sight_measurements"(
  "id" integer primary key autoincrement not null,
  "inf_level_crossing_id" integer not null,
  "quadrant" varchar not null,
  "row_index" integer not null default '0',
  "d_m" numeric,
  "vst_kmh" numeric,
  "ia_m" numeric,
  "sa_soll_m" numeric,
  "sa_ist_current_m" numeric,
  "veue_current_kmh" integer,
  "erforderl_sa_current_m" numeric,
  "sa_ist_improved_m" numeric,
  "veue_improved_kmh" integer,
  "erforderl_sa_improved_m" numeric,
  "calculation_type" varchar not null default 'strasse',
  "measured_at" date,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("inf_level_crossing_id") references "inf_level_crossings"("id") on delete cascade
);
CREATE INDEX "ilcsm_crossing_quadrant_idx" on "inf_level_crossing_sight_measurements"(
  "inf_level_crossing_id",
  "quadrant"
);
CREATE INDEX "ilcsm_crossing_quadrant_row_idx" on "inf_level_crossing_sight_measurements"(
  "inf_level_crossing_id",
  "quadrant",
  "row_index"
);
CREATE TABLE IF NOT EXISTS "inf_level_crossing_sight_results"(
  "id" integer primary key autoincrement not null,
  "inf_level_crossing_id" integer not null,
  "direction" varchar not null,
  "veue_current_kmh" integer,
  "lf7_current_km" numeric,
  "lf7_current_dist_m" integer,
  "lf6_current_km" numeric,
  "lf6_current_speed_kmh" integer,
  "lf7_bue_current_km" numeric,
  "veue_improved_kmh" integer,
  "lf7_improved_km" numeric,
  "lf7_improved_dist_m" integer,
  "lf6_improved_km" numeric,
  "lf6_improved_speed_kmh" integer,
  "lf7_bue_improved_km" numeric,
  "road_speed_rdb_kmh" integer,
  "road_speed_ldb_kmh" integer,
  "created_at" datetime,
  "updated_at" datetime,
  "bue4_near_current_km" numeric,
  "bue4_far_current_km" numeric,
  "lf7_current_speed_kmh" integer,
  "lf7_bue_current_speed_kmh" integer,
  "lf7_improved_speed_kmh" integer,
  "lf7_bue_improved_speed_kmh" integer,
  foreign key("inf_level_crossing_id") references "inf_level_crossings"("id") on delete cascade
);
CREATE UNIQUE INDEX "inf_level_crossing_sight_results_inf_level_crossing_id_direction_unique" on "inf_level_crossing_sight_results"(
  "inf_level_crossing_id",
  "direction"
);
CREATE TABLE IF NOT EXISTS "inf_level_crossing_signs"(
  "id" integer primary key autoincrement not null,
  "inf_level_crossing_id" integer not null,
  "sign_type" varchar not null,
  "count_rdb" integer not null default '0',
  "count_ldb" integer not null default '0',
  "speed_kmh" integer,
  "description" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("inf_level_crossing_id") references "inf_level_crossings"("id") on delete cascade
);
CREATE INDEX "inf_level_crossing_signs_inf_level_crossing_id_index" on "inf_level_crossing_signs"(
  "inf_level_crossing_id"
);
CREATE TABLE IF NOT EXISTS "inf_level_crossing_traffic_counts"(
  "id" integer primary key autoincrement not null,
  "inf_level_crossing_id" integer not null,
  "count_day" integer not null,
  "count_date" date,
  "weekday" integer,
  "counter_name" varchar,
  "hourly_counts" text,
  "total_motorcycles" integer not null default '0',
  "total_cars" integer not null default '0',
  "total_trucks" integer not null default '0',
  "total_truck_trains" integer not null default '0',
  "pcu_sum" numeric,
  "k_daily" numeric,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("inf_level_crossing_id") references "inf_level_crossings"("id") on delete cascade
);
CREATE INDEX "inf_level_crossing_traffic_counts_inf_level_crossing_id_count_day_index" on "inf_level_crossing_traffic_counts"(
  "inf_level_crossing_id",
  "count_day"
);
CREATE TABLE IF NOT EXISTS "inf_level_crossing_log_entries"(
  "id" integer primary key autoincrement not null,
  "inf_level_crossing_id" integer not null,
  "entry_type" varchar not null,
  "acceptance_date" date,
  "accepted_by" varchar,
  "event_at" datetime,
  "description" text,
  "resolved_at" datetime,
  "fault_analysis" text,
  "confirmed_by" varchar,
  "meter_id" varchar,
  "train_number" varchar,
  "reason" text,
  "inspection_notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("inf_level_crossing_id") references "inf_level_crossings"("id") on delete cascade
);
CREATE INDEX "inf_level_crossing_log_entries_inf_level_crossing_id_entry_type_index" on "inf_level_crossing_log_entries"(
  "inf_level_crossing_id",
  "entry_type"
);
CREATE INDEX "inf_level_crossing_log_entries_inf_level_crossing_id_event_at_index" on "inf_level_crossing_log_entries"(
  "inf_level_crossing_id",
  "event_at"
);
CREATE TABLE IF NOT EXISTS "audit_logs"(
  "id" integer primary key autoincrement not null,
  "tenant_id" integer,
  "user_id" integer,
  "user_email" varchar,
  "user_name" varchar,
  "ip_address" varchar,
  "user_agent" varchar,
  "event" varchar not null,
  "auditable_type" varchar not null,
  "auditable_id" integer,
  "auditable_label" varchar,
  "old_values" text,
  "new_values" text,
  "changed_fields" text,
  "tags" varchar,
  "url" varchar,
  "http_method" varchar,
  "created_at" datetime not null default CURRENT_TIMESTAMP
);
CREATE INDEX "audit_logs_auditable_type_auditable_id_index" on "audit_logs"(
  "auditable_type",
  "auditable_id"
);
CREATE INDEX "audit_logs_tenant_id_created_at_index" on "audit_logs"(
  "tenant_id",
  "created_at"
);
CREATE INDEX "audit_logs_user_id_created_at_index" on "audit_logs"(
  "user_id",
  "created_at"
);
CREATE INDEX "audit_logs_event_index" on "audit_logs"("event");
CREATE INDEX "audit_logs_tenant_id_index" on "audit_logs"("tenant_id");
CREATE INDEX "audit_logs_user_id_index" on "audit_logs"("user_id");
CREATE TABLE IF NOT EXISTS "inf_inspection_checklists"(
  "id" integer primary key autoincrement not null,
  "element_type_id" integer not null,
  "name" varchar not null,
  "description" text,
  "photos" text,
  "is_active" tinyint(1) not null default '1',
  "sort_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "name_de" varchar,
  "description_de" text,
  foreign key("element_type_id") references "inf_element_types"("id") on delete cascade
);
CREATE INDEX "inf_inspection_checklists_element_type_id_is_active_index" on "inf_inspection_checklists"(
  "element_type_id",
  "is_active"
);
CREATE TABLE IF NOT EXISTS "inf_inspection_checklist_items"(
  "id" integer primary key autoincrement not null,
  "checklist_id" integer not null,
  "code" varchar,
  "name" varchar not null,
  "description" text,
  "item_type" varchar not null default 'check',
  "sort_order" integer not null default '0',
  "is_required" tinyint(1) not null default '1',
  "allows_comment" tinyint(1) not null default '1',
  "allows_photo" tinyint(1) not null default '1',
  "allows_document" tinyint(1) not null default '1',
  "unit" varchar,
  "unit_label" varchar,
  "decimal_places" integer not null default '2',
  "sr100_lower" numeric,
  "sr100_upper" numeric,
  "srlim_lower" numeric,
  "srlim_upper" numeric,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "name_de" varchar,
  "description_de" text,
  foreign key("checklist_id") references "inf_inspection_checklists"("id") on delete cascade
);
CREATE INDEX "inf_inspection_checklist_items_checklist_id_item_type_index" on "inf_inspection_checklist_items"(
  "checklist_id",
  "item_type"
);
CREATE TABLE IF NOT EXISTS "inf_checklist_item_inspection_events"(
  "id" integer primary key autoincrement not null,
  "checklist_item_id" integer not null,
  "inspection_event_id" integer not null,
  foreign key("checklist_item_id") references "inf_inspection_checklist_items"("id") on delete cascade,
  foreign key("inspection_event_id") references "inf_inspection_events"("id") on delete cascade
);
CREATE UNIQUE INDEX "inf_checklist_item_inspection_events_checklist_item_id_inspection_event_id_unique" on "inf_checklist_item_inspection_events"(
  "checklist_item_id",
  "inspection_event_id"
);
CREATE TABLE IF NOT EXISTS "inf_inspection_checklist_results"(
  "id" integer primary key autoincrement not null,
  "inspection_execution_id" integer not null,
  "checklist_item_id" integer not null,
  "element_id" integer not null,
  "result" varchar,
  "measurement_value" numeric,
  "measurement_status" varchar,
  "comment" text,
  "photos" text,
  "documents" text,
  "auto_defect_id" integer,
  "defect_declined_reason" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("inspection_execution_id") references "inf_inspection_executions"("id") on delete cascade,
  foreign key("checklist_item_id") references "inf_inspection_checklist_items"("id") on delete cascade,
  foreign key("element_id") references "inf_elements"("id") on delete cascade,
  foreign key("auto_defect_id") references "inf_defects"("id") on delete set null
);
CREATE UNIQUE INDEX "inf_inspection_checklist_results_inspection_execution_id_checklist_item_id_element_id_unique" on "inf_inspection_checklist_results"(
  "inspection_execution_id",
  "checklist_item_id",
  "element_id"
);
CREATE INDEX "inf_inspection_checklist_results_inspection_execution_id_index" on "inf_inspection_checklist_results"(
  "inspection_execution_id"
);
CREATE INDEX "inf_inspection_checklist_results_checklist_item_id_index" on "inf_inspection_checklist_results"(
  "checklist_item_id"
);
CREATE INDEX "inf_inspection_checklist_results_element_id_index" on "inf_inspection_checklist_results"(
  "element_id"
);
CREATE INDEX "inf_inspection_checklist_results_auto_defect_id_index" on "inf_inspection_checklist_results"(
  "auto_defect_id"
);
CREATE TABLE IF NOT EXISTS "inf_inspection_executions"(
  "id" integer primary key autoincrement not null,
  "element_id" integer not null,
  "inspection_event_id" integer not null,
  "inspection_cycle_id" integer not null,
  "planned_date" date,
  "executed_at" datetime,
  "completed_at" datetime,
  "executor_id" integer,
  "status" varchar not null default('scheduled'),
  "result" varchar,
  "observations" text,
  "notes" text,
  "signature_data" text,
  "overall_score" numeric,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "window_start_date" date,
  "window_end_date" date,
  "checklist_id" integer,
  foreign key("executor_id") references users("id") on delete set null on update no action,
  foreign key("inspection_cycle_id") references inf_inspection_cycles("id") on delete no action on update no action,
  foreign key("inspection_event_id") references inf_inspection_events("id") on delete no action on update no action,
  foreign key("element_id") references inf_elements("id") on delete cascade on update no action,
  foreign key("checklist_id") references "inf_inspection_checklists"("id") on delete set null
);
CREATE INDEX "inf_inspection_executions_element_id_status_index" on "inf_inspection_executions"(
  "element_id",
  "status"
);
CREATE INDEX "inf_inspection_executions_executor_id_index" on "inf_inspection_executions"(
  "executor_id"
);
CREATE INDEX "inf_inspection_executions_inspection_cycle_id_index" on "inf_inspection_executions"(
  "inspection_cycle_id"
);
CREATE INDEX "inf_inspection_executions_inspection_event_id_index" on "inf_inspection_executions"(
  "inspection_event_id"
);
CREATE INDEX "inf_inspection_executions_planned_date_status_index" on "inf_inspection_executions"(
  "planned_date",
  "status"
);
CREATE UNIQUE INDEX "inf_railway_operators_reservail_company_id_unique" on "inf_railway_operators"(
  "reservail_company_id"
);
CREATE UNIQUE INDEX "inf_lines_reservail_route_id_unique" on "inf_lines"(
  "reservail_route_id"
);
CREATE UNIQUE INDEX "inf_elements_reservail_location_id_unique" on "inf_elements"(
  "reservail_location_id"
);
CREATE INDEX "inf_train_path_orders_reservail_order_id_index" on "inf_train_path_orders"(
  "reservail_order_id"
);
CREATE TABLE IF NOT EXISTS "inf_train_path_order_documents"(
  "id" integer primary key autoincrement not null,
  "inf_train_path_order_id" integer not null,
  "filename" varchar not null,
  "original_name" varchar not null,
  "disk" varchar not null default 'local',
  "path" varchar not null,
  "reservail_filename" varchar,
  "direction" varchar not null default 'from_reservail',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("inf_train_path_order_id") references "inf_train_path_orders"("id") on delete cascade
);
CREATE INDEX "users_tenant_id_user_type_index" on "users"(
  "tenant_id",
  "user_type"
);
CREATE INDEX "users_is_active_tenant_id_index" on "users"(
  "is_active",
  "tenant_id"
);
CREATE INDEX "employees_tenant_id_status_index" on "employees"(
  "tenant_id",
  "status"
);
CREATE TABLE IF NOT EXISTS "inf_vehicle_types"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "name" varchar not null,
  "manufacturer" varchar,
  "vehicle_category" varchar,
  "mass_t" numeric not null,
  "rotating_mass_factor_percent" numeric not null default '8',
  "max_speed_kmh" integer not null,
  "power_kw" integer,
  "davis_a" numeric not null default '0',
  "davis_b" numeric not null default '0',
  "davis_c" numeric not null default '0',
  "service_brake_deceleration_mss" numeric not null default '0.6',
  "emergency_brake_deceleration_mss" numeric,
  "traction_curve_data" text,
  "notes" text,
  "is_active" tinyint(1) not null default '1',
  "source" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "name_de" varchar
);
CREATE UNIQUE INDEX "inf_vehicle_types_code_unique" on "inf_vehicle_types"(
  "code"
);
CREATE TABLE IF NOT EXISTS "settings"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null default 'Railsky',
  "contact_name" varchar,
  "contact_email" varchar,
  "contact_phone" varchar,
  "address" text,
  "postal_code" varchar,
  "city" varchar,
  "country" varchar not null default 'DE',
  "timezone" varchar not null default 'Europe/Berlin',
  "locale" varchar not null default 'de',
  "theme_settings" text,
  "logo" varchar,
  "default_nationality_code" varchar,
  "design_theme_id" integer,
  "timetable_recipients" text,
  "zlb_sms_settings" text,
  "reservail_settings" text,
  "setup_completed" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "imprint_text" text,
  foreign key("design_theme_id") references "design_themes"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "installed_modules"(
  "id" integer primary key autoincrement not null,
  "code" varchar not null,
  "name" varchar not null,
  "description" text,
  "item_type" varchar not null,
  "parent_module_code" varchar,
  "is_enabled" tinyint(1) not null default('0'),
  "sort_order" integer not null default('0'),
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("parent_module_code") references "installed_modules"("code") on delete set null
);
CREATE UNIQUE INDEX "installed_modules_code_unique" on "installed_modules"(
  "code"
);
CREATE TABLE IF NOT EXISTS "route_location_learning_requirements"(
  "id" integer primary key autoincrement not null,
  "learning_unit_type_id" integer not null,
  "required_repetitions" integer not null default('1'),
  "applies_to_return_trip" tinyint(1) not null default('0'),
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deployment_location_route_requirement_id" integer not null,
  foreign key("learning_unit_type_id") references learning_unit_types("id") on delete cascade on update no action,
  foreign key("deployment_location_route_requirement_id") references "deployment_location_route_requirements"("id") on delete cascade
);
CREATE UNIQUE INDEX "route_loc_learning_req_parent_unit_unique" on "route_location_learning_requirements"(
  "deployment_location_route_requirement_id",
  "learning_unit_type_id"
);
CREATE TABLE IF NOT EXISTS "training_route_location_default_learning_requirements"(
  "id" integer primary key autoincrement not null,
  "training_route_id" integer,
  "training_location_id" integer,
  "learning_unit_type_id" integer not null,
  "professional_experience_type_id" integer not null,
  "default_repetitions" integer not null default '1',
  "default_return_trip" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("training_route_id") references "training_routes"("id") on delete cascade,
  foreign key("training_location_id") references "training_locations"("id") on delete cascade,
  foreign key("learning_unit_type_id") references "learning_unit_types"("id") on delete cascade,
  foreign key("professional_experience_type_id") references "professional_experience_types"("id") on delete cascade
);
CREATE UNIQUE INDEX "training_route_loc_default_unique" on "training_route_location_default_learning_requirements"(
  "training_route_id",
  "training_location_id",
  "learning_unit_type_id",
  "professional_experience_type_id"
);
CREATE TABLE IF NOT EXISTS "api_keys"(
  "id" integer primary key autoincrement not null,
  "tenant_id" integer not null,
  "created_by_user_id" integer not null,
  "name" varchar not null,
  "key_hash" varchar not null,
  "key_prefix" varchar not null,
  "allowed_modules" text not null,
  "permissions" text,
  "ip_whitelist" text,
  "rate_limit" integer not null default('1000'),
  "is_active" tinyint(1) not null default('1'),
  "last_used_at" datetime,
  "expires_at" datetime,
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("created_by_user_id") references users("id") on delete cascade on update no action
);
CREATE INDEX "api_keys_expires_at_index" on "api_keys"("expires_at");
CREATE UNIQUE INDEX "api_keys_key_hash_unique" on "api_keys"("key_hash");
CREATE INDEX "api_keys_key_prefix_index" on "api_keys"("key_prefix");
CREATE INDEX "api_keys_tenant_id_is_active_index" on "api_keys"(
  "tenant_id",
  "is_active"
);
CREATE TABLE IF NOT EXISTS "inf_train_paths"(
  "id" integer primary key autoincrement not null,
  "line_id" integer not null,
  "railway_operator_id" integer,
  "order_id" integer,
  "train_number" varchar not null,
  "train_type" varchar not null,
  "vehicle_type" varchar,
  "train_length_m" numeric,
  "train_weight_t" numeric,
  "max_speed_kmh" integer,
  "notes" text,
  "status" varchar not null default('draft'),
  "confirmed_at" datetime,
  "confirmed_by_id" integer,
  "rejected_reason" text,
  "price_per_km" numeric,
  "total_km" numeric,
  "total_price" numeric,
  "created_by_id" integer,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "umlauf_id" integer,
  "is_processed" tinyint(1) not null default('0'),
  "vehicle_type_id" integer,
  "travel_time_warning" varchar,
  "travel_time_warning_notes" text,
  foreign key("umlauf_id") references inf_train_path_umlaeufe("id") on delete set null on update no action,
  foreign key("line_id") references inf_lines("id") on delete cascade on update no action,
  foreign key("railway_operator_id") references inf_railway_operators("id") on delete set null on update no action,
  foreign key("order_id") references inf_train_path_orders("id") on delete set null on update no action,
  foreign key("confirmed_by_id") references users("id") on delete set null on update no action,
  foreign key("created_by_id") references users("id") on delete set null on update no action,
  foreign key("vehicle_type_id") references "inf_vehicle_types"("id") on delete set null
);
CREATE INDEX "inf_train_paths_line_id_status_index" on "inf_train_paths"(
  "line_id",
  "status"
);

INSERT INTO migrations VALUES(1,'0001_01_01_000000_create_users_table',1);
INSERT INTO migrations VALUES(2,'0001_01_01_000001_create_cache_table',1);
INSERT INTO migrations VALUES(3,'0001_01_01_000002_create_jobs_table',1);
INSERT INTO migrations VALUES(4,'2025_09_17_203032_create_operating_units_table',1);
INSERT INTO migrations VALUES(5,'2025_09_17_203114_update_users_table_for_tenancy',1);
INSERT INTO migrations VALUES(6,'2025_09_17_203136_create_user_operating_units_table',1);
INSERT INTO migrations VALUES(7,'2025_09_17_203328_create_permission_tables',1);
INSERT INTO migrations VALUES(8,'2025_09_17_203337_create_customer_columns',1);
INSERT INTO migrations VALUES(9,'2025_09_18_063913_create_operational_points_table',1);
INSERT INTO migrations VALUES(10,'2025_09_18_063928_create_tracks_table',1);
INSERT INTO migrations VALUES(11,'2025_09_18_065304_create_notifications_table',1);
INSERT INTO migrations VALUES(12,'2025_09_18_065430_fix_notifications_data_column',1);
INSERT INTO migrations VALUES(13,'2025_09_18_100000_create_employees_table',1);
INSERT INTO migrations VALUES(14,'2025_09_18_100001_create_qualifications_table',1);
INSERT INTO migrations VALUES(15,'2025_09_18_100002_create_medical_examinations_table',1);
INSERT INTO migrations VALUES(16,'2025_09_18_100003_create_work_time_planning_table',1);
INSERT INTO migrations VALUES(17,'2025_09_18_100004_create_trainings_documents_table',1);
INSERT INTO migrations VALUES(18,'2025_09_19_075613_create_translations_table',1);
INSERT INTO migrations VALUES(19,'2025_09_22_112144_create_event_types_table',1);
INSERT INTO migrations VALUES(20,'2025_09_22_112414_create_severity_levels_table',1);
INSERT INTO migrations VALUES(21,'2025_09_22_112435_create_monitoring_cycles_table',1);
INSERT INTO migrations VALUES(22,'2025_09_22_112435_create_security_events_table',1);
INSERT INTO migrations VALUES(23,'2025_09_22_112435_create_suspension_reasons_table',1);
INSERT INTO migrations VALUES(24,'2025_09_22_112436_create_design_themes_table',1);
INSERT INTO migrations VALUES(25,'2025_09_22_112437_create_employee_hierarchies_table',1);
INSERT INTO migrations VALUES(26,'2025_09_22_112437_create_employee_monitorings_table',1);
INSERT INTO migrations VALUES(27,'2025_09_22_112437_create_employee_suspensions_table',1);
INSERT INTO migrations VALUES(28,'2025_09_22_112438_create_event_statuses_table',1);
INSERT INTO migrations VALUES(29,'2025_09_22_112941_add_deleted_at_to_qualification_types_table',1);
INSERT INTO migrations VALUES(30,'2025_09_22_113335_create_employee_functions_table',1);
INSERT INTO migrations VALUES(31,'2025_09_22_113418_create_medical_examination_types_table',1);
INSERT INTO migrations VALUES(32,'2025_09_22_195600_restructure_employee_functions_as_reference_table',1);
INSERT INTO migrations VALUES(33,'2025_09_23_080242_create_competency_types_table',1);
INSERT INTO migrations VALUES(34,'2025_09_23_080306_update_employee_qualifications_for_competency_types',1);
INSERT INTO migrations VALUES(35,'2025_09_23_080418_add_is_driver_function_to_employee_functions_table',1);
INSERT INTO migrations VALUES(36,'2025_09_23_080449_remove_tenant_id_from_employee_functions_table',1);
INSERT INTO migrations VALUES(37,'2025_09_23_082004_update_medical_examinations_to_use_type_reference',1);
INSERT INTO migrations VALUES(38,'2025_09_23_082038_remove_tenant_id_from_medical_examination_types_table',1);
INSERT INTO migrations VALUES(39,'2025_09_23_084752_rename_operating_units_to_operational_divisions',1);
INSERT INTO migrations VALUES(40,'2025_09_23_084810_create_deployment_locations_table',1);
INSERT INTO migrations VALUES(41,'2025_09_23_084827_add_deployment_location_to_employees_table',1);
INSERT INTO migrations VALUES(42,'2025_09_23_102324_remove_tenant_id_from_operational_divisions_table',1);
INSERT INTO migrations VALUES(43,'2025_09_23_104029_add_additional_certificate_section_to_competency_types_table',1);
INSERT INTO migrations VALUES(44,'2025_09_23_113206_modify_event_types_table_remove_tenant_id_add_german_fields',1);
INSERT INTO migrations VALUES(45,'2025_09_23_113402_create_event_factors_table',1);
INSERT INTO migrations VALUES(46,'2025_09_23_165707_update_user_operating_units_to_operational_divisions',1);
INSERT INTO migrations VALUES(47,'2025_09_23_173709_create_employee_division_assignments_table',1);
INSERT INTO migrations VALUES(48,'2025_09_23_174211_add_operational_division_to_employee_function_assignments',1);
INSERT INTO migrations VALUES(49,'2025_09_23_175334_create_function_assignment_division_visibility_table',1);
INSERT INTO migrations VALUES(50,'2025_09_24_205449_update_employee_qualifications_to_use_qualification_types',1);
INSERT INTO migrations VALUES(51,'2025_09_24_205652_drop_competency_types_table',1);
INSERT INTO migrations VALUES(52,'2025_09_24_211458_create_monitoring_events_table',1);
INSERT INTO migrations VALUES(53,'2025_09_24_211529_update_monitoring_cycles_table_for_events_and_criteria',1);
INSERT INTO migrations VALUES(54,'2025_09_24_211603_update_employee_monitorings_table_for_model_sync',1);
INSERT INTO migrations VALUES(55,'2025_09_24_211833_create_employee_monitoring_event_executions_table',1);
INSERT INTO migrations VALUES(56,'2025_09_24_211850_create_monitoring_event_criteria_results_table',1);
INSERT INTO migrations VALUES(57,'2025_09_24_212133_update_monitoring_events_table_for_cycle_definitions',1);
INSERT INTO migrations VALUES(58,'2025_09_24_212516_create_monitoring_event_types_table',1);
INSERT INTO migrations VALUES(59,'2025_09_24_212530_correct_monitoring_structure_move_criteria_to_events',1);
INSERT INTO migrations VALUES(60,'2025_09_25_160915_add_category_to_monitoring_event_types_table',1);
INSERT INTO migrations VALUES(61,'2025_09_25_161719_update_monitoring_event_types_for_role_visibility',1);
INSERT INTO migrations VALUES(62,'2025_09_25_162728_remove_tenant_id_from_monitoring_events_table',1);
INSERT INTO migrations VALUES(63,'2025_09_25_163027_make_description_nullable_in_monitoring_events_table',1);
INSERT INTO migrations VALUES(64,'2025_09_25_163403_add_timing_fields_to_monitoring_events_table',1);
INSERT INTO migrations VALUES(65,'2025_09_25_164007_add_absolute_scheduling_to_monitoring_events_table',1);
INSERT INTO migrations VALUES(66,'2025_09_25_164450_add_recurrence_to_monitoring_events_table',1);
INSERT INTO migrations VALUES(67,'2025_09_25_164839_create_monitoring_event_sequences_table',1);
INSERT INTO migrations VALUES(68,'2025_09_25_173754_create_function_assignment_division_visibilities_table',1);
INSERT INTO migrations VALUES(69,'2025_09_25_174132_make_driving_licenses_classes_nullable',1);
INSERT INTO migrations VALUES(70,'2025_09_25_175205_add_deleted_at_to_security_events_table',1);
INSERT INTO migrations VALUES(71,'2025_09_25_180119_remove_tenant_id_from_lookup_tables',1);
INSERT INTO migrations VALUES(72,'2025_09_25_180719_add_event_number_to_security_events_table',1);
INSERT INTO migrations VALUES(73,'2025_09_25_180817_add_title_to_security_events_table',1);
INSERT INTO migrations VALUES(74,'2025_09_25_181029_add_foreign_keys_to_security_events_table',1);
INSERT INTO migrations VALUES(75,'2025_09_25_181240_create_security_event_involved_persons_table',1);
INSERT INTO migrations VALUES(76,'2025_09_25_181821_fix_suspension_reasons_table',1);
INSERT INTO migrations VALUES(77,'2025_09_26_055913_update_medical_examinations_table_use_type_relation',1);
INSERT INTO migrations VALUES(78,'2025_09_26_170038_add_absolute_window_start_fields_to_monitoring_events_table',1);
INSERT INTO migrations VALUES(79,'2025_09_26_171042_add_relative_window_start_fields_to_monitoring_events_table',1);
INSERT INTO migrations VALUES(80,'2025_09_27_070326_add_planned_date_and_event_details_to_employee_monitoring_event_executions_table',1);
INSERT INTO migrations VALUES(81,'2025_09_27_072924_make_executed_at_and_executor_nullable_in_employee_monitoring_event_executions',1);
INSERT INTO migrations VALUES(82,'2025_09_27_073240_remove_tenant_id_from_employee_monitoring_tables',1);
INSERT INTO migrations VALUES(83,'2025_09_27_073600_add_window_and_due_date_columns_to_employee_monitoring_event_executions',1);
INSERT INTO migrations VALUES(84,'2025_09_28_084915_rename_actual_date_to_planned_date_in_employee_monitoring_event_executions',1);
INSERT INTO migrations VALUES(85,'2025_09_28_085400_add_missing_columns_to_suspension_reasons_table',1);
INSERT INTO migrations VALUES(86,'2025_09_28_085557_update_employee_suspensions_schema',1);
INSERT INTO migrations VALUES(87,'2025_09_28_085930_add_incident_reference_to_employee_suspensions',1);
INSERT INTO migrations VALUES(88,'2025_09_28_090653_remove_suspension_type_from_employee_suspensions',1);
INSERT INTO migrations VALUES(89,'2025_09_28_091113_create_suspension_action_plan_tasks_table',1);
INSERT INTO migrations VALUES(90,'2025_09_28_091144_create_suspension_workflow_steps_table',1);
INSERT INTO migrations VALUES(91,'2025_09_28_091631_create_action_plan_task_types_table',1);
INSERT INTO migrations VALUES(92,'2025_09_28_091651_update_suspension_action_plan_tasks_add_task_type_reference',1);
INSERT INTO migrations VALUES(93,'2025_09_28_184839_add_additional_certificate_section_to_qualification_types_table',1);
INSERT INTO migrations VALUES(94,'2025_09_28_185238_add_jru_number_to_employees_table',1);
INSERT INTO migrations VALUES(95,'2025_09_28_185641_remove_tenant_id_from_qualification_types_table',1);
INSERT INTO migrations VALUES(96,'2025_09_28_190635_create_additional_certificates_table',1);
INSERT INTO migrations VALUES(97,'2025_09_28_190837_create_additional_certificate_language_skills_table',1);
INSERT INTO migrations VALUES(98,'2025_09_28_191011_create_additional_certificate_qualifications_table',1);
INSERT INTO migrations VALUES(99,'2025_09_28_191901_add_unique_constraint_to_additional_certificates_table',1);
INSERT INTO migrations VALUES(100,'2025_09_29_060940_add_passport_photo_to_employees_table',1);
INSERT INTO migrations VALUES(101,'2025_10_05_082352_create_employee_action_plans_table',1);
INSERT INTO migrations VALUES(102,'2025_10_05_082413_rename_suspension_action_plan_tasks_to_employee_action_plan_tasks',1);
INSERT INTO migrations VALUES(103,'2025_10_05_082946_rename_action_plan_task_types_to_employee_action_plan_task_types',1);
INSERT INTO migrations VALUES(104,'2025_10_05_084210_move_jru_number_from_employees_to_driving_licenses',1);
INSERT INTO migrations VALUES(105,'2025_10_05_085714_add_sync_fields_to_employee_monitoring_event_executions_table',1);
INSERT INTO migrations VALUES(106,'2025_10_05_085802_add_criteria_type_support_to_monitoring_event_criteria_results',1);
INSERT INTO migrations VALUES(107,'2025_10_05_163734_add_text_templates_to_monitoring_events_table',1);
INSERT INTO migrations VALUES(108,'2025_10_11_164114_make_email_nullable_in_employees_table',1);
INSERT INTO migrations VALUES(109,'2025_10_11_164630_make_phone_nullable_in_employees_table',1);
INSERT INTO migrations VALUES(110,'2025_10_11_164817_make_address_fields_nullable_in_employees_table',1);
INSERT INTO migrations VALUES(111,'2025_10_11_164956_make_examining_doctor_nullable_in_medical_examinations_table',1);
INSERT INTO migrations VALUES(112,'2025_10_11_171431_make_issuing_authority_nullable_in_driving_licenses_table',1);
INSERT INTO migrations VALUES(113,'2025_10_12_103935_fix_supervisor_id_type_in_employees_table',1);
INSERT INTO migrations VALUES(114,'2025_10_12_132311_add_in_progress_status_to_additional_certificates_table',1);
INSERT INTO migrations VALUES(115,'2025_10_12_154219_add_address_fields_to_operational_divisions_table',1);
INSERT INTO migrations VALUES(116,'2025_10_12_200000_create_nationalities_enumeration_table',1);
INSERT INTO migrations VALUES(117,'2025_10_12_220000_add_all_nationalities',1);
INSERT INTO migrations VALUES(118,'2025_10_16_143348_add_columns_to_design_themes_table',1);
INSERT INTO migrations VALUES(119,'2025_10_16_192128_create_system_settings_table',1);
INSERT INTO migrations VALUES(120,'2025_10_23_193544_add_two_factor_columns_to_users_table',1);
INSERT INTO migrations VALUES(121,'2025_10_23_195207_add_employee_id_to_users_table',1);
INSERT INTO migrations VALUES(122,'2025_10_24_061953_add_signature_to_users_table',1);
INSERT INTO migrations VALUES(123,'2025_10_24_062014_create_authority_report_settings_table',1);
INSERT INTO migrations VALUES(124,'2025_10_24_062031_create_authority_reports_table',1);
INSERT INTO migrations VALUES(125,'2025_10_24_062115_add_send_authority_email_to_monitoring_event_types',1);
INSERT INTO migrations VALUES(126,'2025_10_24_094604_create_personal_access_tokens_table',1);
INSERT INTO migrations VALUES(127,'2025_10_24_094826_create_api_keys_table',1);
INSERT INTO migrations VALUES(128,'2025_10_24_094922_create_api_request_logs_table',1);
INSERT INTO migrations VALUES(129,'2025_10_24_095142_create_sync_queue_table',1);
INSERT INTO migrations VALUES(130,'2025_10_24_213935_create_onboarding_tokens_table',1);
INSERT INTO migrations VALUES(131,'2025_10_24_213955_add_device_binding_to_personal_access_tokens',1);
INSERT INTO migrations VALUES(132,'2025_10_25_173308_remove_tenant_id_from_users_table',1);
INSERT INTO migrations VALUES(133,'2025_11_02_183310_remove_tenant_id_from_authority_report_settings_table',1);
INSERT INTO migrations VALUES(134,'2025_11_04_181341_remove_all_tenant_id_columns_from_tenant_database',1);
INSERT INTO migrations VALUES(135,'2025_11_04_190605_add_pdf_template_fields_to_authority_report_settings_table',1);
INSERT INTO migrations VALUES(136,'2025_11_07_175641_add_contact_person_fields_to_authority_report_settings_table',1);
INSERT INTO migrations VALUES(137,'2025_11_09_100000_create_employee_field_requirements_table',1);
INSERT INTO migrations VALUES(138,'2025_11_12_191150_fix_employee_action_plan_tasks_sort_order',1);
INSERT INTO migrations VALUES(139,'2025_11_14_192403_add_allocated_status_to_employee_monitoring_event_executions_table',1);
INSERT INTO migrations VALUES(140,'2025_11_15_102011_create_api_keys_table',1);
INSERT INTO migrations VALUES(141,'2025_11_15_102312_update_api_keys_table_for_module_based_access',1);
INSERT INTO migrations VALUES(142,'2025_11_16_073301_create_function_monitoring_event_type_permissions_table',1);
INSERT INTO migrations VALUES(143,'2025_11_23_095516_make_employee_number_nullable_in_employees_table',1);
INSERT INTO migrations VALUES(144,'2025_12_14_141850_add_icon_to_monitoring_event_types_table',1);
INSERT INTO migrations VALUES(145,'2026_01_14_100001_create_training_content_types_table',1);
INSERT INTO migrations VALUES(146,'2026_01_14_100002_create_training_routes_and_locations_table',1);
INSERT INTO migrations VALUES(147,'2026_01_14_100003_create_training_assignments_table',1);
INSERT INTO migrations VALUES(148,'2026_01_14_100004_create_training_learning_records_table',1);
INSERT INTO migrations VALUES(149,'2026_01_14_100005_create_training_feedback_forms_table',1);
INSERT INTO migrations VALUES(150,'2026_01_14_100006_create_training_manager_function_assignments_table',1);
INSERT INTO migrations VALUES(151,'2026_01_15_100001_create_exam_types_table',1);
INSERT INTO migrations VALUES(152,'2026_01_15_100002_create_exam_forms_table',1);
INSERT INTO migrations VALUES(153,'2026_01_15_100003_create_exam_certificates_infrastructure_table',1);
INSERT INTO migrations VALUES(154,'2026_01_15_100004_create_exam_registrations_table',1);
INSERT INTO migrations VALUES(155,'2026_01_15_100005_create_exam_sessions_table',1);
INSERT INTO migrations VALUES(156,'2026_01_15_100006_create_exam_assessments_table',1);
INSERT INTO migrations VALUES(157,'2026_01_15_100007_create_exam_certificates_table',1);
INSERT INTO migrations VALUES(158,'2026_01_18_000001_change_json_to_jsonb_columns',1);
INSERT INTO migrations VALUES(159,'2026_01_18_000002_fix_missing_columns_and_softdeletes',1);
INSERT INTO migrations VALUES(160,'2026_01_18_100001_add_details_to_training_learning_records',1);
INSERT INTO migrations VALUES(161,'2026_01_18_100002_add_minimum_duration_to_training_content_types',1);
INSERT INTO migrations VALUES(162,'2026_01_18_100003_add_alternative_ratio_to_training_content_types',1);
INSERT INTO migrations VALUES(163,'2026_01_18_120001_create_exam_assessment_form_competencies_table',1);
INSERT INTO migrations VALUES(164,'2026_01_18_120002_remove_unnecessary_columns_from_exam_assessment_form_competencies',1);
INSERT INTO migrations VALUES(165,'2026_01_25_100001_create_infrastructure_base_tables',1);
INSERT INTO migrations VALUES(166,'2026_01_25_100002_create_infrastructure_attributes_tables',1);
INSERT INTO migrations VALUES(167,'2026_01_25_100003_create_infrastructure_access_and_restrictions_tables',1);
INSERT INTO migrations VALUES(168,'2026_01_25_100004_seed_default_element_types',1);
INSERT INTO migrations VALUES(169,'2026_01_25_100005_seed_default_element_type_attributes',1);
INSERT INTO migrations VALUES(170,'2026_01_25_100006_add_notes_to_user_line_assignments',1);
INSERT INTO migrations VALUES(171,'2026_01_25_100007_update_infrastructure_for_external_elements',1);
INSERT INTO migrations VALUES(172,'2026_01_26_100001_add_complete_railml_attributes',1);
INSERT INTO migrations VALUES(173,'2026_01_26_100002_add_transition_and_vertical_curve_types',1);
INSERT INTO migrations VALUES(174,'2026_01_26_100003_add_vzg_and_timetable_flags_to_element_types',1);
INSERT INTO migrations VALUES(175,'2026_01_26_100004_add_schematic_visualization_fields',1);
INSERT INTO migrations VALUES(176,'2026_01_26_100005_create_symbol_library_table',1);
INSERT INTO migrations VALUES(177,'2026_02_02_045110_make_inf_elements_code_name_nullable',1);
INSERT INTO migrations VALUES(178,'2026_02_04_110617_add_map_visibility_fields_to_inf_element_types',1);
INSERT INTO migrations VALUES(179,'2026_02_08_180000_change_speed_restriction_validity_to_datetime',1);
INSERT INTO migrations VALUES(180,'2026_02_08_190000_add_is_signaled_to_speed_restrictions',1);
INSERT INTO migrations VALUES(181,'2026_02_09_070000_make_speed_restriction_km_nullable',1);
INSERT INTO migrations VALUES(182,'2026_02_12_100001_create_inspection_management_tables',1);
INSERT INTO migrations VALUES(183,'2026_02_12_120000_move_interval_months_to_inspection_events',1);
INSERT INTO migrations VALUES(184,'2026_02_13_100000_add_zlm_text_to_train_path_stops',1);
INSERT INTO migrations VALUES(185,'2026_02_13_100001_add_window_fields_to_inspection_tables',1);
INSERT INTO migrations VALUES(186,'2026_02_13_110000_create_inf_defect_severity_types_table',1);
INSERT INTO migrations VALUES(187,'2026_02_13_200001_create_timetable_management_tables',1);
INSERT INTO migrations VALUES(188,'2026_02_13_200002_add_timetable_flags_to_inf_elements',1);
INSERT INTO migrations VALUES(189,'2026_02_13_200002_create_inf_timetable_stop_defaults',1);
INSERT INTO migrations VALUES(190,'2026_02_13_200003_create_inf_train_path_day_variations_table',1);
INSERT INTO migrations VALUES(191,'2026_02_13_210000_create_email_logs_table',1);
INSERT INTO migrations VALUES(192,'2026_02_25_212529_create_inf_train_path_umlaeufe',1);
INSERT INTO migrations VALUES(193,'2026_02_28_100000_add_user_notes_to_inf_defects',1);
INSERT INTO migrations VALUES(194,'2026_02_28_100000_create_zlb_configurations_table',1);
INSERT INTO migrations VALUES(195,'2026_02_28_100001_create_zlb_station_configs_table',1);
INSERT INTO migrations VALUES(196,'2026_02_28_100002_create_zlb_books_table',1);
INSERT INTO migrations VALUES(197,'2026_02_28_100003_create_zlb_entries_table',1);
INSERT INTO migrations VALUES(198,'2026_02_28_100004_create_zlb_entry_messages_table',1);
INSERT INTO migrations VALUES(199,'2026_02_28_100005_create_zlb_entry_ril408_table',1);
INSERT INTO migrations VALUES(200,'2026_02_28_100006_create_zlb_remarks_table',1);
INSERT INTO migrations VALUES(201,'2026_02_28_100007_create_zlb_section_locks_table',1);
INSERT INTO migrations VALUES(202,'2026_02_28_100008_create_zlb_section_lock_logs_table',1);
INSERT INTO migrations VALUES(203,'2026_02_28_100010_create_zlb_telephone_books_table',1);
INSERT INTO migrations VALUES(204,'2026_02_28_100011_create_zlb_telephone_entries_table',1);
INSERT INTO migrations VALUES(205,'2026_02_28_100012_create_zlb_telephone_entry_logs_table',1);
INSERT INTO migrations VALUES(206,'2026_02_28_100013_add_track_code_to_zlb_entry_messages',1);
INSERT INTO migrations VALUES(207,'2026_02_28_100014_add_zmb_code_to_inf_zuglaufmeldung_types_table',1);
INSERT INTO migrations VALUES(208,'2026_02_28_110000_add_glm_section_fields_to_inf_defects',1);
INSERT INTO migrations VALUES(209,'2026_03_01_000002_create_zlb_station_location_messages_table',1);
INSERT INTO migrations VALUES(210,'2026_03_01_100000_add_route_to_zlb_entries',1);
INSERT INTO migrations VALUES(211,'2026_03_02_100001_change_zlb_entry_messages_type_to_string',1);
INSERT INTO migrations VALUES(212,'2026_03_06_074606_add_is_station_release_to_inf_zuglaufmeldung_types',1);
INSERT INTO migrations VALUES(213,'2026_03_10_000001_create_inf_level_crossing_buvne_tables',1);
INSERT INTO migrations VALUES(214,'2026_03_10_000002_migrate_road_type_technical_security_to_element_attributes',1);
INSERT INTO migrations VALUES(215,'2026_03_10_000003_add_braking_table_to_inf_level_crossings',1);
INSERT INTO migrations VALUES(216,'2026_03_10_000004_add_crossing_angle_to_inf_level_crossings',1);
INSERT INTO migrations VALUES(217,'2026_03_18_000001_add_bue4_positions_to_inf_level_crossing_sight_results',1);
INSERT INTO migrations VALUES(218,'2026_03_20_000001_add_schematic_label_rotated_to_inf_element_types',1);
INSERT INTO migrations VALUES(219,'2026_03_20_000002_add_lf7_speeds_to_inf_level_crossing_sight_results',1);
INSERT INTO migrations VALUES(220,'2026_05_11_100000_create_audit_logs_table',1);
INSERT INTO migrations VALUES(221,'2026_05_14_100000_create_inf_inspection_checklists',1);
INSERT INTO migrations VALUES(222,'2026_05_14_200001_add_reservail_sync_fields',1);
INSERT INTO migrations VALUES(223,'2026_05_17_000001_migrate_train_path_order_statuses',1);
INSERT INTO migrations VALUES(224,'2026_05_17_000002_add_is_processed_to_inf_train_paths',1);
INSERT INTO migrations VALUES(225,'2026_05_19_201157_fix_json_to_jsonb_in_inspection_tables',1);
INSERT INTO migrations VALUES(226,'2026_05_20_000001_drop_tenant_id_from_zlb_configurations',1);
INSERT INTO migrations VALUES(227,'2026_05_20_000002_drop_tenant_id_from_zlb_and_inf_tables',1);
INSERT INTO migrations VALUES(228,'2026_06_05_000001_restore_tenant_id_to_users_table',1);
INSERT INTO migrations VALUES(229,'2026_06_05_000002_add_tenant_id_to_employees_table',1);
INSERT INTO migrations VALUES(230,'2026_06_20_100001_create_inf_vehicle_types_table',1);
INSERT INTO migrations VALUES(231,'2026_07_09_000001_create_settings_table',1);
INSERT INTO migrations VALUES(232,'2026_07_09_000002_create_installed_modules_table',1);
INSERT INTO migrations VALUES(233,'2026_07_09_120000_remove_tenant_id_from_onboarding_tokens_table',1);
INSERT INTO migrations VALUES(234,'2026_07_09_120100_remove_tenant_id_from_authority_reports_table',1);
INSERT INTO migrations VALUES(235,'2026_07_09_120200_remove_tenant_id_from_suspension_reasons_table',1);
INSERT INTO migrations VALUES(236,'2026_07_09_120300_remove_tenant_id_from_employee_function_assignments_table',1);
INSERT INTO migrations VALUES(237,'2026_07_09_120400_remove_tenant_id_from_monitoring_event_types_table',1);
INSERT INTO migrations VALUES(238,'2026_07_09_120500_remove_tenant_id_from_monitoring_event_criteria_results_table',1);
INSERT INTO migrations VALUES(239,'2026_07_09_120600_remove_required_repetitions_from_deployment_location_route_requirements',1);
INSERT INTO migrations VALUES(240,'2026_07_09_120700_nest_learning_requirements_under_route_requirements',1);
INSERT INTO migrations VALUES(241,'2026_07_09_120800_create_training_route_location_default_learning_requirements',1);
INSERT INTO migrations VALUES(242,'2026_07_10_100001_add_mobile_training_fields',1);
INSERT INTO migrations VALUES(243,'2026_07_10_100002_split_route_location_item_completion_by_direction',1);
INSERT INTO migrations VALUES(244,'2026_07_10_120000_add_name_de_to_personnel_lookup_tables',1);
INSERT INTO migrations VALUES(245,'2026_07_10_120001_add_name_de_to_training_exam_lookup_tables',1);
INSERT INTO migrations VALUES(246,'2026_07_10_120002_add_name_de_to_inspection_lookup_tables',1);
INSERT INTO migrations VALUES(247,'2026_07_13_000001_add_imprint_text_to_settings_table',1);
INSERT INTO migrations VALUES(248,'2026_07_14_090000_drop_cashier_columns_from_users_table',1);
INSERT INTO migrations VALUES(249,'2026_08_05_215218_drop_unused_two_factor_columns_from_users_table',1);
INSERT INTO migrations VALUES(250,'2026_08_10_120000_widen_api_keys_key_prefix_column',1);
INSERT INTO migrations VALUES(251,'2026_08_10_130000_add_travel_time_calculation_method_to_inf_lines_table',1);
INSERT INTO migrations VALUES(252,'2026_08_11_100000_drop_schluesselumlauf_tables_and_column',1);
INSERT INTO migrations VALUES(253,'2026_08_11_120000_drop_glm_tables_and_column',1);
INSERT INTO migrations VALUES(254,'2026_08_11_130000_drop_zlb_command_tables',1);
