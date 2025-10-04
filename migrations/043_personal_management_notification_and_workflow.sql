-- Personal Management Module - Notification and Workflow Extensions
-- This migration creates comprehensive notification, workflow, and automation tables
-- Table comments indicate this is for Personal Management module

SET client_min_messages = WARNING;
SET search_path TO railml_personal_management, public;

-- ============================================================================
-- NOTIFICATION SYSTEM
-- ============================================================================

-- Notification templates
CREATE TABLE notification_templates (
    id BIGSERIAL PRIMARY KEY,
    notification_type_id INTEGER NOT NULL REFERENCES notification_types(id) ON DELETE CASCADE,
    template_name VARCHAR(200) NOT NULL,
    template_subject_en VARCHAR(500),
    template_subject_de VARCHAR(500),
    template_body_en TEXT NOT NULL,
    template_body_de TEXT,
    -- Template variables documentation
    available_variables JSONB, -- List of available template variables
    -- Channel configuration
    is_email_template BOOLEAN DEFAULT TRUE,
    is_in_app_template BOOLEAN DEFAULT TRUE,
    is_sms_template BOOLEAN DEFAULT FALSE,
    -- Status and versioning
    is_active BOOLEAN DEFAULT TRUE,
    version_number INTEGER DEFAULT 1,
    created_by_employee_id BIGINT REFERENCES employees(id),
    approved_by_employee_id BIGINT REFERENCES employees(id),
    approved_at TIMESTAMP,
    -- Metadata
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE notification_templates IS 'Personal Management: Notification templates with multilingual support and versioning';

-- Notification queue for outbound notifications
CREATE TABLE notification_queue (
    id BIGSERIAL PRIMARY KEY,
    notification_type_id INTEGER NOT NULL REFERENCES notification_types(id),
    notification_template_id BIGINT REFERENCES notification_templates(id),
    -- Recipients
    recipient_employee_id BIGINT REFERENCES employees(id),
    recipient_email VARCHAR(255),
    recipient_phone VARCHAR(50),
    -- Message content
    subject VARCHAR(500),
    message_body TEXT NOT NULL,
    -- Delivery channels
    send_email BOOLEAN DEFAULT FALSE,
    send_in_app BOOLEAN DEFAULT TRUE,
    send_sms BOOLEAN DEFAULT FALSE,
    -- Scheduling
    scheduled_for TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    -- Status tracking
    status VARCHAR(50) DEFAULT 'PENDING', -- PENDING, SENT, DELIVERED, FAILED, CANCELLED
    attempts INTEGER DEFAULT 0,
    max_attempts INTEGER DEFAULT 3,
    last_attempt_at TIMESTAMP,
    delivered_at TIMESTAMP,
    failed_reason TEXT,
    -- Context data
    context_type VARCHAR(50), -- 'EMPLOYEE', 'INCIDENT', 'EXAMINATION', 'SUSPENSION', 'ACTION_PLAN'
    context_id BIGINT,
    context_data JSONB, -- Template variables and additional context
    -- Priority
    priority_level INTEGER DEFAULT 3, -- 1 (highest) to 5 (lowest)
    -- Metadata
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE notification_queue IS 'Personal Management: Notification queue for email, in-app, and SMS notifications';

-- In-app notifications for users
CREATE TABLE in_app_notifications (
    id BIGSERIAL PRIMARY KEY,
    employee_id BIGINT NOT NULL REFERENCES employees(id) ON DELETE CASCADE,
    notification_type_id INTEGER NOT NULL REFERENCES notification_types(id),
    -- Message content
    title VARCHAR(500) NOT NULL,
    message TEXT NOT NULL,
    -- Context and actions
    context_type VARCHAR(50), -- 'EMPLOYEE', 'INCIDENT', 'EXAMINATION', 'SUSPENSION', 'ACTION_PLAN'
    context_id BIGINT,
    action_url VARCHAR(500), -- URL for action button
    action_label_en VARCHAR(100),
    action_label_de VARCHAR(100),
    -- Status and interaction
    is_read BOOLEAN DEFAULT FALSE,
    is_important BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP,
    expires_at TIMESTAMP,
    -- Priority and categorization
    priority_level INTEGER DEFAULT 3,
    category VARCHAR(50), -- 'INFO', 'WARNING', 'ERROR', 'SUCCESS'
    -- Metadata
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE in_app_notifications IS 'Personal Management: In-app notifications for users with read status and actions';

-- ============================================================================
-- WORKFLOW AUTOMATION RULES
-- ============================================================================

-- Automation rules for triggering actions
CREATE TABLE automation_rules (
    id BIGSERIAL PRIMARY KEY,
    rule_name_en VARCHAR(200) NOT NULL,
    rule_name_de VARCHAR(200),
    description_en TEXT,
    description_de TEXT,
    -- Trigger configuration
    trigger_type VARCHAR(50) NOT NULL, -- 'SCHEDULE', 'EVENT', 'CONDITION', 'MANUAL'
    trigger_event VARCHAR(100), -- What event triggers this rule
    trigger_conditions JSONB, -- Conditions that must be met
    -- Timing configuration
    schedule_cron VARCHAR(100), -- Cron expression for scheduled rules
    delay_minutes INTEGER DEFAULT 0, -- Delay before execution
    -- Actions to perform
    action_type VARCHAR(50) NOT NULL, -- 'NOTIFICATION', 'SUSPENSION', 'ACTION_PLAN', 'EXAMINATION'
    action_config JSONB NOT NULL, -- Configuration for the action
    -- Status and control
    is_active BOOLEAN DEFAULT TRUE,
    last_executed_at TIMESTAMP,
    next_execution_at TIMESTAMP,
    execution_count INTEGER DEFAULT 0,
    failure_count INTEGER DEFAULT 0,
    max_failures INTEGER DEFAULT 5,
    -- Administrative
    created_by_employee_id BIGINT REFERENCES employees(id),
    approved_by_employee_id BIGINT REFERENCES employees(id),
    -- Metadata
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE automation_rules IS 'Personal Management: Automation rules for triggering notifications, suspensions, and other actions';

-- Automation execution log
CREATE TABLE automation_executions (
    id BIGSERIAL PRIMARY KEY,
    automation_rule_id BIGINT NOT NULL REFERENCES automation_rules(id) ON DELETE CASCADE,
    executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- Execution context
    trigger_context JSONB, -- What triggered this execution
    execution_duration_ms INTEGER,
    -- Results
    status VARCHAR(50) NOT NULL, -- 'SUCCESS', 'FAILED', 'PARTIAL'
    actions_performed INTEGER DEFAULT 0,
    actions_failed INTEGER DEFAULT 0,
    result_summary TEXT,
    error_message TEXT,
    -- Affected records
    affected_employees JSONB, -- Array of employee IDs affected
    affected_records JSONB, -- Other affected record references
    -- Metadata
    additional_attributes JSONB
);

COMMENT ON TABLE automation_executions IS 'Personal Management: Log of automation rule executions with results and affected records';

-- ============================================================================
-- EMAIL AND NOTIFICATION TRACKING
-- ============================================================================

-- Email delivery tracking
CREATE TABLE email_delivery_log (
    id BIGSERIAL PRIMARY KEY,
    notification_queue_id BIGINT REFERENCES notification_queue(id),
    recipient_email VARCHAR(255) NOT NULL,
    subject VARCHAR(500) NOT NULL,
    -- Delivery tracking
    sent_at TIMESTAMP,
    delivered_at TIMESTAMP,
    opened_at TIMESTAMP,
    clicked_at TIMESTAMP,
    bounced_at TIMESTAMP,
    complained_at TIMESTAMP,
    -- Provider tracking
    message_id VARCHAR(200), -- Provider message ID
    provider_response TEXT,
    bounce_reason TEXT,
    complaint_reason TEXT,
    -- Status
    delivery_status VARCHAR(50) DEFAULT 'PENDING', -- PENDING, SENT, DELIVERED, OPENED, CLICKED, BOUNCED, COMPLAINED
    -- Metadata
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE email_delivery_log IS 'Personal Management: Email delivery tracking with provider integration';

-- ============================================================================
-- DEADLINE AND REMINDER SYSTEM
-- ============================================================================

-- Deadline tracking for various entities
CREATE TABLE deadline_tracking (
    id BIGSERIAL PRIMARY KEY,
    -- What entity has the deadline
    entity_type VARCHAR(50) NOT NULL, -- 'MEDICAL_EXAM', 'COMPETENCY', 'CERTIFICATE', 'ACTION_PLAN', 'MONITORING'
    entity_id BIGINT NOT NULL,
    employee_id BIGINT REFERENCES employees(id),
    -- Deadline information
    deadline_date DATE NOT NULL,
    deadline_type VARCHAR(50) NOT NULL, -- 'EXPIRY', 'COMPLETION', 'RENEWAL', 'REVIEW'
    description_en VARCHAR(500),
    description_de VARCHAR(500),
    -- Warning configuration
    warning_days_before JSONB, -- Array of days before deadline to send warnings [30, 14, 7, 1]
    warnings_sent JSONB, -- Array of dates when warnings were sent
    -- Status
    is_overdue BOOLEAN DEFAULT FALSE,
    is_completed BOOLEAN DEFAULT FALSE,
    completed_at TIMESTAMP,
    grace_period_days INTEGER DEFAULT 0,
    -- Escalation
    escalation_employee_id BIGINT REFERENCES employees(id),
    escalated_at TIMESTAMP,
    escalation_reason_en TEXT,
    escalation_reason_de TEXT,
    -- Metadata
    additional_attributes JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

COMMENT ON TABLE deadline_tracking IS 'Personal Management: Comprehensive deadline tracking with warnings and escalation';

-- ============================================================================
-- WORKFLOW STATES AND APPROVALS
-- ============================================================================

-- Workflow states for entities requiring approval
CREATE TABLE workflow_states (
    id BIGSERIAL PRIMARY KEY,
    entity_type VARCHAR(50) NOT NULL, -- 'ACTION_PLAN', 'SUSPENSION', 'INCIDENT', 'AUTOMATION_RULE'
    entity_id BIGINT NOT NULL,
    -- Workflow configuration
    workflow_type VARCHAR(50) NOT NULL, -- 'SIMPLE_APPROVAL', 'MULTI_STAGE', 'PARALLEL', 'SEQUENTIAL'
    current_stage INTEGER DEFAULT 1,
    total_stages INTEGER NOT NULL,
    -- Status tracking
    status VARCHAR(50) DEFAULT 'DRAFT', -- DRAFT, PENDING_APPROVAL, APPROVED, REJECTED, CANCELLED
    -- Approval tracking
    submitted_by_employee_id BIGINT REFERENCES employees(id),
    submitted_at TIMESTAMP,
    approved_by_employee_id BIGINT REFERENCES employees(id),
    approved_at TIMESTAMP,
    rejected_by_employee_id BIGINT REFERENCES employees(id),
    rejected_at TIMESTAMP,
    rejection_reason_en TEXT,
    rejection_reason_de TEXT,
    -- Metadata
    workflow_data JSONB, -- Additional workflow configuration and state
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(entity_type, entity_id)
);

COMMENT ON TABLE workflow_states IS 'Personal Management: Workflow states for entities requiring approval processes';

-- Workflow approval steps
CREATE TABLE workflow_approval_steps (
    id BIGSERIAL PRIMARY KEY,
    workflow_state_id BIGINT NOT NULL REFERENCES workflow_states(id) ON DELETE CASCADE,
    step_number INTEGER NOT NULL,
    step_name_en VARCHAR(200) NOT NULL,
    step_name_de VARCHAR(200),
    -- Approval requirements
    required_role VARCHAR(100),
    required_employee_id BIGINT REFERENCES employees(id),
    approval_type VARCHAR(50) DEFAULT 'SINGLE', -- 'SINGLE', 'ANY_OF_MULTIPLE', 'ALL_OF_MULTIPLE'
    required_approvers JSONB, -- Array of employee IDs or roles
    -- Status
    status VARCHAR(50) DEFAULT 'PENDING', -- PENDING, APPROVED, REJECTED, SKIPPED
    -- Approval details
    approved_by_employee_id BIGINT REFERENCES employees(id),
    approved_at TIMESTAMP,
    rejection_reason_en TEXT,
    rejection_reason_de TEXT,
    -- Notifications
    notification_sent BOOLEAN DEFAULT FALSE,
    reminder_sent BOOLEAN DEFAULT FALSE,
    -- Metadata
    step_data JSONB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(workflow_state_id, step_number)
);

COMMENT ON TABLE workflow_approval_steps IS 'Personal Management: Individual approval steps within workflows';

-- ============================================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================================

-- Notification templates indexes
CREATE INDEX idx_notification_templates_type ON notification_templates(notification_type_id);
CREATE INDEX idx_notification_templates_active ON notification_templates(is_active) WHERE is_active = TRUE;
CREATE INDEX idx_notification_templates_version ON notification_templates(notification_type_id, version_number);

-- Notification queue indexes
CREATE INDEX idx_notification_queue_status ON notification_queue(status);
CREATE INDEX idx_notification_queue_scheduled ON notification_queue(scheduled_for);
CREATE INDEX idx_notification_queue_recipient ON notification_queue(recipient_employee_id);
CREATE INDEX idx_notification_queue_context ON notification_queue(context_type, context_id);
CREATE INDEX idx_notification_queue_priority ON notification_queue(priority_level, scheduled_for);
CREATE INDEX idx_notification_queue_pending ON notification_queue(status, scheduled_for) WHERE status = 'PENDING';

-- In-app notifications indexes
CREATE INDEX idx_in_app_notifications_employee ON in_app_notifications(employee_id);
CREATE INDEX idx_in_app_notifications_unread ON in_app_notifications(employee_id, is_read, created_at) WHERE is_read = FALSE;
CREATE INDEX idx_in_app_notifications_important ON in_app_notifications(employee_id, is_important) WHERE is_important = TRUE;
CREATE INDEX idx_in_app_notifications_context ON in_app_notifications(context_type, context_id);

-- Automation rules indexes
CREATE INDEX idx_automation_rules_active ON automation_rules(is_active) WHERE is_active = TRUE;
CREATE INDEX idx_automation_rules_trigger ON automation_rules(trigger_type, trigger_event);
CREATE INDEX idx_automation_rules_next_execution ON automation_rules(next_execution_at) WHERE is_active = TRUE;

-- Automation executions indexes
CREATE INDEX idx_automation_executions_rule ON automation_executions(automation_rule_id);
CREATE INDEX idx_automation_executions_date ON automation_executions(executed_at);
CREATE INDEX idx_automation_executions_status ON automation_executions(status);

-- Email delivery log indexes
CREATE INDEX idx_email_delivery_log_queue ON email_delivery_log(notification_queue_id);
CREATE INDEX idx_email_delivery_log_email ON email_delivery_log(recipient_email);
CREATE INDEX idx_email_delivery_log_status ON email_delivery_log(delivery_status);
CREATE INDEX idx_email_delivery_log_sent ON email_delivery_log(sent_at);

-- Deadline tracking indexes
CREATE INDEX idx_deadline_tracking_entity ON deadline_tracking(entity_type, entity_id);
CREATE INDEX idx_deadline_tracking_employee ON deadline_tracking(employee_id);
CREATE INDEX idx_deadline_tracking_deadline ON deadline_tracking(deadline_date);
CREATE INDEX idx_deadline_tracking_overdue ON deadline_tracking(is_overdue, deadline_date) WHERE is_overdue = TRUE;
CREATE INDEX idx_deadline_tracking_upcoming ON deadline_tracking(deadline_date, is_completed) WHERE is_completed = FALSE;

-- Workflow states indexes
CREATE INDEX idx_workflow_states_entity ON workflow_states(entity_type, entity_id);
CREATE INDEX idx_workflow_states_status ON workflow_states(status);
CREATE INDEX idx_workflow_states_pending ON workflow_states(status) WHERE status = 'PENDING_APPROVAL';

-- Workflow approval steps indexes
CREATE INDEX idx_workflow_approval_steps_workflow ON workflow_approval_steps(workflow_state_id);
CREATE INDEX idx_workflow_approval_steps_pending ON workflow_approval_steps(status) WHERE status = 'PENDING';
CREATE INDEX idx_workflow_approval_steps_employee ON workflow_approval_steps(required_employee_id);

-- ============================================================================
-- TRIGGERS FOR UPDATED_AT
-- ============================================================================

CREATE TRIGGER update_notification_templates_updated_at BEFORE UPDATE ON notification_templates FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_notification_queue_updated_at BEFORE UPDATE ON notification_queue FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_automation_rules_updated_at BEFORE UPDATE ON automation_rules FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_deadline_tracking_updated_at BEFORE UPDATE ON deadline_tracking FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_workflow_states_updated_at BEFORE UPDATE ON workflow_states FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_workflow_approval_steps_updated_at BEFORE UPDATE ON workflow_approval_steps FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- ============================================================================
-- FUNCTIONS FOR DEADLINE MANAGEMENT
-- ============================================================================

-- Function to check for upcoming deadlines and create notifications
CREATE OR REPLACE FUNCTION check_upcoming_deadlines()
RETURNS INTEGER AS $$
DECLARE
    deadline_record RECORD;
    warning_day INTEGER;
    notification_sent BOOLEAN;
    notifications_created INTEGER := 0;
BEGIN
    FOR deadline_record IN
        SELECT * FROM deadline_tracking
        WHERE is_completed = FALSE
        AND deadline_date >= CURRENT_DATE
        AND deadline_date <= CURRENT_DATE + INTERVAL '60 days'
    LOOP
        -- Check each warning day
        FOR warning_day IN SELECT jsonb_array_elements_text(deadline_record.warning_days_before)::INTEGER
        LOOP
            -- Check if we should send warning for this day
            IF CURRENT_DATE = deadline_record.deadline_date - INTERVAL '1 day' * warning_day THEN
                -- Check if warning already sent
                notification_sent := FALSE;
                IF deadline_record.warnings_sent IS NOT NULL THEN
                    SELECT TRUE INTO notification_sent
                    FROM jsonb_array_elements_text(deadline_record.warnings_sent) AS sent_date
                    WHERE sent_date::DATE = CURRENT_DATE;
                END IF;

                IF NOT notification_sent THEN
                    -- Create notification
                    INSERT INTO notification_queue (
                        notification_type_id,
                        recipient_employee_id,
                        subject,
                        message_body,
                        context_type,
                        context_id,
                        context_data,
                        priority_level
                    ) VALUES (
                        (SELECT id FROM notification_types WHERE code = 'DEADLINE_WARNING'),
                        deadline_record.employee_id,
                        'Deadline Warning - ' || COALESCE(deadline_record.description_en, 'Upcoming Deadline'),
                        'You have an upcoming deadline on ' || deadline_record.deadline_date || ': ' ||
                        COALESCE(deadline_record.description_en, 'Please complete the required action.'),
                        deadline_record.entity_type,
                        deadline_record.entity_id,
                        jsonb_build_object(
                            'deadline_date', deadline_record.deadline_date,
                            'days_remaining', warning_day,
                            'deadline_type', deadline_record.deadline_type
                        ),
                        CASE WHEN warning_day <= 3 THEN 1 ELSE 2 END
                    );

                    -- Update warnings_sent
                    UPDATE deadline_tracking
                    SET warnings_sent = COALESCE(warnings_sent, '[]'::jsonb) || to_jsonb(CURRENT_DATE::TEXT)
                    WHERE id = deadline_record.id;

                    notifications_created := notifications_created + 1;
                END IF;
            END IF;
        END LOOP;

        -- Mark as overdue if past deadline
        IF deadline_record.deadline_date < CURRENT_DATE AND NOT deadline_record.is_overdue THEN
            UPDATE deadline_tracking
            SET is_overdue = TRUE
            WHERE id = deadline_record.id;
        END IF;
    END LOOP;

    RETURN notifications_created;
END;
$$ LANGUAGE plpgsql;

COMMENT ON FUNCTION check_upcoming_deadlines() IS 'Function to check for upcoming deadlines and create appropriate notifications';

-- Reset search path
SET search_path TO public;