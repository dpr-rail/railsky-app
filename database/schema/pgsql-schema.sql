--
-- PostgreSQL database dump
--

\restrict ZcB6GlbpgIBds1PbBOIk7aOpjnWrXIv9Gg8MVxba1BfzLNJe6nSLrZceW2eiQqh

-- Dumped from database version 16.14 (Ubuntu 16.14-0ubuntu0.24.04.1)
-- Dumped by pg_dump version 16.14 (Ubuntu 16.14-0ubuntu0.24.04.1)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: absences; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.absences (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    type character varying(255) NOT NULL,
    start_date date NOT NULL,
    end_date date NOT NULL,
    half_day_start boolean DEFAULT false NOT NULL,
    half_day_end boolean DEFAULT false NOT NULL,
    days numeric(5,2) NOT NULL,
    reason text,
    certificate_number character varying(255),
    document_path character varying(255),
    status character varying(255) NOT NULL,
    approved_by bigint,
    approved_at timestamp(0) without time zone,
    rejection_reason text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT absences_status_check CHECK (((status)::text = ANY (ARRAY[('requested'::character varying)::text, ('approved'::character varying)::text, ('rejected'::character varying)::text, ('cancelled'::character varying)::text]))),
    CONSTRAINT absences_type_check CHECK (((type)::text = ANY (ARRAY[('vacation'::character varying)::text, ('sick'::character varying)::text, ('sick_child'::character varying)::text, ('special_leave'::character varying)::text, ('unpaid_leave'::character varying)::text, ('maternity'::character varying)::text, ('paternity'::character varying)::text, ('training'::character varying)::text, ('business_trip'::character varying)::text, ('home_office'::character varying)::text])))
);


--
-- Name: absences_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.absences_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: absences_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.absences_id_seq OWNED BY public.absences.id;


--
-- Name: employee_action_plan_task_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_action_plan_task_types (
    id bigint NOT NULL,
    code character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    name_de character varying(255),
    description text,
    description_de text,
    category character varying(255),
    default_verification_criteria json,
    default_estimated_hours integer,
    requires_approval_by_default boolean DEFAULT false NOT NULL,
    responsible_role character varying(255),
    is_active boolean DEFAULT true NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: action_plan_task_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.action_plan_task_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: action_plan_task_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.action_plan_task_types_id_seq OWNED BY public.employee_action_plan_task_types.id;


--
-- Name: additional_certificate_language_skills; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.additional_certificate_language_skills (
    id bigint NOT NULL,
    additional_certificate_id bigint NOT NULL,
    language_skill_id bigint NOT NULL,
    level character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: additional_certificate_language_skills_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.additional_certificate_language_skills_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: additional_certificate_language_skills_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.additional_certificate_language_skills_id_seq OWNED BY public.additional_certificate_language_skills.id;


--
-- Name: additional_certificate_qualifications; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.additional_certificate_qualifications (
    id bigint NOT NULL,
    additional_certificate_id bigint NOT NULL,
    employee_qualification_id bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: additional_certificate_qualifications_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.additional_certificate_qualifications_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: additional_certificate_qualifications_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.additional_certificate_qualifications_id_seq OWNED BY public.additional_certificate_qualifications.id;


--
-- Name: additional_certificates; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.additional_certificates (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    certificate_number character varying(255),
    issue_date date NOT NULL,
    expiry_date date,
    issuing_authority character varying(255),
    has_class_a boolean DEFAULT false NOT NULL,
    class_b_type character varying(255),
    language_skills json,
    additional_information text,
    restrictions text,
    status character varying(255) DEFAULT 'valid'::character varying NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT additional_certificates_class_b_type_check CHECK (((class_b_type)::text = ANY (ARRAY[('B'::character varying)::text, ('B1'::character varying)::text, ('B2'::character varying)::text]))),
    CONSTRAINT additional_certificates_status_check CHECK (((status)::text = ANY (ARRAY[('in_progress'::character varying)::text, ('valid'::character varying)::text, ('expiring'::character varying)::text, ('expired'::character varying)::text, ('suspended'::character varying)::text, ('revoked'::character varying)::text])))
);


--
-- Name: additional_certificates_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.additional_certificates_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: additional_certificates_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.additional_certificates_id_seq OWNED BY public.additional_certificates.id;


--
-- Name: api_keys; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.api_keys (
    id bigint NOT NULL,
    tenant_id bigint NOT NULL,
    created_by_user_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    key_hash character varying(255) NOT NULL,
    key_prefix character varying(12) NOT NULL,
    allowed_modules json NOT NULL,
    permissions json,
    ip_whitelist json,
    rate_limit integer DEFAULT 1000 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    last_used_at timestamp(0) without time zone,
    expires_at timestamp(0) without time zone,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: COLUMN api_keys.name; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.api_keys.name IS 'Descriptive name for the API key';


--
-- Name: COLUMN api_keys.key_hash; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.api_keys.key_hash IS 'Hashed API key (bcrypt)';


--
-- Name: COLUMN api_keys.key_prefix; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.api_keys.key_prefix IS 'First 12 chars for display/search';


--
-- Name: COLUMN api_keys.allowed_modules; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.api_keys.allowed_modules IS 'Array of module codes this key can access: ["personnel_management", "infrastructure_management"]';


--
-- Name: COLUMN api_keys.permissions; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.api_keys.permissions IS 'Specific API permissions: ["read", "write", "delete"]';


--
-- Name: COLUMN api_keys.ip_whitelist; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.api_keys.ip_whitelist IS 'Array of allowed IP addresses/ranges';


--
-- Name: COLUMN api_keys.rate_limit; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.api_keys.rate_limit IS 'Requests per hour';


--
-- Name: api_keys_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.api_keys_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: api_keys_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.api_keys_id_seq OWNED BY public.api_keys.id;


--
-- Name: api_request_logs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.api_request_logs (
    id bigint NOT NULL,
    user_id bigint,
    api_key_id bigint,
    method character varying(10) NOT NULL,
    endpoint character varying(255) NOT NULL,
    ip_address character varying(45) NOT NULL,
    status_code integer NOT NULL,
    response_time_ms integer,
    user_agent text,
    request_payload text,
    response_payload text,
    error_message text,
    created_at timestamp(0) without time zone NOT NULL
);


--
-- Name: api_request_logs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.api_request_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: api_request_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.api_request_logs_id_seq OWNED BY public.api_request_logs.id;


--
-- Name: audit_logs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.audit_logs (
    id bigint NOT NULL,
    tenant_id bigint,
    user_id bigint,
    user_email character varying(255),
    user_name character varying(255),
    ip_address character varying(45),
    user_agent character varying(255),
    event character varying(255) NOT NULL,
    auditable_type character varying(255) NOT NULL,
    auditable_id bigint,
    auditable_label character varying(255),
    old_values json,
    new_values json,
    changed_fields json,
    tags character varying(255),
    url character varying(255),
    http_method character varying(10),
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: audit_logs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.audit_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: audit_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.audit_logs_id_seq OWNED BY public.audit_logs.id;


--
-- Name: authority_report_settings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.authority_report_settings (
    id bigint NOT NULL,
    authority_email character varying(255) NOT NULL,
    competence_check_interval_months integer DEFAULT 36 NOT NULL,
    retention_period_years integer DEFAULT 10 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    employment_declaration_template character varying(255),
    competence_check_template character varying(255),
    certificate_proof_template character varying(255),
    employment_declaration_field_mapping json,
    competence_check_field_mapping json,
    certificate_proof_field_mapping json,
    contact_person_first_name character varying(100),
    contact_person_last_name character varying(100),
    contact_person_phone character varying(50),
    contact_person_mobile character varying(50),
    contact_person_fax character varying(50),
    contact_person_email character varying(255)
);


--
-- Name: TABLE authority_report_settings; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.authority_report_settings IS 'Tenant-specific settings for authority reporting system';


--
-- Name: COLUMN authority_report_settings.employment_declaration_template; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.authority_report_settings.employment_declaration_template IS 'Path to PDF template with AcroForms for employment start/end declaration';


--
-- Name: COLUMN authority_report_settings.competence_check_template; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.authority_report_settings.competence_check_template IS 'Path to PDF template with AcroForms for competence check declaration';


--
-- Name: COLUMN authority_report_settings.certificate_proof_template; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.authority_report_settings.certificate_proof_template IS 'Path to PDF template with AcroForms for certificate proof';


--
-- Name: COLUMN authority_report_settings.employment_declaration_field_mapping; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.authority_report_settings.employment_declaration_field_mapping IS 'AcroForm field names mapped to data placeholders';


--
-- Name: COLUMN authority_report_settings.competence_check_field_mapping; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.authority_report_settings.competence_check_field_mapping IS 'AcroForm field names mapped to data placeholders';


--
-- Name: COLUMN authority_report_settings.certificate_proof_field_mapping; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.authority_report_settings.certificate_proof_field_mapping IS 'AcroForm field names mapped to data placeholders';


--
-- Name: authority_report_settings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.authority_report_settings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: authority_report_settings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.authority_report_settings_id_seq OWNED BY public.authority_report_settings.id;


--
-- Name: authority_reports; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.authority_reports (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    additional_certificate_id bigint,
    employee_function_assignment_id bigint,
    employee_monitoring_event_execution_id bigint,
    report_type character varying(50) NOT NULL,
    status character varying(50) DEFAULT 'draft'::character varying NOT NULL,
    thread_id character varying(255),
    parent_id bigint,
    direction character varying(20) DEFAULT 'outgoing'::character varying NOT NULL,
    subject text,
    body text,
    pdf_path character varying(500),
    signature_user_id bigint,
    timeline_data json,
    attachments json,
    email_to character varying(255),
    email_from character varying(255),
    sent_at timestamp(0) without time zone,
    sent_by_user_id bigint,
    error_message text,
    retry_count integer DEFAULT 0 NOT NULL,
    last_retry_at timestamp(0) without time zone,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT authority_reports_direction_check CHECK (((direction)::text = ANY (ARRAY[('outgoing'::character varying)::text, ('incoming'::character varying)::text]))),
    CONSTRAINT authority_reports_report_type_check CHECK (((report_type)::text = ANY (ARRAY[('employment_start'::character varying)::text, ('employment_end'::character varying)::text, ('competence_check'::character varying)::text, ('informal_correspondence'::character varying)::text]))),
    CONSTRAINT authority_reports_status_check CHECK (((status)::text = ANY (ARRAY[('draft'::character varying)::text, ('pending_review'::character varying)::text, ('queued'::character varying)::text, ('sent'::character varying)::text, ('failed'::character varying)::text])))
);


--
-- Name: TABLE authority_reports; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.authority_reports IS 'Authority reports for railway personnel management (employment notifications and correspondence)';


--
-- Name: authority_reports_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.authority_reports_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: authority_reports_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.authority_reports_id_seq OWNED BY public.authority_reports.id;


--
-- Name: cache; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cache (
    key character varying(255) NOT NULL,
    value text NOT NULL,
    expiration integer NOT NULL
);


--
-- Name: cache_locks; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cache_locks (
    key character varying(255) NOT NULL,
    owner character varying(255) NOT NULL,
    expiration integer NOT NULL
);


--
-- Name: deployment_location_route_requirements; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.deployment_location_route_requirements (
    id bigint NOT NULL,
    deployment_location_id bigint NOT NULL,
    training_route_id bigint,
    training_location_id bigint,
    professional_experience_type_id bigint NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: TABLE deployment_location_route_requirements; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.deployment_location_route_requirements IS 'Required route/location knowledge for deployment locations (Personnel)';


--
-- Name: deployment_location_route_requirements_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.deployment_location_route_requirements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: deployment_location_route_requirements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.deployment_location_route_requirements_id_seq OWNED BY public.deployment_location_route_requirements.id;


--
-- Name: deployment_locations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.deployment_locations (
    id bigint NOT NULL,
    operational_division_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(50) NOT NULL,
    description text,
    address character varying(255),
    postal_code character varying(10),
    city character varying(255),
    country character varying(2) DEFAULT 'DE'::character varying NOT NULL,
    latitude numeric(10,8),
    longitude numeric(11,8),
    supervisor_id bigint,
    is_active boolean DEFAULT true NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: deployment_locations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.deployment_locations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: deployment_locations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.deployment_locations_id_seq OWNED BY public.deployment_locations.id;


--
-- Name: design_themes; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.design_themes (
    id bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    name character varying(255) NOT NULL,
    description text,
    theme_type character varying(50) DEFAULT 'light'::character varying NOT NULL,
    primary_color character varying(7),
    secondary_color character varying(7),
    accent_color character varying(7),
    background_color character varying(7),
    text_color character varying(7),
    sidebar_color character varying(7),
    header_color character varying(7),
    logo_path character varying(255),
    favicon_path character varying(255),
    custom_css text,
    is_active boolean DEFAULT true NOT NULL,
    is_default boolean DEFAULT false NOT NULL
);


--
-- Name: design_themes_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.design_themes_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: design_themes_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.design_themes_id_seq OWNED BY public.design_themes.id;


--
-- Name: document_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.document_types (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    name_de character varying(255) NOT NULL,
    description text,
    category character varying(255) NOT NULL,
    is_required boolean DEFAULT false NOT NULL,
    retention_years integer,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT document_types_category_check CHECK (((category)::text = ANY (ARRAY[('contract'::character varying)::text, ('personal'::character varying)::text, ('qualification'::character varying)::text, ('medical'::character varying)::text, ('other'::character varying)::text])))
);


--
-- Name: document_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.document_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: document_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.document_types_id_seq OWNED BY public.document_types.id;


--
-- Name: driving_licenses; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.driving_licenses (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    license_number character varying(255) NOT NULL,
    classes json,
    issue_date date NOT NULL,
    expiry_date date NOT NULL,
    issuing_authority character varying(255),
    adr_license boolean DEFAULT false NOT NULL,
    adr_expiry_date date,
    document_path character varying(255),
    status character varying(255) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    jru_number character varying(6),
    CONSTRAINT driving_licenses_status_check CHECK (((status)::text = ANY (ARRAY[('valid'::character varying)::text, ('expiring'::character varying)::text, ('expired'::character varying)::text, ('suspended'::character varying)::text, ('revoked'::character varying)::text])))
);


--
-- Name: driving_licenses_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.driving_licenses_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: driving_licenses_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.driving_licenses_id_seq OWNED BY public.driving_licenses.id;


--
-- Name: duty_roster_entries; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.duty_roster_entries (
    id bigint NOT NULL,
    duty_roster_id bigint NOT NULL,
    employee_id bigint NOT NULL,
    shift_model_id bigint,
    date date NOT NULL,
    start_time time(0) without time zone NOT NULL,
    end_time time(0) without time zone NOT NULL,
    planned_hours numeric(5,2) NOT NULL,
    "position" character varying(255),
    location character varying(255),
    status character varying(255) NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT duty_roster_entries_status_check CHECK (((status)::text = ANY (ARRAY[('scheduled'::character varying)::text, ('confirmed'::character varying)::text, ('started'::character varying)::text, ('completed'::character varying)::text, ('cancelled'::character varying)::text])))
);


--
-- Name: duty_roster_entries_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.duty_roster_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: duty_roster_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.duty_roster_entries_id_seq OWNED BY public.duty_roster_entries.id;


--
-- Name: duty_rosters; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.duty_rosters (
    id bigint NOT NULL,
    operating_unit_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    valid_from date NOT NULL,
    valid_to date NOT NULL,
    status character varying(255) NOT NULL,
    created_by bigint,
    approved_by bigint,
    approved_at timestamp(0) without time zone,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT duty_rosters_status_check CHECK (((status)::text = ANY (ARRAY[('draft'::character varying)::text, ('published'::character varying)::text, ('approved'::character varying)::text, ('archived'::character varying)::text])))
);


--
-- Name: duty_rosters_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.duty_rosters_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: duty_rosters_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.duty_rosters_id_seq OWNED BY public.duty_rosters.id;


--
-- Name: email_logs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.email_logs (
    id bigint NOT NULL,
    mailable_type character varying(255),
    subject character varying(255) NOT NULL,
    recipient_email character varying(255) NOT NULL,
    recipient_name character varying(255),
    related_type character varying(255),
    related_id bigint,
    body_preview text,
    attachment_names jsonb,
    status character varying(255) DEFAULT 'sent'::character varying NOT NULL,
    error_message text,
    sent_by_id bigint,
    sent_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT email_logs_status_check CHECK (((status)::text = ANY (ARRAY[('sent'::character varying)::text, ('failed'::character varying)::text])))
);


--
-- Name: email_logs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.email_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: email_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.email_logs_id_seq OWNED BY public.email_logs.id;


--
-- Name: employee_action_plan_tasks; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_action_plan_tasks (
    id bigint NOT NULL,
    employee_action_plan_id bigint NOT NULL,
    title character varying(255) NOT NULL,
    description text,
    task_type character varying(255),
    priority character varying(255) DEFAULT 'medium'::character varying NOT NULL,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    assigned_to_employee_id bigint,
    responsible_department_id bigint,
    supervisor_employee_id bigint,
    due_date date,
    start_date date,
    completed_date date,
    estimated_hours integer,
    actual_hours integer,
    requires_approval boolean DEFAULT false NOT NULL,
    approval_status character varying(255) DEFAULT 'not_required'::character varying NOT NULL,
    approved_by_employee_id bigint,
    approved_at timestamp(0) without time zone,
    approval_notes text,
    progress_percentage integer DEFAULT 0 NOT NULL,
    completion_notes text,
    attachments json,
    verification_criteria json,
    is_verified boolean DEFAULT false NOT NULL,
    verified_by_employee_id bigint,
    verified_at timestamp(0) without time zone,
    sort_order integer DEFAULT 0 NOT NULL,
    dependencies json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    action_plan_task_type_id bigint
);


--
-- Name: employee_action_plans; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_action_plans (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    employee_suspension_id bigint,
    title character varying(255) NOT NULL,
    description text,
    deadline date,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    total_tasks integer DEFAULT 0 NOT NULL,
    completed_tasks integer DEFAULT 0 NOT NULL,
    created_by_employee_id bigint,
    notes text,
    metadata json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT employee_action_plans_status_check CHECK (((status)::text = ANY (ARRAY[('pending'::character varying)::text, ('in_progress'::character varying)::text, ('completed'::character varying)::text, ('failed'::character varying)::text, ('cancelled'::character varying)::text])))
);


--
-- Name: TABLE employee_action_plans; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.employee_action_plans IS 'Personnel Management - Employee Action Plans for performance improvement or compliance';


--
-- Name: COLUMN employee_action_plans.deadline; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.employee_action_plans.deadline IS 'Deadline for completing tasks (only if not from suspension)';


--
-- Name: employee_action_plans_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_action_plans_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_action_plans_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_action_plans_id_seq OWNED BY public.employee_action_plans.id;


--
-- Name: employee_division_assignments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_division_assignments (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    operational_division_id bigint NOT NULL,
    deployment_location_id bigint,
    supervisor_id bigint,
    role character varying(255),
    fte numeric(3,2) DEFAULT '1'::numeric NOT NULL,
    start_date date NOT NULL,
    end_date date,
    is_primary boolean DEFAULT false NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: employee_division_assignments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_division_assignments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_division_assignments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_division_assignments_id_seq OWNED BY public.employee_division_assignments.id;


--
-- Name: employee_documents; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_documents (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    document_type_id bigint NOT NULL,
    title character varying(255) NOT NULL,
    description text,
    file_path character varying(255) NOT NULL,
    file_name character varying(255) NOT NULL,
    file_size character varying(255) NOT NULL,
    mime_type character varying(255) NOT NULL,
    document_date date,
    expiry_date date,
    status character varying(255) NOT NULL,
    is_confidential boolean DEFAULT false NOT NULL,
    uploaded_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT employee_documents_status_check CHECK (((status)::text = ANY (ARRAY[('valid'::character varying)::text, ('expired'::character varying)::text, ('archived'::character varying)::text])))
);


--
-- Name: employee_documents_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_documents_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_documents_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_documents_id_seq OWNED BY public.employee_documents.id;


--
-- Name: employee_field_requirements; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_field_requirements (
    id bigint NOT NULL,
    employee_function_id bigint,
    field_name character varying(255) NOT NULL,
    requirement_level character varying(255) DEFAULT 'optional'::character varying NOT NULL,
    display_order integer DEFAULT 0 NOT NULL,
    description text,
    validation_rules json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT employee_field_requirements_requirement_level_check CHECK (((requirement_level)::text = ANY (ARRAY[('hidden'::character varying)::text, ('optional'::character varying)::text, ('required'::character varying)::text])))
);


--
-- Name: employee_field_requirements_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_field_requirements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_field_requirements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_field_requirements_id_seq OWNED BY public.employee_field_requirements.id;


--
-- Name: employee_function_assignments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_function_assignments (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    employee_function_id bigint NOT NULL,
    assigned_at date NOT NULL,
    valid_until date,
    is_primary boolean DEFAULT false NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    operational_division_id bigint
);


--
-- Name: employee_function_assignments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_function_assignments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_function_assignments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_function_assignments_id_seq OWNED BY public.employee_function_assignments.id;


--
-- Name: employee_functions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_functions (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(255) NOT NULL,
    description text,
    required_qualifications json,
    competencies json,
    requires_medical_exam boolean DEFAULT false NOT NULL,
    required_medical_exam_types json,
    is_safety_critical boolean DEFAULT false NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    is_driver_function boolean DEFAULT false NOT NULL,
    name_de character varying(255),
    description_de text
);


--
-- Name: employee_functions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_functions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_functions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_functions_id_seq OWNED BY public.employee_functions.id;


--
-- Name: employee_hierarchies; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_hierarchies (
    id bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: employee_hierarchies_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_hierarchies_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_hierarchies_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_hierarchies_id_seq OWNED BY public.employee_hierarchies.id;


--
-- Name: employee_monitoring_event_executions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_monitoring_event_executions (
    id bigint NOT NULL,
    employee_monitoring_id bigint NOT NULL,
    monitoring_event_id bigint NOT NULL,
    executed_at timestamp(0) without time zone,
    executor_employee_id bigint,
    location character varying(255),
    status character varying(50) DEFAULT 'allocated'::character varying NOT NULL,
    overall_score numeric(5,2),
    observations text,
    recommendations text,
    follow_up_actions json,
    attachments json,
    is_critical boolean DEFAULT false NOT NULL,
    requires_follow_up boolean DEFAULT false NOT NULL,
    follow_up_date date,
    notes text,
    completed_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    planned_date timestamp(0) without time zone,
    event_type character varying(255),
    name character varying(255),
    score numeric(5,1),
    due_date date,
    window_start_date date,
    window_end_date date,
    occurrence_number integer DEFAULT 1 NOT NULL,
    offline_id uuid,
    synced_at timestamp(0) without time zone,
    last_modified_at timestamp(0) without time zone,
    is_synced boolean DEFAULT true NOT NULL,
    CONSTRAINT employee_monitoring_event_executions_status_check CHECK (((status)::text = ANY (ARRAY[('allocated'::character varying)::text, ('scheduled'::character varying)::text, ('in_progress'::character varying)::text, ('completed'::character varying)::text, ('cancelled'::character varying)::text])))
);


--
-- Name: COLUMN employee_monitoring_event_executions.occurrence_number; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.employee_monitoring_event_executions.occurrence_number IS 'For recurring events: 1st, 2nd, 3rd occurrence etc.';


--
-- Name: COLUMN employee_monitoring_event_executions.offline_id; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.employee_monitoring_event_executions.offline_id IS 'UUID for offline-created records';


--
-- Name: COLUMN employee_monitoring_event_executions.synced_at; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.employee_monitoring_event_executions.synced_at IS 'Last successful sync timestamp';


--
-- Name: COLUMN employee_monitoring_event_executions.last_modified_at; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.employee_monitoring_event_executions.last_modified_at IS 'Last modification timestamp for conflict detection';


--
-- Name: COLUMN employee_monitoring_event_executions.is_synced; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.employee_monitoring_event_executions.is_synced IS 'Whether record is synced with server';


--
-- Name: employee_monitoring_event_executions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_monitoring_event_executions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_monitoring_event_executions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_monitoring_event_executions_id_seq OWNED BY public.employee_monitoring_event_executions.id;


--
-- Name: employee_monitorings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_monitorings (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    monitoring_type character varying(255) NOT NULL,
    start_date date NOT NULL,
    end_date date,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    monitoring_cycle_id bigint,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    supervisor_employee_id bigint,
    assessment_criteria json,
    performance_score numeric(5,2),
    strengths text,
    weaknesses text,
    improvement_areas text,
    action_plan text,
    follow_up_required boolean DEFAULT false NOT NULL,
    follow_up_date date,
    notes text,
    attachments json,
    completed_at timestamp(0) without time zone,
    completed_by_employee_id bigint,
    CONSTRAINT employee_monitorings_status_check CHECK (((status)::text = ANY (ARRAY[('pending'::character varying)::text, ('active'::character varying)::text, ('completed'::character varying)::text, ('cancelled'::character varying)::text])))
);


--
-- Name: employee_monitorings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_monitorings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_monitorings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_monitorings_id_seq OWNED BY public.employee_monitorings.id;


--
-- Name: employee_notes; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_notes (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    subject character varying(255) NOT NULL,
    content text NOT NULL,
    type character varying(255) NOT NULL,
    visibility character varying(255) NOT NULL,
    is_confidential boolean DEFAULT false NOT NULL,
    created_by bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT employee_notes_type_check CHECK (((type)::text = ANY (ARRAY[('general'::character varying)::text, ('performance'::character varying)::text, ('disciplinary'::character varying)::text, ('medical'::character varying)::text, ('private'::character varying)::text]))),
    CONSTRAINT employee_notes_visibility_check CHECK (((visibility)::text = ANY (ARRAY[('public'::character varying)::text, ('hr_only'::character varying)::text, ('management_only'::character varying)::text])))
);


--
-- Name: employee_notes_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_notes_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_notes_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_notes_id_seq OWNED BY public.employee_notes.id;


--
-- Name: employee_qualifications; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_qualifications (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    certificate_number character varying(255),
    issue_date date NOT NULL,
    expiry_date date,
    issuing_authority character varying(255),
    status character varying(255) NOT NULL,
    last_refresher_date date,
    next_refresher_date date,
    document_path character varying(255),
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    competency_type_id bigint,
    CONSTRAINT employee_qualifications_status_check CHECK (((status)::text = ANY (ARRAY[('valid'::character varying)::text, ('expiring'::character varying)::text, ('expired'::character varying)::text, ('suspended'::character varying)::text, ('revoked'::character varying)::text])))
);


--
-- Name: employee_qualifications_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_qualifications_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_qualifications_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_qualifications_id_seq OWNED BY public.employee_qualifications.id;


--
-- Name: employee_safety_instructions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_safety_instructions (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    safety_instruction_id bigint NOT NULL,
    instruction_date date NOT NULL,
    next_instruction_date date NOT NULL,
    instructor_name character varying(255) NOT NULL,
    format character varying(255) NOT NULL,
    passed boolean DEFAULT true NOT NULL,
    notes text,
    certificate_path character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT employee_safety_instructions_format_check CHECK (((format)::text = ANY (ARRAY[('in_person'::character varying)::text, ('online'::character varying)::text, ('written'::character varying)::text, ('practical'::character varying)::text])))
);


--
-- Name: employee_safety_instructions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_safety_instructions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_safety_instructions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_safety_instructions_id_seq OWNED BY public.employee_safety_instructions.id;


--
-- Name: employee_suspensions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_suspensions (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    start_date date NOT NULL,
    end_date date,
    description text,
    internal_notes text,
    created_by bigint NOT NULL,
    approved_by bigint,
    approved_at date,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    suspension_reason_id bigint,
    suspended_by_employee_id bigint,
    lifted_by_employee_id bigint,
    decision_authority character varying(255),
    suspension_order_number character varying(255),
    severity_level character varying(255),
    underlying_incident character varying(255),
    action_plan text,
    conditions_for_reinstatement text,
    review_date date,
    appeal_period_end date,
    document_references json,
    notes text,
    lifted_date timestamp(0) without time zone,
    lift_reason text,
    incident_type character varying(255),
    incident_id bigint,
    CONSTRAINT employee_suspensions_status_check CHECK (((status)::text = ANY (ARRAY[('pending'::character varying)::text, ('active'::character varying)::text, ('completed'::character varying)::text, ('cancelled'::character varying)::text])))
);


--
-- Name: employee_suspensions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_suspensions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_suspensions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_suspensions_id_seq OWNED BY public.employee_suspensions.id;


--
-- Name: employee_trainings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employee_trainings (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    training_course_id bigint NOT NULL,
    training_date date NOT NULL,
    expiry_date date,
    status character varying(255) NOT NULL,
    score numeric(5,2),
    passed boolean,
    certificate_number character varying(255),
    trainer character varying(255),
    location character varying(255),
    cost numeric(10,2),
    feedback text,
    certificate_path character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT employee_trainings_status_check CHECK (((status)::text = ANY (ARRAY[('registered'::character varying)::text, ('in_progress'::character varying)::text, ('completed'::character varying)::text, ('failed'::character varying)::text, ('cancelled'::character varying)::text])))
);


--
-- Name: employee_trainings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employee_trainings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employee_trainings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employee_trainings_id_seq OWNED BY public.employee_trainings.id;


--
-- Name: employees; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.employees (
    id bigint NOT NULL,
    user_id bigint,
    operational_division_id bigint NOT NULL,
    employee_number character varying(255),
    first_name character varying(255) NOT NULL,
    last_name character varying(255) NOT NULL,
    title character varying(255),
    birth_date date,
    birth_place character varying(255),
    gender character varying(255),
    email character varying(255),
    phone character varying(50),
    mobile character varying(255),
    emergency_contact character varying(255),
    emergency_phone character varying(255),
    street character varying(255),
    house_number character varying(255),
    postal_code character varying(255),
    city character varying(255),
    country character varying(255) DEFAULT 'Germany'::character varying,
    entry_date date,
    exit_date date,
    employment_type character varying(255),
    contract_type character varying(255),
    contract_end_date date,
    weekly_hours numeric(5,2),
    vacation_days integer,
    department character varying(255),
    "position" character varying(255),
    supervisor_id bigint,
    bank_name character varying(255),
    iban character varying(255),
    bic character varying(255),
    social_security_number character varying(255),
    tax_id character varying(255),
    tax_class character varying(255),
    health_insurance character varying(255),
    pension_insurance_number character varying(255),
    status character varying(255),
    notes text,
    metadata json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    deployment_location_id bigint,
    passport_photo character varying(255),
    nationality_code character varying(10),
    tenant_id bigint,
    CONSTRAINT employees_contract_type_check CHECK (((contract_type)::text = ANY (ARRAY[('permanent'::character varying)::text, ('temporary'::character varying)::text, ('freelance'::character varying)::text]))),
    CONSTRAINT employees_employment_type_check CHECK (((employment_type)::text = ANY (ARRAY[('full_time'::character varying)::text, ('part_time'::character varying)::text, ('mini_job'::character varying)::text, ('working_student'::character varying)::text, ('apprentice'::character varying)::text, ('intern'::character varying)::text]))),
    CONSTRAINT employees_gender_check CHECK (((gender)::text = ANY (ARRAY[('male'::character varying)::text, ('female'::character varying)::text, ('other'::character varying)::text]))),
    CONSTRAINT employees_status_check CHECK (((status)::text = ANY (ARRAY[('active'::character varying)::text, ('inactive'::character varying)::text, ('suspended'::character varying)::text, ('terminated'::character varying)::text])))
);


--
-- Name: employees_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.employees_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: employees_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.employees_id_seq OWNED BY public.employees.id;


--
-- Name: event_factors; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.event_factors (
    id bigint NOT NULL,
    csv_id character varying(255) NOT NULL,
    code character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    name_de character varying(255),
    definition text,
    definition_de text,
    type character varying(255) NOT NULL,
    broader character varying(255),
    top_concept_of character varying(255),
    color character varying(255) DEFAULT '#6B7280'::character varying NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: event_factors_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.event_factors_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: event_factors_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.event_factors_id_seq OWNED BY public.event_factors.id;


--
-- Name: event_statuses; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.event_statuses (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(255) NOT NULL,
    description text,
    color character varying(255) DEFAULT '#6B7280'::character varying NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    is_default boolean DEFAULT false NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    name_de character varying(255),
    description_de text
);


--
-- Name: event_statuses_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.event_statuses_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: event_statuses_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.event_statuses_id_seq OWNED BY public.event_statuses.id;


--
-- Name: event_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.event_types (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(255) NOT NULL,
    description text,
    color character varying(255) DEFAULT '#6B7280'::character varying NOT NULL,
    severity_level character varying(255) DEFAULT 'medium'::character varying NOT NULL,
    requires_investigation boolean DEFAULT false NOT NULL,
    auto_notify boolean DEFAULT false NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    name_de character varying(255),
    description_de text,
    category character varying(1),
    broader character varying(255),
    csv_id character varying(255)
);


--
-- Name: event_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.event_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: event_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.event_types_id_seq OWNED BY public.event_types.id;


--
-- Name: exam_assessment_approvals; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.exam_assessment_approvals (
    id bigint NOT NULL,
    exam_assessment_id bigint NOT NULL,
    approver_type character varying(255) NOT NULL,
    approver_employee_id bigint,
    approver_user_id bigint,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    comments text,
    approved_at timestamp(0) without time zone,
    approval_order integer NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT exam_assessment_approvals_approver_type_check CHECK (((approver_type)::text = ANY (ARRAY[('examiner'::character varying)::text, ('manager'::character varying)::text]))),
    CONSTRAINT exam_assessment_approvals_status_check CHECK (((status)::text = ANY (ARRAY[('pending'::character varying)::text, ('approved'::character varying)::text, ('rejected'::character varying)::text])))
);


--
-- Name: TABLE exam_assessment_approvals; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.exam_assessment_approvals IS 'Three-stage approval workflow for exam assessments (Personnel)';


--
-- Name: exam_assessment_approvals_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.exam_assessment_approvals_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: exam_assessment_approvals_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.exam_assessment_approvals_id_seq OWNED BY public.exam_assessment_approvals.id;


--
-- Name: exam_assessment_form_competencies; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.exam_assessment_form_competencies (
    id bigint NOT NULL,
    exam_assessment_form_id bigint NOT NULL,
    qualification_type_id bigint NOT NULL,
    schema_field_key character varying(255),
    assessment_criteria text,
    display_order integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: TABLE exam_assessment_form_competencies; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.exam_assessment_form_competencies IS 'Links exam assessment forms to competencies they assess (Personnel)';


--
-- Name: exam_assessment_form_competencies_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.exam_assessment_form_competencies_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: exam_assessment_form_competencies_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.exam_assessment_form_competencies_id_seq OWNED BY public.exam_assessment_form_competencies.id;


--
-- Name: exam_assessment_forms; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.exam_assessment_forms (
    id bigint NOT NULL,
    exam_type_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    schema jsonb NOT NULL,
    requires_all_examiners_approval boolean DEFAULT false NOT NULL,
    requires_manager_approval boolean DEFAULT true NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: TABLE exam_assessment_forms; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.exam_assessment_forms IS 'Assessment/Niederschrift forms for exam sessions (Personnel)';


--
-- Name: exam_assessment_forms_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.exam_assessment_forms_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: exam_assessment_forms_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.exam_assessment_forms_id_seq OWNED BY public.exam_assessment_forms.id;


--
-- Name: exam_assessments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.exam_assessments (
    id bigint NOT NULL,
    exam_session_id bigint NOT NULL,
    exam_assessment_form_id bigint NOT NULL,
    created_by_examiner_id bigint NOT NULL,
    assessment_data jsonb NOT NULL,
    uploaded_files jsonb,
    result character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    status character varying(255) DEFAULT 'draft'::character varying NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT exam_assessments_result_check CHECK (((result)::text = ANY (ARRAY[('passed'::character varying)::text, ('failed'::character varying)::text, ('pending'::character varying)::text]))),
    CONSTRAINT exam_assessments_status_check CHECK (((status)::text = ANY (ARRAY[('draft'::character varying)::text, ('submitted'::character varying)::text, ('pending_examiner_approval'::character varying)::text, ('pending_manager_approval'::character varying)::text, ('approved'::character varying)::text, ('rejected'::character varying)::text])))
);


--
-- Name: TABLE exam_assessments; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.exam_assessments IS 'Exam assessment/Niederschrift documents (Personnel)';


--
-- Name: exam_assessments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.exam_assessments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: exam_assessments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.exam_assessments_id_seq OWNED BY public.exam_assessments.id;


--
-- Name: exam_certificate_layouts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.exam_certificate_layouts (
    id bigint NOT NULL,
    exam_type_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    layout_config jsonb NOT NULL,
    header_html text,
    footer_html text,
    is_default boolean DEFAULT false NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    competency_display_config json
);


--
-- Name: TABLE exam_certificate_layouts; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.exam_certificate_layouts IS 'Certificate layout templates with competency display configuration (Personnel)';


--
-- Name: exam_certificate_layouts_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.exam_certificate_layouts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: exam_certificate_layouts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.exam_certificate_layouts_id_seq OWNED BY public.exam_certificate_layouts.id;


--
-- Name: exam_certificates; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.exam_certificates (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    exam_type_id bigint NOT NULL,
    exam_certificate_layout_id bigint,
    certificate_number character varying(255) NOT NULL,
    issue_date date NOT NULL,
    valid_until date,
    included_assessments jsonb NOT NULL,
    certificate_data jsonb NOT NULL,
    pdf_path text,
    issued_by_user_id bigint,
    status character varying(255) DEFAULT 'draft'::character varying NOT NULL,
    revocation_reason text,
    revoked_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT exam_certificates_status_check CHECK (((status)::text = ANY (ARRAY[('draft'::character varying)::text, ('issued'::character varying)::text, ('revoked'::character varying)::text])))
);


--
-- Name: TABLE exam_certificates; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.exam_certificates IS 'Exam certificates issued to candidates (Personnel)';


--
-- Name: exam_certificates_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.exam_certificates_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: exam_certificates_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.exam_certificates_id_seq OWNED BY public.exam_certificates.id;


--
-- Name: exam_eligibility_criteria; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.exam_eligibility_criteria (
    id bigint NOT NULL,
    exam_type_id bigint NOT NULL,
    exam_type_sequence_id bigint,
    criterion_type character varying(255) NOT NULL,
    training_content_type_id bigint,
    training_route_id bigint,
    training_location_id bigint,
    prerequisite_exam_type_id bigint,
    minimum_completions integer DEFAULT 1 NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    criterion_reference_id bigint,
    is_active boolean DEFAULT true NOT NULL
);


--
-- Name: TABLE exam_eligibility_criteria; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.exam_eligibility_criteria IS 'Eligibility criteria for exam registration (Personnel)';


--
-- Name: exam_eligibility_criteria_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.exam_eligibility_criteria_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: exam_eligibility_criteria_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.exam_eligibility_criteria_id_seq OWNED BY public.exam_eligibility_criteria.id;


--
-- Name: exam_registration_forms; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.exam_registration_forms (
    id bigint NOT NULL,
    exam_type_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    schema jsonb NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: TABLE exam_registration_forms; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.exam_registration_forms IS 'Registration forms for exam candidates (Personnel)';


--
-- Name: exam_registration_forms_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.exam_registration_forms_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: exam_registration_forms_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.exam_registration_forms_id_seq OWNED BY public.exam_registration_forms.id;


--
-- Name: exam_registrations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.exam_registrations (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    exam_type_id bigint NOT NULL,
    exam_type_sequence_id bigint NOT NULL,
    exam_registration_form_id bigint NOT NULL,
    form_responses jsonb NOT NULL,
    uploaded_files jsonb,
    status character varying(255) DEFAULT 'draft'::character varying NOT NULL,
    reviewed_by_user_id bigint,
    reviewed_at timestamp(0) without time zone,
    rejection_reason text,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT exam_registrations_status_check CHECK (((status)::text = ANY (ARRAY[('draft'::character varying)::text, ('submitted'::character varying)::text, ('approved'::character varying)::text, ('rejected'::character varying)::text, ('scheduled'::character varying)::text, ('completed'::character varying)::text])))
);


--
-- Name: TABLE exam_registrations; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.exam_registrations IS 'Exam registrations from candidates (Personnel)';


--
-- Name: exam_registrations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.exam_registrations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: exam_registrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.exam_registrations_id_seq OWNED BY public.exam_registrations.id;


--
-- Name: exam_session_examiners; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.exam_session_examiners (
    id bigint NOT NULL,
    exam_session_id bigint NOT NULL,
    examiner_employee_id bigint NOT NULL,
    role character varying(255) DEFAULT 'co_examiner'::character varying NOT NULL,
    has_conflict boolean DEFAULT false NOT NULL,
    conflict_notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT exam_session_examiners_role_check CHECK (((role)::text = ANY (ARRAY[('lead'::character varying)::text, ('co_examiner'::character varying)::text])))
);


--
-- Name: TABLE exam_session_examiners; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.exam_session_examiners IS 'Examiners assigned to exam sessions (Personnel)';


--
-- Name: exam_session_examiners_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.exam_session_examiners_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: exam_session_examiners_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.exam_session_examiners_id_seq OWNED BY public.exam_session_examiners.id;


--
-- Name: exam_sessions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.exam_sessions (
    id bigint NOT NULL,
    exam_registration_id bigint NOT NULL,
    exam_type_id bigint NOT NULL,
    scheduled_date timestamp(0) without time zone NOT NULL,
    location character varying(255),
    status character varying(255) DEFAULT 'scheduled'::character varying NOT NULL,
    notes text,
    created_by_user_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT exam_sessions_status_check CHECK (((status)::text = ANY (ARRAY[('scheduled'::character varying)::text, ('in_progress'::character varying)::text, ('completed'::character varying)::text, ('cancelled'::character varying)::text])))
);


--
-- Name: TABLE exam_sessions; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.exam_sessions IS 'Scheduled exam sessions with date and examiners (Personnel)';


--
-- Name: exam_sessions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.exam_sessions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: exam_sessions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.exam_sessions_id_seq OWNED BY public.exam_sessions.id;


--
-- Name: exam_type_sequences; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.exam_type_sequences (
    id bigint NOT NULL,
    exam_type_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(255) NOT NULL,
    sequence_order integer NOT NULL,
    prerequisite_sequence_id bigint,
    prerequisite_result character varying(255) DEFAULT 'any'::character varying NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    name_de character varying(255),
    CONSTRAINT exam_type_sequences_prerequisite_result_check CHECK (((prerequisite_result)::text = ANY (ARRAY[('passed'::character varying)::text, ('failed'::character varying)::text, ('any'::character varying)::text])))
);


--
-- Name: TABLE exam_type_sequences; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.exam_type_sequences IS 'Exam type sequences defining the progression (Personnel)';


--
-- Name: exam_type_sequences_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.exam_type_sequences_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: exam_type_sequences_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.exam_type_sequences_id_seq OWNED BY public.exam_type_sequences.id;


--
-- Name: exam_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.exam_types (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(255) NOT NULL,
    description text,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    name_de character varying(255),
    description_de text
);


--
-- Name: TABLE exam_types; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.exam_types IS 'Exam types for personnel exam organization (Personnel)';


--
-- Name: exam_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.exam_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: exam_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.exam_types_id_seq OWNED BY public.exam_types.id;


--
-- Name: failed_jobs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.failed_jobs (
    id bigint NOT NULL,
    uuid character varying(255) NOT NULL,
    connection text NOT NULL,
    queue text NOT NULL,
    payload text NOT NULL,
    exception text NOT NULL,
    failed_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.failed_jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.failed_jobs_id_seq OWNED BY public.failed_jobs.id;


--
-- Name: function_assignment_division_visibilities; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.function_assignment_division_visibilities (
    id bigint NOT NULL,
    employee_function_assignment_id bigint NOT NULL,
    operational_division_id bigint NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: function_assignment_division_visibilities_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.function_assignment_division_visibilities_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: function_assignment_division_visibilities_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.function_assignment_division_visibilities_id_seq OWNED BY public.function_assignment_division_visibilities.id;


--
-- Name: function_assignment_division_visibility; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.function_assignment_division_visibility (
    id bigint NOT NULL,
    employee_function_assignment_id bigint NOT NULL,
    operational_division_id bigint NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: function_assignment_division_visibility_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.function_assignment_division_visibility_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: function_assignment_division_visibility_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.function_assignment_division_visibility_id_seq OWNED BY public.function_assignment_division_visibility.id;


--
-- Name: function_monitoring_event_type_permissions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.function_monitoring_event_type_permissions (
    id bigint NOT NULL,
    employee_function_id bigint NOT NULL,
    monitoring_event_type_id bigint NOT NULL,
    can_view boolean DEFAULT true,
    can_execute boolean DEFAULT true,
    can_plan boolean DEFAULT false,
    can_plan_for_others boolean DEFAULT false,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: function_monitoring_event_type_permissions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.function_monitoring_event_type_permissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: function_monitoring_event_type_permissions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.function_monitoring_event_type_permissions_id_seq OWNED BY public.function_monitoring_event_type_permissions.id;


--
-- Name: inf_checklist_item_inspection_events; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_checklist_item_inspection_events (
    id bigint NOT NULL,
    checklist_item_id bigint NOT NULL,
    inspection_event_id bigint NOT NULL
);


--
-- Name: inf_checklist_item_inspection_events_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_checklist_item_inspection_events_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_checklist_item_inspection_events_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_checklist_item_inspection_events_id_seq OWNED BY public.inf_checklist_item_inspection_events.id;


--
-- Name: inf_defect_severity_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_defect_severity_types (
    id bigint NOT NULL,
    code character varying(50) NOT NULL,
    label character varying(255) NOT NULL,
    color character varying(30) DEFAULT 'gray'::character varying NOT NULL,
    sort_order smallint DEFAULT '0'::smallint NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: COLUMN inf_defect_severity_types.color; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_defect_severity_types.color IS 'Filament color: danger|warning|info|success|gray, or hex #rrggbb';


--
-- Name: inf_defect_severity_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_defect_severity_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_defect_severity_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_defect_severity_types_id_seq OWNED BY public.inf_defect_severity_types.id;


--
-- Name: inf_defects; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_defects (
    id bigint NOT NULL,
    element_id bigint,
    line_id bigint NOT NULL,
    inspection_execution_id bigint,
    code character varying(100),
    title character varying(255) NOT NULL,
    description text,
    km_location numeric(8,3),
    latitude numeric(10,7),
    longitude numeric(10,7),
    severity character varying(50) DEFAULT 'minor'::character varying NOT NULL,
    status character varying(50) DEFAULT 'open'::character varying NOT NULL,
    due_date date,
    reported_by_id bigint,
    assigned_to_id bigint,
    resolved_at timestamp(0) without time zone,
    resolved_by_id bigint,
    photos json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    user_notes text,
    sensor_code character varying(50),
    km_from numeric(10,3),
    km_to numeric(10,3),
    section_length_m numeric(10,1),
    value_min numeric(12,4),
    value_max numeric(12,4)
);


--
-- Name: COLUMN inf_defects.sensor_code; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_defects.sensor_code IS 'GLM sensor code that triggered this defect';


--
-- Name: COLUMN inf_defects.km_from; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_defects.km_from IS 'Start km of the violated section';


--
-- Name: COLUMN inf_defects.km_to; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_defects.km_to IS 'End km of the violated section';


--
-- Name: COLUMN inf_defects.section_length_m; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_defects.section_length_m IS 'Length of the violated section in metres';


--
-- Name: COLUMN inf_defects.value_min; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_defects.value_min IS 'Minimum sensor value across the entire section';


--
-- Name: COLUMN inf_defects.value_max; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_defects.value_max IS 'Maximum sensor value across the entire section';


--
-- Name: inf_defects_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_defects_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_defects_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_defects_id_seq OWNED BY public.inf_defects.id;


--
-- Name: inf_element_attribute_values; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_element_attribute_values (
    id bigint NOT NULL,
    element_id bigint NOT NULL,
    attribute_id bigint NOT NULL,
    value_string text,
    value_integer bigint,
    value_decimal numeric(20,6),
    value_boolean boolean,
    value_date date,
    value_datetime timestamp(0) without time zone,
    value_reference bigint,
    value_json jsonb,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: TABLE inf_element_attribute_values; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_element_attribute_values IS 'Attribute values for elements - EAV pattern (Infrastructure)';


--
-- Name: inf_element_attribute_values_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_element_attribute_values_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_element_attribute_values_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_element_attribute_values_id_seq OWNED BY public.inf_element_attribute_values.id;


--
-- Name: inf_element_type_attributes; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_element_type_attributes (
    id bigint NOT NULL,
    element_type_id bigint NOT NULL,
    attribute_code character varying(100) NOT NULL,
    label_de character varying(255) NOT NULL,
    label_en character varying(255),
    data_type character varying(50) NOT NULL,
    is_required boolean DEFAULT false NOT NULL,
    is_system_attribute boolean DEFAULT false NOT NULL,
    is_railml_attribute boolean DEFAULT false NOT NULL,
    railml_source character varying(255),
    default_value text,
    validation_rules jsonb,
    enum_options jsonb,
    reference_element_type_id bigint,
    decimal_places integer,
    display_order integer DEFAULT 0 NOT NULL,
    show_in_list boolean DEFAULT false NOT NULL,
    show_in_map_popup boolean DEFAULT false NOT NULL,
    show_in_vzg boolean DEFAULT false NOT NULL,
    group_name character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: TABLE inf_element_type_attributes; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_element_type_attributes IS 'Attribute definitions per element type - EAV pattern (Infrastructure)';


--
-- Name: inf_element_type_attributes_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_element_type_attributes_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_element_type_attributes_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_element_type_attributes_id_seq OWNED BY public.inf_element_type_attributes.id;


--
-- Name: inf_element_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_element_types (
    id bigint NOT NULL,
    parent_id bigint,
    code character varying(100) NOT NULL,
    name_de character varying(255) NOT NULL,
    name_en character varying(255),
    icon character varying(100),
    color character varying(7),
    railml_type character varying(100),
    is_point_element boolean DEFAULT true NOT NULL,
    is_system_type boolean DEFAULT false NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    show_in_vzg boolean DEFAULT false NOT NULL,
    show_in_timetable boolean DEFAULT false NOT NULL,
    schematic_type character varying(20) DEFAULT 'point'::character varying NOT NULL,
    symbol_map_svg text,
    schematic_point_svg text,
    schematic_start_svg text,
    schematic_middle_svg text,
    schematic_end_svg text,
    schematic_value_attribute character varying(100),
    schematic_value_position character varying(20),
    schematic_default_side character varying(20) DEFAULT 'right'::character varying NOT NULL,
    schematic_scale_factor numeric(4,2) DEFAULT '1'::numeric NOT NULL,
    schematic_base_width_mm numeric(6,2),
    schematic_base_height_mm numeric(6,2),
    show_on_geographic boolean DEFAULT true NOT NULL,
    show_on_schematic boolean DEFAULT true NOT NULL,
    show_on_geometric boolean DEFAULT false NOT NULL,
    geometric_layer character varying(50),
    schematic_label_rotated boolean DEFAULT false NOT NULL
);


--
-- Name: TABLE inf_element_types; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_element_types IS 'Infrastructure Element Types - Tree structure, tenant-definable (Infrastructure)';


--
-- Name: COLUMN inf_element_types.show_in_vzg; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.show_in_vzg IS 'Ob dieser Elementtyp im Geschwindigkeitsverzeichnis (VzG) angezeigt werden soll';


--
-- Name: COLUMN inf_element_types.show_in_timetable; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.show_in_timetable IS 'Ob dieser Elementtyp im Fahrplan angezeigt werden soll';


--
-- Name: COLUMN inf_element_types.schematic_type; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.schematic_type IS 'Darstellungstyp: point (Punkt), linear (Anfang/Ende/Füllung), area (Fläche)';


--
-- Name: COLUMN inf_element_types.symbol_map_svg; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.symbol_map_svg IS 'SVG-Symbol für Kartenansicht';


--
-- Name: COLUMN inf_element_types.schematic_point_svg; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.schematic_point_svg IS 'SVG-Symbol für Punktelemente im schematischen Plan';


--
-- Name: COLUMN inf_element_types.schematic_start_svg; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.schematic_start_svg IS 'SVG-Symbol für Anfang linearer Elemente';


--
-- Name: COLUMN inf_element_types.schematic_middle_svg; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.schematic_middle_svg IS 'SVG-Muster für Mitte/Füllung linearer Elemente (wird wiederholt)';


--
-- Name: COLUMN inf_element_types.schematic_end_svg; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.schematic_end_svg IS 'SVG-Symbol für Ende linearer Elemente';


--
-- Name: COLUMN inf_element_types.schematic_value_attribute; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.schematic_value_attribute IS 'Attributcode dessen Wert im Symbol angezeigt wird (z.B. speed_value_kmh)';


--
-- Name: COLUMN inf_element_types.schematic_value_position; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.schematic_value_position IS 'Position des Wertes: above, below, inside, left, right';


--
-- Name: COLUMN inf_element_types.schematic_default_side; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.schematic_default_side IS 'Standard-Position zur Gleisachse: left, right, both, above, center';


--
-- Name: COLUMN inf_element_types.schematic_scale_factor; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.schematic_scale_factor IS 'Skalierungsfaktor relativ zur Basis-Symbolgröße';


--
-- Name: COLUMN inf_element_types.schematic_base_width_mm; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.schematic_base_width_mm IS 'Basis-Breite in mm bei Maßstab 1:1000';


--
-- Name: COLUMN inf_element_types.schematic_base_height_mm; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.schematic_base_height_mm IS 'Basis-Höhe in mm bei Maßstab 1:1000';


--
-- Name: COLUMN inf_element_types.show_on_geographic; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.show_on_geographic IS 'Show on geographic (Leaflet) map';


--
-- Name: COLUMN inf_element_types.show_on_schematic; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.show_on_schematic IS 'Show on schematic track band (Streckenband)';


--
-- Name: COLUMN inf_element_types.show_on_geometric; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.show_on_geometric IS 'Show on track geometry plan (Gleisgeometrischer Lageplan)';


--
-- Name: COLUMN inf_element_types.geometric_layer; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.geometric_layer IS 'Which geometric layer: gradient|curvature|cant|null';


--
-- Name: COLUMN inf_element_types.schematic_label_rotated; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_element_types.schematic_label_rotated IS 'Beschriftung im Streckenband 90° gedreht (parallel zum Gleis)';


--
-- Name: inf_element_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_element_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_element_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_element_types_id_seq OWNED BY public.inf_element_types.id;


--
-- Name: inf_elements; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_elements (
    id bigint NOT NULL,
    line_id bigint NOT NULL,
    element_type_id bigint NOT NULL,
    parent_id bigint,
    code character varying(100),
    name character varying(255),
    km_from numeric(10,3),
    km_to numeric(10,3),
    latitude numeric(10,7),
    longitude numeric(10,7),
    state character varying(50) DEFAULT 'operational'::character varying NOT NULL,
    valid_from date,
    valid_to date,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    is_external_reference boolean DEFAULT false NOT NULL,
    external_owner_name character varying(255),
    schematic_offset_x numeric(8,2) DEFAULT '0'::numeric NOT NULL,
    schematic_offset_y numeric(8,2) DEFAULT '0'::numeric NOT NULL,
    schematic_side_override character varying(20),
    schematic_rotation numeric(5,1) DEFAULT '0'::numeric NOT NULL,
    schematic_scale_override numeric(4,2),
    schematic_manually_positioned boolean DEFAULT false NOT NULL,
    allows_crossing boolean DEFAULT true NOT NULL,
    allows_overtaking boolean DEFAULT true NOT NULL,
    trassenflix_location_id integer,
    reservail_location_id integer
);


--
-- Name: TABLE inf_elements; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_elements IS 'Infrastructure Elements - Instances of element types (Infrastructure)';


--
-- Name: COLUMN inf_elements.schematic_offset_x; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_elements.schematic_offset_x IS 'Horizontaler Versatz vom Standard in mm (positiv = rechts)';


--
-- Name: COLUMN inf_elements.schematic_offset_y; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_elements.schematic_offset_y IS 'Vertikaler Versatz vom Standard in mm (positiv = oben)';


--
-- Name: COLUMN inf_elements.schematic_side_override; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_elements.schematic_side_override IS 'Überschreibt Standard-Seite: left, right, both, above, center';


--
-- Name: COLUMN inf_elements.schematic_rotation; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_elements.schematic_rotation IS 'Drehwinkel in Grad (im Uhrzeigersinn)';


--
-- Name: COLUMN inf_elements.schematic_scale_override; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_elements.schematic_scale_override IS 'Überschreibt Skalierungsfaktor des Typs';


--
-- Name: COLUMN inf_elements.schematic_manually_positioned; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_elements.schematic_manually_positioned IS 'True wenn manuell positioniert (nicht automatisch)';


--
-- Name: COLUMN inf_elements.allows_crossing; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_elements.allows_crossing IS 'Whether train crossings are possible at this operational point';


--
-- Name: COLUMN inf_elements.allows_overtaking; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_elements.allows_overtaking IS 'Whether train overtakings are possible at this operational point';


--
-- Name: inf_elements_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_elements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_elements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_elements_id_seq OWNED BY public.inf_elements.id;


--
-- Name: inf_inspection_checklist_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_inspection_checklist_items (
    id bigint NOT NULL,
    checklist_id bigint NOT NULL,
    code character varying(100),
    name character varying(255) NOT NULL,
    description text,
    item_type character varying(20) DEFAULT 'check'::character varying NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    is_required boolean DEFAULT true NOT NULL,
    allows_comment boolean DEFAULT true NOT NULL,
    allows_photo boolean DEFAULT true NOT NULL,
    allows_document boolean DEFAULT true NOT NULL,
    unit character varying(20),
    unit_label character varying(50),
    decimal_places smallint DEFAULT '2'::smallint NOT NULL,
    sr100_lower numeric(12,4),
    sr100_upper numeric(12,4),
    srlim_lower numeric(12,4),
    srlim_upper numeric(12,4),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    name_de character varying(255),
    description_de text
);


--
-- Name: inf_inspection_checklist_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_inspection_checklist_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_inspection_checklist_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_inspection_checklist_items_id_seq OWNED BY public.inf_inspection_checklist_items.id;


--
-- Name: inf_inspection_checklist_results; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_inspection_checklist_results (
    id bigint NOT NULL,
    inspection_execution_id bigint NOT NULL,
    checklist_item_id bigint NOT NULL,
    element_id bigint NOT NULL,
    result character varying(20),
    measurement_value numeric(12,4),
    measurement_status character varying(20),
    comment text,
    photos json,
    documents json,
    auto_defect_id bigint,
    defect_declined_reason text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: inf_inspection_checklist_results_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_inspection_checklist_results_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_inspection_checklist_results_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_inspection_checklist_results_id_seq OWNED BY public.inf_inspection_checklist_results.id;


--
-- Name: inf_inspection_checklists; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_inspection_checklists (
    id bigint NOT NULL,
    element_type_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    photos json,
    is_active boolean DEFAULT true NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    name_de character varying(255),
    description_de text
);


--
-- Name: inf_inspection_checklists_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_inspection_checklists_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_inspection_checklists_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_inspection_checklists_id_seq OWNED BY public.inf_inspection_checklists.id;


--
-- Name: inf_inspection_criteria_results; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_inspection_criteria_results (
    id bigint NOT NULL,
    inspection_execution_id bigint NOT NULL,
    criteria_name character varying(255) NOT NULL,
    criteria_code character varying(100),
    criteria_type character varying(50) NOT NULL,
    score numeric(5,2),
    max_score numeric(5,2),
    text_value text,
    boolean_value boolean,
    timestamp_value timestamp(0) without time zone,
    note_value text,
    additional_data json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: inf_inspection_criteria_results_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_inspection_criteria_results_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_inspection_criteria_results_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_inspection_criteria_results_id_seq OWNED BY public.inf_inspection_criteria_results.id;


--
-- Name: inf_inspection_cycles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_inspection_cycles (
    id bigint NOT NULL,
    element_type_id bigint NOT NULL,
    line_id bigint,
    code character varying(100) NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    warning_days_before integer DEFAULT 30 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    cycle_duration_months integer DEFAULT 12 NOT NULL,
    name_de character varying(255),
    description_de text
);


--
-- Name: inf_inspection_cycles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_inspection_cycles_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_inspection_cycles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_inspection_cycles_id_seq OWNED BY public.inf_inspection_cycles.id;


--
-- Name: inf_inspection_events; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_inspection_events (
    id bigint NOT NULL,
    inspection_cycle_id bigint NOT NULL,
    code character varying(100) NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    is_mandatory boolean DEFAULT true NOT NULL,
    evaluation_criteria jsonb,
    instructions text,
    required_documentation jsonb,
    duration_minutes integer,
    sort_order integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    window_start_month integer DEFAULT 0 NOT NULL,
    window_end_month integer DEFAULT 12 NOT NULL,
    name_de character varying(255),
    description_de text
);


--
-- Name: inf_inspection_events_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_inspection_events_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_inspection_events_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_inspection_events_id_seq OWNED BY public.inf_inspection_events.id;


--
-- Name: inf_inspection_executions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_inspection_executions (
    id bigint NOT NULL,
    element_id bigint NOT NULL,
    inspection_event_id bigint NOT NULL,
    inspection_cycle_id bigint NOT NULL,
    planned_date date,
    executed_at timestamp(0) without time zone,
    completed_at timestamp(0) without time zone,
    executor_id bigint,
    status character varying(50) DEFAULT 'scheduled'::character varying NOT NULL,
    result character varying(50),
    observations text,
    notes text,
    signature_data text,
    overall_score numeric(5,2),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    window_start_date date,
    window_end_date date,
    checklist_id bigint
);


--
-- Name: inf_inspection_executions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_inspection_executions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_inspection_executions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_inspection_executions_id_seq OWNED BY public.inf_inspection_executions.id;


--
-- Name: inf_level_crossing_log_entries; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_level_crossing_log_entries (
    id bigint NOT NULL,
    inf_level_crossing_id bigint NOT NULL,
    entry_type character varying(20) NOT NULL,
    acceptance_date date,
    accepted_by character varying(255),
    event_at timestamp(0) without time zone,
    description text,
    resolved_at timestamp(0) without time zone,
    fault_analysis text,
    confirmed_by character varying(255),
    meter_id character varying(50),
    train_number character varying(20),
    reason text,
    inspection_notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: COLUMN inf_level_crossing_log_entries.entry_type; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_log_entries.entry_type IS 'incident|maintenance|inspection|training|acceptance|counter_op';


--
-- Name: inf_level_crossing_log_entries_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_level_crossing_log_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_level_crossing_log_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_level_crossing_log_entries_id_seq OWNED BY public.inf_level_crossing_log_entries.id;


--
-- Name: inf_level_crossing_sight_measurements; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_level_crossing_sight_measurements (
    id bigint NOT NULL,
    inf_level_crossing_id bigint NOT NULL,
    quadrant character varying(5) NOT NULL,
    row_index smallint DEFAULT '0'::smallint NOT NULL,
    d_m numeric(6,1),
    vst_kmh numeric(5,1),
    ia_m numeric(7,1),
    sa_soll_m numeric(7,1),
    sa_ist_current_m numeric(7,1),
    veue_current_kmh integer,
    erforderl_sa_current_m numeric(7,1),
    sa_ist_improved_m numeric(7,1),
    veue_improved_kmh integer,
    erforderl_sa_improved_m numeric(7,1),
    calculation_type character varying(20) DEFAULT 'strasse'::character varying NOT NULL,
    measured_at date,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: COLUMN inf_level_crossing_sight_measurements.quadrant; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_measurements.quadrant IS 'I|II|III|IV';


--
-- Name: COLUMN inf_level_crossing_sight_measurements.row_index; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_measurements.row_index IS 'Messzeilen-Nummer innerhalb des Quadranten';


--
-- Name: COLUMN inf_level_crossing_sight_measurements.d_m; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_measurements.d_m IS 'Abstand Fahrzeug vom Gleis [m]';


--
-- Name: COLUMN inf_level_crossing_sight_measurements.vst_kmh; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_measurements.vst_kmh IS 'Straßenfahrzeuggeschwindigkeit [km/h]';


--
-- Name: COLUMN inf_level_crossing_sight_measurements.ia_m; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_measurements.ia_m IS 'Sichtweite Ia (2. Anwandlung) [m]';


--
-- Name: COLUMN inf_level_crossing_sight_measurements.sa_soll_m; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_measurements.sa_soll_m IS 'Erforderliche Sichtweite [m]';


--
-- Name: COLUMN inf_level_crossing_sight_measurements.sa_ist_current_m; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_measurements.sa_ist_current_m IS 'Gemessene Istsicht [m]';


--
-- Name: COLUMN inf_level_crossing_sight_measurements.veue_current_kmh; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_measurements.veue_current_kmh IS 'Mögliche Zuggeschwindigkeit [km/h]';


--
-- Name: COLUMN inf_level_crossing_sight_measurements.erforderl_sa_current_m; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_measurements.erforderl_sa_current_m IS 'Erforderl. Sicht für VEÜ [m]';


--
-- Name: COLUMN inf_level_crossing_sight_measurements.sa_ist_improved_m; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_measurements.sa_ist_improved_m IS 'Istsicht nach Sichtverbesserung [m]';


--
-- Name: COLUMN inf_level_crossing_sight_measurements.veue_improved_kmh; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_measurements.veue_improved_kmh IS 'Mögliche Zuggeschw. nach Sichtverbesserung [km/h]';


--
-- Name: COLUMN inf_level_crossing_sight_measurements.erforderl_sa_improved_m; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_measurements.erforderl_sa_improved_m IS 'Erforderl. Sicht nach Sichtverbesserung [m]';


--
-- Name: COLUMN inf_level_crossing_sight_measurements.calculation_type; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_measurements.calculation_type IS 'strasse|privatweg|fussweg';


--
-- Name: inf_level_crossing_sight_measurements_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_level_crossing_sight_measurements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_level_crossing_sight_measurements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_level_crossing_sight_measurements_id_seq OWNED BY public.inf_level_crossing_sight_measurements.id;


--
-- Name: inf_level_crossing_sight_results; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_level_crossing_sight_results (
    id bigint NOT NULL,
    inf_level_crossing_id bigint NOT NULL,
    direction character varying(10) NOT NULL,
    veue_current_kmh integer,
    lf7_current_km numeric(10,3),
    lf7_current_dist_m integer,
    lf6_current_km numeric(10,3),
    lf6_current_speed_kmh integer,
    lf7_bue_current_km numeric(10,3),
    veue_improved_kmh integer,
    lf7_improved_km numeric(10,3),
    lf7_improved_dist_m integer,
    lf6_improved_km numeric(10,3),
    lf6_improved_speed_kmh integer,
    lf7_bue_improved_km numeric(10,3),
    road_speed_rdb_kmh integer,
    road_speed_ldb_kmh integer,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    bue4_near_current_km numeric(10,3),
    bue4_far_current_km numeric(10,3),
    lf7_current_speed_kmh integer,
    lf7_bue_current_speed_kmh integer,
    lf7_improved_speed_kmh integer,
    lf7_bue_improved_speed_kmh integer
);


--
-- Name: COLUMN inf_level_crossing_sight_results.direction; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.direction IS 'ri|geri';


--
-- Name: COLUMN inf_level_crossing_sight_results.veue_current_kmh; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.veue_current_kmh IS 'VEÜ nach Aufnahme [km/h]';


--
-- Name: COLUMN inf_level_crossing_sight_results.lf7_current_km; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.lf7_current_km IS 'Lf 7 Position [km]';


--
-- Name: COLUMN inf_level_crossing_sight_results.lf7_current_dist_m; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.lf7_current_dist_m IS 'Lf 7 Abstand vom BÜ [m]';


--
-- Name: COLUMN inf_level_crossing_sight_results.lf6_current_km; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.lf6_current_km IS 'Lf 6 Position [km]';


--
-- Name: COLUMN inf_level_crossing_sight_results.lf6_current_speed_kmh; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.lf6_current_speed_kmh IS 'Lf 6 Geschwindigkeit [km/h]';


--
-- Name: COLUMN inf_level_crossing_sight_results.lf7_bue_current_km; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.lf7_bue_current_km IS 'Lf 7 + Zusatzschild BÜ Position [km]';


--
-- Name: COLUMN inf_level_crossing_sight_results.veue_improved_kmh; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.veue_improved_kmh IS 'VEÜ nach Sichtverbesserung [km/h]';


--
-- Name: COLUMN inf_level_crossing_sight_results.lf7_improved_km; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.lf7_improved_km IS 'Lf 7 Position nach Sichtverbess. [km]';


--
-- Name: COLUMN inf_level_crossing_sight_results.lf7_improved_dist_m; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.lf7_improved_dist_m IS 'Lf 7 Abstand nach Sichtverbess. [m]';


--
-- Name: COLUMN inf_level_crossing_sight_results.lf6_improved_km; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.lf6_improved_km IS 'Lf 6 Position nach Sichtverbess. [km]';


--
-- Name: COLUMN inf_level_crossing_sight_results.lf6_improved_speed_kmh; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.lf6_improved_speed_kmh IS 'Lf 6 Geschwindigkeit nach Sichtverbess. [km/h]';


--
-- Name: COLUMN inf_level_crossing_sight_results.lf7_bue_improved_km; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.lf7_bue_improved_km IS 'Lf 7 + Zusatzschild BÜ Position nach Sichtverbess. [km]';


--
-- Name: COLUMN inf_level_crossing_sight_results.road_speed_rdb_kmh; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.road_speed_rdb_kmh IS 'Bild 274 rechts der Bahn [km/h]';


--
-- Name: COLUMN inf_level_crossing_sight_results.road_speed_ldb_kmh; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.road_speed_ldb_kmh IS 'Bild 274 links der Bahn [km/h]';


--
-- Name: COLUMN inf_level_crossing_sight_results.bue4_near_current_km; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.bue4_near_current_km IS 'Bü4 Pfeiftafel near (vSt=10 / einz. Tafel für Privatweg/Fußweg) – km-Position';


--
-- Name: COLUMN inf_level_crossing_sight_results.bue4_far_current_km; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.bue4_far_current_km IS 'Bü4 Pfeiftafel far (vSt=50, nur für öffentliche Straße) – km-Position';


--
-- Name: COLUMN inf_level_crossing_sight_results.lf7_current_speed_kmh; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.lf7_current_speed_kmh IS 'Lf 7 Geschwindigkeit [km/h] – gleich wie Lf 6 (= VEÜ am BÜ)';


--
-- Name: COLUMN inf_level_crossing_sight_results.lf7_bue_current_speed_kmh; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.lf7_bue_current_speed_kmh IS 'Lf 7 + Zusatzschild BÜ – Trassierungsgeschwindigkeit [km/h], i.d.R. 50';


--
-- Name: COLUMN inf_level_crossing_sight_results.lf7_improved_speed_kmh; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.lf7_improved_speed_kmh IS 'Lf 7 Geschwindigkeit nach Sichtverbesserung [km/h]';


--
-- Name: COLUMN inf_level_crossing_sight_results.lf7_bue_improved_speed_kmh; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_sight_results.lf7_bue_improved_speed_kmh IS 'Lf 7 + Zusatzschild BÜ – Trassierungsgeschwindigkeit nach Sichtverbesserung [km/h]';


--
-- Name: inf_level_crossing_sight_results_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_level_crossing_sight_results_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_level_crossing_sight_results_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_level_crossing_sight_results_id_seq OWNED BY public.inf_level_crossing_sight_results.id;


--
-- Name: inf_level_crossing_signs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_level_crossing_signs (
    id bigint NOT NULL,
    inf_level_crossing_id bigint NOT NULL,
    sign_type character varying(30) NOT NULL,
    count_rdb smallint DEFAULT '0'::smallint NOT NULL,
    count_ldb smallint DEFAULT '0'::smallint NOT NULL,
    speed_kmh integer,
    description character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: COLUMN inf_level_crossing_signs.sign_type; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_signs.sign_type IS 'bild_201|bild_150|bild_151|bild_276|bild_274|warnbake_einstr|warnbake_zweistr|warnbake_dreistr|sonstige';


--
-- Name: COLUMN inf_level_crossing_signs.count_rdb; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_signs.count_rdb IS 'Anzahl rechts der Bahn';


--
-- Name: COLUMN inf_level_crossing_signs.count_ldb; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_signs.count_ldb IS 'Anzahl links der Bahn';


--
-- Name: COLUMN inf_level_crossing_signs.speed_kmh; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_signs.speed_kmh IS 'Für Bild 274: Eingangs-v_Straße';


--
-- Name: inf_level_crossing_signs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_level_crossing_signs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_level_crossing_signs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_level_crossing_signs_id_seq OWNED BY public.inf_level_crossing_signs.id;


--
-- Name: inf_level_crossing_traffic_counts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_level_crossing_traffic_counts (
    id bigint NOT NULL,
    inf_level_crossing_id bigint NOT NULL,
    count_day smallint NOT NULL,
    count_date date,
    weekday smallint,
    counter_name character varying(255),
    hourly_counts jsonb,
    total_motorcycles integer DEFAULT 0 NOT NULL,
    total_cars integer DEFAULT 0 NOT NULL,
    total_trucks integer DEFAULT 0 NOT NULL,
    total_truck_trains integer DEFAULT 0 NOT NULL,
    pcu_sum numeric(8,1),
    k_daily numeric(8,1),
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: COLUMN inf_level_crossing_traffic_counts.count_day; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_traffic_counts.count_day IS '1, 2 oder 3';


--
-- Name: COLUMN inf_level_crossing_traffic_counts.weekday; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_traffic_counts.weekday IS '1=Mo … 7=So';


--
-- Name: COLUMN inf_level_crossing_traffic_counts.counter_name; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_traffic_counts.counter_name IS 'Name des Zählers';


--
-- Name: COLUMN inf_level_crossing_traffic_counts.pcu_sum; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_traffic_counts.pcu_sum IS 'PKW-E Summe: M×0,5 + PKW×1 + LKW×2 + Lkz×3,5';


--
-- Name: COLUMN inf_level_crossing_traffic_counts.k_daily; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossing_traffic_counts.k_daily IS 'K-Tageswert: pcu_sum × 1,1';


--
-- Name: inf_level_crossing_traffic_counts_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_level_crossing_traffic_counts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_level_crossing_traffic_counts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_level_crossing_traffic_counts_id_seq OWNED BY public.inf_level_crossing_traffic_counts.id;


--
-- Name: inf_level_crossings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_level_crossings (
    id bigint NOT NULL,
    inf_line_id bigint NOT NULL,
    inf_element_id bigint,
    bu_number character varying(20),
    sort_order integer DEFAULT 0 NOT NULL,
    is_private_way boolean DEFAULT false NOT NULL,
    designation character varying(255),
    km_position numeric(10,3) NOT NULL,
    km_ldb numeric(10,3),
    km_rdb numeric(10,3),
    veue_ri_kmh integer,
    veue_geri_kmh integer,
    is_in_braking_distance boolean DEFAULT false NOT NULL,
    blocking_distance_ldb_m numeric(6,1),
    blocking_distance_rdb_m numeric(6,1),
    grade_ldb_pct numeric(4,1),
    grade_rdb_pct numeric(4,1),
    visibility_reason text,
    vehicle_traffic_k numeric(8,1),
    traffic_load_category character varying(20),
    ebo_par11_relevant boolean DEFAULT false NOT NULL,
    photo_1_path character varying(255),
    photo_2_path character varying(255),
    photo_3_path character varying(255),
    photo_4_path character varying(255),
    site_plan_path character varying(255),
    last_inspection_date date,
    last_inspector character varying(255),
    last_inspection_findings text,
    last_inspection_measures text,
    remarks text,
    notes text,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    braking_table_m smallint DEFAULT 700 NOT NULL,
    crossing_angle_deg numeric(4,1) DEFAULT 90.0 NOT NULL
);


--
-- Name: COLUMN inf_level_crossings.bu_number; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.bu_number IS 'Offizielle BÜ-Nummer (EIU-seitig)';


--
-- Name: COLUMN inf_level_crossings.is_private_way; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.is_private_way IS 'true → Berechnungspfad Privatweg/Feldweg';


--
-- Name: COLUMN inf_level_crossings.designation; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.designation IS 'Freie Bezeichnung z.B. "Walkenstetten I"';


--
-- Name: COLUMN inf_level_crossings.km_position; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.km_position IS 'Km-Lage des BÜ';


--
-- Name: COLUMN inf_level_crossings.km_ldb; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.km_ldb IS 'km Links der Bahn';


--
-- Name: COLUMN inf_level_crossings.km_rdb; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.km_rdb IS 'km Rechts der Bahn';


--
-- Name: COLUMN inf_level_crossings.veue_ri_kmh; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.veue_ri_kmh IS 'VEÜ Richtung [km/h]';


--
-- Name: COLUMN inf_level_crossings.veue_geri_kmh; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.veue_geri_kmh IS 'VEÜ Gegenrichtung [km/h]';


--
-- Name: COLUMN inf_level_crossings.is_in_braking_distance; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.is_in_braking_distance IS 'BÜ liegt im Bremsweg';


--
-- Name: COLUMN inf_level_crossings.blocking_distance_ldb_m; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.blocking_distance_ldb_m IS 'Sperrstrecke links der Bahn [m]';


--
-- Name: COLUMN inf_level_crossings.blocking_distance_rdb_m; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.blocking_distance_rdb_m IS 'Sperrstrecke rechts der Bahn [m]';


--
-- Name: COLUMN inf_level_crossings.grade_ldb_pct; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.grade_ldb_pct IS 'Längsneigung links der Bahn [%]';


--
-- Name: COLUMN inf_level_crossings.grade_rdb_pct; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.grade_rdb_pct IS 'Längsneigung rechts der Bahn [%]';


--
-- Name: COLUMN inf_level_crossings.visibility_reason; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.visibility_reason IS 'Grund für eingeschränkte Sicht';


--
-- Name: COLUMN inf_level_crossings.vehicle_traffic_k; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.vehicle_traffic_k IS 'K-Wert Verkehrsbelastung [PKW-E/Tag], Mittelwert aus Zählungen';


--
-- Name: COLUMN inf_level_crossings.traffic_load_category; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.traffic_load_category IS 'gering|mittel|hoch|sehr_hoch';


--
-- Name: COLUMN inf_level_crossings.ebo_par11_relevant; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.ebo_par11_relevant IS '§11 EBO relevant';


--
-- Name: COLUMN inf_level_crossings.site_plan_path; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_level_crossings.site_plan_path IS 'Lageplan (Bild/PDF)';


--
-- Name: inf_level_crossings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_level_crossings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_level_crossings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_level_crossings_id_seq OWNED BY public.inf_level_crossings.id;


--
-- Name: inf_line_sections; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_line_sections (
    id bigint NOT NULL,
    line_id bigint NOT NULL,
    from_element_id bigint NOT NULL,
    to_element_id bigint NOT NULL,
    is_single_track boolean DEFAULT true NOT NULL,
    length_km numeric(8,3),
    sort_order integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: TABLE inf_line_sections; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_line_sections IS 'Line sections with single/double track configuration. Infrastructure module - timetable feature.';


--
-- Name: inf_line_sections_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_line_sections_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_line_sections_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_line_sections_id_seq OWNED BY public.inf_line_sections.id;


--
-- Name: inf_lines; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_lines (
    id bigint NOT NULL,
    code character varying(50) NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    infrastructure_manager character varying(255),
    line_category character varying(10),
    line_type character varying(50),
    length_km numeric(10,3),
    begins_in_op_id bigint,
    ends_in_op_id bigint,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    trassenflix_route_id integer,
    travel_time_calculation_method character varying(30) DEFAULT 'fixed_template'::character varying NOT NULL,
    default_allowance_percent numeric(5,2) DEFAULT '3'::numeric NOT NULL,
    default_engineering_allowance_s integer DEFAULT 0 NOT NULL,
    reservail_route_id integer
);


--
-- Name: TABLE inf_lines; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_lines IS 'Infrastructure Lines (Strecken) - Operating Units for Infrastructure Module';


--
-- Name: COLUMN inf_lines.travel_time_calculation_method; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_lines.travel_time_calculation_method IS 'fixed_template|physics_calculation — determines how calculate_stops resolves travel times for this line';


--
-- Name: COLUMN inf_lines.default_allowance_percent; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_lines.default_allowance_percent IS 'Regelzeitbeigabe % applied on top of the net physics simulation time';


--
-- Name: COLUMN inf_lines.default_engineering_allowance_s; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_lines.default_engineering_allowance_s IS 'Betriebliche Zuschlagszeit in seconds applied on top of the net physics simulation time';


--
-- Name: inf_lines_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_lines_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_lines_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_lines_id_seq OWNED BY public.inf_lines.id;


--
-- Name: inf_railway_operators; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_railway_operators (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    short_code character varying(20),
    address text,
    contact_person character varying(255),
    email character varying(255),
    phone character varying(50),
    license_number character varying(100),
    notes text,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    trassenflix_company_id integer,
    reservail_company_id integer
);


--
-- Name: TABLE inf_railway_operators; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_railway_operators IS 'Railway operators (EVU-Kunden) for timetable/train path orders. Infrastructure module - timetable feature.';


--
-- Name: inf_railway_operators_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_railway_operators_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_railway_operators_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_railway_operators_id_seq OWNED BY public.inf_railway_operators.id;


--
-- Name: inf_restriction_icons; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_restriction_icons (
    id bigint NOT NULL,
    code character varying(50) NOT NULL,
    name_de character varying(255) NOT NULL,
    name_en character varying(255),
    svg_content text,
    base64_image text,
    category character varying(50),
    is_system_icon boolean DEFAULT false NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: TABLE inf_restriction_icons; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_restriction_icons IS 'Icons for speed restrictions and warnings (Infrastructure)';


--
-- Name: inf_restriction_icons_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_restriction_icons_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_restriction_icons_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_restriction_icons_id_seq OWNED BY public.inf_restriction_icons.id;


--
-- Name: inf_speed_chart_versions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_speed_chart_versions (
    id bigint NOT NULL,
    line_id bigint NOT NULL,
    direction character varying(20) NOT NULL,
    version_code character varying(50) NOT NULL,
    valid_from date NOT NULL,
    valid_to date,
    status character varying(50) DEFAULT 'draft'::character varying NOT NULL,
    generated_data jsonb,
    generated_at timestamp(0) without time zone,
    generated_by_id bigint,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: TABLE inf_speed_chart_versions; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_speed_chart_versions IS 'Speed chart (VzG) versions per line and direction (Infrastructure)';


--
-- Name: inf_speed_chart_versions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_speed_chart_versions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_speed_chart_versions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_speed_chart_versions_id_seq OWNED BY public.inf_speed_chart_versions.id;


--
-- Name: inf_speed_restrictions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_speed_restrictions (
    id bigint NOT NULL,
    line_id bigint NOT NULL,
    element_id bigint,
    code character varying(50),
    direction character varying(20) DEFAULT 'both'::character varying NOT NULL,
    km_from numeric(10,3),
    km_to numeric(10,3),
    speed_kmh integer,
    restriction_type character varying(50) DEFAULT 'speed'::character varying NOT NULL,
    description text,
    reason text,
    icon_code character varying(50),
    status character varying(50) DEFAULT 'draft'::character varying NOT NULL,
    valid_from timestamp(0) without time zone,
    valid_to timestamp(0) without time zone,
    created_by_id bigint,
    approved_by_id bigint,
    approved_at timestamp(0) without time zone,
    lifted_by_id bigint,
    lifted_at timestamp(0) without time zone,
    lift_reason text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    is_signaled boolean DEFAULT true
);


--
-- Name: TABLE inf_speed_restrictions; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_speed_restrictions IS 'Speed restrictions and temporary notices - La Verzeichnis (Infrastructure)';


--
-- Name: inf_speed_restrictions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_speed_restrictions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_speed_restrictions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_speed_restrictions_id_seq OWNED BY public.inf_speed_restrictions.id;


--
-- Name: inf_stop_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_stop_types (
    id bigint NOT NULL,
    code character varying(20) NOT NULL,
    label_de character varying(255) NOT NULL,
    label_en character varying(255),
    show_in_buchfahrplan boolean DEFAULT true NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: TABLE inf_stop_types; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_stop_types IS 'Stop types (Haltarten) for train path stops. Infrastructure module - timetable feature.';


--
-- Name: inf_stop_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_stop_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_stop_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_stop_types_id_seq OWNED BY public.inf_stop_types.id;


--
-- Name: inf_symbol_library; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_symbol_library (
    id bigint NOT NULL,
    code character varying(100) NOT NULL,
    name_de character varying(255) NOT NULL,
    name_en character varying(255),
    category character varying(50) NOT NULL,
    subcategory character varying(50),
    svg_content text NOT NULL,
    viewbox_width numeric(8,2) DEFAULT '100'::numeric NOT NULL,
    viewbox_height numeric(8,2) DEFAULT '100'::numeric NOT NULL,
    anchor_x_percent numeric(5,2) DEFAULT '50'::numeric NOT NULL,
    anchor_y_percent numeric(5,2) DEFAULT '100'::numeric NOT NULL,
    value_x_percent numeric(5,2),
    value_y_percent numeric(5,2),
    value_font_size numeric(5,2),
    standard_reference character varying(100),
    is_system_symbol boolean DEFAULT false NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    linear_part character varying(20),
    description_de text,
    description_en text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: COLUMN inf_symbol_library.code; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.code IS 'Eindeutiger Code (z.B. signal_hp0, weiche_links, bu_andreaskreuz)';


--
-- Name: COLUMN inf_symbol_library.name_de; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.name_de IS 'Deutscher Name';


--
-- Name: COLUMN inf_symbol_library.name_en; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.name_en IS 'Englischer Name';


--
-- Name: COLUMN inf_symbol_library.category; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.category IS 'Kategorie: signal, sign, track, structure, electrification, geometry';


--
-- Name: COLUMN inf_symbol_library.subcategory; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.subcategory IS 'Unterkategorie: main_signal, distant_signal, speed_sign, etc.';


--
-- Name: COLUMN inf_symbol_library.svg_content; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.svg_content IS 'SVG-Code des Symbols';


--
-- Name: COLUMN inf_symbol_library.viewbox_width; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.viewbox_width IS 'ViewBox Breite';


--
-- Name: COLUMN inf_symbol_library.viewbox_height; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.viewbox_height IS 'ViewBox Höhe';


--
-- Name: COLUMN inf_symbol_library.anchor_x_percent; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.anchor_x_percent IS 'Ankerpunkt X in % der Breite (50 = Mitte)';


--
-- Name: COLUMN inf_symbol_library.anchor_y_percent; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.anchor_y_percent IS 'Ankerpunkt Y in % der Höhe (100 = unten)';


--
-- Name: COLUMN inf_symbol_library.value_x_percent; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.value_x_percent IS 'Wertanzeige X in % der Breite';


--
-- Name: COLUMN inf_symbol_library.value_y_percent; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.value_y_percent IS 'Wertanzeige Y in % der Höhe';


--
-- Name: COLUMN inf_symbol_library.value_font_size; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.value_font_size IS 'Schriftgröße für Wertanzeige in Prozent der Symbolhöhe';


--
-- Name: COLUMN inf_symbol_library.standard_reference; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.standard_reference IS 'Referenz auf Richtlinie (z.B. Ril 301.0001, ESO)';


--
-- Name: COLUMN inf_symbol_library.is_system_symbol; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.is_system_symbol IS 'Systemsymbol (nicht löschbar)';


--
-- Name: COLUMN inf_symbol_library.is_active; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.is_active IS 'Symbol aktiv/verfügbar';


--
-- Name: COLUMN inf_symbol_library.linear_part; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.linear_part IS 'Für lineare Symbole: start, middle, end';


--
-- Name: COLUMN inf_symbol_library.description_de; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.description_de IS 'Beschreibung (Deutsch)';


--
-- Name: COLUMN inf_symbol_library.description_en; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_symbol_library.description_en IS 'Description (English)';


--
-- Name: inf_symbol_library_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_symbol_library_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_symbol_library_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_symbol_library_id_seq OWNED BY public.inf_symbol_library.id;


--
-- Name: inf_timetable_location_messages; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_timetable_location_messages (
    id bigint NOT NULL,
    element_id bigint NOT NULL,
    zuglaufmeldung_type_id bigint NOT NULL,
    direction character varying(20) NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: TABLE inf_timetable_location_messages; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_timetable_location_messages IS 'Default ZLM type templates per operational point and direction. Infrastructure module - timetable feature.';


--
-- Name: inf_timetable_location_messages_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_timetable_location_messages_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_timetable_location_messages_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_timetable_location_messages_id_seq OWNED BY public.inf_timetable_location_messages.id;


--
-- Name: inf_timetable_prices; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_timetable_prices (
    id bigint NOT NULL,
    line_id bigint NOT NULL,
    train_type character varying(50),
    price_per_km numeric(8,4) NOT NULL,
    valid_from date NOT NULL,
    valid_to date,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: TABLE inf_timetable_prices; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_timetable_prices IS 'Timetable pricing configuration per km. Infrastructure module - timetable feature.';


--
-- Name: inf_timetable_prices_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_timetable_prices_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_timetable_prices_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_timetable_prices_id_seq OWNED BY public.inf_timetable_prices.id;


--
-- Name: inf_timetable_stop_defaults; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_timetable_stop_defaults (
    id bigint NOT NULL,
    line_id bigint NOT NULL,
    element_id bigint NOT NULL,
    direction character varying(20) DEFAULT 'both'::character varying NOT NULL,
    stop_type_id bigint,
    default_platform character varying(50),
    is_active boolean DEFAULT true NOT NULL,
    sort_order smallint DEFAULT '0'::smallint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: COLUMN inf_timetable_stop_defaults.direction; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_timetable_stop_defaults.direction IS 'ascending | descending | both';


--
-- Name: COLUMN inf_timetable_stop_defaults.default_platform; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_timetable_stop_defaults.default_platform IS 'Standard-Gleis für diese Betriebsstelle in dieser Richtung';


--
-- Name: inf_timetable_stop_defaults_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_timetable_stop_defaults_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_timetable_stop_defaults_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_timetable_stop_defaults_id_seq OWNED BY public.inf_timetable_stop_defaults.id;


--
-- Name: inf_train_path_day_variations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_train_path_day_variations (
    id bigint NOT NULL,
    train_path_id bigint NOT NULL,
    operating_date date NOT NULL,
    stops_json text NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: inf_train_path_day_variations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_train_path_day_variations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_train_path_day_variations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_train_path_day_variations_id_seq OWNED BY public.inf_train_path_day_variations.id;


--
-- Name: inf_train_path_operating_days; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_train_path_operating_days (
    id bigint NOT NULL,
    train_path_id bigint NOT NULL,
    operating_date date NOT NULL
);


--
-- Name: TABLE inf_train_path_operating_days; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_train_path_operating_days IS 'Operating days for train paths. Infrastructure module - timetable feature.';


--
-- Name: inf_train_path_operating_days_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_train_path_operating_days_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_train_path_operating_days_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_train_path_operating_days_id_seq OWNED BY public.inf_train_path_operating_days.id;


--
-- Name: inf_train_path_order_documents; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_train_path_order_documents (
    id bigint NOT NULL,
    inf_train_path_order_id bigint NOT NULL,
    filename character varying(255) NOT NULL,
    original_name character varying(255) NOT NULL,
    disk character varying(255) DEFAULT 'local'::character varying NOT NULL,
    path character varying(255) NOT NULL,
    reservail_filename character varying(255),
    direction character varying(255) DEFAULT 'from_reservail'::character varying NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: inf_train_path_order_documents_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_train_path_order_documents_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_train_path_order_documents_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_train_path_order_documents_id_seq OWNED BY public.inf_train_path_order_documents.id;


--
-- Name: inf_train_path_orders; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_train_path_orders (
    id bigint NOT NULL,
    line_id bigint NOT NULL,
    railway_operator_id bigint NOT NULL,
    order_number character varying(50) NOT NULL,
    title character varying(255) NOT NULL,
    status character varying(30) DEFAULT 'draft'::character varying NOT NULL,
    requested_at timestamp(0) without time zone,
    confirmed_at timestamp(0) without time zone,
    notes text,
    created_by_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    trassenflix_order_id integer,
    trassenflix_source boolean DEFAULT false NOT NULL,
    trassenflix_no_offer boolean DEFAULT false NOT NULL,
    reservail_order_id integer,
    reservail_source boolean DEFAULT false NOT NULL,
    reservail_no_offer boolean DEFAULT false NOT NULL
);


--
-- Name: TABLE inf_train_path_orders; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_train_path_orders IS 'Train path orders from railway operators (EVU). Infrastructure module - timetable feature.';


--
-- Name: inf_train_path_orders_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_train_path_orders_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_train_path_orders_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_train_path_orders_id_seq OWNED BY public.inf_train_path_orders.id;


--
-- Name: inf_train_path_stops; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_train_path_stops (
    id bigint NOT NULL,
    train_path_id bigint NOT NULL,
    element_id bigint NOT NULL,
    track_element_id bigint,
    sort_order smallint DEFAULT '0'::smallint NOT NULL,
    arrival_time time(0) without time zone,
    departure_time time(0) without time zone,
    stop_type_id bigint,
    km_position numeric(10,3),
    platform character varying(50),
    vor_trapeztafel boolean DEFAULT false NOT NULL,
    zuglaufmeldung_type_id bigint,
    bemerkung text,
    notes text,
    runtime_from_prev_minutes smallint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    zlm_text character varying(200)
);


--
-- Name: TABLE inf_train_path_stops; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_train_path_stops IS 'Stops for a train path. Infrastructure module - timetable feature.';


--
-- Name: inf_train_path_stops_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_train_path_stops_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_train_path_stops_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_train_path_stops_id_seq OWNED BY public.inf_train_path_stops.id;


--
-- Name: inf_train_path_umlaeufe; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_train_path_umlaeufe (
    id bigint NOT NULL,
    line_id bigint NOT NULL,
    name character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: TABLE inf_train_path_umlaeufe; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_train_path_umlaeufe IS 'Vehicle rotation groups (Umläufe) for train paths. Infrastructure module.';


--
-- Name: inf_train_path_umlaeufe_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_train_path_umlaeufe_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_train_path_umlaeufe_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_train_path_umlaeufe_id_seq OWNED BY public.inf_train_path_umlaeufe.id;


--
-- Name: inf_train_paths; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_train_paths (
    id bigint NOT NULL,
    line_id bigint NOT NULL,
    railway_operator_id bigint,
    order_id bigint,
    train_number character varying(50) NOT NULL,
    train_type character varying(30) NOT NULL,
    vehicle_type character varying(100),
    train_length_m numeric(7,1),
    train_weight_t numeric(8,1),
    max_speed_kmh smallint,
    notes text,
    status character varying(30) DEFAULT 'draft'::character varying NOT NULL,
    confirmed_at timestamp(0) without time zone,
    confirmed_by_id bigint,
    rejected_reason text,
    price_per_km numeric(8,4),
    total_km numeric(8,3),
    total_price numeric(10,2),
    created_by_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    is_processed boolean DEFAULT false NOT NULL,
    umlauf_id bigint,
    vehicle_type_id bigint,
    travel_time_warning character varying(20),
    travel_time_warning_notes text
);


--
-- Name: TABLE inf_train_paths; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_train_paths IS 'Train paths (Trassen) for timetable management. Infrastructure module - timetable feature.';


--
-- Name: COLUMN inf_train_paths.travel_time_warning; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_train_paths.travel_time_warning IS 'underrun|overrun|null — result of comparing actual stop times against the resolved travel time';


--
-- Name: inf_train_paths_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_train_paths_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_train_paths_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_train_paths_id_seq OWNED BY public.inf_train_paths.id;


--
-- Name: inf_travel_times; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_travel_times (
    id bigint NOT NULL,
    line_id bigint NOT NULL,
    from_element_id bigint NOT NULL,
    to_element_id bigint NOT NULL,
    travel_time_minutes smallint NOT NULL,
    travel_time_freight_minutes smallint,
    valid_from date NOT NULL,
    valid_to date,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: TABLE inf_travel_times; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_travel_times IS 'Travel time templates between operational points. Infrastructure module - timetable feature.';


--
-- Name: inf_travel_times_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_travel_times_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_travel_times_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_travel_times_id_seq OWNED BY public.inf_travel_times.id;


--
-- Name: inf_user_line_assignments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_user_line_assignments (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    line_id bigint NOT NULL,
    role character varying(50) DEFAULT 'viewer'::character varying NOT NULL,
    assigned_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    assigned_by_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    notes text
);


--
-- Name: TABLE inf_user_line_assignments; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_user_line_assignments IS 'User access assignments to infrastructure lines (Infrastructure)';


--
-- Name: inf_user_line_assignments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_user_line_assignments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_user_line_assignments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_user_line_assignments_id_seq OWNED BY public.inf_user_line_assignments.id;


--
-- Name: inf_vehicle_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_vehicle_types (
    id bigint NOT NULL,
    code character varying(50) NOT NULL,
    name character varying(255) NOT NULL,
    manufacturer character varying(100),
    vehicle_category character varying(30),
    mass_t numeric(8,2) NOT NULL,
    rotating_mass_factor_percent numeric(5,2) DEFAULT '8'::numeric NOT NULL,
    max_speed_kmh smallint NOT NULL,
    power_kw smallint,
    davis_a numeric(10,4) DEFAULT '0'::numeric NOT NULL,
    davis_b numeric(10,6) DEFAULT '0'::numeric NOT NULL,
    davis_c numeric(10,8) DEFAULT '0'::numeric NOT NULL,
    service_brake_deceleration_mss numeric(5,3) DEFAULT 0.6 NOT NULL,
    emergency_brake_deceleration_mss numeric(5,3),
    traction_curve_data jsonb,
    notes text,
    is_active boolean DEFAULT true NOT NULL,
    source character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    name_de character varying(255)
);


--
-- Name: COLUMN inf_vehicle_types.code; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_vehicle_types.code IS 'Unique vehicle type code, e.g. VT_642';


--
-- Name: COLUMN inf_vehicle_types.vehicle_category; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_vehicle_types.vehicle_category IS 'dmu|emu|loco_electric|loco_diesel|passenger_car|freight';


--
-- Name: COLUMN inf_vehicle_types.mass_t; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_vehicle_types.mass_t IS 'Total vehicle mass in tonnes';


--
-- Name: COLUMN inf_vehicle_types.rotating_mass_factor_percent; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_vehicle_types.rotating_mass_factor_percent IS 'Rotational inertia supplement in percent (Drehmassenzuschlag)';


--
-- Name: COLUMN inf_vehicle_types.power_kw; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_vehicle_types.power_kw IS 'Continuous traction power in kW';


--
-- Name: COLUMN inf_vehicle_types.davis_a; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_vehicle_types.davis_a IS 'Davis constant resistance coefficient [kN]';


--
-- Name: COLUMN inf_vehicle_types.davis_b; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_vehicle_types.davis_b IS 'Davis velocity-proportional coefficient [kN/(km/h)]';


--
-- Name: COLUMN inf_vehicle_types.davis_c; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_vehicle_types.davis_c IS 'Davis velocity-squared coefficient [kN/(km/h)^2]';


--
-- Name: COLUMN inf_vehicle_types.service_brake_deceleration_mss; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_vehicle_types.service_brake_deceleration_mss IS 'Service brake deceleration [m/s^2]';


--
-- Name: COLUMN inf_vehicle_types.emergency_brake_deceleration_mss; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_vehicle_types.emergency_brake_deceleration_mss IS 'Emergency brake deceleration [m/s^2]';


--
-- Name: COLUMN inf_vehicle_types.traction_curve_data; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_vehicle_types.traction_curve_data IS 'Traction curve: [{v_kmh: 0, f_kn: 300}, ...] speed-effort pairs';


--
-- Name: COLUMN inf_vehicle_types.source; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_vehicle_types.source IS 'Data source, e.g. OSRD example, UIC data, manufacturer datasheet';


--
-- Name: inf_vehicle_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_vehicle_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_vehicle_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_vehicle_types_id_seq OWNED BY public.inf_vehicle_types.id;


--
-- Name: inf_zuglaufmeldung_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inf_zuglaufmeldung_types (
    id bigint NOT NULL,
    code character varying(50) NOT NULL,
    label character varying(255) NOT NULL,
    use_for_regular boolean DEFAULT false NOT NULL,
    use_for_crossing boolean DEFAULT false NOT NULL,
    use_for_overtaking boolean DEFAULT false NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    zmb_code character varying(255),
    is_station_release boolean DEFAULT false NOT NULL
);


--
-- Name: TABLE inf_zuglaufmeldung_types; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.inf_zuglaufmeldung_types IS 'Zuglaufmeldungs-Typ-Codes (configurable per installation). Infrastructure module - timetable feature.';


--
-- Name: COLUMN inf_zuglaufmeldung_types.zmb_code; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_zuglaufmeldung_types.zmb_code IS 'Short code used in the Zugmeldebuch (e.g. Ve, Ak, Fe, FsE)';


--
-- Name: COLUMN inf_zuglaufmeldung_types.is_station_release; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.inf_zuglaufmeldung_types.is_station_release IS 'If true, this ZLM type frees the section/station like a Verlassensmeldung (Vm)';


--
-- Name: inf_zuglaufmeldung_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inf_zuglaufmeldung_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inf_zuglaufmeldung_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inf_zuglaufmeldung_types_id_seq OWNED BY public.inf_zuglaufmeldung_types.id;


--
-- Name: installed_modules; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.installed_modules (
    id bigint NOT NULL,
    code character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    item_type character varying(255) NOT NULL,
    parent_module_code character varying(255),
    is_enabled boolean DEFAULT false NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT installed_modules_item_type_check CHECK (((item_type)::text = ANY ((ARRAY['module'::character varying, 'feature'::character varying])::text[])))
);


--
-- Name: installed_modules_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.installed_modules_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: installed_modules_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.installed_modules_id_seq OWNED BY public.installed_modules.id;


--
-- Name: job_batches; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.job_batches (
    id character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    total_jobs integer NOT NULL,
    pending_jobs integer NOT NULL,
    failed_jobs integer NOT NULL,
    failed_job_ids text NOT NULL,
    options text,
    cancelled_at integer,
    created_at integer NOT NULL,
    finished_at integer
);


--
-- Name: jobs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.jobs (
    id bigint NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    attempts smallint NOT NULL,
    reserved_at integer,
    available_at integer NOT NULL,
    created_at integer NOT NULL
);


--
-- Name: jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.jobs_id_seq OWNED BY public.jobs.id;


--
-- Name: language_skills; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.language_skills (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    language character varying(255) NOT NULL,
    level character varying(255) NOT NULL,
    certificate character varying(255),
    certificate_date date,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT language_skills_level_check CHECK (((level)::text = ANY (ARRAY[('A1'::character varying)::text, ('A2'::character varying)::text, ('B1'::character varying)::text, ('B2'::character varying)::text, ('C1'::character varying)::text, ('C2'::character varying)::text, ('native'::character varying)::text])))
);


--
-- Name: language_skills_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.language_skills_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: language_skills_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.language_skills_id_seq OWNED BY public.language_skills.id;


--
-- Name: learning_unit_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.learning_unit_types (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(255) NOT NULL,
    description text,
    category character varying(255) DEFAULT 'content'::character varying NOT NULL,
    requires_trainer_confirmation boolean DEFAULT true NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    name_de character varying(255),
    description_de text,
    CONSTRAINT learning_unit_types_category_check CHECK (((category)::text = ANY (ARRAY[('route'::character varying)::text, ('location'::character varying)::text, ('content'::character varying)::text])))
);


--
-- Name: TABLE learning_unit_types; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.learning_unit_types IS 'Learning unit types for training activities (Personnel)';


--
-- Name: learning_unit_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.learning_unit_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: learning_unit_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.learning_unit_types_id_seq OWNED BY public.learning_unit_types.id;


--
-- Name: medical_examination_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.medical_examination_types (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(255) NOT NULL,
    description text,
    type character varying(255) NOT NULL,
    validity_months integer NOT NULL,
    renewal_reminder_days integer DEFAULT 60 NOT NULL,
    required_for_functions json,
    age_requirements json,
    requires_external_provider boolean DEFAULT true NOT NULL,
    external_provider_requirements text,
    standard_cost numeric(8,2),
    is_mandatory boolean DEFAULT false NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    name_de character varying(255),
    description_de text,
    CONSTRAINT medical_examination_types_type_check CHECK (((type)::text = ANY (ARRAY[('medical'::character varying)::text, ('psychological'::character varying)::text, ('combined'::character varying)::text])))
);


--
-- Name: medical_examination_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.medical_examination_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: medical_examination_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.medical_examination_types_id_seq OWNED BY public.medical_examination_types.id;


--
-- Name: medical_examinations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.medical_examinations (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    examination_date date NOT NULL,
    next_examination_date date NOT NULL,
    result character varying(255) NOT NULL,
    restrictions text,
    examining_doctor character varying(255),
    certificate_number character varying(255),
    document_path character varying(255),
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    medical_examination_type_id bigint NOT NULL,
    CONSTRAINT medical_examinations_result_check CHECK (((result)::text = ANY (ARRAY[('fit'::character varying)::text, ('fit_with_restrictions'::character varying)::text, ('temporarily_unfit'::character varying)::text, ('unfit'::character varying)::text])))
);


--
-- Name: medical_examinations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.medical_examinations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: medical_examinations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.medical_examinations_id_seq OWNED BY public.medical_examinations.id;


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;


--
-- Name: model_has_permissions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.model_has_permissions (
    permission_id bigint NOT NULL,
    model_type character varying(255) NOT NULL,
    model_id bigint NOT NULL
);


--
-- Name: model_has_roles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.model_has_roles (
    role_id bigint NOT NULL,
    model_type character varying(255) NOT NULL,
    model_id bigint NOT NULL
);


--
-- Name: monitoring_cycles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.monitoring_cycles (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(255) NOT NULL,
    description text,
    frequency_months integer NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    settings json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    notification_days_before integer DEFAULT 30 NOT NULL,
    requires_external_assessor boolean DEFAULT false NOT NULL,
    min_score_threshold numeric(5,2),
    max_score_threshold numeric(5,2),
    template_file character varying(255),
    name_de character varying(255),
    description_de text
);


--
-- Name: monitoring_cycles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.monitoring_cycles_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: monitoring_cycles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.monitoring_cycles_id_seq OWNED BY public.monitoring_cycles.id;


--
-- Name: monitoring_event_criteria_results; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.monitoring_event_criteria_results (
    id bigint NOT NULL,
    employee_monitoring_event_execution_id bigint NOT NULL,
    criteria_name character varying(255) NOT NULL,
    criteria_code character varying(255),
    score numeric(5,2),
    max_score numeric(5,2),
    note_value text,
    additional_data json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    criteria_type character varying(255) DEFAULT 'score'::character varying NOT NULL,
    text_value text,
    timestamp_value timestamp(0) without time zone,
    boolean_value boolean
);


--
-- Name: COLUMN monitoring_event_criteria_results.criteria_type; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_event_criteria_results.criteria_type IS 'score, timestamp, checkbox, checkbox_group, select, radio_group, text, select_with_note';


--
-- Name: COLUMN monitoring_event_criteria_results.text_value; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_event_criteria_results.text_value IS 'For text, select, radio_group types';


--
-- Name: COLUMN monitoring_event_criteria_results.timestamp_value; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_event_criteria_results.timestamp_value IS 'For timestamp type';


--
-- Name: COLUMN monitoring_event_criteria_results.boolean_value; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_event_criteria_results.boolean_value IS 'For checkbox type';


--
-- Name: monitoring_event_criteria_results_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.monitoring_event_criteria_results_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: monitoring_event_criteria_results_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.monitoring_event_criteria_results_id_seq OWNED BY public.monitoring_event_criteria_results.id;


--
-- Name: monitoring_event_sequences; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.monitoring_event_sequences (
    id bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: monitoring_event_sequences_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.monitoring_event_sequences_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: monitoring_event_sequences_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.monitoring_event_sequences_id_seq OWNED BY public.monitoring_event_sequences.id;


--
-- Name: monitoring_event_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.monitoring_event_types (
    id bigint NOT NULL,
    code character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    name_de character varying(255),
    description text,
    description_de text,
    visible_to_roles json,
    default_evaluation_criteria json,
    requires_location boolean DEFAULT false NOT NULL,
    requires_documentation boolean DEFAULT false NOT NULL,
    allows_scoring boolean DEFAULT true NOT NULL,
    default_max_score integer DEFAULT 100 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    category character varying(255),
    send_authority_email boolean DEFAULT false NOT NULL,
    icon character varying(50)
);


--
-- Name: COLUMN monitoring_event_types.icon; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_event_types.icon IS 'Icon name for display in UI (e.g., heroicon-o-calendar, heroicon-o-clipboard-check)';


--
-- Name: monitoring_event_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.monitoring_event_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: monitoring_event_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.monitoring_event_types_id_seq OWNED BY public.monitoring_event_types.id;


--
-- Name: monitoring_events; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.monitoring_events (
    id bigint NOT NULL,
    description text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    monitoring_cycle_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    is_mandatory boolean DEFAULT false NOT NULL,
    evaluation_criteria json,
    instructions text,
    required_documentation json,
    monitoring_event_type_id bigint NOT NULL,
    due_after_days integer,
    due_before_days integer,
    duration_minutes integer,
    allows_early_completion boolean DEFAULT true NOT NULL,
    reminder_days_before integer,
    scheduling_type character varying(255) DEFAULT 'relative'::character varying NOT NULL,
    absolute_month integer,
    absolute_day_type character varying(255),
    absolute_day integer,
    absolute_weekday integer,
    absolute_week_occurrence integer,
    absolute_date_rules json,
    is_recurring boolean DEFAULT false NOT NULL,
    recurrence_pattern character varying(255),
    recurrence_interval integer,
    max_occurrences integer,
    absolute_window_start_month integer,
    absolute_window_start_day_type character varying(255),
    absolute_window_start_day integer,
    absolute_window_start_weekday integer,
    absolute_window_start_week_occurrence integer,
    absolute_window_start_date_rules json,
    window_start_type character varying(255),
    window_start_days integer,
    window_start_absolute_month integer,
    window_start_absolute_day_type character varying(255),
    window_start_absolute_day integer,
    window_start_absolute_weekday integer,
    window_start_absolute_week_occurrence integer,
    observation_templates json,
    recommendation_templates json,
    CONSTRAINT monitoring_events_absolute_day_type_check CHECK (((absolute_day_type)::text = ANY (ARRAY[('date'::character varying)::text, ('weekday'::character varying)::text, ('relative_weekday'::character varying)::text]))),
    CONSTRAINT monitoring_events_absolute_window_start_day_type_check CHECK ((((absolute_window_start_day_type)::text = ANY (ARRAY[('date'::character varying)::text, ('weekday'::character varying)::text, ('relative_weekday'::character varying)::text])) OR (absolute_window_start_day_type IS NULL))),
    CONSTRAINT monitoring_events_recurrence_pattern_check CHECK (((recurrence_pattern)::text = ANY (ARRAY[('yearly'::character varying)::text, ('monthly'::character varying)::text, ('custom'::character varying)::text]))),
    CONSTRAINT monitoring_events_scheduling_type_check CHECK (((scheduling_type)::text = ANY (ARRAY[('relative'::character varying)::text, ('absolute'::character varying)::text, ('hybrid'::character varying)::text]))),
    CONSTRAINT monitoring_events_window_start_absolute_day_type_check CHECK ((((window_start_absolute_day_type)::text = ANY (ARRAY[('date'::character varying)::text, ('weekday'::character varying)::text, ('relative_weekday'::character varying)::text])) OR (window_start_absolute_day_type IS NULL))),
    CONSTRAINT monitoring_events_window_start_type_check CHECK ((((window_start_type)::text = ANY (ARRAY[('relative_days'::character varying)::text, ('absolute_date'::character varying)::text])) OR (window_start_type IS NULL)))
);


--
-- Name: COLUMN monitoring_events.due_after_days; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.due_after_days IS 'Days after monitoring start when this event should be due';


--
-- Name: COLUMN monitoring_events.due_before_days; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.due_before_days IS 'Days before monitoring end when this event must be completed';


--
-- Name: COLUMN monitoring_events.duration_minutes; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.duration_minutes IS 'Expected duration of the event in minutes';


--
-- Name: COLUMN monitoring_events.allows_early_completion; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.allows_early_completion IS 'Whether the event can be completed before the due date';


--
-- Name: COLUMN monitoring_events.reminder_days_before; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.reminder_days_before IS 'Days before due date to send reminder';


--
-- Name: COLUMN monitoring_events.scheduling_type; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.scheduling_type IS 'Type of scheduling: relative to monitoring period, absolute dates, or combination';


--
-- Name: COLUMN monitoring_events.absolute_month; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.absolute_month IS 'Fixed month (1-12) for absolute scheduling';


--
-- Name: COLUMN monitoring_events.absolute_day_type; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.absolute_day_type IS 'How to determine the day: fixed date, weekday, or relative weekday';


--
-- Name: COLUMN monitoring_events.absolute_day; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.absolute_day IS 'Day of month (1-31) when absolute_day_type is date';


--
-- Name: COLUMN monitoring_events.absolute_weekday; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.absolute_weekday IS 'Weekday (1=Monday, 7=Sunday) when using weekday scheduling';


--
-- Name: COLUMN monitoring_events.absolute_week_occurrence; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.absolute_week_occurrence IS 'Which occurrence of weekday (1=first, 2=second, -1=last)';


--
-- Name: COLUMN monitoring_events.absolute_date_rules; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.absolute_date_rules IS 'Complex rules for absolute scheduling in JSON format';


--
-- Name: COLUMN monitoring_events.is_recurring; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.is_recurring IS 'Whether this absolute event recurs multiple times';


--
-- Name: COLUMN monitoring_events.recurrence_pattern; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.recurrence_pattern IS 'How often the absolute event repeats';


--
-- Name: COLUMN monitoring_events.recurrence_interval; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.recurrence_interval IS 'Interval between recurrences (e.g., every 2 years)';


--
-- Name: COLUMN monitoring_events.max_occurrences; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.max_occurrences IS 'Maximum number of occurrences within monitoring period';


--
-- Name: COLUMN monitoring_events.observation_templates; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.observation_templates IS 'Predefined text templates for observations';


--
-- Name: COLUMN monitoring_events.recommendation_templates; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.monitoring_events.recommendation_templates IS 'Predefined text templates for recommendations';


--
-- Name: monitoring_events_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.monitoring_events_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: monitoring_events_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.monitoring_events_id_seq OWNED BY public.monitoring_events.id;


--
-- Name: nationalities; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.nationalities (
    code character varying(10) NOT NULL,
    name_en character varying(100) NOT NULL,
    name_de character varying(100) NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: notifications; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.notifications (
    id uuid NOT NULL,
    type character varying(255) NOT NULL,
    notifiable_type character varying(255) NOT NULL,
    notifiable_id bigint NOT NULL,
    data jsonb NOT NULL,
    read_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: onboarding_tokens; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.onboarding_tokens (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    token character varying(255) NOT NULL,
    expires_at timestamp(0) without time zone NOT NULL,
    used boolean DEFAULT false NOT NULL,
    used_at timestamp(0) without time zone,
    used_by_device_id character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: onboarding_tokens_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.onboarding_tokens_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: onboarding_tokens_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.onboarding_tokens_id_seq OWNED BY public.onboarding_tokens.id;


--
-- Name: operational_divisions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.operational_divisions (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(255),
    type character varying(255) NOT NULL,
    description text,
    address text,
    contact_email character varying(255),
    contact_phone character varying(255),
    is_primary boolean DEFAULT false NOT NULL,
    status character varying(255) DEFAULT 'active'::character varying NOT NULL,
    settings json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    street character varying(255),
    house_number character varying(20),
    postal_code character varying(20),
    city character varying(255),
    country character varying(255) DEFAULT 'Deutschland'::character varying NOT NULL,
    CONSTRAINT operating_units_status_check CHECK (((status)::text = ANY (ARRAY[('active'::character varying)::text, ('inactive'::character varying)::text]))),
    CONSTRAINT operating_units_type_check CHECK (((type)::text = ANY (ARRAY[('eiu'::character varying)::text, ('evu'::character varying)::text])))
);


--
-- Name: operating_units_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.operating_units_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: operating_units_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.operating_units_id_seq OWNED BY public.operational_divisions.id;


--
-- Name: operational_points; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.operational_points (
    id bigint NOT NULL,
    operational_point_id character varying(50) NOT NULL,
    name character varying(255) NOT NULL,
    description character varying(255),
    type character varying(255) NOT NULL,
    uic_code character varying(20),
    latitude numeric(10,7),
    longitude numeric(10,7),
    country_code character varying(2),
    time_zone character varying(50),
    status character varying(255) NOT NULL,
    operational_type character varying(255),
    infrastructure_manager character varying(255),
    metadata json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: operational_points_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.operational_points_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: operational_points_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.operational_points_id_seq OWNED BY public.operational_points.id;


--
-- Name: password_reset_tokens; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.password_reset_tokens (
    email character varying(255) NOT NULL,
    token character varying(255) NOT NULL,
    created_at timestamp(0) without time zone
);


--
-- Name: permissions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.permissions (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    guard_name character varying(255) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: permissions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.permissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: permissions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.permissions_id_seq OWNED BY public.permissions.id;


--
-- Name: personal_access_tokens; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.personal_access_tokens (
    id bigint NOT NULL,
    tokenable_type character varying(255) NOT NULL,
    tokenable_id bigint NOT NULL,
    name text NOT NULL,
    token character varying(64) NOT NULL,
    abilities text,
    last_used_at timestamp(0) without time zone,
    expires_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    device_id character varying(255),
    device_name character varying(255),
    device_bound_at timestamp(0) without time zone
);


--
-- Name: personal_access_tokens_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.personal_access_tokens_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: personal_access_tokens_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.personal_access_tokens_id_seq OWNED BY public.personal_access_tokens.id;


--
-- Name: personnel_audit_logs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.personnel_audit_logs (
    id bigint NOT NULL,
    user_id bigint,
    employee_id bigint,
    model_type character varying(255) NOT NULL,
    model_id bigint NOT NULL,
    action character varying(255) NOT NULL,
    old_values json,
    new_values json,
    ip_address character varying(255),
    user_agent character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT personnel_audit_logs_action_check CHECK (((action)::text = ANY (ARRAY[('create'::character varying)::text, ('update'::character varying)::text, ('delete'::character varying)::text, ('view'::character varying)::text, ('export'::character varying)::text])))
);


--
-- Name: personnel_audit_logs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.personnel_audit_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: personnel_audit_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.personnel_audit_logs_id_seq OWNED BY public.personnel_audit_logs.id;


--
-- Name: professional_experience_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.professional_experience_types (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(255) NOT NULL,
    description text,
    sort_order integer DEFAULT 0 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    name_de character varying(255),
    description_de text
);


--
-- Name: TABLE professional_experience_types; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.professional_experience_types IS 'Professional experience types for training requirement calculations (Personnel)';


--
-- Name: professional_experience_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.professional_experience_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: professional_experience_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.professional_experience_types_id_seq OWNED BY public.professional_experience_types.id;


--
-- Name: qualification_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.qualification_types (
    id bigint NOT NULL,
    code character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    name_de character varying(255) NOT NULL,
    description text,
    category character varying(255) NOT NULL,
    validity_months integer,
    requires_medical boolean DEFAULT false NOT NULL,
    requires_exam boolean DEFAULT false NOT NULL,
    requirements json,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    additional_certificate_section character varying(255),
    CONSTRAINT qualification_types_additional_certificate_section_check CHECK (((additional_certificate_section)::text = ANY (ARRAY[('vehicles'::character varying)::text, ('infrastructure'::character varying)::text])))
);


--
-- Name: COLUMN qualification_types.additional_certificate_section; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.qualification_types.additional_certificate_section IS 'Section for additional certificates: vehicles or infrastructure';


--
-- Name: qualification_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.qualification_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: qualification_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.qualification_types_id_seq OWNED BY public.qualification_types.id;


--
-- Name: role_has_permissions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.role_has_permissions (
    permission_id bigint NOT NULL,
    role_id bigint NOT NULL
);


--
-- Name: roles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.roles (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    guard_name character varying(255) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: roles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.roles_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: roles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.roles_id_seq OWNED BY public.roles.id;


--
-- Name: route_location_learning_requirements; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.route_location_learning_requirements (
    id bigint NOT NULL,
    learning_unit_type_id bigint NOT NULL,
    required_repetitions integer DEFAULT 1 NOT NULL,
    applies_to_return_trip boolean DEFAULT false NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deployment_location_route_requirement_id bigint NOT NULL
);


--
-- Name: TABLE route_location_learning_requirements; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.route_location_learning_requirements IS 'Required learning units for routes/locations (Personnel)';


--
-- Name: route_location_learning_requirements_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.route_location_learning_requirements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: route_location_learning_requirements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.route_location_learning_requirements_id_seq OWNED BY public.route_location_learning_requirements.id;


--
-- Name: safety_instructions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.safety_instructions (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    description text NOT NULL,
    type character varying(255) NOT NULL,
    validity_months integer NOT NULL,
    is_mandatory boolean DEFAULT true NOT NULL,
    target_groups json,
    document_path character varying(255),
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    name_de character varying(255),
    description_de text,
    CONSTRAINT safety_instructions_type_check CHECK (((type)::text = ANY (ARRAY[('general'::character varying)::text, ('workplace'::character varying)::text, ('equipment'::character varying)::text, ('hazardous'::character varying)::text, ('emergency'::character varying)::text])))
);


--
-- Name: safety_instructions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.safety_instructions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: safety_instructions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.safety_instructions_id_seq OWNED BY public.safety_instructions.id;


--
-- Name: security_event_involved_persons; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.security_event_involved_persons (
    id bigint NOT NULL,
    security_event_id bigint NOT NULL,
    employee_id bigint NOT NULL,
    involvement_type character varying(255) NOT NULL,
    responsibility_level character varying(255) DEFAULT 'unknown'::character varying NOT NULL,
    role_description text,
    actions_taken text,
    statement text,
    statement_verified boolean DEFAULT false NOT NULL,
    statement_date timestamp(0) without time zone,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT security_event_involved_persons_involvement_type_check CHECK (((involvement_type)::text = ANY (ARRAY[('directly_involved'::character varying)::text, ('witness'::character varying)::text, ('affected'::character varying)::text, ('responsible'::character varying)::text, ('supervisor'::character varying)::text, ('other'::character varying)::text]))),
    CONSTRAINT security_event_involved_persons_responsibility_level_check CHECK (((responsibility_level)::text = ANY (ARRAY[('not_responsible'::character varying)::text, ('partially_responsible'::character varying)::text, ('fully_responsible'::character varying)::text, ('unknown'::character varying)::text])))
);


--
-- Name: security_event_involved_persons_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.security_event_involved_persons_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: security_event_involved_persons_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.security_event_involved_persons_id_seq OWNED BY public.security_event_involved_persons.id;


--
-- Name: security_events; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.security_events (
    id bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    event_number character varying(255),
    title character varying(255),
    description text,
    immediate_actions_taken text,
    investigation_findings text,
    corrective_actions text,
    preventive_actions text,
    location character varying(255),
    occurrence_time timestamp(0) without time zone,
    occurrence_date date,
    follow_up_required boolean DEFAULT false NOT NULL,
    follow_up_date date,
    closed_at timestamp(0) without time zone,
    attachments json,
    witness_statements json,
    investigation_notes json,
    csm_classification character varying(255),
    reported_by_employee_id bigint,
    assigned_to_employee_id bigint,
    closed_by_employee_id bigint,
    event_type_id bigint,
    severity_level_id bigint,
    event_status_id bigint
);


--
-- Name: security_events_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.security_events_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: security_events_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.security_events_id_seq OWNED BY public.security_events.id;


--
-- Name: sessions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sessions (
    id character varying(255) NOT NULL,
    user_id bigint,
    ip_address character varying(45),
    user_agent text,
    payload text NOT NULL,
    last_activity integer NOT NULL
);


--
-- Name: settings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.settings (
    id bigint NOT NULL,
    name character varying(255) DEFAULT 'Railsky'::character varying NOT NULL,
    contact_name character varying(255),
    contact_email character varying(255),
    contact_phone character varying(255),
    address text,
    postal_code character varying(255),
    city character varying(255),
    country character varying(2) DEFAULT 'DE'::character varying NOT NULL,
    timezone character varying(255) DEFAULT 'Europe/Berlin'::character varying NOT NULL,
    locale character varying(2) DEFAULT 'de'::character varying NOT NULL,
    theme_settings json,
    logo character varying(255),
    default_nationality_code character varying(255),
    design_theme_id bigint,
    timetable_recipients json,
    zlb_sms_settings json,
    trassenflix_settings json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    setup_completed boolean DEFAULT false NOT NULL,
    imprint_text text
);


--
-- Name: settings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.settings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: settings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.settings_id_seq OWNED BY public.settings.id;


--
-- Name: severity_levels; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.severity_levels (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(255) NOT NULL,
    description text,
    color character varying(255) DEFAULT '#6B7280'::character varying NOT NULL,
    level integer DEFAULT 1 NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    name_de character varying(255),
    description_de text
);


--
-- Name: severity_levels_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.severity_levels_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: severity_levels_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.severity_levels_id_seq OWNED BY public.severity_levels.id;


--
-- Name: shift_models; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.shift_models (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(255) NOT NULL,
    description text,
    start_time time(0) without time zone NOT NULL,
    end_time time(0) without time zone NOT NULL,
    break_minutes integer DEFAULT 0 NOT NULL,
    hours numeric(5,2) NOT NULL,
    type character varying(255) NOT NULL,
    weekdays json,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    name_de character varying(255),
    description_de text,
    CONSTRAINT shift_models_type_check CHECK (((type)::text = ANY (ARRAY[('early'::character varying)::text, ('late'::character varying)::text, ('night'::character varying)::text, ('split'::character varying)::text, ('flexible'::character varying)::text])))
);


--
-- Name: shift_models_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.shift_models_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: shift_models_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.shift_models_id_seq OWNED BY public.shift_models.id;


--
-- Name: suspension_action_plan_tasks_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.suspension_action_plan_tasks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: suspension_action_plan_tasks_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.suspension_action_plan_tasks_id_seq OWNED BY public.employee_action_plan_tasks.id;


--
-- Name: suspension_reasons; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.suspension_reasons (
    id bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    name character varying(255) NOT NULL,
    code character varying(255) NOT NULL,
    description text,
    category character varying(255) NOT NULL,
    default_duration_days integer,
    max_duration_days integer,
    requires_review boolean DEFAULT false NOT NULL,
    automatic_review_interval_days integer,
    appeal_allowed boolean DEFAULT true NOT NULL,
    appeal_period_days integer,
    escalation_authority character varying(255),
    template_action_plan text,
    template_conditions text,
    severity_level character varying(255) NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    deleted_at timestamp(0) without time zone,
    name_de character varying(255),
    description_de text
);


--
-- Name: suspension_reasons_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.suspension_reasons_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: suspension_reasons_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.suspension_reasons_id_seq OWNED BY public.suspension_reasons.id;


--
-- Name: suspension_workflow_steps; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.suspension_workflow_steps (
    id bigint NOT NULL,
    employee_suspension_id bigint NOT NULL,
    step_name character varying(255) NOT NULL,
    step_description text,
    step_type character varying(255) NOT NULL,
    step_order integer NOT NULL,
    responsible_role character varying(255) NOT NULL,
    assigned_to_employee_id bigint,
    eligible_approvers json,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    due_date date,
    started_at timestamp(0) without time zone,
    completed_at timestamp(0) without time zone,
    completed_by_employee_id bigint,
    decision character varying(255),
    comments text,
    decision_criteria json,
    attachments json,
    is_required boolean DEFAULT true NOT NULL,
    can_be_skipped boolean DEFAULT false NOT NULL,
    skip_conditions json,
    escalation_rule character varying(255),
    escalation_days integer,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: suspension_workflow_steps_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.suspension_workflow_steps_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: suspension_workflow_steps_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.suspension_workflow_steps_id_seq OWNED BY public.suspension_workflow_steps.id;


--
-- Name: sync_queue; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sync_queue (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    entity_type character varying(100) NOT NULL,
    entity_id bigint NOT NULL,
    action character varying(20) NOT NULL,
    changed_at timestamp(0) without time zone NOT NULL,
    is_processed boolean DEFAULT false NOT NULL,
    processed_at timestamp(0) without time zone,
    change_data text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: sync_queue_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sync_queue_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sync_queue_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sync_queue_id_seq OWNED BY public.sync_queue.id;


--
-- Name: system_settings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.system_settings (
    id bigint NOT NULL,
    key character varying(255) NOT NULL,
    value text,
    type character varying(255) DEFAULT 'string'::character varying NOT NULL,
    description text,
    "group" character varying(255),
    is_encrypted boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: COLUMN system_settings.type; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.system_settings.type IS 'string, boolean, integer, json, encrypted';


--
-- Name: system_settings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.system_settings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: system_settings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.system_settings_id_seq OWNED BY public.system_settings.id;


--
-- Name: time_trackings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.time_trackings (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    duty_roster_entry_id bigint,
    work_date date NOT NULL,
    check_in timestamp(0) without time zone NOT NULL,
    check_out timestamp(0) without time zone,
    break_minutes integer DEFAULT 0 NOT NULL,
    worked_hours numeric(5,2),
    overtime_hours numeric(5,2) DEFAULT '0'::numeric NOT NULL,
    type character varying(255) NOT NULL,
    project character varying(255),
    cost_center character varying(255),
    activities text,
    status character varying(255) NOT NULL,
    approved_by bigint,
    approved_at timestamp(0) without time zone,
    rejection_reason text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT time_trackings_status_check CHECK (((status)::text = ANY (ARRAY[('in_progress'::character varying)::text, ('completed'::character varying)::text, ('approved'::character varying)::text, ('rejected'::character varying)::text]))),
    CONSTRAINT time_trackings_type_check CHECK (((type)::text = ANY (ARRAY[('regular'::character varying)::text, ('overtime'::character varying)::text, ('on_call'::character varying)::text, ('training'::character varying)::text, ('travel'::character varying)::text, ('sick'::character varying)::text, ('vacation'::character varying)::text])))
);


--
-- Name: time_trackings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.time_trackings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: time_trackings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.time_trackings_id_seq OWNED BY public.time_trackings.id;


--
-- Name: tracks; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tracks (
    id bigint NOT NULL,
    track_id character varying(50) NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    track_type character varying(255) NOT NULL,
    length numeric(10,2),
    gauge character varying(10),
    max_speed integer,
    electrification_type character varying(255),
    status character varying(255) NOT NULL,
    operational_point_from bigint,
    operational_point_to bigint,
    geometry json,
    metadata json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: tracks_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.tracks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tracks_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.tracks_id_seq OWNED BY public.tracks.id;


--
-- Name: training_assignment_content_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_assignment_content_items (
    id bigint NOT NULL,
    training_assignment_id bigint NOT NULL,
    training_content_type_id bigint NOT NULL,
    required_repetitions integer NOT NULL,
    completed_repetitions integer DEFAULT 0 NOT NULL,
    modification_reason text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: TABLE training_assignment_content_items; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.training_assignment_content_items IS 'Training content items within assignments (Personnel)';


--
-- Name: training_assignment_content_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_assignment_content_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_assignment_content_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_assignment_content_items_id_seq OWNED BY public.training_assignment_content_items.id;


--
-- Name: training_assignment_route_location_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_assignment_route_location_items (
    id bigint NOT NULL,
    training_assignment_id bigint NOT NULL,
    deployment_location_id bigint NOT NULL,
    training_route_id bigint,
    training_route_section_id bigint,
    training_location_id bigint,
    learning_unit_type_id bigint NOT NULL,
    required_repetitions integer NOT NULL,
    applies_to_return_trip boolean DEFAULT false NOT NULL,
    modification_reason text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    completed_repetitions_outbound integer DEFAULT 0 NOT NULL,
    completed_repetitions_return integer DEFAULT 0 NOT NULL
);


--
-- Name: TABLE training_assignment_route_location_items; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.training_assignment_route_location_items IS 'Route/location knowledge items in assignments (Personnel)';


--
-- Name: training_assignment_route_location_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_assignment_route_location_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_assignment_route_location_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_assignment_route_location_items_id_seq OWNED BY public.training_assignment_route_location_items.id;


--
-- Name: training_assignments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_assignments (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    target_function_id bigint NOT NULL,
    training_manager_id bigint NOT NULL,
    professional_experience_type_id bigint NOT NULL,
    start_date date NOT NULL,
    expected_completion_date date,
    actual_completion_date date,
    status character varying(255) DEFAULT 'draft'::character varying NOT NULL,
    notes text,
    justification_for_reduction text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT training_assignments_status_check CHECK (((status)::text = ANY (ARRAY[('draft'::character varying)::text, ('active'::character varying)::text, ('completed'::character varying)::text, ('cancelled'::character varying)::text])))
);


--
-- Name: TABLE training_assignments; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.training_assignments IS 'Training assignments for employees (Personnel)';


--
-- Name: training_assignments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_assignments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_assignments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_assignments_id_seq OWNED BY public.training_assignments.id;


--
-- Name: training_content_learning_records; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_content_learning_records (
    id bigint NOT NULL,
    training_assignment_id bigint NOT NULL,
    training_assignment_content_item_id bigint NOT NULL,
    trainee_employee_id bigint NOT NULL,
    trainer_employee_id bigint,
    external_trainer_name character varying(255),
    external_trainer_company character varying(255),
    external_trainer_signature bytea,
    completed_date date NOT NULL,
    status character varying(255) DEFAULT 'pending_confirmation'::character varying NOT NULL,
    trainee_notes text,
    trainer_notes text,
    confirmed_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    start_time time(0) without time zone,
    end_time time(0) without time zone,
    shift_name character varying(255),
    duration_value numeric(8,2),
    duration_unit character varying(255),
    used_alternative_ratio boolean DEFAULT false NOT NULL,
    credited_duration numeric(8,2),
    rejection_reason text,
    CONSTRAINT training_content_learning_records_status_check CHECK (((status)::text = ANY (ARRAY[('pending_confirmation'::character varying)::text, ('confirmed'::character varying)::text, ('rejected'::character varying)::text])))
);


--
-- Name: TABLE training_content_learning_records; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.training_content_learning_records IS 'Learning records for training content (Personnel)';


--
-- Name: training_content_learning_records_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_content_learning_records_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_content_learning_records_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_content_learning_records_id_seq OWNED BY public.training_content_learning_records.id;


--
-- Name: training_content_requirements; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_content_requirements (
    id bigint NOT NULL,
    training_content_type_id bigint NOT NULL,
    professional_experience_type_id bigint NOT NULL,
    required_repetitions integer DEFAULT 1 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: TABLE training_content_requirements; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.training_content_requirements IS 'Required repetitions for training content by experience level (Personnel)';


--
-- Name: training_content_requirements_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_content_requirements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_content_requirements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_content_requirements_id_seq OWNED BY public.training_content_requirements.id;


--
-- Name: training_content_type_feedback_forms; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_content_type_feedback_forms (
    id bigint NOT NULL,
    training_content_type_id bigint NOT NULL,
    training_feedback_form_id bigint NOT NULL,
    trainee_must_complete boolean DEFAULT false NOT NULL,
    trainer_must_complete boolean DEFAULT false NOT NULL,
    trainee_can_see_trainer_feedback boolean DEFAULT false NOT NULL,
    trainer_can_see_trainee_feedback boolean DEFAULT true NOT NULL,
    trainer_must_confirm_trainee_feedback boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: TABLE training_content_type_feedback_forms; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.training_content_type_feedback_forms IS 'Feedback forms required for training content types (Personnel)';


--
-- Name: training_content_type_feedback_forms_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_content_type_feedback_forms_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_content_type_feedback_forms_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_content_type_feedback_forms_id_seq OWNED BY public.training_content_type_feedback_forms.id;


--
-- Name: training_content_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_content_types (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(255) NOT NULL,
    description text,
    measurement_unit character varying(255) DEFAULT 'hours'::character varying NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    minimum_duration numeric(8,2),
    has_alternative_ratio boolean DEFAULT false NOT NULL,
    alternative_ratio_label character varying(255),
    alternative_ratio_value numeric(5,2),
    name_de character varying(255),
    description_de text,
    CONSTRAINT training_content_types_measurement_unit_check CHECK (((measurement_unit)::text = ANY (ARRAY[('hours'::character varying)::text, ('shifts'::character varying)::text, ('days'::character varying)::text, ('count'::character varying)::text, ('sessions'::character varying)::text, ('kilometers'::character varying)::text])))
);


--
-- Name: TABLE training_content_types; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.training_content_types IS 'Training content types for personnel training management (Personnel)';


--
-- Name: training_content_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_content_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_content_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_content_types_id_seq OWNED BY public.training_content_types.id;


--
-- Name: training_courses; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_courses (
    id bigint NOT NULL,
    code character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    type character varying(255) NOT NULL,
    category character varying(255) NOT NULL,
    duration_hours integer NOT NULL,
    cost numeric(10,2),
    provider character varying(255),
    validity_months integer,
    prerequisites json,
    target_groups json,
    max_participants integer,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    name_de character varying(255),
    description_de text,
    CONSTRAINT training_courses_category_check CHECK (((category)::text = ANY (ARRAY[('mandatory'::character varying)::text, ('qualification'::character varying)::text, ('development'::character varying)::text, ('safety'::character varying)::text]))),
    CONSTRAINT training_courses_type_check CHECK (((type)::text = ANY (ARRAY[('internal'::character varying)::text, ('external'::character varying)::text, ('online'::character varying)::text, ('practical'::character varying)::text])))
);


--
-- Name: training_courses_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_courses_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_courses_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_courses_id_seq OWNED BY public.training_courses.id;


--
-- Name: training_feedback_forms; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_feedback_forms (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    form_type character varying(255) DEFAULT 'both'::character varying NOT NULL,
    schema jsonb NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT training_feedback_forms_form_type_check CHECK (((form_type)::text = ANY (ARRAY[('trainee'::character varying)::text, ('trainer'::character varying)::text, ('both'::character varying)::text])))
);


--
-- Name: TABLE training_feedback_forms; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.training_feedback_forms IS 'Feedback forms for training evaluation (Personnel)';


--
-- Name: training_feedback_forms_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_feedback_forms_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_feedback_forms_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_feedback_forms_id_seq OWNED BY public.training_feedback_forms.id;


--
-- Name: training_feedback_responses; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_feedback_responses (
    id bigint NOT NULL,
    training_content_learning_record_id bigint,
    training_route_location_learning_record_id bigint,
    training_feedback_form_id bigint NOT NULL,
    submitted_by_employee_id bigint NOT NULL,
    responder_type character varying(255) NOT NULL,
    responses jsonb NOT NULL,
    uploaded_files jsonb,
    has_bad_results boolean DEFAULT false NOT NULL,
    bad_result_fields jsonb,
    status character varying(255) DEFAULT 'submitted'::character varying NOT NULL,
    submitted_at timestamp(0) without time zone,
    confirmed_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT training_feedback_responses_responder_type_check CHECK (((responder_type)::text = ANY (ARRAY[('trainee'::character varying)::text, ('trainer'::character varying)::text]))),
    CONSTRAINT training_feedback_responses_status_check CHECK (((status)::text = ANY (ARRAY[('draft'::character varying)::text, ('submitted'::character varying)::text, ('confirmed'::character varying)::text])))
);


--
-- Name: TABLE training_feedback_responses; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.training_feedback_responses IS 'Feedback responses for training activities (Personnel)';


--
-- Name: training_feedback_responses_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_feedback_responses_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_feedback_responses_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_feedback_responses_id_seq OWNED BY public.training_feedback_responses.id;


--
-- Name: training_locations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_locations (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(255) NOT NULL,
    description text,
    address character varying(255),
    latitude numeric(10,8),
    longitude numeric(11,8),
    metadata jsonb,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: TABLE training_locations; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.training_locations IS 'Training locations for location knowledge training (Personnel)';


--
-- Name: training_locations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_locations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_locations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_locations_id_seq OWNED BY public.training_locations.id;


--
-- Name: training_manager_function_assignments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_manager_function_assignments (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    employee_function_id bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: TABLE training_manager_function_assignments; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.training_manager_function_assignments IS 'Assigns Training Managers to functions they can supervise (Personnel)';


--
-- Name: training_manager_function_assignments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_manager_function_assignments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_manager_function_assignments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_manager_function_assignments_id_seq OWNED BY public.training_manager_function_assignments.id;


--
-- Name: training_route_location_default_learning_requirements; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_route_location_default_learning_requirements (
    id bigint NOT NULL,
    training_route_id bigint,
    training_location_id bigint,
    learning_unit_type_id bigint NOT NULL,
    professional_experience_type_id bigint NOT NULL,
    default_repetitions integer DEFAULT 1 NOT NULL,
    default_return_trip boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: TABLE training_route_location_default_learning_requirements; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.training_route_location_default_learning_requirements IS 'Default learning unit repetitions per route/location, used as a template for deployment location requirements (Personnel)';


--
-- Name: training_route_location_default_learning_requirements_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_route_location_default_learning_requirements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_route_location_default_learning_requirements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_route_location_default_learning_requirements_id_seq OWNED BY public.training_route_location_default_learning_requirements.id;


--
-- Name: training_route_location_learning_records; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_route_location_learning_records (
    id bigint NOT NULL,
    training_assignment_id bigint NOT NULL,
    training_assignment_route_location_item_id bigint NOT NULL,
    training_route_section_id bigint,
    trainee_employee_id bigint NOT NULL,
    trainer_employee_id bigint,
    external_trainer_name character varying(255),
    external_trainer_company character varying(255),
    external_trainer_signature bytea,
    completed_date date NOT NULL,
    is_return_trip boolean DEFAULT false NOT NULL,
    status character varying(255) DEFAULT 'pending_confirmation'::character varying NOT NULL,
    trainee_notes text,
    trainer_notes text,
    confirmed_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    start_time time(0) without time zone,
    end_time time(0) without time zone,
    shift_name character varying(255),
    train_number character varying(255),
    rejection_reason text,
    CONSTRAINT training_route_location_learning_records_status_check CHECK (((status)::text = ANY (ARRAY[('pending_confirmation'::character varying)::text, ('confirmed'::character varying)::text, ('rejected'::character varying)::text])))
);


--
-- Name: TABLE training_route_location_learning_records; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.training_route_location_learning_records IS 'Learning records for route/location knowledge (Personnel)';


--
-- Name: training_route_location_learning_records_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_route_location_learning_records_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_route_location_learning_records_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_route_location_learning_records_id_seq OWNED BY public.training_route_location_learning_records.id;


--
-- Name: training_route_sections; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_route_sections (
    id bigint NOT NULL,
    training_route_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(255) NOT NULL,
    sequence integer DEFAULT 0 NOT NULL,
    length_km numeric(8,2),
    description text,
    metadata jsonb,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    sort_order integer DEFAULT 0 NOT NULL
);


--
-- Name: TABLE training_route_sections; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.training_route_sections IS 'Optional sections within training routes (Personnel)';


--
-- Name: training_route_sections_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_route_sections_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_route_sections_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_route_sections_id_seq OWNED BY public.training_route_sections.id;


--
-- Name: training_routes; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.training_routes (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(255) NOT NULL,
    description text,
    length_km numeric(8,2),
    metadata jsonb,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: TABLE training_routes; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.training_routes IS 'Training routes for route knowledge training (Personnel)';


--
-- Name: training_routes_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.training_routes_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: training_routes_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.training_routes_id_seq OWNED BY public.training_routes.id;


--
-- Name: translations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.translations (
    id bigint NOT NULL,
    key character varying(255) NOT NULL,
    locale character varying(5) NOT NULL,
    value text NOT NULL,
    "group" character varying(255),
    context text,
    notes text,
    placeholders json,
    is_html boolean DEFAULT false NOT NULL,
    is_system boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: translations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.translations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: translations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.translations_id_seq OWNED BY public.translations.id;


--
-- Name: user_operational_divisions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.user_operational_divisions (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    operational_division_id bigint NOT NULL,
    role character varying(255),
    permissions json,
    is_manager boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: user_operating_units_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.user_operating_units_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_operating_units_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.user_operating_units_id_seq OWNED BY public.user_operational_divisions.id;


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    email character varying(255) NOT NULL,
    email_verified_at timestamp(0) without time zone,
    password character varying(255) NOT NULL,
    remember_token character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    user_type character varying(255) DEFAULT 'user'::character varying NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    google2fa_secret character varying(255),
    google2fa_enabled boolean DEFAULT false NOT NULL,
    last_login_at timestamp(0) without time zone,
    timezone character varying(255) DEFAULT 'Europe/Berlin'::character varying NOT NULL,
    locale character varying(2) DEFAULT 'de'::character varying NOT NULL,
    avatar character varying(255),
    preferences json,
    employee_id bigint,
    signature_path character varying(500),
    tenant_id bigint,
    CONSTRAINT users_user_type_check CHECK (((user_type)::text = ANY (ARRAY[('super_admin'::character varying)::text, ('tenant_admin'::character varying)::text, ('user'::character varying)::text])))
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: vacation_entitlements; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.vacation_entitlements (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    year integer NOT NULL,
    entitled_days integer NOT NULL,
    extra_days integer DEFAULT 0 NOT NULL,
    taken_days numeric(5,2) DEFAULT '0'::numeric NOT NULL,
    planned_days numeric(5,2) DEFAULT '0'::numeric NOT NULL,
    remaining_days numeric(5,2) NOT NULL,
    carry_over_deadline date,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: vacation_entitlements_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.vacation_entitlements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: vacation_entitlements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.vacation_entitlements_id_seq OWNED BY public.vacation_entitlements.id;


--
-- Name: work_accidents; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.work_accidents (
    id bigint NOT NULL,
    employee_id bigint NOT NULL,
    accident_date timestamp(0) without time zone NOT NULL,
    location character varying(255) NOT NULL,
    description text NOT NULL,
    severity character varying(255) NOT NULL,
    reported_to_authorities boolean DEFAULT false NOT NULL,
    report_date date,
    report_number character varying(255),
    days_lost integer DEFAULT 0 NOT NULL,
    return_to_work_date date,
    witnesses json,
    measures_taken text,
    prevention_measures text,
    document_path character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT work_accidents_severity_check CHECK (((severity)::text = ANY (ARRAY[('minor'::character varying)::text, ('moderate'::character varying)::text, ('severe'::character varying)::text, ('fatal'::character varying)::text])))
);


--
-- Name: work_accidents_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.work_accidents_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: work_accidents_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.work_accidents_id_seq OWNED BY public.work_accidents.id;


--
-- Name: zlb_books; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.zlb_books (
    id bigint NOT NULL,
    zlb_configuration_id bigint NOT NULL,
    date date NOT NULL,
    zugleiter_user_id bigint,
    started_at timestamp(0) without time zone,
    closed_at timestamp(0) without time zone,
    status character varying(255) DEFAULT 'open'::character varying NOT NULL,
    pdf_path character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT zlb_books_status_check CHECK (((status)::text = ANY (ARRAY[('open'::character varying)::text, ('closed'::character varying)::text])))
);


--
-- Name: COLUMN zlb_books.pdf_path; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_books.pdf_path IS 'Path to generated PDF after book closure';


--
-- Name: zlb_books_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.zlb_books_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: zlb_books_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.zlb_books_id_seq OWNED BY public.zlb_books.id;


--
-- Name: zlb_configurations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.zlb_configurations (
    id bigint NOT NULL,
    inf_line_id bigint,
    name character varying(255) NOT NULL,
    zugleiter_standort character varying(255),
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: COLUMN zlb_configurations.zugleiter_standort; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_configurations.zugleiter_standort IS 'Location/designation of the Zugleiter position';


--
-- Name: zlb_configurations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.zlb_configurations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: zlb_configurations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.zlb_configurations_id_seq OWNED BY public.zlb_configurations.id;


--
-- Name: zlb_entries; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.zlb_entries (
    id bigint NOT NULL,
    zlb_book_id bigint NOT NULL,
    sequence_number smallint NOT NULL,
    train_number character varying(255) NOT NULL,
    inf_train_path_id bigint,
    direction character varying(255) DEFAULT 'outbound'::character varying NOT NULL,
    is_carryover boolean DEFAULT false NOT NULL,
    entry_type character varying(255) DEFAULT 'regular'::character varying NOT NULL,
    drive_request_at timestamp(0) without time zone,
    section_status_overview jsonb,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    start_station_config_id bigint,
    end_station_config_id bigint,
    CONSTRAINT zlb_entries_direction_check CHECK (((direction)::text = ANY (ARRAY[('outbound'::character varying)::text, ('inbound'::character varying)::text]))),
    CONSTRAINT zlb_entries_entry_type_check CHECK (((entry_type)::text = ANY (ARRAY[('regular'::character varying)::text, ('crossing'::character varying)::text, ('overtaking'::character varying)::text])))
);


--
-- Name: COLUMN zlb_entries.sequence_number; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_entries.sequence_number IS 'Running number within the book';


--
-- Name: COLUMN zlb_entries.train_number; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_entries.train_number IS 'Zugnummer — sole reference to the train; no driver details stored';


--
-- Name: COLUMN zlb_entries.inf_train_path_id; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_entries.inf_train_path_id IS 'Optional link to planned InfTrainPath';


--
-- Name: COLUMN zlb_entries.direction; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_entries.direction IS 'outbound = left-to-right, inbound = right-to-left in the book';


--
-- Name: COLUMN zlb_entries.is_carryover; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_entries.is_carryover IS 'Übertrag from previous book/day';


--
-- Name: COLUMN zlb_entries.drive_request_at; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_entries.drive_request_at IS 'Time the Tf requested permission to drive (Fahranfrage)';


--
-- Name: COLUMN zlb_entries.section_status_overview; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_entries.section_status_overview IS 'Quick-access cache: {station_config_id: occupied|free}';


--
-- Name: COLUMN zlb_entries.start_station_config_id; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_entries.start_station_config_id IS 'Station where this train enters the Zugleitstrecke';


--
-- Name: COLUMN zlb_entries.end_station_config_id; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_entries.end_station_config_id IS 'Station where this train exits the Zugleitstrecke';


--
-- Name: zlb_entries_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.zlb_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: zlb_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.zlb_entries_id_seq OWNED BY public.zlb_entries.id;


--
-- Name: zlb_entry_messages; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.zlb_entry_messages (
    id bigint NOT NULL,
    zlb_entry_id bigint NOT NULL,
    zlb_station_config_id bigint NOT NULL,
    message_type character varying(50) NOT NULL,
    time_hour smallint,
    time_minute smallint,
    recorded_by_user_id bigint,
    notes text,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    track_code character varying(50)
);


--
-- Name: COLUMN zlb_entry_messages.time_hour; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_entry_messages.time_hour IS 'Hour of the message time (0-23)';


--
-- Name: COLUMN zlb_entry_messages.time_minute; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_entry_messages.time_minute IS 'Minute of the message time (0-59)';


--
-- Name: COLUMN zlb_entry_messages.track_code; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_entry_messages.track_code IS 'Track identifier for multi-track stations (e.g. "Gleis 1")';


--
-- Name: zlb_entry_messages_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.zlb_entry_messages_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: zlb_entry_messages_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.zlb_entry_messages_id_seq OWNED BY public.zlb_entry_messages.id;


--
-- Name: zlb_entry_ril408; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.zlb_entry_ril408 (
    id bigint NOT NULL,
    zlb_entry_id bigint NOT NULL,
    zlb_station_config_id bigint NOT NULL,
    side character varying(255) NOT NULL,
    annahme_h smallint,
    annahme_m smallint,
    gemeldete_abfahrt_h smallint,
    gemeldete_abfahrt_m smallint,
    abfahrt_h smallint,
    abfahrt_m smallint,
    rueckmeldung_h smallint,
    rueckmeldung_m smallint,
    CONSTRAINT zlb_entry_ril408_side_check CHECK (((side)::text = ANY (ARRAY[('left'::character varying)::text, ('right'::character varying)::text])))
);


--
-- Name: COLUMN zlb_entry_ril408.zlb_station_config_id; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_entry_ril408.zlb_station_config_id IS 'Reference to the border station with has_ril408_interface=true';


--
-- Name: COLUMN zlb_entry_ril408.side; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_entry_ril408.side IS 'left = start of Zugleitstrecke (Ril408 columns on left), right = end (columns on right)';


--
-- Name: zlb_entry_ril408_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.zlb_entry_ril408_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: zlb_entry_ril408_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.zlb_entry_ril408_id_seq OWNED BY public.zlb_entry_ril408.id;


--
-- Name: zlb_remarks; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.zlb_remarks (
    id bigint NOT NULL,
    zlb_entry_id bigint NOT NULL,
    remark_text text NOT NULL,
    recorded_by_user_id bigint,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: zlb_remarks_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.zlb_remarks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: zlb_remarks_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.zlb_remarks_id_seq OWNED BY public.zlb_remarks.id;


--
-- Name: zlb_section_lock_logs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.zlb_section_lock_logs (
    id bigint NOT NULL,
    zlb_section_lock_id bigint NOT NULL,
    action character varying(255) NOT NULL,
    action_by_user_id bigint NOT NULL,
    action_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    reason_note text,
    CONSTRAINT zlb_section_lock_logs_action_check CHECK (((action)::text = ANY (ARRAY[('locked'::character varying)::text, ('unlocked'::character varying)::text, ('modified'::character varying)::text])))
);


--
-- Name: zlb_section_lock_logs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.zlb_section_lock_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: zlb_section_lock_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.zlb_section_lock_logs_id_seq OWNED BY public.zlb_section_lock_logs.id;


--
-- Name: zlb_section_locks; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.zlb_section_locks (
    id bigint NOT NULL,
    zlb_book_id bigint NOT NULL,
    zlb_station_config_id bigint NOT NULL,
    lock_type character varying(255) NOT NULL,
    reason_text text,
    locked_from timestamp(0) without time zone NOT NULL,
    locked_until timestamp(0) without time zone,
    requires_elevated_permission boolean DEFAULT false NOT NULL,
    locked_by_user_id bigint NOT NULL,
    unlocked_by_user_id bigint,
    unlocked_at timestamp(0) without time zone,
    status character varying(255) DEFAULT 'active'::character varying NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT zlb_section_locks_lock_type_check CHECK (((lock_type)::text = ANY (ARRAY[('Ereignis'::character varying)::text, ('Baugleis'::character varying)::text, ('Inspektion'::character varying)::text, ('technische_Stoerung'::character varying)::text, ('sonstige'::character varying)::text]))),
    CONSTRAINT zlb_section_locks_status_check CHECK (((status)::text = ANY (ARRAY[('active'::character varying)::text, ('lifted'::character varying)::text])))
);


--
-- Name: COLUMN zlb_section_locks.zlb_station_config_id; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_section_locks.zlb_station_config_id IS 'The station BEFORE the locked section (lock extends to the next station)';


--
-- Name: COLUMN zlb_section_locks.requires_elevated_permission; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_section_locks.requires_elevated_permission IS 'Only users with role zlb_supervisor or higher can manage this lock';


--
-- Name: zlb_section_locks_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.zlb_section_locks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: zlb_section_locks_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.zlb_section_locks_id_seq OWNED BY public.zlb_section_locks.id;


--
-- Name: zlb_station_configs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.zlb_station_configs (
    id bigint NOT NULL,
    zlb_configuration_id bigint NOT NULL,
    inf_element_id bigint,
    sort_order integer DEFAULT 0 NOT NULL,
    is_staffed boolean DEFAULT true NOT NULL,
    section_operation_mode_to_next character varying(255) DEFAULT 'zlb'::character varying NOT NULL,
    has_ril408_interface boolean DEFAULT false NOT NULL,
    is_start_station boolean DEFAULT false NOT NULL,
    is_end_station boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT zlb_station_configs_section_operation_mode_to_next_check CHECK (((section_operation_mode_to_next)::text = ANY (ARRAY[('zlb'::character varying)::text, ('zmb'::character varying)::text])))
);


--
-- Name: COLUMN zlb_station_configs.inf_element_id; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_station_configs.inf_element_id IS 'Reference to InfElement (Betriebsstelle)';


--
-- Name: COLUMN zlb_station_configs.sort_order; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_station_configs.sort_order IS 'Left-to-right order in the Zugmeldebuch table';


--
-- Name: COLUMN zlb_station_configs.is_staffed; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_station_configs.is_staffed IS 'Staffed station (besetzt=true, grey background) or unstaffed (unbesetzt=false, white)';


--
-- Name: COLUMN zlb_station_configs.section_operation_mode_to_next; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_station_configs.section_operation_mode_to_next IS 'Operation mode of the section TOWARDS next station: zlb=Zugleitbetrieb (Ril 436), zmb=Zugmeldebetrieb (Ril 408)';


--
-- Name: COLUMN zlb_station_configs.has_ril408_interface; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_station_configs.has_ril408_interface IS 'Station borders the Zugleitstrecke and interfaces with Ril 408 neighbour';


--
-- Name: COLUMN zlb_station_configs.is_start_station; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_station_configs.is_start_station IS 'First station of the Zugleitstrecke — Ril 408 columns appear on the LEFT';


--
-- Name: COLUMN zlb_station_configs.is_end_station; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_station_configs.is_end_station IS 'Last station of the Zugleitstrecke — Ril 408 columns appear on the RIGHT';


--
-- Name: zlb_station_configs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.zlb_station_configs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: zlb_station_configs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.zlb_station_configs_id_seq OWNED BY public.zlb_station_configs.id;


--
-- Name: zlb_station_location_messages; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.zlb_station_location_messages (
    id bigint NOT NULL,
    zlb_station_config_id bigint NOT NULL,
    message_text text NOT NULL,
    sort_order smallint DEFAULT '0'::smallint NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: zlb_station_location_messages_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.zlb_station_location_messages_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: zlb_station_location_messages_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.zlb_station_location_messages_id_seq OWNED BY public.zlb_station_location_messages.id;


--
-- Name: zlb_telephone_books; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.zlb_telephone_books (
    id bigint NOT NULL,
    zlb_configuration_id bigint NOT NULL,
    zlb_station_config_id bigint NOT NULL,
    date date NOT NULL,
    obffdl_user_id bigint,
    started_at timestamp(0) without time zone,
    closed_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: COLUMN zlb_telephone_books.obffdl_user_id; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_telephone_books.obffdl_user_id IS 'örtlicher BfFdl user';


--
-- Name: zlb_telephone_books_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.zlb_telephone_books_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: zlb_telephone_books_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.zlb_telephone_books_id_seq OWNED BY public.zlb_telephone_books.id;


--
-- Name: zlb_telephone_entries; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.zlb_telephone_entries (
    id bigint NOT NULL,
    zlb_telephone_book_id bigint NOT NULL,
    sequence_number smallint NOT NULL,
    time_hour smallint NOT NULL,
    time_minute smallint NOT NULL,
    conversation_partner character varying(255) NOT NULL,
    zug_or_rf character varying(255),
    zuglaufstelle character varying(255),
    message_type character varying(255) NOT NULL,
    message_text text NOT NULL,
    notes text,
    status character varying(255) DEFAULT 'valid'::character varying NOT NULL,
    invalidated_at timestamp(0) without time zone,
    invalidated_by_user_id bigint,
    invalidation_reason text,
    created_by_user_id bigint,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp(0) without time zone,
    CONSTRAINT zlb_telephone_entries_message_type_check CHECK (((message_type)::text = ANY (ARRAY[('Fe'::character varying)::text, ('Ak'::character varying)::text, ('Ve'::character varying)::text, ('As'::character varying)::text, ('FsE'::character varying)::text, ('sonstige'::character varying)::text]))),
    CONSTRAINT zlb_telephone_entries_status_check CHECK (((status)::text = ANY (ARRAY[('valid'::character varying)::text, ('invalidated'::character varying)::text])))
);


--
-- Name: COLUMN zlb_telephone_entries.conversation_partner; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_telephone_entries.conversation_partner IS 'Gesprächspartner';


--
-- Name: COLUMN zlb_telephone_entries.zug_or_rf; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_telephone_entries.zug_or_rf IS 'Zugnummer or "Rf" (Rangierfahrt)';


--
-- Name: COLUMN zlb_telephone_entries.zuglaufstelle; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_telephone_entries.zuglaufstelle IS 'Zuglaufstelle referenced in the message';


--
-- Name: COLUMN zlb_telephone_entries.message_text; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.zlb_telephone_entries.message_text IS 'Wortlaut der Meldung';


--
-- Name: zlb_telephone_entries_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.zlb_telephone_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: zlb_telephone_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.zlb_telephone_entries_id_seq OWNED BY public.zlb_telephone_entries.id;


--
-- Name: zlb_telephone_entry_logs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.zlb_telephone_entry_logs (
    id bigint NOT NULL,
    zlb_telephone_entry_id bigint NOT NULL,
    action character varying(255) NOT NULL,
    action_by_user_id bigint NOT NULL,
    action_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    note text,
    CONSTRAINT zlb_telephone_entry_logs_action_check CHECK (((action)::text = ANY (ARRAY[('created'::character varying)::text, ('invalidated'::character varying)::text, ('restored'::character varying)::text])))
);


--
-- Name: zlb_telephone_entry_logs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.zlb_telephone_entry_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: zlb_telephone_entry_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.zlb_telephone_entry_logs_id_seq OWNED BY public.zlb_telephone_entry_logs.id;


--
-- Name: absences id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.absences ALTER COLUMN id SET DEFAULT nextval('public.absences_id_seq'::regclass);


--
-- Name: additional_certificate_language_skills id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.additional_certificate_language_skills ALTER COLUMN id SET DEFAULT nextval('public.additional_certificate_language_skills_id_seq'::regclass);


--
-- Name: additional_certificate_qualifications id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.additional_certificate_qualifications ALTER COLUMN id SET DEFAULT nextval('public.additional_certificate_qualifications_id_seq'::regclass);


--
-- Name: additional_certificates id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.additional_certificates ALTER COLUMN id SET DEFAULT nextval('public.additional_certificates_id_seq'::regclass);


--
-- Name: api_keys id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.api_keys ALTER COLUMN id SET DEFAULT nextval('public.api_keys_id_seq'::regclass);


--
-- Name: api_request_logs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.api_request_logs ALTER COLUMN id SET DEFAULT nextval('public.api_request_logs_id_seq'::regclass);


--
-- Name: audit_logs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_logs ALTER COLUMN id SET DEFAULT nextval('public.audit_logs_id_seq'::regclass);


--
-- Name: authority_report_settings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.authority_report_settings ALTER COLUMN id SET DEFAULT nextval('public.authority_report_settings_id_seq'::regclass);


--
-- Name: authority_reports id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.authority_reports ALTER COLUMN id SET DEFAULT nextval('public.authority_reports_id_seq'::regclass);


--
-- Name: deployment_location_route_requirements id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deployment_location_route_requirements ALTER COLUMN id SET DEFAULT nextval('public.deployment_location_route_requirements_id_seq'::regclass);


--
-- Name: deployment_locations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deployment_locations ALTER COLUMN id SET DEFAULT nextval('public.deployment_locations_id_seq'::regclass);


--
-- Name: design_themes id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.design_themes ALTER COLUMN id SET DEFAULT nextval('public.design_themes_id_seq'::regclass);


--
-- Name: document_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.document_types ALTER COLUMN id SET DEFAULT nextval('public.document_types_id_seq'::regclass);


--
-- Name: driving_licenses id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.driving_licenses ALTER COLUMN id SET DEFAULT nextval('public.driving_licenses_id_seq'::regclass);


--
-- Name: duty_roster_entries id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.duty_roster_entries ALTER COLUMN id SET DEFAULT nextval('public.duty_roster_entries_id_seq'::regclass);


--
-- Name: duty_rosters id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.duty_rosters ALTER COLUMN id SET DEFAULT nextval('public.duty_rosters_id_seq'::regclass);


--
-- Name: email_logs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.email_logs ALTER COLUMN id SET DEFAULT nextval('public.email_logs_id_seq'::regclass);


--
-- Name: employee_action_plan_task_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_action_plan_task_types ALTER COLUMN id SET DEFAULT nextval('public.action_plan_task_types_id_seq'::regclass);


--
-- Name: employee_action_plan_tasks id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_action_plan_tasks ALTER COLUMN id SET DEFAULT nextval('public.suspension_action_plan_tasks_id_seq'::regclass);


--
-- Name: employee_action_plans id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_action_plans ALTER COLUMN id SET DEFAULT nextval('public.employee_action_plans_id_seq'::regclass);


--
-- Name: employee_division_assignments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_division_assignments ALTER COLUMN id SET DEFAULT nextval('public.employee_division_assignments_id_seq'::regclass);


--
-- Name: employee_documents id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_documents ALTER COLUMN id SET DEFAULT nextval('public.employee_documents_id_seq'::regclass);


--
-- Name: employee_field_requirements id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_field_requirements ALTER COLUMN id SET DEFAULT nextval('public.employee_field_requirements_id_seq'::regclass);


--
-- Name: employee_function_assignments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_function_assignments ALTER COLUMN id SET DEFAULT nextval('public.employee_function_assignments_id_seq'::regclass);


--
-- Name: employee_functions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_functions ALTER COLUMN id SET DEFAULT nextval('public.employee_functions_id_seq'::regclass);


--
-- Name: employee_hierarchies id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_hierarchies ALTER COLUMN id SET DEFAULT nextval('public.employee_hierarchies_id_seq'::regclass);


--
-- Name: employee_monitoring_event_executions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_monitoring_event_executions ALTER COLUMN id SET DEFAULT nextval('public.employee_monitoring_event_executions_id_seq'::regclass);


--
-- Name: employee_monitorings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_monitorings ALTER COLUMN id SET DEFAULT nextval('public.employee_monitorings_id_seq'::regclass);


--
-- Name: employee_notes id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_notes ALTER COLUMN id SET DEFAULT nextval('public.employee_notes_id_seq'::regclass);


--
-- Name: employee_qualifications id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_qualifications ALTER COLUMN id SET DEFAULT nextval('public.employee_qualifications_id_seq'::regclass);


--
-- Name: employee_safety_instructions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_safety_instructions ALTER COLUMN id SET DEFAULT nextval('public.employee_safety_instructions_id_seq'::regclass);


--
-- Name: employee_suspensions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_suspensions ALTER COLUMN id SET DEFAULT nextval('public.employee_suspensions_id_seq'::regclass);


--
-- Name: employee_trainings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_trainings ALTER COLUMN id SET DEFAULT nextval('public.employee_trainings_id_seq'::regclass);


--
-- Name: employees id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employees ALTER COLUMN id SET DEFAULT nextval('public.employees_id_seq'::regclass);


--
-- Name: event_factors id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.event_factors ALTER COLUMN id SET DEFAULT nextval('public.event_factors_id_seq'::regclass);


--
-- Name: event_statuses id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.event_statuses ALTER COLUMN id SET DEFAULT nextval('public.event_statuses_id_seq'::regclass);


--
-- Name: event_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.event_types ALTER COLUMN id SET DEFAULT nextval('public.event_types_id_seq'::regclass);


--
-- Name: exam_assessment_approvals id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessment_approvals ALTER COLUMN id SET DEFAULT nextval('public.exam_assessment_approvals_id_seq'::regclass);


--
-- Name: exam_assessment_form_competencies id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessment_form_competencies ALTER COLUMN id SET DEFAULT nextval('public.exam_assessment_form_competencies_id_seq'::regclass);


--
-- Name: exam_assessment_forms id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessment_forms ALTER COLUMN id SET DEFAULT nextval('public.exam_assessment_forms_id_seq'::regclass);


--
-- Name: exam_assessments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessments ALTER COLUMN id SET DEFAULT nextval('public.exam_assessments_id_seq'::regclass);


--
-- Name: exam_certificate_layouts id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_certificate_layouts ALTER COLUMN id SET DEFAULT nextval('public.exam_certificate_layouts_id_seq'::regclass);


--
-- Name: exam_certificates id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_certificates ALTER COLUMN id SET DEFAULT nextval('public.exam_certificates_id_seq'::regclass);


--
-- Name: exam_eligibility_criteria id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_eligibility_criteria ALTER COLUMN id SET DEFAULT nextval('public.exam_eligibility_criteria_id_seq'::regclass);


--
-- Name: exam_registration_forms id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_registration_forms ALTER COLUMN id SET DEFAULT nextval('public.exam_registration_forms_id_seq'::regclass);


--
-- Name: exam_registrations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_registrations ALTER COLUMN id SET DEFAULT nextval('public.exam_registrations_id_seq'::regclass);


--
-- Name: exam_session_examiners id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_session_examiners ALTER COLUMN id SET DEFAULT nextval('public.exam_session_examiners_id_seq'::regclass);


--
-- Name: exam_sessions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_sessions ALTER COLUMN id SET DEFAULT nextval('public.exam_sessions_id_seq'::regclass);


--
-- Name: exam_type_sequences id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_type_sequences ALTER COLUMN id SET DEFAULT nextval('public.exam_type_sequences_id_seq'::regclass);


--
-- Name: exam_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_types ALTER COLUMN id SET DEFAULT nextval('public.exam_types_id_seq'::regclass);


--
-- Name: failed_jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs ALTER COLUMN id SET DEFAULT nextval('public.failed_jobs_id_seq'::regclass);


--
-- Name: function_assignment_division_visibilities id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.function_assignment_division_visibilities ALTER COLUMN id SET DEFAULT nextval('public.function_assignment_division_visibilities_id_seq'::regclass);


--
-- Name: function_assignment_division_visibility id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.function_assignment_division_visibility ALTER COLUMN id SET DEFAULT nextval('public.function_assignment_division_visibility_id_seq'::regclass);


--
-- Name: function_monitoring_event_type_permissions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.function_monitoring_event_type_permissions ALTER COLUMN id SET DEFAULT nextval('public.function_monitoring_event_type_permissions_id_seq'::regclass);


--
-- Name: inf_checklist_item_inspection_events id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_checklist_item_inspection_events ALTER COLUMN id SET DEFAULT nextval('public.inf_checklist_item_inspection_events_id_seq'::regclass);


--
-- Name: inf_defect_severity_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_defect_severity_types ALTER COLUMN id SET DEFAULT nextval('public.inf_defect_severity_types_id_seq'::regclass);


--
-- Name: inf_defects id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_defects ALTER COLUMN id SET DEFAULT nextval('public.inf_defects_id_seq'::regclass);


--
-- Name: inf_element_attribute_values id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_element_attribute_values ALTER COLUMN id SET DEFAULT nextval('public.inf_element_attribute_values_id_seq'::regclass);


--
-- Name: inf_element_type_attributes id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_element_type_attributes ALTER COLUMN id SET DEFAULT nextval('public.inf_element_type_attributes_id_seq'::regclass);


--
-- Name: inf_element_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_element_types ALTER COLUMN id SET DEFAULT nextval('public.inf_element_types_id_seq'::regclass);


--
-- Name: inf_elements id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_elements ALTER COLUMN id SET DEFAULT nextval('public.inf_elements_id_seq'::regclass);


--
-- Name: inf_inspection_checklist_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_checklist_items ALTER COLUMN id SET DEFAULT nextval('public.inf_inspection_checklist_items_id_seq'::regclass);


--
-- Name: inf_inspection_checklist_results id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_checklist_results ALTER COLUMN id SET DEFAULT nextval('public.inf_inspection_checklist_results_id_seq'::regclass);


--
-- Name: inf_inspection_checklists id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_checklists ALTER COLUMN id SET DEFAULT nextval('public.inf_inspection_checklists_id_seq'::regclass);


--
-- Name: inf_inspection_criteria_results id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_criteria_results ALTER COLUMN id SET DEFAULT nextval('public.inf_inspection_criteria_results_id_seq'::regclass);


--
-- Name: inf_inspection_cycles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_cycles ALTER COLUMN id SET DEFAULT nextval('public.inf_inspection_cycles_id_seq'::regclass);


--
-- Name: inf_inspection_events id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_events ALTER COLUMN id SET DEFAULT nextval('public.inf_inspection_events_id_seq'::regclass);


--
-- Name: inf_inspection_executions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_executions ALTER COLUMN id SET DEFAULT nextval('public.inf_inspection_executions_id_seq'::regclass);


--
-- Name: inf_level_crossing_log_entries id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossing_log_entries ALTER COLUMN id SET DEFAULT nextval('public.inf_level_crossing_log_entries_id_seq'::regclass);


--
-- Name: inf_level_crossing_sight_measurements id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossing_sight_measurements ALTER COLUMN id SET DEFAULT nextval('public.inf_level_crossing_sight_measurements_id_seq'::regclass);


--
-- Name: inf_level_crossing_sight_results id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossing_sight_results ALTER COLUMN id SET DEFAULT nextval('public.inf_level_crossing_sight_results_id_seq'::regclass);


--
-- Name: inf_level_crossing_signs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossing_signs ALTER COLUMN id SET DEFAULT nextval('public.inf_level_crossing_signs_id_seq'::regclass);


--
-- Name: inf_level_crossing_traffic_counts id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossing_traffic_counts ALTER COLUMN id SET DEFAULT nextval('public.inf_level_crossing_traffic_counts_id_seq'::regclass);


--
-- Name: inf_level_crossings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossings ALTER COLUMN id SET DEFAULT nextval('public.inf_level_crossings_id_seq'::regclass);


--
-- Name: inf_line_sections id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_line_sections ALTER COLUMN id SET DEFAULT nextval('public.inf_line_sections_id_seq'::regclass);


--
-- Name: inf_lines id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_lines ALTER COLUMN id SET DEFAULT nextval('public.inf_lines_id_seq'::regclass);


--
-- Name: inf_railway_operators id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_railway_operators ALTER COLUMN id SET DEFAULT nextval('public.inf_railway_operators_id_seq'::regclass);


--
-- Name: inf_restriction_icons id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_restriction_icons ALTER COLUMN id SET DEFAULT nextval('public.inf_restriction_icons_id_seq'::regclass);


--
-- Name: inf_speed_chart_versions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_speed_chart_versions ALTER COLUMN id SET DEFAULT nextval('public.inf_speed_chart_versions_id_seq'::regclass);


--
-- Name: inf_speed_restrictions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_speed_restrictions ALTER COLUMN id SET DEFAULT nextval('public.inf_speed_restrictions_id_seq'::regclass);


--
-- Name: inf_stop_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_stop_types ALTER COLUMN id SET DEFAULT nextval('public.inf_stop_types_id_seq'::regclass);


--
-- Name: inf_symbol_library id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_symbol_library ALTER COLUMN id SET DEFAULT nextval('public.inf_symbol_library_id_seq'::regclass);


--
-- Name: inf_timetable_location_messages id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_timetable_location_messages ALTER COLUMN id SET DEFAULT nextval('public.inf_timetable_location_messages_id_seq'::regclass);


--
-- Name: inf_timetable_prices id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_timetable_prices ALTER COLUMN id SET DEFAULT nextval('public.inf_timetable_prices_id_seq'::regclass);


--
-- Name: inf_timetable_stop_defaults id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_timetable_stop_defaults ALTER COLUMN id SET DEFAULT nextval('public.inf_timetable_stop_defaults_id_seq'::regclass);


--
-- Name: inf_train_path_day_variations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_day_variations ALTER COLUMN id SET DEFAULT nextval('public.inf_train_path_day_variations_id_seq'::regclass);


--
-- Name: inf_train_path_operating_days id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_operating_days ALTER COLUMN id SET DEFAULT nextval('public.inf_train_path_operating_days_id_seq'::regclass);


--
-- Name: inf_train_path_order_documents id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_order_documents ALTER COLUMN id SET DEFAULT nextval('public.inf_train_path_order_documents_id_seq'::regclass);


--
-- Name: inf_train_path_orders id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_orders ALTER COLUMN id SET DEFAULT nextval('public.inf_train_path_orders_id_seq'::regclass);


--
-- Name: inf_train_path_stops id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_stops ALTER COLUMN id SET DEFAULT nextval('public.inf_train_path_stops_id_seq'::regclass);


--
-- Name: inf_train_path_umlaeufe id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_umlaeufe ALTER COLUMN id SET DEFAULT nextval('public.inf_train_path_umlaeufe_id_seq'::regclass);


--
-- Name: inf_train_paths id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_paths ALTER COLUMN id SET DEFAULT nextval('public.inf_train_paths_id_seq'::regclass);


--
-- Name: inf_travel_times id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_travel_times ALTER COLUMN id SET DEFAULT nextval('public.inf_travel_times_id_seq'::regclass);


--
-- Name: inf_user_line_assignments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_user_line_assignments ALTER COLUMN id SET DEFAULT nextval('public.inf_user_line_assignments_id_seq'::regclass);


--
-- Name: inf_vehicle_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_vehicle_types ALTER COLUMN id SET DEFAULT nextval('public.inf_vehicle_types_id_seq'::regclass);


--
-- Name: inf_zuglaufmeldung_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_zuglaufmeldung_types ALTER COLUMN id SET DEFAULT nextval('public.inf_zuglaufmeldung_types_id_seq'::regclass);


--
-- Name: installed_modules id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.installed_modules ALTER COLUMN id SET DEFAULT nextval('public.installed_modules_id_seq'::regclass);


--
-- Name: jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jobs ALTER COLUMN id SET DEFAULT nextval('public.jobs_id_seq'::regclass);


--
-- Name: language_skills id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.language_skills ALTER COLUMN id SET DEFAULT nextval('public.language_skills_id_seq'::regclass);


--
-- Name: learning_unit_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.learning_unit_types ALTER COLUMN id SET DEFAULT nextval('public.learning_unit_types_id_seq'::regclass);


--
-- Name: medical_examination_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.medical_examination_types ALTER COLUMN id SET DEFAULT nextval('public.medical_examination_types_id_seq'::regclass);


--
-- Name: medical_examinations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.medical_examinations ALTER COLUMN id SET DEFAULT nextval('public.medical_examinations_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: monitoring_cycles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.monitoring_cycles ALTER COLUMN id SET DEFAULT nextval('public.monitoring_cycles_id_seq'::regclass);


--
-- Name: monitoring_event_criteria_results id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.monitoring_event_criteria_results ALTER COLUMN id SET DEFAULT nextval('public.monitoring_event_criteria_results_id_seq'::regclass);


--
-- Name: monitoring_event_sequences id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.monitoring_event_sequences ALTER COLUMN id SET DEFAULT nextval('public.monitoring_event_sequences_id_seq'::regclass);


--
-- Name: monitoring_event_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.monitoring_event_types ALTER COLUMN id SET DEFAULT nextval('public.monitoring_event_types_id_seq'::regclass);


--
-- Name: monitoring_events id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.monitoring_events ALTER COLUMN id SET DEFAULT nextval('public.monitoring_events_id_seq'::regclass);


--
-- Name: onboarding_tokens id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.onboarding_tokens ALTER COLUMN id SET DEFAULT nextval('public.onboarding_tokens_id_seq'::regclass);


--
-- Name: operational_divisions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.operational_divisions ALTER COLUMN id SET DEFAULT nextval('public.operating_units_id_seq'::regclass);


--
-- Name: operational_points id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.operational_points ALTER COLUMN id SET DEFAULT nextval('public.operational_points_id_seq'::regclass);


--
-- Name: permissions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permissions ALTER COLUMN id SET DEFAULT nextval('public.permissions_id_seq'::regclass);


--
-- Name: personal_access_tokens id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personal_access_tokens ALTER COLUMN id SET DEFAULT nextval('public.personal_access_tokens_id_seq'::regclass);


--
-- Name: personnel_audit_logs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personnel_audit_logs ALTER COLUMN id SET DEFAULT nextval('public.personnel_audit_logs_id_seq'::regclass);


--
-- Name: professional_experience_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.professional_experience_types ALTER COLUMN id SET DEFAULT nextval('public.professional_experience_types_id_seq'::regclass);


--
-- Name: qualification_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.qualification_types ALTER COLUMN id SET DEFAULT nextval('public.qualification_types_id_seq'::regclass);


--
-- Name: roles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles ALTER COLUMN id SET DEFAULT nextval('public.roles_id_seq'::regclass);


--
-- Name: route_location_learning_requirements id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.route_location_learning_requirements ALTER COLUMN id SET DEFAULT nextval('public.route_location_learning_requirements_id_seq'::regclass);


--
-- Name: safety_instructions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.safety_instructions ALTER COLUMN id SET DEFAULT nextval('public.safety_instructions_id_seq'::regclass);


--
-- Name: security_event_involved_persons id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.security_event_involved_persons ALTER COLUMN id SET DEFAULT nextval('public.security_event_involved_persons_id_seq'::regclass);


--
-- Name: security_events id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.security_events ALTER COLUMN id SET DEFAULT nextval('public.security_events_id_seq'::regclass);


--
-- Name: settings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.settings ALTER COLUMN id SET DEFAULT nextval('public.settings_id_seq'::regclass);


--
-- Name: severity_levels id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.severity_levels ALTER COLUMN id SET DEFAULT nextval('public.severity_levels_id_seq'::regclass);


--
-- Name: shift_models id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.shift_models ALTER COLUMN id SET DEFAULT nextval('public.shift_models_id_seq'::regclass);


--
-- Name: suspension_reasons id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.suspension_reasons ALTER COLUMN id SET DEFAULT nextval('public.suspension_reasons_id_seq'::regclass);


--
-- Name: suspension_workflow_steps id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.suspension_workflow_steps ALTER COLUMN id SET DEFAULT nextval('public.suspension_workflow_steps_id_seq'::regclass);


--
-- Name: sync_queue id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sync_queue ALTER COLUMN id SET DEFAULT nextval('public.sync_queue_id_seq'::regclass);


--
-- Name: system_settings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.system_settings ALTER COLUMN id SET DEFAULT nextval('public.system_settings_id_seq'::regclass);


--
-- Name: time_trackings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.time_trackings ALTER COLUMN id SET DEFAULT nextval('public.time_trackings_id_seq'::regclass);


--
-- Name: tracks id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tracks ALTER COLUMN id SET DEFAULT nextval('public.tracks_id_seq'::regclass);


--
-- Name: training_assignment_content_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignment_content_items ALTER COLUMN id SET DEFAULT nextval('public.training_assignment_content_items_id_seq'::regclass);


--
-- Name: training_assignment_route_location_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignment_route_location_items ALTER COLUMN id SET DEFAULT nextval('public.training_assignment_route_location_items_id_seq'::regclass);


--
-- Name: training_assignments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignments ALTER COLUMN id SET DEFAULT nextval('public.training_assignments_id_seq'::regclass);


--
-- Name: training_content_learning_records id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_learning_records ALTER COLUMN id SET DEFAULT nextval('public.training_content_learning_records_id_seq'::regclass);


--
-- Name: training_content_requirements id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_requirements ALTER COLUMN id SET DEFAULT nextval('public.training_content_requirements_id_seq'::regclass);


--
-- Name: training_content_type_feedback_forms id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_type_feedback_forms ALTER COLUMN id SET DEFAULT nextval('public.training_content_type_feedback_forms_id_seq'::regclass);


--
-- Name: training_content_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_types ALTER COLUMN id SET DEFAULT nextval('public.training_content_types_id_seq'::regclass);


--
-- Name: training_courses id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_courses ALTER COLUMN id SET DEFAULT nextval('public.training_courses_id_seq'::regclass);


--
-- Name: training_feedback_forms id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_feedback_forms ALTER COLUMN id SET DEFAULT nextval('public.training_feedback_forms_id_seq'::regclass);


--
-- Name: training_feedback_responses id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_feedback_responses ALTER COLUMN id SET DEFAULT nextval('public.training_feedback_responses_id_seq'::regclass);


--
-- Name: training_locations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_locations ALTER COLUMN id SET DEFAULT nextval('public.training_locations_id_seq'::regclass);


--
-- Name: training_manager_function_assignments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_manager_function_assignments ALTER COLUMN id SET DEFAULT nextval('public.training_manager_function_assignments_id_seq'::regclass);


--
-- Name: training_route_location_default_learning_requirements id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_location_default_learning_requirements ALTER COLUMN id SET DEFAULT nextval('public.training_route_location_default_learning_requirements_id_seq'::regclass);


--
-- Name: training_route_location_learning_records id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_location_learning_records ALTER COLUMN id SET DEFAULT nextval('public.training_route_location_learning_records_id_seq'::regclass);


--
-- Name: training_route_sections id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_sections ALTER COLUMN id SET DEFAULT nextval('public.training_route_sections_id_seq'::regclass);


--
-- Name: training_routes id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_routes ALTER COLUMN id SET DEFAULT nextval('public.training_routes_id_seq'::regclass);


--
-- Name: translations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.translations ALTER COLUMN id SET DEFAULT nextval('public.translations_id_seq'::regclass);


--
-- Name: user_operational_divisions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_operational_divisions ALTER COLUMN id SET DEFAULT nextval('public.user_operating_units_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Name: vacation_entitlements id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vacation_entitlements ALTER COLUMN id SET DEFAULT nextval('public.vacation_entitlements_id_seq'::regclass);


--
-- Name: work_accidents id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.work_accidents ALTER COLUMN id SET DEFAULT nextval('public.work_accidents_id_seq'::regclass);


--
-- Name: zlb_books id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_books ALTER COLUMN id SET DEFAULT nextval('public.zlb_books_id_seq'::regclass);


--
-- Name: zlb_configurations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_configurations ALTER COLUMN id SET DEFAULT nextval('public.zlb_configurations_id_seq'::regclass);


--
-- Name: zlb_entries id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_entries ALTER COLUMN id SET DEFAULT nextval('public.zlb_entries_id_seq'::regclass);


--
-- Name: zlb_entry_messages id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_entry_messages ALTER COLUMN id SET DEFAULT nextval('public.zlb_entry_messages_id_seq'::regclass);


--
-- Name: zlb_entry_ril408 id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_entry_ril408 ALTER COLUMN id SET DEFAULT nextval('public.zlb_entry_ril408_id_seq'::regclass);


--
-- Name: zlb_remarks id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_remarks ALTER COLUMN id SET DEFAULT nextval('public.zlb_remarks_id_seq'::regclass);


--
-- Name: zlb_section_lock_logs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_section_lock_logs ALTER COLUMN id SET DEFAULT nextval('public.zlb_section_lock_logs_id_seq'::regclass);


--
-- Name: zlb_section_locks id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_section_locks ALTER COLUMN id SET DEFAULT nextval('public.zlb_section_locks_id_seq'::regclass);


--
-- Name: zlb_station_configs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_station_configs ALTER COLUMN id SET DEFAULT nextval('public.zlb_station_configs_id_seq'::regclass);


--
-- Name: zlb_station_location_messages id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_station_location_messages ALTER COLUMN id SET DEFAULT nextval('public.zlb_station_location_messages_id_seq'::regclass);


--
-- Name: zlb_telephone_books id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_telephone_books ALTER COLUMN id SET DEFAULT nextval('public.zlb_telephone_books_id_seq'::regclass);


--
-- Name: zlb_telephone_entries id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_telephone_entries ALTER COLUMN id SET DEFAULT nextval('public.zlb_telephone_entries_id_seq'::regclass);


--
-- Name: zlb_telephone_entry_logs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_telephone_entry_logs ALTER COLUMN id SET DEFAULT nextval('public.zlb_telephone_entry_logs_id_seq'::regclass);


--
-- Name: absences absences_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.absences
    ADD CONSTRAINT absences_pkey PRIMARY KEY (id);


--
-- Name: additional_certificate_language_skills ac_lang_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.additional_certificate_language_skills
    ADD CONSTRAINT ac_lang_unique UNIQUE (additional_certificate_id, language_skill_id);


--
-- Name: additional_certificate_qualifications ac_qual_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.additional_certificate_qualifications
    ADD CONSTRAINT ac_qual_unique UNIQUE (additional_certificate_id, employee_qualification_id);


--
-- Name: employee_action_plan_task_types action_plan_task_types_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_action_plan_task_types
    ADD CONSTRAINT action_plan_task_types_code_unique UNIQUE (code);


--
-- Name: employee_action_plan_task_types action_plan_task_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_action_plan_task_types
    ADD CONSTRAINT action_plan_task_types_pkey PRIMARY KEY (id);


--
-- Name: additional_certificate_language_skills additional_certificate_language_skills_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.additional_certificate_language_skills
    ADD CONSTRAINT additional_certificate_language_skills_pkey PRIMARY KEY (id);


--
-- Name: additional_certificate_qualifications additional_certificate_qualifications_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.additional_certificate_qualifications
    ADD CONSTRAINT additional_certificate_qualifications_pkey PRIMARY KEY (id);


--
-- Name: additional_certificates additional_certificates_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.additional_certificates
    ADD CONSTRAINT additional_certificates_pkey PRIMARY KEY (id);


--
-- Name: api_keys api_keys_key_hash_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.api_keys
    ADD CONSTRAINT api_keys_key_hash_unique UNIQUE (key_hash);


--
-- Name: api_keys api_keys_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.api_keys
    ADD CONSTRAINT api_keys_pkey PRIMARY KEY (id);


--
-- Name: api_request_logs api_request_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.api_request_logs
    ADD CONSTRAINT api_request_logs_pkey PRIMARY KEY (id);


--
-- Name: audit_logs audit_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_logs
    ADD CONSTRAINT audit_logs_pkey PRIMARY KEY (id);


--
-- Name: authority_report_settings authority_report_settings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.authority_report_settings
    ADD CONSTRAINT authority_report_settings_pkey PRIMARY KEY (id);


--
-- Name: authority_reports authority_reports_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.authority_reports
    ADD CONSTRAINT authority_reports_pkey PRIMARY KEY (id);


--
-- Name: cache_locks cache_locks_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cache_locks
    ADD CONSTRAINT cache_locks_pkey PRIMARY KEY (key);


--
-- Name: cache cache_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cache
    ADD CONSTRAINT cache_pkey PRIMARY KEY (key);


--
-- Name: training_content_requirements content_experience_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_requirements
    ADD CONSTRAINT content_experience_unique UNIQUE (training_content_type_id, professional_experience_type_id);


--
-- Name: training_content_type_feedback_forms content_feedback_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_type_feedback_forms
    ADD CONSTRAINT content_feedback_unique UNIQUE (training_content_type_id, training_feedback_form_id);


--
-- Name: deployment_location_route_requirements deployment_location_route_requirements_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deployment_location_route_requirements
    ADD CONSTRAINT deployment_location_route_requirements_pkey PRIMARY KEY (id);


--
-- Name: deployment_locations deployment_locations_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deployment_locations
    ADD CONSTRAINT deployment_locations_code_unique UNIQUE (code);


--
-- Name: deployment_locations deployment_locations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deployment_locations
    ADD CONSTRAINT deployment_locations_pkey PRIMARY KEY (id);


--
-- Name: design_themes design_themes_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.design_themes
    ADD CONSTRAINT design_themes_pkey PRIMARY KEY (id);


--
-- Name: document_types document_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.document_types
    ADD CONSTRAINT document_types_pkey PRIMARY KEY (id);


--
-- Name: driving_licenses driving_licenses_jru_number_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.driving_licenses
    ADD CONSTRAINT driving_licenses_jru_number_unique UNIQUE (jru_number);


--
-- Name: driving_licenses driving_licenses_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.driving_licenses
    ADD CONSTRAINT driving_licenses_pkey PRIMARY KEY (id);


--
-- Name: duty_roster_entries duty_roster_entries_duty_roster_id_employee_id_date_start_time_; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.duty_roster_entries
    ADD CONSTRAINT duty_roster_entries_duty_roster_id_employee_id_date_start_time_ UNIQUE (duty_roster_id, employee_id, date, start_time);


--
-- Name: duty_roster_entries duty_roster_entries_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.duty_roster_entries
    ADD CONSTRAINT duty_roster_entries_pkey PRIMARY KEY (id);


--
-- Name: duty_rosters duty_rosters_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.duty_rosters
    ADD CONSTRAINT duty_rosters_pkey PRIMARY KEY (id);


--
-- Name: email_logs email_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.email_logs
    ADD CONSTRAINT email_logs_pkey PRIMARY KEY (id);


--
-- Name: employee_action_plans employee_action_plans_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_action_plans
    ADD CONSTRAINT employee_action_plans_pkey PRIMARY KEY (id);


--
-- Name: employee_division_assignments employee_division_assignments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_division_assignments
    ADD CONSTRAINT employee_division_assignments_pkey PRIMARY KEY (id);


--
-- Name: employee_documents employee_documents_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_documents
    ADD CONSTRAINT employee_documents_pkey PRIMARY KEY (id);


--
-- Name: employee_field_requirements employee_field_requirements_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_field_requirements
    ADD CONSTRAINT employee_field_requirements_pkey PRIMARY KEY (id);


--
-- Name: employee_function_assignments employee_function_assignments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_function_assignments
    ADD CONSTRAINT employee_function_assignments_pkey PRIMARY KEY (id);


--
-- Name: employee_functions employee_functions_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_functions
    ADD CONSTRAINT employee_functions_code_unique UNIQUE (code);


--
-- Name: employee_functions employee_functions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_functions
    ADD CONSTRAINT employee_functions_pkey PRIMARY KEY (id);


--
-- Name: employee_hierarchies employee_hierarchies_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_hierarchies
    ADD CONSTRAINT employee_hierarchies_pkey PRIMARY KEY (id);


--
-- Name: employee_monitoring_event_executions employee_monitoring_event_executions_offline_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_monitoring_event_executions
    ADD CONSTRAINT employee_monitoring_event_executions_offline_id_unique UNIQUE (offline_id);


--
-- Name: employee_monitoring_event_executions employee_monitoring_event_executions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_monitoring_event_executions
    ADD CONSTRAINT employee_monitoring_event_executions_pkey PRIMARY KEY (id);


--
-- Name: employee_monitorings employee_monitorings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_monitorings
    ADD CONSTRAINT employee_monitorings_pkey PRIMARY KEY (id);


--
-- Name: employee_notes employee_notes_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_notes
    ADD CONSTRAINT employee_notes_pkey PRIMARY KEY (id);


--
-- Name: employee_qualifications employee_qualifications_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_qualifications
    ADD CONSTRAINT employee_qualifications_pkey PRIMARY KEY (id);


--
-- Name: employee_safety_instructions employee_safety_instructions_employee_id_safety_instruction_id_; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_safety_instructions
    ADD CONSTRAINT employee_safety_instructions_employee_id_safety_instruction_id_ UNIQUE (employee_id, safety_instruction_id, instruction_date);


--
-- Name: employee_safety_instructions employee_safety_instructions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_safety_instructions
    ADD CONSTRAINT employee_safety_instructions_pkey PRIMARY KEY (id);


--
-- Name: employee_suspensions employee_suspensions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_suspensions
    ADD CONSTRAINT employee_suspensions_pkey PRIMARY KEY (id);


--
-- Name: employee_trainings employee_trainings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_trainings
    ADD CONSTRAINT employee_trainings_pkey PRIMARY KEY (id);


--
-- Name: employees employees_employee_number_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT employees_employee_number_unique UNIQUE (employee_number);


--
-- Name: employees employees_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT employees_pkey PRIMARY KEY (id);


--
-- Name: event_factors event_factors_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.event_factors
    ADD CONSTRAINT event_factors_code_unique UNIQUE (code);


--
-- Name: event_factors event_factors_csv_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.event_factors
    ADD CONSTRAINT event_factors_csv_id_unique UNIQUE (csv_id);


--
-- Name: event_factors event_factors_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.event_factors
    ADD CONSTRAINT event_factors_pkey PRIMARY KEY (id);


--
-- Name: event_statuses event_statuses_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.event_statuses
    ADD CONSTRAINT event_statuses_code_unique UNIQUE (code);


--
-- Name: event_statuses event_statuses_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.event_statuses
    ADD CONSTRAINT event_statuses_pkey PRIMARY KEY (id);


--
-- Name: event_types event_types_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.event_types
    ADD CONSTRAINT event_types_code_unique UNIQUE (code);


--
-- Name: event_types event_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.event_types
    ADD CONSTRAINT event_types_pkey PRIMARY KEY (id);


--
-- Name: exam_assessment_approvals exam_assessment_approvals_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessment_approvals
    ADD CONSTRAINT exam_assessment_approvals_pkey PRIMARY KEY (id);


--
-- Name: exam_assessment_form_competencies exam_assessment_form_competencies_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessment_form_competencies
    ADD CONSTRAINT exam_assessment_form_competencies_pkey PRIMARY KEY (id);


--
-- Name: exam_assessment_forms exam_assessment_forms_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessment_forms
    ADD CONSTRAINT exam_assessment_forms_pkey PRIMARY KEY (id);


--
-- Name: exam_assessments exam_assessments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessments
    ADD CONSTRAINT exam_assessments_pkey PRIMARY KEY (id);


--
-- Name: exam_certificate_layouts exam_certificate_layouts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_certificate_layouts
    ADD CONSTRAINT exam_certificate_layouts_pkey PRIMARY KEY (id);


--
-- Name: exam_certificates exam_certificates_certificate_number_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_certificates
    ADD CONSTRAINT exam_certificates_certificate_number_unique UNIQUE (certificate_number);


--
-- Name: exam_certificates exam_certificates_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_certificates
    ADD CONSTRAINT exam_certificates_pkey PRIMARY KEY (id);


--
-- Name: exam_eligibility_criteria exam_eligibility_criteria_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_eligibility_criteria
    ADD CONSTRAINT exam_eligibility_criteria_pkey PRIMARY KEY (id);


--
-- Name: exam_registration_forms exam_registration_forms_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_registration_forms
    ADD CONSTRAINT exam_registration_forms_pkey PRIMARY KEY (id);


--
-- Name: exam_registrations exam_registrations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_registrations
    ADD CONSTRAINT exam_registrations_pkey PRIMARY KEY (id);


--
-- Name: exam_session_examiners exam_session_examiners_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_session_examiners
    ADD CONSTRAINT exam_session_examiners_pkey PRIMARY KEY (id);


--
-- Name: exam_sessions exam_sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_sessions
    ADD CONSTRAINT exam_sessions_pkey PRIMARY KEY (id);


--
-- Name: exam_type_sequences exam_type_sequences_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_type_sequences
    ADD CONSTRAINT exam_type_sequences_code_unique UNIQUE (code);


--
-- Name: exam_type_sequences exam_type_sequences_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_type_sequences
    ADD CONSTRAINT exam_type_sequences_pkey PRIMARY KEY (id);


--
-- Name: exam_types exam_types_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_types
    ADD CONSTRAINT exam_types_code_unique UNIQUE (code);


--
-- Name: exam_types exam_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_types
    ADD CONSTRAINT exam_types_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_uuid_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_uuid_unique UNIQUE (uuid);


--
-- Name: function_assignment_division_visibilities func_assign_div_vis_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.function_assignment_division_visibilities
    ADD CONSTRAINT func_assign_div_vis_unique UNIQUE (employee_function_assignment_id, operational_division_id);


--
-- Name: function_monitoring_event_type_permissions func_event_type_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.function_monitoring_event_type_permissions
    ADD CONSTRAINT func_event_type_unique UNIQUE (employee_function_id, monitoring_event_type_id);


--
-- Name: function_assignment_division_visibilities function_assignment_division_visibilities_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.function_assignment_division_visibilities
    ADD CONSTRAINT function_assignment_division_visibilities_pkey PRIMARY KEY (id);


--
-- Name: function_assignment_division_visibility function_assignment_division_visibility_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.function_assignment_division_visibility
    ADD CONSTRAINT function_assignment_division_visibility_pkey PRIMARY KEY (id);


--
-- Name: function_monitoring_event_type_permissions function_monitoring_event_type_permissions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.function_monitoring_event_type_permissions
    ADD CONSTRAINT function_monitoring_event_type_permissions_pkey PRIMARY KEY (id);


--
-- Name: inf_checklist_item_inspection_events inf_checklist_item_inspection_events_checklist_item_id_inspecti; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_checklist_item_inspection_events
    ADD CONSTRAINT inf_checklist_item_inspection_events_checklist_item_id_inspecti UNIQUE (checklist_item_id, inspection_event_id);


--
-- Name: inf_checklist_item_inspection_events inf_checklist_item_inspection_events_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_checklist_item_inspection_events
    ADD CONSTRAINT inf_checklist_item_inspection_events_pkey PRIMARY KEY (id);


--
-- Name: inf_defect_severity_types inf_defect_severity_types_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_defect_severity_types
    ADD CONSTRAINT inf_defect_severity_types_code_unique UNIQUE (code);


--
-- Name: inf_defect_severity_types inf_defect_severity_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_defect_severity_types
    ADD CONSTRAINT inf_defect_severity_types_pkey PRIMARY KEY (id);


--
-- Name: inf_defects inf_defects_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_defects
    ADD CONSTRAINT inf_defects_pkey PRIMARY KEY (id);


--
-- Name: inf_element_attribute_values inf_element_attribute_values_element_id_attribute_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_element_attribute_values
    ADD CONSTRAINT inf_element_attribute_values_element_id_attribute_id_unique UNIQUE (element_id, attribute_id);


--
-- Name: inf_element_attribute_values inf_element_attribute_values_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_element_attribute_values
    ADD CONSTRAINT inf_element_attribute_values_pkey PRIMARY KEY (id);


--
-- Name: inf_element_type_attributes inf_element_type_attributes_element_type_id_attribute_code_uniq; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_element_type_attributes
    ADD CONSTRAINT inf_element_type_attributes_element_type_id_attribute_code_uniq UNIQUE (element_type_id, attribute_code);


--
-- Name: inf_element_type_attributes inf_element_type_attributes_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_element_type_attributes
    ADD CONSTRAINT inf_element_type_attributes_pkey PRIMARY KEY (id);


--
-- Name: inf_element_types inf_element_types_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_element_types
    ADD CONSTRAINT inf_element_types_code_unique UNIQUE (code);


--
-- Name: inf_element_types inf_element_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_element_types
    ADD CONSTRAINT inf_element_types_pkey PRIMARY KEY (id);


--
-- Name: inf_elements inf_elements_line_id_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_elements
    ADD CONSTRAINT inf_elements_line_id_code_unique UNIQUE (line_id, code);


--
-- Name: inf_elements inf_elements_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_elements
    ADD CONSTRAINT inf_elements_pkey PRIMARY KEY (id);


--
-- Name: inf_elements inf_elements_reservail_location_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_elements
    ADD CONSTRAINT inf_elements_reservail_location_id_unique UNIQUE (reservail_location_id);


--
-- Name: inf_elements inf_elements_trassenflix_location_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_elements
    ADD CONSTRAINT inf_elements_trassenflix_location_id_unique UNIQUE (trassenflix_location_id);


--
-- Name: inf_inspection_checklist_items inf_inspection_checklist_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_checklist_items
    ADD CONSTRAINT inf_inspection_checklist_items_pkey PRIMARY KEY (id);


--
-- Name: inf_inspection_checklist_results inf_inspection_checklist_results_inspection_execution_id_checkl; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_checklist_results
    ADD CONSTRAINT inf_inspection_checklist_results_inspection_execution_id_checkl UNIQUE (inspection_execution_id, checklist_item_id, element_id);


--
-- Name: inf_inspection_checklist_results inf_inspection_checklist_results_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_checklist_results
    ADD CONSTRAINT inf_inspection_checklist_results_pkey PRIMARY KEY (id);


--
-- Name: inf_inspection_checklists inf_inspection_checklists_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_checklists
    ADD CONSTRAINT inf_inspection_checklists_pkey PRIMARY KEY (id);


--
-- Name: inf_inspection_criteria_results inf_inspection_criteria_results_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_criteria_results
    ADD CONSTRAINT inf_inspection_criteria_results_pkey PRIMARY KEY (id);


--
-- Name: inf_inspection_cycles inf_inspection_cycles_element_type_id_line_id_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_cycles
    ADD CONSTRAINT inf_inspection_cycles_element_type_id_line_id_code_unique UNIQUE (element_type_id, line_id, code);


--
-- Name: inf_inspection_cycles inf_inspection_cycles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_cycles
    ADD CONSTRAINT inf_inspection_cycles_pkey PRIMARY KEY (id);


--
-- Name: inf_inspection_events inf_inspection_events_inspection_cycle_id_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_events
    ADD CONSTRAINT inf_inspection_events_inspection_cycle_id_code_unique UNIQUE (inspection_cycle_id, code);


--
-- Name: inf_inspection_events inf_inspection_events_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_events
    ADD CONSTRAINT inf_inspection_events_pkey PRIMARY KEY (id);


--
-- Name: inf_inspection_executions inf_inspection_executions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_executions
    ADD CONSTRAINT inf_inspection_executions_pkey PRIMARY KEY (id);


--
-- Name: inf_level_crossing_log_entries inf_level_crossing_log_entries_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossing_log_entries
    ADD CONSTRAINT inf_level_crossing_log_entries_pkey PRIMARY KEY (id);


--
-- Name: inf_level_crossing_sight_measurements inf_level_crossing_sight_measurements_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossing_sight_measurements
    ADD CONSTRAINT inf_level_crossing_sight_measurements_pkey PRIMARY KEY (id);


--
-- Name: inf_level_crossing_sight_results inf_level_crossing_sight_results_inf_level_crossing_id_directio; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossing_sight_results
    ADD CONSTRAINT inf_level_crossing_sight_results_inf_level_crossing_id_directio UNIQUE (inf_level_crossing_id, direction);


--
-- Name: inf_level_crossing_sight_results inf_level_crossing_sight_results_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossing_sight_results
    ADD CONSTRAINT inf_level_crossing_sight_results_pkey PRIMARY KEY (id);


--
-- Name: inf_level_crossing_signs inf_level_crossing_signs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossing_signs
    ADD CONSTRAINT inf_level_crossing_signs_pkey PRIMARY KEY (id);


--
-- Name: inf_level_crossing_traffic_counts inf_level_crossing_traffic_counts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossing_traffic_counts
    ADD CONSTRAINT inf_level_crossing_traffic_counts_pkey PRIMARY KEY (id);


--
-- Name: inf_level_crossings inf_level_crossings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossings
    ADD CONSTRAINT inf_level_crossings_pkey PRIMARY KEY (id);


--
-- Name: inf_line_sections inf_line_sections_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_line_sections
    ADD CONSTRAINT inf_line_sections_pkey PRIMARY KEY (id);


--
-- Name: inf_lines inf_lines_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_lines
    ADD CONSTRAINT inf_lines_code_unique UNIQUE (code);


--
-- Name: inf_lines inf_lines_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_lines
    ADD CONSTRAINT inf_lines_pkey PRIMARY KEY (id);


--
-- Name: inf_lines inf_lines_reservail_route_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_lines
    ADD CONSTRAINT inf_lines_reservail_route_id_unique UNIQUE (reservail_route_id);


--
-- Name: inf_lines inf_lines_trassenflix_route_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_lines
    ADD CONSTRAINT inf_lines_trassenflix_route_id_unique UNIQUE (trassenflix_route_id);


--
-- Name: inf_railway_operators inf_railway_operators_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_railway_operators
    ADD CONSTRAINT inf_railway_operators_pkey PRIMARY KEY (id);


--
-- Name: inf_railway_operators inf_railway_operators_reservail_company_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_railway_operators
    ADD CONSTRAINT inf_railway_operators_reservail_company_id_unique UNIQUE (reservail_company_id);


--
-- Name: inf_railway_operators inf_railway_operators_trassenflix_company_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_railway_operators
    ADD CONSTRAINT inf_railway_operators_trassenflix_company_id_unique UNIQUE (trassenflix_company_id);


--
-- Name: inf_restriction_icons inf_restriction_icons_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_restriction_icons
    ADD CONSTRAINT inf_restriction_icons_code_unique UNIQUE (code);


--
-- Name: inf_restriction_icons inf_restriction_icons_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_restriction_icons
    ADD CONSTRAINT inf_restriction_icons_pkey PRIMARY KEY (id);


--
-- Name: inf_speed_chart_versions inf_speed_chart_versions_line_id_direction_version_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_speed_chart_versions
    ADD CONSTRAINT inf_speed_chart_versions_line_id_direction_version_code_unique UNIQUE (line_id, direction, version_code);


--
-- Name: inf_speed_chart_versions inf_speed_chart_versions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_speed_chart_versions
    ADD CONSTRAINT inf_speed_chart_versions_pkey PRIMARY KEY (id);


--
-- Name: inf_speed_restrictions inf_speed_restrictions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_speed_restrictions
    ADD CONSTRAINT inf_speed_restrictions_pkey PRIMARY KEY (id);


--
-- Name: inf_stop_types inf_stop_types_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_stop_types
    ADD CONSTRAINT inf_stop_types_code_unique UNIQUE (code);


--
-- Name: inf_stop_types inf_stop_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_stop_types
    ADD CONSTRAINT inf_stop_types_pkey PRIMARY KEY (id);


--
-- Name: inf_symbol_library inf_symbol_library_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_symbol_library
    ADD CONSTRAINT inf_symbol_library_code_unique UNIQUE (code);


--
-- Name: inf_symbol_library inf_symbol_library_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_symbol_library
    ADD CONSTRAINT inf_symbol_library_pkey PRIMARY KEY (id);


--
-- Name: inf_timetable_location_messages inf_timetable_location_messages_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_timetable_location_messages
    ADD CONSTRAINT inf_timetable_location_messages_pkey PRIMARY KEY (id);


--
-- Name: inf_timetable_prices inf_timetable_prices_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_timetable_prices
    ADD CONSTRAINT inf_timetable_prices_pkey PRIMARY KEY (id);


--
-- Name: inf_timetable_stop_defaults inf_timetable_stop_defaults_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_timetable_stop_defaults
    ADD CONSTRAINT inf_timetable_stop_defaults_pkey PRIMARY KEY (id);


--
-- Name: inf_train_path_day_variations inf_train_path_day_variations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_day_variations
    ADD CONSTRAINT inf_train_path_day_variations_pkey PRIMARY KEY (id);


--
-- Name: inf_train_path_day_variations inf_train_path_day_variations_train_path_id_operating_date_uniq; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_day_variations
    ADD CONSTRAINT inf_train_path_day_variations_train_path_id_operating_date_uniq UNIQUE (train_path_id, operating_date);


--
-- Name: inf_train_path_operating_days inf_train_path_operating_days_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_operating_days
    ADD CONSTRAINT inf_train_path_operating_days_pkey PRIMARY KEY (id);


--
-- Name: inf_train_path_operating_days inf_train_path_operating_days_train_path_id_operating_date_uniq; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_operating_days
    ADD CONSTRAINT inf_train_path_operating_days_train_path_id_operating_date_uniq UNIQUE (train_path_id, operating_date);


--
-- Name: inf_train_path_order_documents inf_train_path_order_documents_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_order_documents
    ADD CONSTRAINT inf_train_path_order_documents_pkey PRIMARY KEY (id);


--
-- Name: inf_train_path_orders inf_train_path_orders_order_number_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_orders
    ADD CONSTRAINT inf_train_path_orders_order_number_unique UNIQUE (order_number);


--
-- Name: inf_train_path_orders inf_train_path_orders_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_orders
    ADD CONSTRAINT inf_train_path_orders_pkey PRIMARY KEY (id);


--
-- Name: inf_train_path_stops inf_train_path_stops_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_stops
    ADD CONSTRAINT inf_train_path_stops_pkey PRIMARY KEY (id);


--
-- Name: inf_train_path_umlaeufe inf_train_path_umlaeufe_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_umlaeufe
    ADD CONSTRAINT inf_train_path_umlaeufe_pkey PRIMARY KEY (id);


--
-- Name: inf_train_paths inf_train_paths_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_paths
    ADD CONSTRAINT inf_train_paths_pkey PRIMARY KEY (id);


--
-- Name: inf_travel_times inf_travel_times_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_travel_times
    ADD CONSTRAINT inf_travel_times_pkey PRIMARY KEY (id);


--
-- Name: inf_user_line_assignments inf_user_line_assignments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_user_line_assignments
    ADD CONSTRAINT inf_user_line_assignments_pkey PRIMARY KEY (id);


--
-- Name: inf_user_line_assignments inf_user_line_assignments_user_id_line_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_user_line_assignments
    ADD CONSTRAINT inf_user_line_assignments_user_id_line_id_unique UNIQUE (user_id, line_id);


--
-- Name: inf_vehicle_types inf_vehicle_types_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_vehicle_types
    ADD CONSTRAINT inf_vehicle_types_code_unique UNIQUE (code);


--
-- Name: inf_vehicle_types inf_vehicle_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_vehicle_types
    ADD CONSTRAINT inf_vehicle_types_pkey PRIMARY KEY (id);


--
-- Name: inf_zuglaufmeldung_types inf_zuglaufmeldung_types_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_zuglaufmeldung_types
    ADD CONSTRAINT inf_zuglaufmeldung_types_code_unique UNIQUE (code);


--
-- Name: inf_zuglaufmeldung_types inf_zuglaufmeldung_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_zuglaufmeldung_types
    ADD CONSTRAINT inf_zuglaufmeldung_types_pkey PRIMARY KEY (id);


--
-- Name: installed_modules installed_modules_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.installed_modules
    ADD CONSTRAINT installed_modules_code_unique UNIQUE (code);


--
-- Name: installed_modules installed_modules_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.installed_modules
    ADD CONSTRAINT installed_modules_pkey PRIMARY KEY (id);


--
-- Name: job_batches job_batches_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.job_batches
    ADD CONSTRAINT job_batches_pkey PRIMARY KEY (id);


--
-- Name: jobs jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jobs
    ADD CONSTRAINT jobs_pkey PRIMARY KEY (id);


--
-- Name: language_skills language_skills_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.language_skills
    ADD CONSTRAINT language_skills_pkey PRIMARY KEY (id);


--
-- Name: learning_unit_types learning_unit_types_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.learning_unit_types
    ADD CONSTRAINT learning_unit_types_code_unique UNIQUE (code);


--
-- Name: learning_unit_types learning_unit_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.learning_unit_types
    ADD CONSTRAINT learning_unit_types_pkey PRIMARY KEY (id);


--
-- Name: medical_examination_types medical_examination_types_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.medical_examination_types
    ADD CONSTRAINT medical_examination_types_code_unique UNIQUE (code);


--
-- Name: medical_examination_types medical_examination_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.medical_examination_types
    ADD CONSTRAINT medical_examination_types_pkey PRIMARY KEY (id);


--
-- Name: medical_examinations medical_examinations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.medical_examinations
    ADD CONSTRAINT medical_examinations_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: model_has_permissions model_has_permissions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.model_has_permissions
    ADD CONSTRAINT model_has_permissions_pkey PRIMARY KEY (permission_id, model_id, model_type);


--
-- Name: model_has_roles model_has_roles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.model_has_roles
    ADD CONSTRAINT model_has_roles_pkey PRIMARY KEY (role_id, model_id, model_type);


--
-- Name: monitoring_cycles monitoring_cycles_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.monitoring_cycles
    ADD CONSTRAINT monitoring_cycles_code_unique UNIQUE (code);


--
-- Name: monitoring_cycles monitoring_cycles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.monitoring_cycles
    ADD CONSTRAINT monitoring_cycles_pkey PRIMARY KEY (id);


--
-- Name: monitoring_event_criteria_results monitoring_event_criteria_results_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.monitoring_event_criteria_results
    ADD CONSTRAINT monitoring_event_criteria_results_pkey PRIMARY KEY (id);


--
-- Name: monitoring_event_sequences monitoring_event_sequences_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.monitoring_event_sequences
    ADD CONSTRAINT monitoring_event_sequences_pkey PRIMARY KEY (id);


--
-- Name: monitoring_event_types monitoring_event_types_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.monitoring_event_types
    ADD CONSTRAINT monitoring_event_types_code_unique UNIQUE (code);


--
-- Name: monitoring_event_types monitoring_event_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.monitoring_event_types
    ADD CONSTRAINT monitoring_event_types_pkey PRIMARY KEY (id);


--
-- Name: monitoring_events monitoring_events_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.monitoring_events
    ADD CONSTRAINT monitoring_events_pkey PRIMARY KEY (id);


--
-- Name: nationalities nationalities_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.nationalities
    ADD CONSTRAINT nationalities_pkey PRIMARY KEY (code);


--
-- Name: notifications notifications_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.notifications
    ADD CONSTRAINT notifications_pkey PRIMARY KEY (id);


--
-- Name: onboarding_tokens onboarding_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.onboarding_tokens
    ADD CONSTRAINT onboarding_tokens_pkey PRIMARY KEY (id);


--
-- Name: onboarding_tokens onboarding_tokens_token_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.onboarding_tokens
    ADD CONSTRAINT onboarding_tokens_token_unique UNIQUE (token);


--
-- Name: operational_divisions operating_units_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.operational_divisions
    ADD CONSTRAINT operating_units_pkey PRIMARY KEY (id);


--
-- Name: operational_points operational_points_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.operational_points
    ADD CONSTRAINT operational_points_pkey PRIMARY KEY (id);


--
-- Name: password_reset_tokens password_reset_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.password_reset_tokens
    ADD CONSTRAINT password_reset_tokens_pkey PRIMARY KEY (email);


--
-- Name: permissions permissions_name_guard_name_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permissions
    ADD CONSTRAINT permissions_name_guard_name_unique UNIQUE (name, guard_name);


--
-- Name: permissions permissions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permissions
    ADD CONSTRAINT permissions_pkey PRIMARY KEY (id);


--
-- Name: personal_access_tokens personal_access_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personal_access_tokens
    ADD CONSTRAINT personal_access_tokens_pkey PRIMARY KEY (id);


--
-- Name: personal_access_tokens personal_access_tokens_token_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personal_access_tokens
    ADD CONSTRAINT personal_access_tokens_token_unique UNIQUE (token);


--
-- Name: personnel_audit_logs personnel_audit_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personnel_audit_logs
    ADD CONSTRAINT personnel_audit_logs_pkey PRIMARY KEY (id);


--
-- Name: professional_experience_types professional_experience_types_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.professional_experience_types
    ADD CONSTRAINT professional_experience_types_code_unique UNIQUE (code);


--
-- Name: professional_experience_types professional_experience_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.professional_experience_types
    ADD CONSTRAINT professional_experience_types_pkey PRIMARY KEY (id);


--
-- Name: qualification_types qualification_types_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.qualification_types
    ADD CONSTRAINT qualification_types_code_unique UNIQUE (code);


--
-- Name: qualification_types qualification_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.qualification_types
    ADD CONSTRAINT qualification_types_pkey PRIMARY KEY (id);


--
-- Name: role_has_permissions role_has_permissions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.role_has_permissions
    ADD CONSTRAINT role_has_permissions_pkey PRIMARY KEY (permission_id, role_id);


--
-- Name: roles roles_name_guard_name_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_name_guard_name_unique UNIQUE (name, guard_name);


--
-- Name: roles roles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_pkey PRIMARY KEY (id);


--
-- Name: route_location_learning_requirements route_loc_learning_req_parent_unit_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.route_location_learning_requirements
    ADD CONSTRAINT route_loc_learning_req_parent_unit_unique UNIQUE (deployment_location_route_requirement_id, learning_unit_type_id);


--
-- Name: route_location_learning_requirements route_location_learning_requirements_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.route_location_learning_requirements
    ADD CONSTRAINT route_location_learning_requirements_pkey PRIMARY KEY (id);


--
-- Name: training_route_sections route_section_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_sections
    ADD CONSTRAINT route_section_code_unique UNIQUE (training_route_id, code);


--
-- Name: safety_instructions safety_instructions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.safety_instructions
    ADD CONSTRAINT safety_instructions_pkey PRIMARY KEY (id);


--
-- Name: security_event_involved_persons sec_event_person_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.security_event_involved_persons
    ADD CONSTRAINT sec_event_person_unique UNIQUE (security_event_id, employee_id);


--
-- Name: security_event_involved_persons security_event_involved_persons_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.security_event_involved_persons
    ADD CONSTRAINT security_event_involved_persons_pkey PRIMARY KEY (id);


--
-- Name: security_events security_events_event_number_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.security_events
    ADD CONSTRAINT security_events_event_number_unique UNIQUE (event_number);


--
-- Name: security_events security_events_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.security_events
    ADD CONSTRAINT security_events_pkey PRIMARY KEY (id);


--
-- Name: exam_session_examiners session_examiner_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_session_examiners
    ADD CONSTRAINT session_examiner_unique UNIQUE (exam_session_id, examiner_employee_id);


--
-- Name: sessions sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_pkey PRIMARY KEY (id);


--
-- Name: settings settings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.settings
    ADD CONSTRAINT settings_pkey PRIMARY KEY (id);


--
-- Name: severity_levels severity_levels_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.severity_levels
    ADD CONSTRAINT severity_levels_code_unique UNIQUE (code);


--
-- Name: severity_levels severity_levels_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.severity_levels
    ADD CONSTRAINT severity_levels_pkey PRIMARY KEY (id);


--
-- Name: shift_models shift_models_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.shift_models
    ADD CONSTRAINT shift_models_code_unique UNIQUE (code);


--
-- Name: shift_models shift_models_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.shift_models
    ADD CONSTRAINT shift_models_pkey PRIMARY KEY (id);


--
-- Name: employee_action_plan_tasks suspension_action_plan_tasks_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_action_plan_tasks
    ADD CONSTRAINT suspension_action_plan_tasks_pkey PRIMARY KEY (id);


--
-- Name: suspension_reasons suspension_reasons_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.suspension_reasons
    ADD CONSTRAINT suspension_reasons_code_unique UNIQUE (code);


--
-- Name: suspension_reasons suspension_reasons_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.suspension_reasons
    ADD CONSTRAINT suspension_reasons_pkey PRIMARY KEY (id);


--
-- Name: suspension_workflow_steps suspension_workflow_steps_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.suspension_workflow_steps
    ADD CONSTRAINT suspension_workflow_steps_pkey PRIMARY KEY (id);


--
-- Name: sync_queue sync_queue_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sync_queue
    ADD CONSTRAINT sync_queue_pkey PRIMARY KEY (id);


--
-- Name: system_settings system_settings_key_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.system_settings
    ADD CONSTRAINT system_settings_key_unique UNIQUE (key);


--
-- Name: system_settings system_settings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.system_settings
    ADD CONSTRAINT system_settings_pkey PRIMARY KEY (id);


--
-- Name: time_trackings time_trackings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.time_trackings
    ADD CONSTRAINT time_trackings_pkey PRIMARY KEY (id);


--
-- Name: training_manager_function_assignments tm_function_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_manager_function_assignments
    ADD CONSTRAINT tm_function_unique UNIQUE (user_id, employee_function_id);


--
-- Name: tracks tracks_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tracks
    ADD CONSTRAINT tracks_pkey PRIMARY KEY (id);


--
-- Name: training_assignment_content_items training_assignment_content_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignment_content_items
    ADD CONSTRAINT training_assignment_content_items_pkey PRIMARY KEY (id);


--
-- Name: training_assignment_route_location_items training_assignment_route_location_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignment_route_location_items
    ADD CONSTRAINT training_assignment_route_location_items_pkey PRIMARY KEY (id);


--
-- Name: training_assignments training_assignments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignments
    ADD CONSTRAINT training_assignments_pkey PRIMARY KEY (id);


--
-- Name: training_content_learning_records training_content_learning_records_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_learning_records
    ADD CONSTRAINT training_content_learning_records_pkey PRIMARY KEY (id);


--
-- Name: training_content_requirements training_content_requirements_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_requirements
    ADD CONSTRAINT training_content_requirements_pkey PRIMARY KEY (id);


--
-- Name: training_content_type_feedback_forms training_content_type_feedback_forms_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_type_feedback_forms
    ADD CONSTRAINT training_content_type_feedback_forms_pkey PRIMARY KEY (id);


--
-- Name: training_content_types training_content_types_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_types
    ADD CONSTRAINT training_content_types_code_unique UNIQUE (code);


--
-- Name: training_content_types training_content_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_types
    ADD CONSTRAINT training_content_types_pkey PRIMARY KEY (id);


--
-- Name: training_courses training_courses_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_courses
    ADD CONSTRAINT training_courses_code_unique UNIQUE (code);


--
-- Name: training_courses training_courses_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_courses
    ADD CONSTRAINT training_courses_pkey PRIMARY KEY (id);


--
-- Name: training_feedback_forms training_feedback_forms_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_feedback_forms
    ADD CONSTRAINT training_feedback_forms_pkey PRIMARY KEY (id);


--
-- Name: training_feedback_responses training_feedback_responses_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_feedback_responses
    ADD CONSTRAINT training_feedback_responses_pkey PRIMARY KEY (id);


--
-- Name: training_locations training_locations_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_locations
    ADD CONSTRAINT training_locations_code_unique UNIQUE (code);


--
-- Name: training_locations training_locations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_locations
    ADD CONSTRAINT training_locations_pkey PRIMARY KEY (id);


--
-- Name: training_manager_function_assignments training_manager_function_assignments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_manager_function_assignments
    ADD CONSTRAINT training_manager_function_assignments_pkey PRIMARY KEY (id);


--
-- Name: training_route_location_default_learning_requirements training_route_loc_default_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_location_default_learning_requirements
    ADD CONSTRAINT training_route_loc_default_unique UNIQUE (training_route_id, training_location_id, learning_unit_type_id, professional_experience_type_id);


--
-- Name: training_route_location_default_learning_requirements training_route_location_default_learning_requirements_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_location_default_learning_requirements
    ADD CONSTRAINT training_route_location_default_learning_requirements_pkey PRIMARY KEY (id);


--
-- Name: training_route_location_learning_records training_route_location_learning_records_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_location_learning_records
    ADD CONSTRAINT training_route_location_learning_records_pkey PRIMARY KEY (id);


--
-- Name: training_route_sections training_route_sections_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_sections
    ADD CONSTRAINT training_route_sections_pkey PRIMARY KEY (id);


--
-- Name: training_routes training_routes_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_routes
    ADD CONSTRAINT training_routes_code_unique UNIQUE (code);


--
-- Name: training_routes training_routes_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_routes
    ADD CONSTRAINT training_routes_pkey PRIMARY KEY (id);


--
-- Name: translations translations_key_locale_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.translations
    ADD CONSTRAINT translations_key_locale_unique UNIQUE (key, locale);


--
-- Name: translations translations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.translations
    ADD CONSTRAINT translations_pkey PRIMARY KEY (id);


--
-- Name: employee_division_assignments unique_employee_division_period; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_division_assignments
    ADD CONSTRAINT unique_employee_division_period UNIQUE (employee_id, operational_division_id, start_date);


--
-- Name: employee_function_assignments unique_employee_function_assignment; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_function_assignments
    ADD CONSTRAINT unique_employee_function_assignment UNIQUE (employee_id, employee_function_id, assigned_at);


--
-- Name: employee_field_requirements unique_field_per_scope; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_field_requirements
    ADD CONSTRAINT unique_field_per_scope UNIQUE (field_name, employee_function_id);


--
-- Name: exam_assessment_form_competencies unique_form_competency; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessment_form_competencies
    ADD CONSTRAINT unique_form_competency UNIQUE (exam_assessment_form_id, qualification_type_id);


--
-- Name: function_assignment_division_visibility unique_function_division_visibility; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.function_assignment_division_visibility
    ADD CONSTRAINT unique_function_division_visibility UNIQUE (employee_function_assignment_id, operational_division_id);


--
-- Name: user_operational_divisions user_operating_units_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_operational_divisions
    ADD CONSTRAINT user_operating_units_pkey PRIMARY KEY (id);


--
-- Name: user_operational_divisions user_operating_units_user_id_operating_unit_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_operational_divisions
    ADD CONSTRAINT user_operating_units_user_id_operating_unit_id_unique UNIQUE (user_id, operational_division_id);


--
-- Name: users users_email_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_unique UNIQUE (email);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: vacation_entitlements vacation_entitlements_employee_id_year_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vacation_entitlements
    ADD CONSTRAINT vacation_entitlements_employee_id_year_unique UNIQUE (employee_id, year);


--
-- Name: vacation_entitlements vacation_entitlements_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vacation_entitlements
    ADD CONSTRAINT vacation_entitlements_pkey PRIMARY KEY (id);


--
-- Name: work_accidents work_accidents_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.work_accidents
    ADD CONSTRAINT work_accidents_pkey PRIMARY KEY (id);


--
-- Name: zlb_books zlb_books_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_books
    ADD CONSTRAINT zlb_books_pkey PRIMARY KEY (id);


--
-- Name: zlb_configurations zlb_configurations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_configurations
    ADD CONSTRAINT zlb_configurations_pkey PRIMARY KEY (id);


--
-- Name: zlb_entries zlb_entries_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_entries
    ADD CONSTRAINT zlb_entries_pkey PRIMARY KEY (id);


--
-- Name: zlb_entry_messages zlb_entry_messages_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_entry_messages
    ADD CONSTRAINT zlb_entry_messages_pkey PRIMARY KEY (id);


--
-- Name: zlb_entry_ril408 zlb_entry_ril408_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_entry_ril408
    ADD CONSTRAINT zlb_entry_ril408_pkey PRIMARY KEY (id);


--
-- Name: zlb_entry_ril408 zlb_entry_ril408_zlb_entry_id_zlb_station_config_id_side_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_entry_ril408
    ADD CONSTRAINT zlb_entry_ril408_zlb_entry_id_zlb_station_config_id_side_unique UNIQUE (zlb_entry_id, zlb_station_config_id, side);


--
-- Name: zlb_remarks zlb_remarks_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_remarks
    ADD CONSTRAINT zlb_remarks_pkey PRIMARY KEY (id);


--
-- Name: zlb_section_lock_logs zlb_section_lock_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_section_lock_logs
    ADD CONSTRAINT zlb_section_lock_logs_pkey PRIMARY KEY (id);


--
-- Name: zlb_section_locks zlb_section_locks_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_section_locks
    ADD CONSTRAINT zlb_section_locks_pkey PRIMARY KEY (id);


--
-- Name: zlb_station_configs zlb_station_configs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_station_configs
    ADD CONSTRAINT zlb_station_configs_pkey PRIMARY KEY (id);


--
-- Name: zlb_station_location_messages zlb_station_location_messages_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_station_location_messages
    ADD CONSTRAINT zlb_station_location_messages_pkey PRIMARY KEY (id);


--
-- Name: zlb_telephone_books zlb_telephone_books_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_telephone_books
    ADD CONSTRAINT zlb_telephone_books_pkey PRIMARY KEY (id);


--
-- Name: zlb_telephone_entries zlb_telephone_entries_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_telephone_entries
    ADD CONSTRAINT zlb_telephone_entries_pkey PRIMARY KEY (id);


--
-- Name: zlb_telephone_entry_logs zlb_telephone_entry_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_telephone_entry_logs
    ADD CONSTRAINT zlb_telephone_entry_logs_pkey PRIMARY KEY (id);


--
-- Name: absences_employee_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX absences_employee_id_status_index ON public.absences USING btree (employee_id, status);


--
-- Name: absences_start_date_end_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX absences_start_date_end_date_index ON public.absences USING btree (start_date, end_date);


--
-- Name: action_plan_task_types_sort_order_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX action_plan_task_types_sort_order_index ON public.employee_action_plan_task_types USING btree (sort_order);


--
-- Name: additional_certificates_certificate_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX additional_certificates_certificate_number_index ON public.additional_certificates USING btree (certificate_number);


--
-- Name: additional_certificates_employee_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX additional_certificates_employee_id_status_index ON public.additional_certificates USING btree (employee_id, status);


--
-- Name: additional_certificates_expiry_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX additional_certificates_expiry_date_index ON public.additional_certificates USING btree (expiry_date);


--
-- Name: api_keys_expires_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX api_keys_expires_at_index ON public.api_keys USING btree (expires_at);


--
-- Name: api_keys_key_prefix_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX api_keys_key_prefix_index ON public.api_keys USING btree (key_prefix);


--
-- Name: api_keys_tenant_id_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX api_keys_tenant_id_is_active_index ON public.api_keys USING btree (tenant_id, is_active);


--
-- Name: api_request_logs_api_key_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX api_request_logs_api_key_id_index ON public.api_request_logs USING btree (api_key_id);


--
-- Name: api_request_logs_created_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX api_request_logs_created_at_index ON public.api_request_logs USING btree (created_at);


--
-- Name: api_request_logs_status_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX api_request_logs_status_code_index ON public.api_request_logs USING btree (status_code);


--
-- Name: api_request_logs_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX api_request_logs_user_id_index ON public.api_request_logs USING btree (user_id);


--
-- Name: audit_logs_auditable_type_auditable_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_auditable_type_auditable_id_index ON public.audit_logs USING btree (auditable_type, auditable_id);


--
-- Name: audit_logs_event_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_event_index ON public.audit_logs USING btree (event);


--
-- Name: audit_logs_tenant_id_created_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_tenant_id_created_at_index ON public.audit_logs USING btree (tenant_id, created_at);


--
-- Name: audit_logs_tenant_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_tenant_id_index ON public.audit_logs USING btree (tenant_id);


--
-- Name: audit_logs_user_id_created_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_user_id_created_at_index ON public.audit_logs USING btree (user_id, created_at);


--
-- Name: audit_logs_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_user_id_index ON public.audit_logs USING btree (user_id);


--
-- Name: authority_reports_employee_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX authority_reports_employee_id_index ON public.authority_reports USING btree (employee_id);


--
-- Name: authority_reports_report_type_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX authority_reports_report_type_status_index ON public.authority_reports USING btree (report_type, status);


--
-- Name: authority_reports_sent_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX authority_reports_sent_at_index ON public.authority_reports USING btree (sent_at);


--
-- Name: authority_reports_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX authority_reports_status_index ON public.authority_reports USING btree (status);


--
-- Name: authority_reports_thread_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX authority_reports_thread_id_index ON public.authority_reports USING btree (thread_id);


--
-- Name: deployment_locations_operational_division_id_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX deployment_locations_operational_division_id_is_active_index ON public.deployment_locations USING btree (operational_division_id, is_active);


--
-- Name: deployment_locations_sort_order_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX deployment_locations_sort_order_index ON public.deployment_locations USING btree (sort_order);


--
-- Name: deployment_locations_supervisor_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX deployment_locations_supervisor_id_index ON public.deployment_locations USING btree (supervisor_id);


--
-- Name: driving_licenses_employee_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX driving_licenses_employee_id_status_index ON public.driving_licenses USING btree (employee_id, status);


--
-- Name: driving_licenses_expiry_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX driving_licenses_expiry_date_index ON public.driving_licenses USING btree (expiry_date);


--
-- Name: duty_roster_entries_duty_roster_id_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX duty_roster_entries_duty_roster_id_date_index ON public.duty_roster_entries USING btree (duty_roster_id, date);


--
-- Name: duty_roster_entries_employee_id_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX duty_roster_entries_employee_id_date_index ON public.duty_roster_entries USING btree (employee_id, date);


--
-- Name: duty_rosters_operating_unit_id_valid_from_valid_to_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX duty_rosters_operating_unit_id_valid_from_valid_to_index ON public.duty_rosters USING btree (operating_unit_id, valid_from, valid_to);


--
-- Name: email_logs_recipient_email_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX email_logs_recipient_email_index ON public.email_logs USING btree (recipient_email);


--
-- Name: email_logs_related_type_related_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX email_logs_related_type_related_id_index ON public.email_logs USING btree (related_type, related_id);


--
-- Name: email_logs_sent_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX email_logs_sent_at_index ON public.email_logs USING btree (sent_at);


--
-- Name: email_logs_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX email_logs_status_index ON public.email_logs USING btree (status);


--
-- Name: employee_action_plans_deadline_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_action_plans_deadline_index ON public.employee_action_plans USING btree (deadline);


--
-- Name: employee_action_plans_employee_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_action_plans_employee_id_status_index ON public.employee_action_plans USING btree (employee_id, status);


--
-- Name: employee_division_assignments_employee_id_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_division_assignments_employee_id_is_active_index ON public.employee_division_assignments USING btree (employee_id, is_active);


--
-- Name: employee_division_assignments_is_primary_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_division_assignments_is_primary_is_active_index ON public.employee_division_assignments USING btree (is_primary, is_active);


--
-- Name: employee_division_assignments_operational_division_id_is_active; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_division_assignments_operational_division_id_is_active ON public.employee_division_assignments USING btree (operational_division_id, is_active);


--
-- Name: employee_documents_employee_id_document_type_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_documents_employee_id_document_type_id_index ON public.employee_documents USING btree (employee_id, document_type_id);


--
-- Name: employee_documents_expiry_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_documents_expiry_date_index ON public.employee_documents USING btree (expiry_date);


--
-- Name: employee_field_requirements_employee_function_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_field_requirements_employee_function_id_index ON public.employee_field_requirements USING btree (employee_function_id);


--
-- Name: employee_field_requirements_field_name_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_field_requirements_field_name_index ON public.employee_field_requirements USING btree (field_name);


--
-- Name: employee_function_assignments_employee_id_operational_division_; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_function_assignments_employee_id_operational_division_ ON public.employee_function_assignments USING btree (employee_id, operational_division_id, is_active);


--
-- Name: employee_monitoring_event_executions_executed_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_monitoring_event_executions_executed_at_index ON public.employee_monitoring_event_executions USING btree (executed_at);


--
-- Name: employee_monitoring_event_executions_is_synced_last_modified_at; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_monitoring_event_executions_is_synced_last_modified_at ON public.employee_monitoring_event_executions USING btree (is_synced, last_modified_at);


--
-- Name: employee_monitoring_event_executions_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_monitoring_event_executions_status_index ON public.employee_monitoring_event_executions USING btree (status);


--
-- Name: employee_notes_employee_id_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_notes_employee_id_type_index ON public.employee_notes USING btree (employee_id, type);


--
-- Name: employee_qualifications_employee_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_qualifications_employee_id_status_index ON public.employee_qualifications USING btree (employee_id, status);


--
-- Name: employee_qualifications_expiry_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_qualifications_expiry_date_index ON public.employee_qualifications USING btree (expiry_date);


--
-- Name: employee_safety_instructions_employee_id_next_instruction_date_; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_safety_instructions_employee_id_next_instruction_date_ ON public.employee_safety_instructions USING btree (employee_id, next_instruction_date);


--
-- Name: employee_suspensions_incident_type_incident_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_suspensions_incident_type_incident_id_index ON public.employee_suspensions USING btree (incident_type, incident_id);


--
-- Name: employee_trainings_employee_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_trainings_employee_id_status_index ON public.employee_trainings USING btree (employee_id, status);


--
-- Name: employee_trainings_expiry_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employee_trainings_expiry_date_index ON public.employee_trainings USING btree (expiry_date);


--
-- Name: employees_operating_unit_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employees_operating_unit_id_index ON public.employees USING btree (operational_division_id);


--
-- Name: employees_tenant_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX employees_tenant_id_status_index ON public.employees USING btree (tenant_id, status);


--
-- Name: event_factors_type_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX event_factors_type_is_active_index ON public.event_factors USING btree (type, is_active);


--
-- Name: function_assignment_division_visibility_employee_function_assig; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX function_assignment_division_visibility_employee_function_assig ON public.function_assignment_division_visibility USING btree (employee_function_assignment_id, is_active);


--
-- Name: function_assignment_division_visibility_operational_division_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX function_assignment_division_visibility_operational_division_id ON public.function_assignment_division_visibility USING btree (operational_division_id, is_active);


--
-- Name: ilcsm_crossing_quadrant_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ilcsm_crossing_quadrant_idx ON public.inf_level_crossing_sight_measurements USING btree (inf_level_crossing_id, quadrant);


--
-- Name: ilcsm_crossing_quadrant_row_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ilcsm_crossing_quadrant_row_idx ON public.inf_level_crossing_sight_measurements USING btree (inf_level_crossing_id, quadrant, row_index);


--
-- Name: inf_defects_assigned_to_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_defects_assigned_to_id_index ON public.inf_defects USING btree (assigned_to_id);


--
-- Name: inf_defects_element_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_defects_element_id_index ON public.inf_defects USING btree (element_id);


--
-- Name: inf_defects_inspection_execution_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_defects_inspection_execution_id_index ON public.inf_defects USING btree (inspection_execution_id);


--
-- Name: inf_defects_line_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_defects_line_id_status_index ON public.inf_defects USING btree (line_id, status);


--
-- Name: inf_defects_severity_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_defects_severity_index ON public.inf_defects USING btree (severity);


--
-- Name: inf_element_attribute_values_attribute_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_element_attribute_values_attribute_id_index ON public.inf_element_attribute_values USING btree (attribute_id);


--
-- Name: inf_element_attribute_values_value_reference_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_element_attribute_values_value_reference_index ON public.inf_element_attribute_values USING btree (value_reference);


--
-- Name: inf_element_attribute_values_value_string_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_element_attribute_values_value_string_idx ON public.inf_element_attribute_values USING btree ("left"(value_string, 255));


--
-- Name: inf_element_type_attributes_is_railml_attribute_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_element_type_attributes_is_railml_attribute_index ON public.inf_element_type_attributes USING btree (is_railml_attribute);


--
-- Name: inf_element_types_parent_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_element_types_parent_id_index ON public.inf_element_types USING btree (parent_id);


--
-- Name: inf_elements_element_type_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_elements_element_type_id_index ON public.inf_elements USING btree (element_type_id);


--
-- Name: inf_elements_km_from_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_elements_km_from_index ON public.inf_elements USING btree (km_from);


--
-- Name: inf_elements_latitude_longitude_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_elements_latitude_longitude_index ON public.inf_elements USING btree (latitude, longitude);


--
-- Name: inf_elements_parent_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_elements_parent_id_index ON public.inf_elements USING btree (parent_id);


--
-- Name: inf_inspection_checklist_items_checklist_id_item_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_inspection_checklist_items_checklist_id_item_type_index ON public.inf_inspection_checklist_items USING btree (checklist_id, item_type);


--
-- Name: inf_inspection_checklist_results_auto_defect_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_inspection_checklist_results_auto_defect_id_index ON public.inf_inspection_checklist_results USING btree (auto_defect_id);


--
-- Name: inf_inspection_checklist_results_checklist_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_inspection_checklist_results_checklist_item_id_index ON public.inf_inspection_checklist_results USING btree (checklist_item_id);


--
-- Name: inf_inspection_checklist_results_element_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_inspection_checklist_results_element_id_index ON public.inf_inspection_checklist_results USING btree (element_id);


--
-- Name: inf_inspection_checklist_results_inspection_execution_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_inspection_checklist_results_inspection_execution_id_index ON public.inf_inspection_checklist_results USING btree (inspection_execution_id);


--
-- Name: inf_inspection_checklists_element_type_id_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_inspection_checklists_element_type_id_is_active_index ON public.inf_inspection_checklists USING btree (element_type_id, is_active);


--
-- Name: inf_inspection_criteria_results_inspection_execution_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_inspection_criteria_results_inspection_execution_id_index ON public.inf_inspection_criteria_results USING btree (inspection_execution_id);


--
-- Name: inf_inspection_cycles_element_type_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_inspection_cycles_element_type_id_index ON public.inf_inspection_cycles USING btree (element_type_id);


--
-- Name: inf_inspection_cycles_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_inspection_cycles_is_active_index ON public.inf_inspection_cycles USING btree (is_active);


--
-- Name: inf_inspection_cycles_line_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_inspection_cycles_line_id_index ON public.inf_inspection_cycles USING btree (line_id);


--
-- Name: inf_inspection_events_inspection_cycle_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_inspection_events_inspection_cycle_id_index ON public.inf_inspection_events USING btree (inspection_cycle_id);


--
-- Name: inf_inspection_executions_element_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_inspection_executions_element_id_status_index ON public.inf_inspection_executions USING btree (element_id, status);


--
-- Name: inf_inspection_executions_executor_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_inspection_executions_executor_id_index ON public.inf_inspection_executions USING btree (executor_id);


--
-- Name: inf_inspection_executions_inspection_cycle_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_inspection_executions_inspection_cycle_id_index ON public.inf_inspection_executions USING btree (inspection_cycle_id);


--
-- Name: inf_inspection_executions_inspection_event_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_inspection_executions_inspection_event_id_index ON public.inf_inspection_executions USING btree (inspection_event_id);


--
-- Name: inf_inspection_executions_planned_date_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_inspection_executions_planned_date_status_index ON public.inf_inspection_executions USING btree (planned_date, status);


--
-- Name: inf_level_crossing_log_entries_inf_level_crossing_id_entry_type; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_level_crossing_log_entries_inf_level_crossing_id_entry_type ON public.inf_level_crossing_log_entries USING btree (inf_level_crossing_id, entry_type);


--
-- Name: inf_level_crossing_log_entries_inf_level_crossing_id_event_at_i; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_level_crossing_log_entries_inf_level_crossing_id_event_at_i ON public.inf_level_crossing_log_entries USING btree (inf_level_crossing_id, event_at);


--
-- Name: inf_level_crossing_signs_inf_level_crossing_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_level_crossing_signs_inf_level_crossing_id_index ON public.inf_level_crossing_signs USING btree (inf_level_crossing_id);


--
-- Name: inf_level_crossing_traffic_counts_inf_level_crossing_id_count_d; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_level_crossing_traffic_counts_inf_level_crossing_id_count_d ON public.inf_level_crossing_traffic_counts USING btree (inf_level_crossing_id, count_day);


--
-- Name: inf_level_crossings_inf_line_id_km_position_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_level_crossings_inf_line_id_km_position_index ON public.inf_level_crossings USING btree (inf_line_id, km_position);


--
-- Name: inf_line_sections_line_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_line_sections_line_id_index ON public.inf_line_sections USING btree (line_id);


--
-- Name: inf_speed_chart_versions_status_valid_from_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_speed_chart_versions_status_valid_from_index ON public.inf_speed_chart_versions USING btree (status, valid_from);


--
-- Name: inf_speed_restrictions_km_from_km_to_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_speed_restrictions_km_from_km_to_index ON public.inf_speed_restrictions USING btree (km_from, km_to);


--
-- Name: inf_speed_restrictions_line_id_direction_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_speed_restrictions_line_id_direction_index ON public.inf_speed_restrictions USING btree (line_id, direction);


--
-- Name: inf_speed_restrictions_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_speed_restrictions_status_index ON public.inf_speed_restrictions USING btree (status);


--
-- Name: inf_symbol_library_category_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_symbol_library_category_index ON public.inf_symbol_library USING btree (category);


--
-- Name: inf_symbol_library_is_system_symbol_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_symbol_library_is_system_symbol_index ON public.inf_symbol_library USING btree (is_system_symbol);


--
-- Name: inf_symbol_library_subcategory_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_symbol_library_subcategory_index ON public.inf_symbol_library USING btree (subcategory);


--
-- Name: inf_timetable_location_messages_element_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_timetable_location_messages_element_id_index ON public.inf_timetable_location_messages USING btree (element_id);


--
-- Name: inf_timetable_prices_line_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_timetable_prices_line_id_index ON public.inf_timetable_prices USING btree (line_id);


--
-- Name: inf_timetable_stop_defaults_line_id_element_id_direction_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_timetable_stop_defaults_line_id_element_id_direction_index ON public.inf_timetable_stop_defaults USING btree (line_id, element_id, direction);


--
-- Name: inf_train_path_day_variations_train_path_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_train_path_day_variations_train_path_id_index ON public.inf_train_path_day_variations USING btree (train_path_id);


--
-- Name: inf_train_path_operating_days_operating_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_train_path_operating_days_operating_date_index ON public.inf_train_path_operating_days USING btree (operating_date);


--
-- Name: inf_train_path_orders_line_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_train_path_orders_line_id_index ON public.inf_train_path_orders USING btree (line_id);


--
-- Name: inf_train_path_orders_reservail_order_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_train_path_orders_reservail_order_id_index ON public.inf_train_path_orders USING btree (reservail_order_id);


--
-- Name: inf_train_path_orders_trassenflix_order_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_train_path_orders_trassenflix_order_id_index ON public.inf_train_path_orders USING btree (trassenflix_order_id);


--
-- Name: inf_train_path_stops_element_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_train_path_stops_element_id_index ON public.inf_train_path_stops USING btree (element_id);


--
-- Name: inf_train_path_stops_train_path_id_sort_order_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_train_path_stops_train_path_id_sort_order_index ON public.inf_train_path_stops USING btree (train_path_id, sort_order);


--
-- Name: inf_train_path_umlaeufe_line_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_train_path_umlaeufe_line_id_index ON public.inf_train_path_umlaeufe USING btree (line_id);


--
-- Name: inf_train_paths_line_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_train_paths_line_id_status_index ON public.inf_train_paths USING btree (line_id, status);


--
-- Name: inf_travel_times_from_element_id_to_element_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_travel_times_from_element_id_to_element_id_index ON public.inf_travel_times USING btree (from_element_id, to_element_id);


--
-- Name: inf_travel_times_line_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_travel_times_line_id_index ON public.inf_travel_times USING btree (line_id);


--
-- Name: inf_user_line_assignments_line_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inf_user_line_assignments_line_id_index ON public.inf_user_line_assignments USING btree (line_id);


--
-- Name: jobs_queue_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX jobs_queue_index ON public.jobs USING btree (queue);


--
-- Name: language_skills_employee_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX language_skills_employee_id_index ON public.language_skills USING btree (employee_id);


--
-- Name: medical_examinations_next_examination_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX medical_examinations_next_examination_date_index ON public.medical_examinations USING btree (next_examination_date);


--
-- Name: model_has_permissions_model_id_model_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX model_has_permissions_model_id_model_type_index ON public.model_has_permissions USING btree (model_id, model_type);


--
-- Name: model_has_roles_model_id_model_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX model_has_roles_model_id_model_type_index ON public.model_has_roles USING btree (model_id, model_type);


--
-- Name: monitoring_event_criteria_results_criteria_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX monitoring_event_criteria_results_criteria_code_index ON public.monitoring_event_criteria_results USING btree (criteria_code);


--
-- Name: monitoring_event_types_category_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX monitoring_event_types_category_index ON public.monitoring_event_types USING btree (category);


--
-- Name: monitoring_event_types_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX monitoring_event_types_is_active_index ON public.monitoring_event_types USING btree (is_active);


--
-- Name: notifications_notifiable_type_notifiable_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX notifications_notifiable_type_notifiable_id_index ON public.notifications USING btree (notifiable_type, notifiable_id);


--
-- Name: onboarding_tokens_token_expires_at_used_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX onboarding_tokens_token_expires_at_used_index ON public.onboarding_tokens USING btree (token, expires_at, used);


--
-- Name: operational_points_operational_point_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX operational_points_operational_point_id_index ON public.operational_points USING btree (operational_point_id);


--
-- Name: personal_access_tokens_device_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX personal_access_tokens_device_id_index ON public.personal_access_tokens USING btree (device_id);


--
-- Name: personal_access_tokens_expires_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX personal_access_tokens_expires_at_index ON public.personal_access_tokens USING btree (expires_at);


--
-- Name: personal_access_tokens_tokenable_type_tokenable_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX personal_access_tokens_tokenable_type_tokenable_id_index ON public.personal_access_tokens USING btree (tokenable_type, tokenable_id);


--
-- Name: personnel_audit_logs_created_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX personnel_audit_logs_created_at_index ON public.personnel_audit_logs USING btree (created_at);


--
-- Name: personnel_audit_logs_employee_id_action_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX personnel_audit_logs_employee_id_action_index ON public.personnel_audit_logs USING btree (employee_id, action);


--
-- Name: sessions_last_activity_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity);


--
-- Name: sessions_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id);


--
-- Name: suspension_action_plan_tasks_action_plan_task_type_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX suspension_action_plan_tasks_action_plan_task_type_id_index ON public.employee_action_plan_tasks USING btree (action_plan_task_type_id);


--
-- Name: suspension_action_plan_tasks_assigned_to_employee_id_status_ind; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX suspension_action_plan_tasks_assigned_to_employee_id_status_ind ON public.employee_action_plan_tasks USING btree (assigned_to_employee_id, status);


--
-- Name: suspension_action_plan_tasks_due_date_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX suspension_action_plan_tasks_due_date_status_index ON public.employee_action_plan_tasks USING btree (due_date, status);


--
-- Name: suspension_action_plan_tasks_employee_suspension_id_status_inde; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX suspension_action_plan_tasks_employee_suspension_id_status_inde ON public.employee_action_plan_tasks USING btree (employee_action_plan_id, status);


--
-- Name: suspension_action_plan_tasks_sort_order_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX suspension_action_plan_tasks_sort_order_index ON public.employee_action_plan_tasks USING btree (sort_order);


--
-- Name: suspension_workflow_steps_assigned_to_employee_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX suspension_workflow_steps_assigned_to_employee_id_status_index ON public.suspension_workflow_steps USING btree (assigned_to_employee_id, status);


--
-- Name: suspension_workflow_steps_employee_suspension_id_step_order_ind; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX suspension_workflow_steps_employee_suspension_id_step_order_ind ON public.suspension_workflow_steps USING btree (employee_suspension_id, step_order);


--
-- Name: suspension_workflow_steps_status_due_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX suspension_workflow_steps_status_due_date_index ON public.suspension_workflow_steps USING btree (status, due_date);


--
-- Name: sync_queue_changed_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sync_queue_changed_at_index ON public.sync_queue USING btree (changed_at);


--
-- Name: sync_queue_entity_type_entity_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sync_queue_entity_type_entity_id_index ON public.sync_queue USING btree (entity_type, entity_id);


--
-- Name: sync_queue_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sync_queue_user_id_index ON public.sync_queue USING btree (user_id);


--
-- Name: system_settings_group_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX system_settings_group_index ON public.system_settings USING btree ("group");


--
-- Name: time_trackings_duty_roster_entry_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX time_trackings_duty_roster_entry_id_index ON public.time_trackings USING btree (duty_roster_entry_id);


--
-- Name: time_trackings_employee_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX time_trackings_employee_id_status_index ON public.time_trackings USING btree (employee_id, status);


--
-- Name: time_trackings_employee_id_work_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX time_trackings_employee_id_work_date_index ON public.time_trackings USING btree (employee_id, work_date);


--
-- Name: tracks_track_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX tracks_track_id_index ON public.tracks USING btree (track_id);


--
-- Name: translations_key_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX translations_key_index ON public.translations USING btree (key);


--
-- Name: translations_locale_group_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX translations_locale_group_index ON public.translations USING btree (locale, "group");


--
-- Name: unique_valid_certificate_per_employee; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX unique_valid_certificate_per_employee ON public.additional_certificates USING btree (employee_id) WHERE ((status)::text = 'valid'::text);


--
-- Name: user_operating_units_operating_unit_id_is_manager_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX user_operating_units_operating_unit_id_is_manager_index ON public.user_operational_divisions USING btree (operational_division_id, is_manager);


--
-- Name: users_is_active_tenant_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX users_is_active_tenant_id_index ON public.users USING btree (is_active, tenant_id);


--
-- Name: users_tenant_id_user_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX users_tenant_id_user_type_index ON public.users USING btree (tenant_id, user_type);


--
-- Name: vacation_entitlements_year_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vacation_entitlements_year_index ON public.vacation_entitlements USING btree (year);


--
-- Name: work_accidents_employee_id_accident_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX work_accidents_employee_id_accident_date_index ON public.work_accidents USING btree (employee_id, accident_date);


--
-- Name: work_accidents_severity_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX work_accidents_severity_index ON public.work_accidents USING btree (severity);


--
-- Name: zlb_books_zlb_configuration_id_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_books_zlb_configuration_id_date_index ON public.zlb_books USING btree (zlb_configuration_id, date);


--
-- Name: zlb_books_zlb_configuration_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_books_zlb_configuration_id_index ON public.zlb_books USING btree (zlb_configuration_id);


--
-- Name: zlb_books_zugleiter_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_books_zugleiter_user_id_index ON public.zlb_books USING btree (zugleiter_user_id);


--
-- Name: zlb_configurations_inf_line_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_configurations_inf_line_id_index ON public.zlb_configurations USING btree (inf_line_id);


--
-- Name: zlb_entries_inf_train_path_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_entries_inf_train_path_id_index ON public.zlb_entries USING btree (inf_train_path_id);


--
-- Name: zlb_entries_zlb_book_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_entries_zlb_book_id_index ON public.zlb_entries USING btree (zlb_book_id);


--
-- Name: zlb_entries_zlb_book_id_sequence_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_entries_zlb_book_id_sequence_number_index ON public.zlb_entries USING btree (zlb_book_id, sequence_number);


--
-- Name: zlb_entry_messages_recorded_by_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_entry_messages_recorded_by_user_id_index ON public.zlb_entry_messages USING btree (recorded_by_user_id);


--
-- Name: zlb_entry_messages_zlb_entry_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_entry_messages_zlb_entry_id_index ON public.zlb_entry_messages USING btree (zlb_entry_id);


--
-- Name: zlb_entry_messages_zlb_station_config_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_entry_messages_zlb_station_config_id_index ON public.zlb_entry_messages USING btree (zlb_station_config_id);


--
-- Name: zlb_entry_ril408_zlb_entry_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_entry_ril408_zlb_entry_id_index ON public.zlb_entry_ril408 USING btree (zlb_entry_id);


--
-- Name: zlb_entry_ril408_zlb_station_config_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_entry_ril408_zlb_station_config_id_index ON public.zlb_entry_ril408 USING btree (zlb_station_config_id);


--
-- Name: zlb_remarks_recorded_by_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_remarks_recorded_by_user_id_index ON public.zlb_remarks USING btree (recorded_by_user_id);


--
-- Name: zlb_remarks_zlb_entry_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_remarks_zlb_entry_id_index ON public.zlb_remarks USING btree (zlb_entry_id);


--
-- Name: zlb_section_lock_logs_action_by_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_section_lock_logs_action_by_user_id_index ON public.zlb_section_lock_logs USING btree (action_by_user_id);


--
-- Name: zlb_section_lock_logs_zlb_section_lock_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_section_lock_logs_zlb_section_lock_id_index ON public.zlb_section_lock_logs USING btree (zlb_section_lock_id);


--
-- Name: zlb_section_locks_locked_by_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_section_locks_locked_by_user_id_index ON public.zlb_section_locks USING btree (locked_by_user_id);


--
-- Name: zlb_section_locks_unlocked_by_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_section_locks_unlocked_by_user_id_index ON public.zlb_section_locks USING btree (unlocked_by_user_id);


--
-- Name: zlb_section_locks_zlb_book_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_section_locks_zlb_book_id_index ON public.zlb_section_locks USING btree (zlb_book_id);


--
-- Name: zlb_section_locks_zlb_station_config_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_section_locks_zlb_station_config_id_index ON public.zlb_section_locks USING btree (zlb_station_config_id);


--
-- Name: zlb_station_configs_inf_element_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_station_configs_inf_element_id_index ON public.zlb_station_configs USING btree (inf_element_id);


--
-- Name: zlb_station_configs_zlb_configuration_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_station_configs_zlb_configuration_id_index ON public.zlb_station_configs USING btree (zlb_configuration_id);


--
-- Name: zlb_station_location_messages_zlb_station_config_id_is_active_i; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_station_location_messages_zlb_station_config_id_is_active_i ON public.zlb_station_location_messages USING btree (zlb_station_config_id, is_active);


--
-- Name: zlb_telephone_books_obffdl_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_telephone_books_obffdl_user_id_index ON public.zlb_telephone_books USING btree (obffdl_user_id);


--
-- Name: zlb_telephone_books_zlb_configuration_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_telephone_books_zlb_configuration_id_index ON public.zlb_telephone_books USING btree (zlb_configuration_id);


--
-- Name: zlb_telephone_books_zlb_station_config_id_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_telephone_books_zlb_station_config_id_date_index ON public.zlb_telephone_books USING btree (zlb_station_config_id, date);


--
-- Name: zlb_telephone_books_zlb_station_config_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_telephone_books_zlb_station_config_id_index ON public.zlb_telephone_books USING btree (zlb_station_config_id);


--
-- Name: zlb_telephone_entries_created_by_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_telephone_entries_created_by_user_id_index ON public.zlb_telephone_entries USING btree (created_by_user_id);


--
-- Name: zlb_telephone_entries_invalidated_by_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_telephone_entries_invalidated_by_user_id_index ON public.zlb_telephone_entries USING btree (invalidated_by_user_id);


--
-- Name: zlb_telephone_entries_zlb_telephone_book_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_telephone_entries_zlb_telephone_book_id_index ON public.zlb_telephone_entries USING btree (zlb_telephone_book_id);


--
-- Name: zlb_telephone_entry_logs_action_by_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_telephone_entry_logs_action_by_user_id_index ON public.zlb_telephone_entry_logs USING btree (action_by_user_id);


--
-- Name: zlb_telephone_entry_logs_zlb_telephone_entry_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX zlb_telephone_entry_logs_zlb_telephone_entry_id_index ON public.zlb_telephone_entry_logs USING btree (zlb_telephone_entry_id);


--
-- Name: absences absences_approved_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.absences
    ADD CONSTRAINT absences_approved_by_foreign FOREIGN KEY (approved_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: absences absences_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.absences
    ADD CONSTRAINT absences_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: additional_certificate_language_skills additional_certificate_language_skills_additional_certificate_i; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.additional_certificate_language_skills
    ADD CONSTRAINT additional_certificate_language_skills_additional_certificate_i FOREIGN KEY (additional_certificate_id) REFERENCES public.additional_certificates(id) ON DELETE CASCADE;


--
-- Name: additional_certificate_language_skills additional_certificate_language_skills_language_skill_id_foreig; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.additional_certificate_language_skills
    ADD CONSTRAINT additional_certificate_language_skills_language_skill_id_foreig FOREIGN KEY (language_skill_id) REFERENCES public.language_skills(id) ON DELETE CASCADE;


--
-- Name: additional_certificate_qualifications additional_certificate_qualifications_additional_certificate_id; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.additional_certificate_qualifications
    ADD CONSTRAINT additional_certificate_qualifications_additional_certificate_id FOREIGN KEY (additional_certificate_id) REFERENCES public.additional_certificates(id) ON DELETE CASCADE;


--
-- Name: additional_certificate_qualifications additional_certificate_qualifications_employee_qualification_id; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.additional_certificate_qualifications
    ADD CONSTRAINT additional_certificate_qualifications_employee_qualification_id FOREIGN KEY (employee_qualification_id) REFERENCES public.employee_qualifications(id) ON DELETE CASCADE;


--
-- Name: additional_certificates additional_certificates_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.additional_certificates
    ADD CONSTRAINT additional_certificates_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: api_keys api_keys_created_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.api_keys
    ADD CONSTRAINT api_keys_created_by_user_id_foreign FOREIGN KEY (created_by_user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: authority_reports authority_reports_additional_certificate_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.authority_reports
    ADD CONSTRAINT authority_reports_additional_certificate_id_foreign FOREIGN KEY (additional_certificate_id) REFERENCES public.additional_certificates(id) ON DELETE SET NULL;


--
-- Name: authority_reports authority_reports_employee_function_assignment_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.authority_reports
    ADD CONSTRAINT authority_reports_employee_function_assignment_id_foreign FOREIGN KEY (employee_function_assignment_id) REFERENCES public.employee_function_assignments(id) ON DELETE SET NULL;


--
-- Name: authority_reports authority_reports_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.authority_reports
    ADD CONSTRAINT authority_reports_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: authority_reports authority_reports_employee_monitoring_event_execution_id_foreig; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.authority_reports
    ADD CONSTRAINT authority_reports_employee_monitoring_event_execution_id_foreig FOREIGN KEY (employee_monitoring_event_execution_id) REFERENCES public.employee_monitoring_event_executions(id) ON DELETE SET NULL;


--
-- Name: authority_reports authority_reports_parent_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.authority_reports
    ADD CONSTRAINT authority_reports_parent_id_foreign FOREIGN KEY (parent_id) REFERENCES public.authority_reports(id) ON DELETE SET NULL;


--
-- Name: authority_reports authority_reports_sent_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.authority_reports
    ADD CONSTRAINT authority_reports_sent_by_user_id_foreign FOREIGN KEY (sent_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: authority_reports authority_reports_signature_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.authority_reports
    ADD CONSTRAINT authority_reports_signature_user_id_foreign FOREIGN KEY (signature_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: training_content_learning_records content_item_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_learning_records
    ADD CONSTRAINT content_item_fk FOREIGN KEY (training_assignment_content_item_id) REFERENCES public.training_assignment_content_items(id) ON DELETE CASCADE;


--
-- Name: training_feedback_responses content_learning_record_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_feedback_responses
    ADD CONSTRAINT content_learning_record_fk FOREIGN KEY (training_content_learning_record_id) REFERENCES public.training_content_learning_records(id) ON DELETE CASCADE;


--
-- Name: training_content_type_feedback_forms content_type_feedback_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_type_feedback_forms
    ADD CONSTRAINT content_type_feedback_fk FOREIGN KEY (training_content_type_id) REFERENCES public.training_content_types(id) ON DELETE CASCADE;


--
-- Name: deployment_location_route_requirements deployment_location_route_requirements_deployment_location_id_f; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deployment_location_route_requirements
    ADD CONSTRAINT deployment_location_route_requirements_deployment_location_id_f FOREIGN KEY (deployment_location_id) REFERENCES public.deployment_locations(id) ON DELETE CASCADE;


--
-- Name: deployment_location_route_requirements deployment_location_route_requirements_professional_experience_; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deployment_location_route_requirements
    ADD CONSTRAINT deployment_location_route_requirements_professional_experience_ FOREIGN KEY (professional_experience_type_id) REFERENCES public.professional_experience_types(id) ON DELETE CASCADE;


--
-- Name: deployment_location_route_requirements deployment_location_route_requirements_training_location_id_for; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deployment_location_route_requirements
    ADD CONSTRAINT deployment_location_route_requirements_training_location_id_for FOREIGN KEY (training_location_id) REFERENCES public.training_locations(id) ON DELETE SET NULL;


--
-- Name: deployment_location_route_requirements deployment_location_route_requirements_training_route_id_foreig; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deployment_location_route_requirements
    ADD CONSTRAINT deployment_location_route_requirements_training_route_id_foreig FOREIGN KEY (training_route_id) REFERENCES public.training_routes(id) ON DELETE SET NULL;


--
-- Name: deployment_locations deployment_locations_operational_division_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deployment_locations
    ADD CONSTRAINT deployment_locations_operational_division_id_foreign FOREIGN KEY (operational_division_id) REFERENCES public.operational_divisions(id) ON DELETE CASCADE;


--
-- Name: deployment_locations deployment_locations_supervisor_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deployment_locations
    ADD CONSTRAINT deployment_locations_supervisor_id_foreign FOREIGN KEY (supervisor_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: driving_licenses driving_licenses_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.driving_licenses
    ADD CONSTRAINT driving_licenses_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: duty_roster_entries duty_roster_entries_duty_roster_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.duty_roster_entries
    ADD CONSTRAINT duty_roster_entries_duty_roster_id_foreign FOREIGN KEY (duty_roster_id) REFERENCES public.duty_rosters(id) ON DELETE CASCADE;


--
-- Name: duty_roster_entries duty_roster_entries_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.duty_roster_entries
    ADD CONSTRAINT duty_roster_entries_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: duty_roster_entries duty_roster_entries_shift_model_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.duty_roster_entries
    ADD CONSTRAINT duty_roster_entries_shift_model_id_foreign FOREIGN KEY (shift_model_id) REFERENCES public.shift_models(id) ON DELETE SET NULL;


--
-- Name: duty_rosters duty_rosters_approved_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.duty_rosters
    ADD CONSTRAINT duty_rosters_approved_by_foreign FOREIGN KEY (approved_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: duty_rosters duty_rosters_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.duty_rosters
    ADD CONSTRAINT duty_rosters_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: duty_rosters duty_rosters_operating_unit_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.duty_rosters
    ADD CONSTRAINT duty_rosters_operating_unit_id_foreign FOREIGN KEY (operating_unit_id) REFERENCES public.operational_divisions(id) ON DELETE CASCADE;


--
-- Name: employee_action_plan_tasks employee_action_plan_tasks_action_plan_task_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_action_plan_tasks
    ADD CONSTRAINT employee_action_plan_tasks_action_plan_task_type_id_foreign FOREIGN KEY (action_plan_task_type_id) REFERENCES public.employee_action_plan_task_types(id) ON DELETE SET NULL;


--
-- Name: employee_action_plan_tasks employee_action_plan_tasks_employee_action_plan_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_action_plan_tasks
    ADD CONSTRAINT employee_action_plan_tasks_employee_action_plan_id_foreign FOREIGN KEY (employee_action_plan_id) REFERENCES public.employee_action_plans(id) ON DELETE CASCADE;


--
-- Name: employee_action_plans employee_action_plans_created_by_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_action_plans
    ADD CONSTRAINT employee_action_plans_created_by_employee_id_foreign FOREIGN KEY (created_by_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: employee_action_plans employee_action_plans_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_action_plans
    ADD CONSTRAINT employee_action_plans_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: employee_action_plans employee_action_plans_employee_suspension_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_action_plans
    ADD CONSTRAINT employee_action_plans_employee_suspension_id_foreign FOREIGN KEY (employee_suspension_id) REFERENCES public.employee_suspensions(id) ON DELETE SET NULL;


--
-- Name: employee_division_assignments employee_division_assignments_deployment_location_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_division_assignments
    ADD CONSTRAINT employee_division_assignments_deployment_location_id_foreign FOREIGN KEY (deployment_location_id) REFERENCES public.deployment_locations(id) ON DELETE SET NULL;


--
-- Name: employee_division_assignments employee_division_assignments_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_division_assignments
    ADD CONSTRAINT employee_division_assignments_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: employee_division_assignments employee_division_assignments_operational_division_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_division_assignments
    ADD CONSTRAINT employee_division_assignments_operational_division_id_foreign FOREIGN KEY (operational_division_id) REFERENCES public.operational_divisions(id) ON DELETE CASCADE;


--
-- Name: employee_division_assignments employee_division_assignments_supervisor_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_division_assignments
    ADD CONSTRAINT employee_division_assignments_supervisor_id_foreign FOREIGN KEY (supervisor_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: employee_documents employee_documents_document_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_documents
    ADD CONSTRAINT employee_documents_document_type_id_foreign FOREIGN KEY (document_type_id) REFERENCES public.document_types(id) ON DELETE CASCADE;


--
-- Name: employee_documents employee_documents_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_documents
    ADD CONSTRAINT employee_documents_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: employee_documents employee_documents_uploaded_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_documents
    ADD CONSTRAINT employee_documents_uploaded_by_foreign FOREIGN KEY (uploaded_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: employee_field_requirements employee_field_requirements_employee_function_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_field_requirements
    ADD CONSTRAINT employee_field_requirements_employee_function_id_foreign FOREIGN KEY (employee_function_id) REFERENCES public.employee_functions(id) ON DELETE CASCADE;


--
-- Name: employee_function_assignments employee_function_assignments_employee_function_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_function_assignments
    ADD CONSTRAINT employee_function_assignments_employee_function_id_foreign FOREIGN KEY (employee_function_id) REFERENCES public.employee_functions(id) ON DELETE CASCADE;


--
-- Name: employee_function_assignments employee_function_assignments_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_function_assignments
    ADD CONSTRAINT employee_function_assignments_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: employee_function_assignments employee_function_assignments_operational_division_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_function_assignments
    ADD CONSTRAINT employee_function_assignments_operational_division_id_foreign FOREIGN KEY (operational_division_id) REFERENCES public.operational_divisions(id) ON DELETE CASCADE;


--
-- Name: employee_monitoring_event_executions employee_monitoring_event_executions_employee_monitoring_id_for; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_monitoring_event_executions
    ADD CONSTRAINT employee_monitoring_event_executions_employee_monitoring_id_for FOREIGN KEY (employee_monitoring_id) REFERENCES public.employee_monitorings(id) ON DELETE CASCADE;


--
-- Name: employee_monitoring_event_executions employee_monitoring_event_executions_executor_employee_id_forei; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_monitoring_event_executions
    ADD CONSTRAINT employee_monitoring_event_executions_executor_employee_id_forei FOREIGN KEY (executor_employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: employee_monitoring_event_executions employee_monitoring_event_executions_monitoring_event_id_foreig; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_monitoring_event_executions
    ADD CONSTRAINT employee_monitoring_event_executions_monitoring_event_id_foreig FOREIGN KEY (monitoring_event_id) REFERENCES public.monitoring_events(id) ON DELETE CASCADE;


--
-- Name: employee_monitorings employee_monitorings_completed_by_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_monitorings
    ADD CONSTRAINT employee_monitorings_completed_by_employee_id_foreign FOREIGN KEY (completed_by_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: employee_monitorings employee_monitorings_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_monitorings
    ADD CONSTRAINT employee_monitorings_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: employee_monitorings employee_monitorings_monitoring_cycle_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_monitorings
    ADD CONSTRAINT employee_monitorings_monitoring_cycle_id_foreign FOREIGN KEY (monitoring_cycle_id) REFERENCES public.monitoring_cycles(id) ON DELETE SET NULL;


--
-- Name: employee_monitorings employee_monitorings_supervisor_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_monitorings
    ADD CONSTRAINT employee_monitorings_supervisor_employee_id_foreign FOREIGN KEY (supervisor_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: employee_notes employee_notes_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_notes
    ADD CONSTRAINT employee_notes_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: employee_notes employee_notes_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_notes
    ADD CONSTRAINT employee_notes_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: employee_qualifications employee_qualifications_competency_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_qualifications
    ADD CONSTRAINT employee_qualifications_competency_type_id_foreign FOREIGN KEY (competency_type_id) REFERENCES public.qualification_types(id);


--
-- Name: employee_qualifications employee_qualifications_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_qualifications
    ADD CONSTRAINT employee_qualifications_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: employee_safety_instructions employee_safety_instructions_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_safety_instructions
    ADD CONSTRAINT employee_safety_instructions_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: employee_safety_instructions employee_safety_instructions_safety_instruction_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_safety_instructions
    ADD CONSTRAINT employee_safety_instructions_safety_instruction_id_foreign FOREIGN KEY (safety_instruction_id) REFERENCES public.safety_instructions(id) ON DELETE CASCADE;


--
-- Name: employee_suspensions employee_suspensions_approved_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_suspensions
    ADD CONSTRAINT employee_suspensions_approved_by_foreign FOREIGN KEY (approved_by) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: employee_suspensions employee_suspensions_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_suspensions
    ADD CONSTRAINT employee_suspensions_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: employee_suspensions employee_suspensions_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_suspensions
    ADD CONSTRAINT employee_suspensions_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: employee_suspensions employee_suspensions_lifted_by_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_suspensions
    ADD CONSTRAINT employee_suspensions_lifted_by_employee_id_foreign FOREIGN KEY (lifted_by_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: employee_suspensions employee_suspensions_suspended_by_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_suspensions
    ADD CONSTRAINT employee_suspensions_suspended_by_employee_id_foreign FOREIGN KEY (suspended_by_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: employee_suspensions employee_suspensions_suspension_reason_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_suspensions
    ADD CONSTRAINT employee_suspensions_suspension_reason_id_foreign FOREIGN KEY (suspension_reason_id) REFERENCES public.suspension_reasons(id) ON DELETE SET NULL;


--
-- Name: employee_trainings employee_trainings_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_trainings
    ADD CONSTRAINT employee_trainings_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: employee_trainings employee_trainings_training_course_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_trainings
    ADD CONSTRAINT employee_trainings_training_course_id_foreign FOREIGN KEY (training_course_id) REFERENCES public.training_courses(id) ON DELETE CASCADE;


--
-- Name: employees employees_deployment_location_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT employees_deployment_location_id_foreign FOREIGN KEY (deployment_location_id) REFERENCES public.deployment_locations(id) ON DELETE SET NULL;


--
-- Name: employees employees_nationality_code_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT employees_nationality_code_foreign FOREIGN KEY (nationality_code) REFERENCES public.nationalities(code) ON DELETE SET NULL;


--
-- Name: employees employees_operational_division_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT employees_operational_division_id_foreign FOREIGN KEY (operational_division_id) REFERENCES public.operational_divisions(id) ON DELETE CASCADE;


--
-- Name: employees employees_supervisor_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT employees_supervisor_id_foreign FOREIGN KEY (supervisor_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: employees employees_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employees
    ADD CONSTRAINT employees_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: exam_assessment_approvals exam_assessment_approvals_approver_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessment_approvals
    ADD CONSTRAINT exam_assessment_approvals_approver_employee_id_foreign FOREIGN KEY (approver_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: exam_assessment_approvals exam_assessment_approvals_approver_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessment_approvals
    ADD CONSTRAINT exam_assessment_approvals_approver_user_id_foreign FOREIGN KEY (approver_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: exam_assessment_approvals exam_assessment_approvals_exam_assessment_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessment_approvals
    ADD CONSTRAINT exam_assessment_approvals_exam_assessment_id_foreign FOREIGN KEY (exam_assessment_id) REFERENCES public.exam_assessments(id) ON DELETE CASCADE;


--
-- Name: exam_assessment_form_competencies exam_assessment_form_competencies_exam_assessment_form_id_forei; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessment_form_competencies
    ADD CONSTRAINT exam_assessment_form_competencies_exam_assessment_form_id_forei FOREIGN KEY (exam_assessment_form_id) REFERENCES public.exam_assessment_forms(id) ON DELETE CASCADE;


--
-- Name: exam_assessment_form_competencies exam_assessment_form_competencies_qualification_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessment_form_competencies
    ADD CONSTRAINT exam_assessment_form_competencies_qualification_type_id_foreign FOREIGN KEY (qualification_type_id) REFERENCES public.qualification_types(id) ON DELETE CASCADE;


--
-- Name: exam_assessment_forms exam_assessment_forms_exam_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessment_forms
    ADD CONSTRAINT exam_assessment_forms_exam_type_id_foreign FOREIGN KEY (exam_type_id) REFERENCES public.exam_types(id) ON DELETE CASCADE;


--
-- Name: exam_assessments exam_assessments_created_by_examiner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessments
    ADD CONSTRAINT exam_assessments_created_by_examiner_id_foreign FOREIGN KEY (created_by_examiner_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: exam_assessments exam_assessments_exam_assessment_form_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessments
    ADD CONSTRAINT exam_assessments_exam_assessment_form_id_foreign FOREIGN KEY (exam_assessment_form_id) REFERENCES public.exam_assessment_forms(id) ON DELETE CASCADE;


--
-- Name: exam_assessments exam_assessments_exam_session_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_assessments
    ADD CONSTRAINT exam_assessments_exam_session_id_foreign FOREIGN KEY (exam_session_id) REFERENCES public.exam_sessions(id) ON DELETE CASCADE;


--
-- Name: exam_certificate_layouts exam_certificate_layouts_exam_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_certificate_layouts
    ADD CONSTRAINT exam_certificate_layouts_exam_type_id_foreign FOREIGN KEY (exam_type_id) REFERENCES public.exam_types(id) ON DELETE CASCADE;


--
-- Name: exam_certificates exam_certificates_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_certificates
    ADD CONSTRAINT exam_certificates_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: exam_certificates exam_certificates_exam_certificate_layout_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_certificates
    ADD CONSTRAINT exam_certificates_exam_certificate_layout_id_foreign FOREIGN KEY (exam_certificate_layout_id) REFERENCES public.exam_certificate_layouts(id) ON DELETE SET NULL;


--
-- Name: exam_certificates exam_certificates_exam_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_certificates
    ADD CONSTRAINT exam_certificates_exam_type_id_foreign FOREIGN KEY (exam_type_id) REFERENCES public.exam_types(id) ON DELETE CASCADE;


--
-- Name: exam_certificates exam_certificates_issued_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_certificates
    ADD CONSTRAINT exam_certificates_issued_by_user_id_foreign FOREIGN KEY (issued_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: exam_eligibility_criteria exam_eligibility_criteria_exam_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_eligibility_criteria
    ADD CONSTRAINT exam_eligibility_criteria_exam_type_id_foreign FOREIGN KEY (exam_type_id) REFERENCES public.exam_types(id) ON DELETE CASCADE;


--
-- Name: exam_eligibility_criteria exam_eligibility_criteria_exam_type_sequence_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_eligibility_criteria
    ADD CONSTRAINT exam_eligibility_criteria_exam_type_sequence_id_foreign FOREIGN KEY (exam_type_sequence_id) REFERENCES public.exam_type_sequences(id) ON DELETE CASCADE;


--
-- Name: exam_eligibility_criteria exam_eligibility_criteria_prerequisite_exam_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_eligibility_criteria
    ADD CONSTRAINT exam_eligibility_criteria_prerequisite_exam_type_id_foreign FOREIGN KEY (prerequisite_exam_type_id) REFERENCES public.exam_types(id) ON DELETE SET NULL;


--
-- Name: exam_eligibility_criteria exam_eligibility_criteria_training_content_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_eligibility_criteria
    ADD CONSTRAINT exam_eligibility_criteria_training_content_type_id_foreign FOREIGN KEY (training_content_type_id) REFERENCES public.training_content_types(id) ON DELETE SET NULL;


--
-- Name: exam_eligibility_criteria exam_eligibility_criteria_training_location_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_eligibility_criteria
    ADD CONSTRAINT exam_eligibility_criteria_training_location_id_foreign FOREIGN KEY (training_location_id) REFERENCES public.training_locations(id) ON DELETE SET NULL;


--
-- Name: exam_eligibility_criteria exam_eligibility_criteria_training_route_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_eligibility_criteria
    ADD CONSTRAINT exam_eligibility_criteria_training_route_id_foreign FOREIGN KEY (training_route_id) REFERENCES public.training_routes(id) ON DELETE SET NULL;


--
-- Name: exam_registration_forms exam_registration_forms_exam_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_registration_forms
    ADD CONSTRAINT exam_registration_forms_exam_type_id_foreign FOREIGN KEY (exam_type_id) REFERENCES public.exam_types(id) ON DELETE CASCADE;


--
-- Name: exam_registrations exam_registrations_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_registrations
    ADD CONSTRAINT exam_registrations_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: exam_registrations exam_registrations_exam_registration_form_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_registrations
    ADD CONSTRAINT exam_registrations_exam_registration_form_id_foreign FOREIGN KEY (exam_registration_form_id) REFERENCES public.exam_registration_forms(id) ON DELETE CASCADE;


--
-- Name: exam_registrations exam_registrations_exam_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_registrations
    ADD CONSTRAINT exam_registrations_exam_type_id_foreign FOREIGN KEY (exam_type_id) REFERENCES public.exam_types(id) ON DELETE CASCADE;


--
-- Name: exam_registrations exam_registrations_exam_type_sequence_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_registrations
    ADD CONSTRAINT exam_registrations_exam_type_sequence_id_foreign FOREIGN KEY (exam_type_sequence_id) REFERENCES public.exam_type_sequences(id) ON DELETE CASCADE;


--
-- Name: exam_registrations exam_registrations_reviewed_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_registrations
    ADD CONSTRAINT exam_registrations_reviewed_by_user_id_foreign FOREIGN KEY (reviewed_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: exam_session_examiners exam_session_examiners_exam_session_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_session_examiners
    ADD CONSTRAINT exam_session_examiners_exam_session_id_foreign FOREIGN KEY (exam_session_id) REFERENCES public.exam_sessions(id) ON DELETE CASCADE;


--
-- Name: exam_session_examiners exam_session_examiners_examiner_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_session_examiners
    ADD CONSTRAINT exam_session_examiners_examiner_employee_id_foreign FOREIGN KEY (examiner_employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: exam_sessions exam_sessions_created_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_sessions
    ADD CONSTRAINT exam_sessions_created_by_user_id_foreign FOREIGN KEY (created_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: exam_sessions exam_sessions_exam_registration_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_sessions
    ADD CONSTRAINT exam_sessions_exam_registration_id_foreign FOREIGN KEY (exam_registration_id) REFERENCES public.exam_registrations(id) ON DELETE CASCADE;


--
-- Name: exam_sessions exam_sessions_exam_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_sessions
    ADD CONSTRAINT exam_sessions_exam_type_id_foreign FOREIGN KEY (exam_type_id) REFERENCES public.exam_types(id) ON DELETE CASCADE;


--
-- Name: exam_type_sequences exam_type_sequences_exam_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_type_sequences
    ADD CONSTRAINT exam_type_sequences_exam_type_id_foreign FOREIGN KEY (exam_type_id) REFERENCES public.exam_types(id) ON DELETE CASCADE;


--
-- Name: exam_type_sequences exam_type_sequences_prerequisite_sequence_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.exam_type_sequences
    ADD CONSTRAINT exam_type_sequences_prerequisite_sequence_id_foreign FOREIGN KEY (prerequisite_sequence_id) REFERENCES public.exam_type_sequences(id) ON DELETE SET NULL;


--
-- Name: training_content_type_feedback_forms feedback_form_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_type_feedback_forms
    ADD CONSTRAINT feedback_form_fk FOREIGN KEY (training_feedback_form_id) REFERENCES public.training_feedback_forms(id) ON DELETE CASCADE;


--
-- Name: training_feedback_responses feedback_form_response_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_feedback_responses
    ADD CONSTRAINT feedback_form_response_fk FOREIGN KEY (training_feedback_form_id) REFERENCES public.training_feedback_forms(id) ON DELETE CASCADE;


--
-- Name: function_assignment_division_visibilities function_assignment_division_visibilities_employee_function_ass; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.function_assignment_division_visibilities
    ADD CONSTRAINT function_assignment_division_visibilities_employee_function_ass FOREIGN KEY (employee_function_assignment_id) REFERENCES public.employee_function_assignments(id) ON DELETE CASCADE;


--
-- Name: function_assignment_division_visibilities function_assignment_division_visibilities_operational_division_; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.function_assignment_division_visibilities
    ADD CONSTRAINT function_assignment_division_visibilities_operational_division_ FOREIGN KEY (operational_division_id) REFERENCES public.operational_divisions(id) ON DELETE CASCADE;


--
-- Name: function_assignment_division_visibility function_assignment_division_visibility_employee_function_assig; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.function_assignment_division_visibility
    ADD CONSTRAINT function_assignment_division_visibility_employee_function_assig FOREIGN KEY (employee_function_assignment_id) REFERENCES public.employee_function_assignments(id) ON DELETE CASCADE;


--
-- Name: function_assignment_division_visibility function_assignment_division_visibility_operational_division_id; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.function_assignment_division_visibility
    ADD CONSTRAINT function_assignment_division_visibility_operational_division_id FOREIGN KEY (operational_division_id) REFERENCES public.operational_divisions(id) ON DELETE CASCADE;


--
-- Name: function_monitoring_event_type_permissions function_monitoring_event_type_permissions_employee_function_id; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.function_monitoring_event_type_permissions
    ADD CONSTRAINT function_monitoring_event_type_permissions_employee_function_id FOREIGN KEY (employee_function_id) REFERENCES public.employee_functions(id) ON DELETE CASCADE;


--
-- Name: function_monitoring_event_type_permissions function_monitoring_event_type_permissions_monitoring_event_typ; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.function_monitoring_event_type_permissions
    ADD CONSTRAINT function_monitoring_event_type_permissions_monitoring_event_typ FOREIGN KEY (monitoring_event_type_id) REFERENCES public.monitoring_event_types(id) ON DELETE CASCADE;


--
-- Name: inf_checklist_item_inspection_events inf_checklist_item_inspection_events_checklist_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_checklist_item_inspection_events
    ADD CONSTRAINT inf_checklist_item_inspection_events_checklist_item_id_foreign FOREIGN KEY (checklist_item_id) REFERENCES public.inf_inspection_checklist_items(id) ON DELETE CASCADE;


--
-- Name: inf_checklist_item_inspection_events inf_checklist_item_inspection_events_inspection_event_id_foreig; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_checklist_item_inspection_events
    ADD CONSTRAINT inf_checklist_item_inspection_events_inspection_event_id_foreig FOREIGN KEY (inspection_event_id) REFERENCES public.inf_inspection_events(id) ON DELETE CASCADE;


--
-- Name: inf_defects inf_defects_assigned_to_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_defects
    ADD CONSTRAINT inf_defects_assigned_to_id_foreign FOREIGN KEY (assigned_to_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: inf_defects inf_defects_element_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_defects
    ADD CONSTRAINT inf_defects_element_id_foreign FOREIGN KEY (element_id) REFERENCES public.inf_elements(id) ON DELETE SET NULL;


--
-- Name: inf_defects inf_defects_inspection_execution_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_defects
    ADD CONSTRAINT inf_defects_inspection_execution_id_foreign FOREIGN KEY (inspection_execution_id) REFERENCES public.inf_inspection_executions(id) ON DELETE SET NULL;


--
-- Name: inf_defects inf_defects_line_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_defects
    ADD CONSTRAINT inf_defects_line_id_foreign FOREIGN KEY (line_id) REFERENCES public.inf_lines(id);


--
-- Name: inf_defects inf_defects_reported_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_defects
    ADD CONSTRAINT inf_defects_reported_by_id_foreign FOREIGN KEY (reported_by_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: inf_defects inf_defects_resolved_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_defects
    ADD CONSTRAINT inf_defects_resolved_by_id_foreign FOREIGN KEY (resolved_by_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: inf_element_attribute_values inf_element_attribute_values_attribute_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_element_attribute_values
    ADD CONSTRAINT inf_element_attribute_values_attribute_id_foreign FOREIGN KEY (attribute_id) REFERENCES public.inf_element_type_attributes(id) ON DELETE CASCADE;


--
-- Name: inf_element_attribute_values inf_element_attribute_values_element_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_element_attribute_values
    ADD CONSTRAINT inf_element_attribute_values_element_id_foreign FOREIGN KEY (element_id) REFERENCES public.inf_elements(id) ON DELETE CASCADE;


--
-- Name: inf_element_attribute_values inf_element_attribute_values_value_reference_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_element_attribute_values
    ADD CONSTRAINT inf_element_attribute_values_value_reference_foreign FOREIGN KEY (value_reference) REFERENCES public.inf_elements(id) ON DELETE SET NULL;


--
-- Name: inf_element_type_attributes inf_element_type_attributes_element_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_element_type_attributes
    ADD CONSTRAINT inf_element_type_attributes_element_type_id_foreign FOREIGN KEY (element_type_id) REFERENCES public.inf_element_types(id) ON DELETE CASCADE;


--
-- Name: inf_element_type_attributes inf_element_type_attributes_reference_element_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_element_type_attributes
    ADD CONSTRAINT inf_element_type_attributes_reference_element_type_id_foreign FOREIGN KEY (reference_element_type_id) REFERENCES public.inf_element_types(id) ON DELETE SET NULL;


--
-- Name: inf_element_types inf_element_types_parent_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_element_types
    ADD CONSTRAINT inf_element_types_parent_id_foreign FOREIGN KEY (parent_id) REFERENCES public.inf_element_types(id) ON DELETE SET NULL;


--
-- Name: inf_elements inf_elements_element_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_elements
    ADD CONSTRAINT inf_elements_element_type_id_foreign FOREIGN KEY (element_type_id) REFERENCES public.inf_element_types(id) ON DELETE RESTRICT;


--
-- Name: inf_elements inf_elements_line_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_elements
    ADD CONSTRAINT inf_elements_line_id_foreign FOREIGN KEY (line_id) REFERENCES public.inf_lines(id) ON DELETE CASCADE;


--
-- Name: inf_elements inf_elements_parent_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_elements
    ADD CONSTRAINT inf_elements_parent_id_foreign FOREIGN KEY (parent_id) REFERENCES public.inf_elements(id) ON DELETE SET NULL;


--
-- Name: inf_inspection_checklist_items inf_inspection_checklist_items_checklist_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_checklist_items
    ADD CONSTRAINT inf_inspection_checklist_items_checklist_id_foreign FOREIGN KEY (checklist_id) REFERENCES public.inf_inspection_checklists(id) ON DELETE CASCADE;


--
-- Name: inf_inspection_checklist_results inf_inspection_checklist_results_auto_defect_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_checklist_results
    ADD CONSTRAINT inf_inspection_checklist_results_auto_defect_id_foreign FOREIGN KEY (auto_defect_id) REFERENCES public.inf_defects(id) ON DELETE SET NULL;


--
-- Name: inf_inspection_checklist_results inf_inspection_checklist_results_checklist_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_checklist_results
    ADD CONSTRAINT inf_inspection_checklist_results_checklist_item_id_foreign FOREIGN KEY (checklist_item_id) REFERENCES public.inf_inspection_checklist_items(id) ON DELETE CASCADE;


--
-- Name: inf_inspection_checklist_results inf_inspection_checklist_results_element_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_checklist_results
    ADD CONSTRAINT inf_inspection_checklist_results_element_id_foreign FOREIGN KEY (element_id) REFERENCES public.inf_elements(id) ON DELETE CASCADE;


--
-- Name: inf_inspection_checklist_results inf_inspection_checklist_results_inspection_execution_id_foreig; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_checklist_results
    ADD CONSTRAINT inf_inspection_checklist_results_inspection_execution_id_foreig FOREIGN KEY (inspection_execution_id) REFERENCES public.inf_inspection_executions(id) ON DELETE CASCADE;


--
-- Name: inf_inspection_checklists inf_inspection_checklists_element_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_checklists
    ADD CONSTRAINT inf_inspection_checklists_element_type_id_foreign FOREIGN KEY (element_type_id) REFERENCES public.inf_element_types(id) ON DELETE CASCADE;


--
-- Name: inf_inspection_criteria_results inf_inspection_criteria_results_inspection_execution_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_criteria_results
    ADD CONSTRAINT inf_inspection_criteria_results_inspection_execution_id_foreign FOREIGN KEY (inspection_execution_id) REFERENCES public.inf_inspection_executions(id) ON DELETE CASCADE;


--
-- Name: inf_inspection_cycles inf_inspection_cycles_element_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_cycles
    ADD CONSTRAINT inf_inspection_cycles_element_type_id_foreign FOREIGN KEY (element_type_id) REFERENCES public.inf_element_types(id) ON DELETE CASCADE;


--
-- Name: inf_inspection_cycles inf_inspection_cycles_line_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_cycles
    ADD CONSTRAINT inf_inspection_cycles_line_id_foreign FOREIGN KEY (line_id) REFERENCES public.inf_lines(id) ON DELETE SET NULL;


--
-- Name: inf_inspection_events inf_inspection_events_inspection_cycle_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_events
    ADD CONSTRAINT inf_inspection_events_inspection_cycle_id_foreign FOREIGN KEY (inspection_cycle_id) REFERENCES public.inf_inspection_cycles(id) ON DELETE CASCADE;


--
-- Name: inf_inspection_executions inf_inspection_executions_checklist_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_executions
    ADD CONSTRAINT inf_inspection_executions_checklist_id_foreign FOREIGN KEY (checklist_id) REFERENCES public.inf_inspection_checklists(id) ON DELETE SET NULL;


--
-- Name: inf_inspection_executions inf_inspection_executions_element_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_executions
    ADD CONSTRAINT inf_inspection_executions_element_id_foreign FOREIGN KEY (element_id) REFERENCES public.inf_elements(id) ON DELETE CASCADE;


--
-- Name: inf_inspection_executions inf_inspection_executions_executor_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_executions
    ADD CONSTRAINT inf_inspection_executions_executor_id_foreign FOREIGN KEY (executor_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: inf_inspection_executions inf_inspection_executions_inspection_cycle_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_executions
    ADD CONSTRAINT inf_inspection_executions_inspection_cycle_id_foreign FOREIGN KEY (inspection_cycle_id) REFERENCES public.inf_inspection_cycles(id);


--
-- Name: inf_inspection_executions inf_inspection_executions_inspection_event_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_inspection_executions
    ADD CONSTRAINT inf_inspection_executions_inspection_event_id_foreign FOREIGN KEY (inspection_event_id) REFERENCES public.inf_inspection_events(id);


--
-- Name: inf_level_crossing_log_entries inf_level_crossing_log_entries_inf_level_crossing_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossing_log_entries
    ADD CONSTRAINT inf_level_crossing_log_entries_inf_level_crossing_id_foreign FOREIGN KEY (inf_level_crossing_id) REFERENCES public.inf_level_crossings(id) ON DELETE CASCADE;


--
-- Name: inf_level_crossing_sight_measurements inf_level_crossing_sight_measurements_inf_level_crossing_id_for; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossing_sight_measurements
    ADD CONSTRAINT inf_level_crossing_sight_measurements_inf_level_crossing_id_for FOREIGN KEY (inf_level_crossing_id) REFERENCES public.inf_level_crossings(id) ON DELETE CASCADE;


--
-- Name: inf_level_crossing_sight_results inf_level_crossing_sight_results_inf_level_crossing_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossing_sight_results
    ADD CONSTRAINT inf_level_crossing_sight_results_inf_level_crossing_id_foreign FOREIGN KEY (inf_level_crossing_id) REFERENCES public.inf_level_crossings(id) ON DELETE CASCADE;


--
-- Name: inf_level_crossing_signs inf_level_crossing_signs_inf_level_crossing_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossing_signs
    ADD CONSTRAINT inf_level_crossing_signs_inf_level_crossing_id_foreign FOREIGN KEY (inf_level_crossing_id) REFERENCES public.inf_level_crossings(id) ON DELETE CASCADE;


--
-- Name: inf_level_crossing_traffic_counts inf_level_crossing_traffic_counts_inf_level_crossing_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossing_traffic_counts
    ADD CONSTRAINT inf_level_crossing_traffic_counts_inf_level_crossing_id_foreign FOREIGN KEY (inf_level_crossing_id) REFERENCES public.inf_level_crossings(id) ON DELETE CASCADE;


--
-- Name: inf_level_crossings inf_level_crossings_inf_element_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossings
    ADD CONSTRAINT inf_level_crossings_inf_element_id_foreign FOREIGN KEY (inf_element_id) REFERENCES public.inf_elements(id) ON DELETE SET NULL;


--
-- Name: inf_level_crossings inf_level_crossings_inf_line_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_level_crossings
    ADD CONSTRAINT inf_level_crossings_inf_line_id_foreign FOREIGN KEY (inf_line_id) REFERENCES public.inf_lines(id) ON DELETE CASCADE;


--
-- Name: inf_line_sections inf_line_sections_from_element_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_line_sections
    ADD CONSTRAINT inf_line_sections_from_element_id_foreign FOREIGN KEY (from_element_id) REFERENCES public.inf_elements(id) ON DELETE CASCADE;


--
-- Name: inf_line_sections inf_line_sections_line_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_line_sections
    ADD CONSTRAINT inf_line_sections_line_id_foreign FOREIGN KEY (line_id) REFERENCES public.inf_lines(id) ON DELETE CASCADE;


--
-- Name: inf_line_sections inf_line_sections_to_element_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_line_sections
    ADD CONSTRAINT inf_line_sections_to_element_id_foreign FOREIGN KEY (to_element_id) REFERENCES public.inf_elements(id) ON DELETE CASCADE;


--
-- Name: inf_lines inf_lines_begins_in_op_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_lines
    ADD CONSTRAINT inf_lines_begins_in_op_id_foreign FOREIGN KEY (begins_in_op_id) REFERENCES public.inf_elements(id) ON DELETE SET NULL;


--
-- Name: inf_lines inf_lines_ends_in_op_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_lines
    ADD CONSTRAINT inf_lines_ends_in_op_id_foreign FOREIGN KEY (ends_in_op_id) REFERENCES public.inf_elements(id) ON DELETE SET NULL;


--
-- Name: inf_speed_chart_versions inf_speed_chart_versions_generated_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_speed_chart_versions
    ADD CONSTRAINT inf_speed_chart_versions_generated_by_id_foreign FOREIGN KEY (generated_by_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: inf_speed_chart_versions inf_speed_chart_versions_line_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_speed_chart_versions
    ADD CONSTRAINT inf_speed_chart_versions_line_id_foreign FOREIGN KEY (line_id) REFERENCES public.inf_lines(id) ON DELETE CASCADE;


--
-- Name: inf_speed_restrictions inf_speed_restrictions_approved_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_speed_restrictions
    ADD CONSTRAINT inf_speed_restrictions_approved_by_id_foreign FOREIGN KEY (approved_by_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: inf_speed_restrictions inf_speed_restrictions_created_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_speed_restrictions
    ADD CONSTRAINT inf_speed_restrictions_created_by_id_foreign FOREIGN KEY (created_by_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: inf_speed_restrictions inf_speed_restrictions_element_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_speed_restrictions
    ADD CONSTRAINT inf_speed_restrictions_element_id_foreign FOREIGN KEY (element_id) REFERENCES public.inf_elements(id) ON DELETE SET NULL;


--
-- Name: inf_speed_restrictions inf_speed_restrictions_lifted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_speed_restrictions
    ADD CONSTRAINT inf_speed_restrictions_lifted_by_id_foreign FOREIGN KEY (lifted_by_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: inf_speed_restrictions inf_speed_restrictions_line_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_speed_restrictions
    ADD CONSTRAINT inf_speed_restrictions_line_id_foreign FOREIGN KEY (line_id) REFERENCES public.inf_lines(id) ON DELETE CASCADE;


--
-- Name: inf_timetable_location_messages inf_timetable_location_messages_element_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_timetable_location_messages
    ADD CONSTRAINT inf_timetable_location_messages_element_id_foreign FOREIGN KEY (element_id) REFERENCES public.inf_elements(id) ON DELETE CASCADE;


--
-- Name: inf_timetable_location_messages inf_timetable_location_messages_zuglaufmeldung_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_timetable_location_messages
    ADD CONSTRAINT inf_timetable_location_messages_zuglaufmeldung_type_id_foreign FOREIGN KEY (zuglaufmeldung_type_id) REFERENCES public.inf_zuglaufmeldung_types(id) ON DELETE CASCADE;


--
-- Name: inf_timetable_prices inf_timetable_prices_line_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_timetable_prices
    ADD CONSTRAINT inf_timetable_prices_line_id_foreign FOREIGN KEY (line_id) REFERENCES public.inf_lines(id) ON DELETE CASCADE;


--
-- Name: inf_timetable_stop_defaults inf_timetable_stop_defaults_element_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_timetable_stop_defaults
    ADD CONSTRAINT inf_timetable_stop_defaults_element_id_foreign FOREIGN KEY (element_id) REFERENCES public.inf_elements(id) ON DELETE CASCADE;


--
-- Name: inf_timetable_stop_defaults inf_timetable_stop_defaults_line_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_timetable_stop_defaults
    ADD CONSTRAINT inf_timetable_stop_defaults_line_id_foreign FOREIGN KEY (line_id) REFERENCES public.inf_lines(id) ON DELETE CASCADE;


--
-- Name: inf_timetable_stop_defaults inf_timetable_stop_defaults_stop_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_timetable_stop_defaults
    ADD CONSTRAINT inf_timetable_stop_defaults_stop_type_id_foreign FOREIGN KEY (stop_type_id) REFERENCES public.inf_stop_types(id) ON DELETE SET NULL;


--
-- Name: inf_train_path_day_variations inf_train_path_day_variations_train_path_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_day_variations
    ADD CONSTRAINT inf_train_path_day_variations_train_path_id_foreign FOREIGN KEY (train_path_id) REFERENCES public.inf_train_paths(id) ON DELETE CASCADE;


--
-- Name: inf_train_path_operating_days inf_train_path_operating_days_train_path_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_operating_days
    ADD CONSTRAINT inf_train_path_operating_days_train_path_id_foreign FOREIGN KEY (train_path_id) REFERENCES public.inf_train_paths(id) ON DELETE CASCADE;


--
-- Name: inf_train_path_order_documents inf_train_path_order_documents_inf_train_path_order_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_order_documents
    ADD CONSTRAINT inf_train_path_order_documents_inf_train_path_order_id_foreign FOREIGN KEY (inf_train_path_order_id) REFERENCES public.inf_train_path_orders(id) ON DELETE CASCADE;


--
-- Name: inf_train_path_orders inf_train_path_orders_created_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_orders
    ADD CONSTRAINT inf_train_path_orders_created_by_id_foreign FOREIGN KEY (created_by_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: inf_train_path_orders inf_train_path_orders_line_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_orders
    ADD CONSTRAINT inf_train_path_orders_line_id_foreign FOREIGN KEY (line_id) REFERENCES public.inf_lines(id) ON DELETE CASCADE;


--
-- Name: inf_train_path_orders inf_train_path_orders_railway_operator_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_orders
    ADD CONSTRAINT inf_train_path_orders_railway_operator_id_foreign FOREIGN KEY (railway_operator_id) REFERENCES public.inf_railway_operators(id) ON DELETE CASCADE;


--
-- Name: inf_train_path_stops inf_train_path_stops_element_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_stops
    ADD CONSTRAINT inf_train_path_stops_element_id_foreign FOREIGN KEY (element_id) REFERENCES public.inf_elements(id) ON DELETE CASCADE;


--
-- Name: inf_train_path_stops inf_train_path_stops_stop_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_stops
    ADD CONSTRAINT inf_train_path_stops_stop_type_id_foreign FOREIGN KEY (stop_type_id) REFERENCES public.inf_stop_types(id) ON DELETE SET NULL;


--
-- Name: inf_train_path_stops inf_train_path_stops_track_element_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_stops
    ADD CONSTRAINT inf_train_path_stops_track_element_id_foreign FOREIGN KEY (track_element_id) REFERENCES public.inf_elements(id) ON DELETE SET NULL;


--
-- Name: inf_train_path_stops inf_train_path_stops_train_path_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_stops
    ADD CONSTRAINT inf_train_path_stops_train_path_id_foreign FOREIGN KEY (train_path_id) REFERENCES public.inf_train_paths(id) ON DELETE CASCADE;


--
-- Name: inf_train_path_stops inf_train_path_stops_zuglaufmeldung_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_stops
    ADD CONSTRAINT inf_train_path_stops_zuglaufmeldung_type_id_foreign FOREIGN KEY (zuglaufmeldung_type_id) REFERENCES public.inf_zuglaufmeldung_types(id) ON DELETE SET NULL;


--
-- Name: inf_train_path_umlaeufe inf_train_path_umlaeufe_line_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_path_umlaeufe
    ADD CONSTRAINT inf_train_path_umlaeufe_line_id_foreign FOREIGN KEY (line_id) REFERENCES public.inf_lines(id) ON DELETE CASCADE;


--
-- Name: inf_train_paths inf_train_paths_confirmed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_paths
    ADD CONSTRAINT inf_train_paths_confirmed_by_id_foreign FOREIGN KEY (confirmed_by_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: inf_train_paths inf_train_paths_created_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_paths
    ADD CONSTRAINT inf_train_paths_created_by_id_foreign FOREIGN KEY (created_by_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: inf_train_paths inf_train_paths_line_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_paths
    ADD CONSTRAINT inf_train_paths_line_id_foreign FOREIGN KEY (line_id) REFERENCES public.inf_lines(id) ON DELETE CASCADE;


--
-- Name: inf_train_paths inf_train_paths_order_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_paths
    ADD CONSTRAINT inf_train_paths_order_id_foreign FOREIGN KEY (order_id) REFERENCES public.inf_train_path_orders(id) ON DELETE SET NULL;


--
-- Name: inf_train_paths inf_train_paths_railway_operator_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_paths
    ADD CONSTRAINT inf_train_paths_railway_operator_id_foreign FOREIGN KEY (railway_operator_id) REFERENCES public.inf_railway_operators(id) ON DELETE SET NULL;


--
-- Name: inf_train_paths inf_train_paths_umlauf_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_paths
    ADD CONSTRAINT inf_train_paths_umlauf_id_foreign FOREIGN KEY (umlauf_id) REFERENCES public.inf_train_path_umlaeufe(id) ON DELETE SET NULL;


--
-- Name: inf_train_paths inf_train_paths_vehicle_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_train_paths
    ADD CONSTRAINT inf_train_paths_vehicle_type_id_foreign FOREIGN KEY (vehicle_type_id) REFERENCES public.inf_vehicle_types(id) ON DELETE SET NULL;


--
-- Name: inf_travel_times inf_travel_times_from_element_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_travel_times
    ADD CONSTRAINT inf_travel_times_from_element_id_foreign FOREIGN KEY (from_element_id) REFERENCES public.inf_elements(id) ON DELETE CASCADE;


--
-- Name: inf_travel_times inf_travel_times_line_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_travel_times
    ADD CONSTRAINT inf_travel_times_line_id_foreign FOREIGN KEY (line_id) REFERENCES public.inf_lines(id) ON DELETE CASCADE;


--
-- Name: inf_travel_times inf_travel_times_to_element_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_travel_times
    ADD CONSTRAINT inf_travel_times_to_element_id_foreign FOREIGN KEY (to_element_id) REFERENCES public.inf_elements(id) ON DELETE CASCADE;


--
-- Name: inf_user_line_assignments inf_user_line_assignments_assigned_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_user_line_assignments
    ADD CONSTRAINT inf_user_line_assignments_assigned_by_id_foreign FOREIGN KEY (assigned_by_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: inf_user_line_assignments inf_user_line_assignments_line_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_user_line_assignments
    ADD CONSTRAINT inf_user_line_assignments_line_id_foreign FOREIGN KEY (line_id) REFERENCES public.inf_lines(id) ON DELETE CASCADE;


--
-- Name: inf_user_line_assignments inf_user_line_assignments_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inf_user_line_assignments
    ADD CONSTRAINT inf_user_line_assignments_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: installed_modules installed_modules_parent_module_code_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.installed_modules
    ADD CONSTRAINT installed_modules_parent_module_code_foreign FOREIGN KEY (parent_module_code) REFERENCES public.installed_modules(code) ON DELETE SET NULL;


--
-- Name: language_skills language_skills_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.language_skills
    ADD CONSTRAINT language_skills_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: medical_examinations medical_examinations_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.medical_examinations
    ADD CONSTRAINT medical_examinations_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: medical_examinations medical_examinations_medical_examination_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.medical_examinations
    ADD CONSTRAINT medical_examinations_medical_examination_type_id_foreign FOREIGN KEY (medical_examination_type_id) REFERENCES public.medical_examination_types(id) ON DELETE CASCADE;


--
-- Name: model_has_permissions model_has_permissions_permission_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.model_has_permissions
    ADD CONSTRAINT model_has_permissions_permission_id_foreign FOREIGN KEY (permission_id) REFERENCES public.permissions(id) ON DELETE CASCADE;


--
-- Name: model_has_roles model_has_roles_role_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.model_has_roles
    ADD CONSTRAINT model_has_roles_role_id_foreign FOREIGN KEY (role_id) REFERENCES public.roles(id) ON DELETE CASCADE;


--
-- Name: monitoring_event_criteria_results monitoring_event_criteria_results_employee_monitoring_event_exe; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.monitoring_event_criteria_results
    ADD CONSTRAINT monitoring_event_criteria_results_employee_monitoring_event_exe FOREIGN KEY (employee_monitoring_event_execution_id) REFERENCES public.employee_monitoring_event_executions(id) ON DELETE CASCADE;


--
-- Name: monitoring_events monitoring_events_monitoring_cycle_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.monitoring_events
    ADD CONSTRAINT monitoring_events_monitoring_cycle_id_foreign FOREIGN KEY (monitoring_cycle_id) REFERENCES public.monitoring_cycles(id) ON DELETE CASCADE;


--
-- Name: monitoring_events monitoring_events_monitoring_event_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.monitoring_events
    ADD CONSTRAINT monitoring_events_monitoring_event_type_id_foreign FOREIGN KEY (monitoring_event_type_id) REFERENCES public.monitoring_event_types(id) ON DELETE CASCADE;


--
-- Name: personnel_audit_logs personnel_audit_logs_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personnel_audit_logs
    ADD CONSTRAINT personnel_audit_logs_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: personnel_audit_logs personnel_audit_logs_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personnel_audit_logs
    ADD CONSTRAINT personnel_audit_logs_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: role_has_permissions role_has_permissions_permission_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.role_has_permissions
    ADD CONSTRAINT role_has_permissions_permission_id_foreign FOREIGN KEY (permission_id) REFERENCES public.permissions(id) ON DELETE CASCADE;


--
-- Name: role_has_permissions role_has_permissions_role_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.role_has_permissions
    ADD CONSTRAINT role_has_permissions_role_id_foreign FOREIGN KEY (role_id) REFERENCES public.roles(id) ON DELETE CASCADE;


--
-- Name: training_route_location_learning_records route_location_item_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_location_learning_records
    ADD CONSTRAINT route_location_item_fk FOREIGN KEY (training_assignment_route_location_item_id) REFERENCES public.training_assignment_route_location_items(id) ON DELETE CASCADE;


--
-- Name: training_feedback_responses route_location_learning_record_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_feedback_responses
    ADD CONSTRAINT route_location_learning_record_fk FOREIGN KEY (training_route_location_learning_record_id) REFERENCES public.training_route_location_learning_records(id) ON DELETE CASCADE;


--
-- Name: route_location_learning_requirements route_location_learning_requirements_deployment_location_route_; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.route_location_learning_requirements
    ADD CONSTRAINT route_location_learning_requirements_deployment_location_route_ FOREIGN KEY (deployment_location_route_requirement_id) REFERENCES public.deployment_location_route_requirements(id) ON DELETE CASCADE;


--
-- Name: route_location_learning_requirements route_location_learning_requirements_learning_unit_type_id_fore; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.route_location_learning_requirements
    ADD CONSTRAINT route_location_learning_requirements_learning_unit_type_id_fore FOREIGN KEY (learning_unit_type_id) REFERENCES public.learning_unit_types(id) ON DELETE CASCADE;


--
-- Name: security_event_involved_persons security_event_involved_persons_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.security_event_involved_persons
    ADD CONSTRAINT security_event_involved_persons_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: security_event_involved_persons security_event_involved_persons_security_event_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.security_event_involved_persons
    ADD CONSTRAINT security_event_involved_persons_security_event_id_foreign FOREIGN KEY (security_event_id) REFERENCES public.security_events(id) ON DELETE CASCADE;


--
-- Name: security_events security_events_assigned_to_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.security_events
    ADD CONSTRAINT security_events_assigned_to_employee_id_foreign FOREIGN KEY (assigned_to_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: security_events security_events_closed_by_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.security_events
    ADD CONSTRAINT security_events_closed_by_employee_id_foreign FOREIGN KEY (closed_by_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: security_events security_events_event_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.security_events
    ADD CONSTRAINT security_events_event_status_id_foreign FOREIGN KEY (event_status_id) REFERENCES public.event_statuses(id) ON DELETE SET NULL;


--
-- Name: security_events security_events_event_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.security_events
    ADD CONSTRAINT security_events_event_type_id_foreign FOREIGN KEY (event_type_id) REFERENCES public.event_types(id) ON DELETE SET NULL;


--
-- Name: security_events security_events_reported_by_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.security_events
    ADD CONSTRAINT security_events_reported_by_employee_id_foreign FOREIGN KEY (reported_by_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: security_events security_events_severity_level_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.security_events
    ADD CONSTRAINT security_events_severity_level_id_foreign FOREIGN KEY (severity_level_id) REFERENCES public.severity_levels(id) ON DELETE SET NULL;


--
-- Name: settings settings_design_theme_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.settings
    ADD CONSTRAINT settings_design_theme_id_foreign FOREIGN KEY (design_theme_id) REFERENCES public.design_themes(id) ON DELETE SET NULL;


--
-- Name: employee_action_plan_tasks suspension_action_plan_tasks_approved_by_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_action_plan_tasks
    ADD CONSTRAINT suspension_action_plan_tasks_approved_by_employee_id_foreign FOREIGN KEY (approved_by_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: employee_action_plan_tasks suspension_action_plan_tasks_assigned_to_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_action_plan_tasks
    ADD CONSTRAINT suspension_action_plan_tasks_assigned_to_employee_id_foreign FOREIGN KEY (assigned_to_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: employee_action_plan_tasks suspension_action_plan_tasks_supervisor_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_action_plan_tasks
    ADD CONSTRAINT suspension_action_plan_tasks_supervisor_employee_id_foreign FOREIGN KEY (supervisor_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: employee_action_plan_tasks suspension_action_plan_tasks_verified_by_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.employee_action_plan_tasks
    ADD CONSTRAINT suspension_action_plan_tasks_verified_by_employee_id_foreign FOREIGN KEY (verified_by_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: suspension_workflow_steps suspension_workflow_steps_assigned_to_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.suspension_workflow_steps
    ADD CONSTRAINT suspension_workflow_steps_assigned_to_employee_id_foreign FOREIGN KEY (assigned_to_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: suspension_workflow_steps suspension_workflow_steps_completed_by_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.suspension_workflow_steps
    ADD CONSTRAINT suspension_workflow_steps_completed_by_employee_id_foreign FOREIGN KEY (completed_by_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: suspension_workflow_steps suspension_workflow_steps_employee_suspension_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.suspension_workflow_steps
    ADD CONSTRAINT suspension_workflow_steps_employee_suspension_id_foreign FOREIGN KEY (employee_suspension_id) REFERENCES public.employee_suspensions(id) ON DELETE CASCADE;


--
-- Name: time_trackings time_trackings_approved_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.time_trackings
    ADD CONSTRAINT time_trackings_approved_by_foreign FOREIGN KEY (approved_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: time_trackings time_trackings_duty_roster_entry_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.time_trackings
    ADD CONSTRAINT time_trackings_duty_roster_entry_id_foreign FOREIGN KEY (duty_roster_entry_id) REFERENCES public.duty_roster_entries(id) ON DELETE SET NULL;


--
-- Name: time_trackings time_trackings_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.time_trackings
    ADD CONSTRAINT time_trackings_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: tracks tracks_operational_point_from_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tracks
    ADD CONSTRAINT tracks_operational_point_from_foreign FOREIGN KEY (operational_point_from) REFERENCES public.operational_points(id) ON DELETE SET NULL;


--
-- Name: tracks tracks_operational_point_to_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tracks
    ADD CONSTRAINT tracks_operational_point_to_foreign FOREIGN KEY (operational_point_to) REFERENCES public.operational_points(id) ON DELETE SET NULL;


--
-- Name: training_assignment_content_items training_assignment_content_items_training_assignment_id_foreig; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignment_content_items
    ADD CONSTRAINT training_assignment_content_items_training_assignment_id_foreig FOREIGN KEY (training_assignment_id) REFERENCES public.training_assignments(id) ON DELETE CASCADE;


--
-- Name: training_assignment_content_items training_assignment_content_items_training_content_type_id_fore; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignment_content_items
    ADD CONSTRAINT training_assignment_content_items_training_content_type_id_fore FOREIGN KEY (training_content_type_id) REFERENCES public.training_content_types(id) ON DELETE CASCADE;


--
-- Name: training_assignment_route_location_items training_assignment_route_location_items_deployment_location_id; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignment_route_location_items
    ADD CONSTRAINT training_assignment_route_location_items_deployment_location_id FOREIGN KEY (deployment_location_id) REFERENCES public.deployment_locations(id) ON DELETE CASCADE;


--
-- Name: training_assignment_route_location_items training_assignment_route_location_items_learning_unit_type_id_; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignment_route_location_items
    ADD CONSTRAINT training_assignment_route_location_items_learning_unit_type_id_ FOREIGN KEY (learning_unit_type_id) REFERENCES public.learning_unit_types(id) ON DELETE CASCADE;


--
-- Name: training_assignment_route_location_items training_assignment_route_location_items_training_assignment_id; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignment_route_location_items
    ADD CONSTRAINT training_assignment_route_location_items_training_assignment_id FOREIGN KEY (training_assignment_id) REFERENCES public.training_assignments(id) ON DELETE CASCADE;


--
-- Name: training_assignment_route_location_items training_assignment_route_location_items_training_location_id_f; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignment_route_location_items
    ADD CONSTRAINT training_assignment_route_location_items_training_location_id_f FOREIGN KEY (training_location_id) REFERENCES public.training_locations(id) ON DELETE SET NULL;


--
-- Name: training_assignment_route_location_items training_assignment_route_location_items_training_route_id_fore; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignment_route_location_items
    ADD CONSTRAINT training_assignment_route_location_items_training_route_id_fore FOREIGN KEY (training_route_id) REFERENCES public.training_routes(id) ON DELETE SET NULL;


--
-- Name: training_assignment_route_location_items training_assignment_route_location_items_training_route_section; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignment_route_location_items
    ADD CONSTRAINT training_assignment_route_location_items_training_route_section FOREIGN KEY (training_route_section_id) REFERENCES public.training_route_sections(id) ON DELETE SET NULL;


--
-- Name: training_assignments training_assignments_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignments
    ADD CONSTRAINT training_assignments_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: training_assignments training_assignments_professional_experience_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignments
    ADD CONSTRAINT training_assignments_professional_experience_type_id_foreign FOREIGN KEY (professional_experience_type_id) REFERENCES public.professional_experience_types(id) ON DELETE CASCADE;


--
-- Name: training_assignments training_assignments_target_function_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignments
    ADD CONSTRAINT training_assignments_target_function_id_foreign FOREIGN KEY (target_function_id) REFERENCES public.employee_functions(id) ON DELETE CASCADE;


--
-- Name: training_assignments training_assignments_training_manager_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_assignments
    ADD CONSTRAINT training_assignments_training_manager_id_foreign FOREIGN KEY (training_manager_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: training_content_learning_records training_content_learning_records_trainee_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_learning_records
    ADD CONSTRAINT training_content_learning_records_trainee_employee_id_foreign FOREIGN KEY (trainee_employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: training_content_learning_records training_content_learning_records_trainer_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_learning_records
    ADD CONSTRAINT training_content_learning_records_trainer_employee_id_foreign FOREIGN KEY (trainer_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: training_content_learning_records training_content_learning_records_training_assignment_id_foreig; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_learning_records
    ADD CONSTRAINT training_content_learning_records_training_assignment_id_foreig FOREIGN KEY (training_assignment_id) REFERENCES public.training_assignments(id) ON DELETE CASCADE;


--
-- Name: training_content_requirements training_content_requirements_professional_experience_type_id_f; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_requirements
    ADD CONSTRAINT training_content_requirements_professional_experience_type_id_f FOREIGN KEY (professional_experience_type_id) REFERENCES public.professional_experience_types(id) ON DELETE CASCADE;


--
-- Name: training_content_requirements training_content_requirements_training_content_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_content_requirements
    ADD CONSTRAINT training_content_requirements_training_content_type_id_foreign FOREIGN KEY (training_content_type_id) REFERENCES public.training_content_types(id) ON DELETE CASCADE;


--
-- Name: training_feedback_responses training_feedback_responses_submitted_by_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_feedback_responses
    ADD CONSTRAINT training_feedback_responses_submitted_by_employee_id_foreign FOREIGN KEY (submitted_by_employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: training_manager_function_assignments training_manager_function_assignments_employee_function_id_fore; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_manager_function_assignments
    ADD CONSTRAINT training_manager_function_assignments_employee_function_id_fore FOREIGN KEY (employee_function_id) REFERENCES public.employee_functions(id) ON DELETE CASCADE;


--
-- Name: training_manager_function_assignments training_manager_function_assignments_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_manager_function_assignments
    ADD CONSTRAINT training_manager_function_assignments_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: training_route_location_default_learning_requirements training_route_loc_default_exp_type_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_location_default_learning_requirements
    ADD CONSTRAINT training_route_loc_default_exp_type_foreign FOREIGN KEY (professional_experience_type_id) REFERENCES public.professional_experience_types(id) ON DELETE CASCADE;


--
-- Name: training_route_location_default_learning_requirements training_route_loc_default_location_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_location_default_learning_requirements
    ADD CONSTRAINT training_route_loc_default_location_foreign FOREIGN KEY (training_location_id) REFERENCES public.training_locations(id) ON DELETE CASCADE;


--
-- Name: training_route_location_default_learning_requirements training_route_loc_default_route_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_location_default_learning_requirements
    ADD CONSTRAINT training_route_loc_default_route_foreign FOREIGN KEY (training_route_id) REFERENCES public.training_routes(id) ON DELETE CASCADE;


--
-- Name: training_route_location_default_learning_requirements training_route_loc_default_unit_type_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_location_default_learning_requirements
    ADD CONSTRAINT training_route_loc_default_unit_type_foreign FOREIGN KEY (learning_unit_type_id) REFERENCES public.learning_unit_types(id) ON DELETE CASCADE;


--
-- Name: training_route_location_learning_records training_route_location_learning_records_trainee_employee_id_fo; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_location_learning_records
    ADD CONSTRAINT training_route_location_learning_records_trainee_employee_id_fo FOREIGN KEY (trainee_employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: training_route_location_learning_records training_route_location_learning_records_trainer_employee_id_fo; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_location_learning_records
    ADD CONSTRAINT training_route_location_learning_records_trainer_employee_id_fo FOREIGN KEY (trainer_employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: training_route_location_learning_records training_route_location_learning_records_training_assignment_id; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_location_learning_records
    ADD CONSTRAINT training_route_location_learning_records_training_assignment_id FOREIGN KEY (training_assignment_id) REFERENCES public.training_assignments(id) ON DELETE CASCADE;


--
-- Name: training_route_location_learning_records training_route_location_learning_records_training_route_section; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_location_learning_records
    ADD CONSTRAINT training_route_location_learning_records_training_route_section FOREIGN KEY (training_route_section_id) REFERENCES public.training_route_sections(id) ON DELETE SET NULL;


--
-- Name: training_route_sections training_route_sections_training_route_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.training_route_sections
    ADD CONSTRAINT training_route_sections_training_route_id_foreign FOREIGN KEY (training_route_id) REFERENCES public.training_routes(id) ON DELETE CASCADE;


--
-- Name: user_operational_divisions user_operating_units_operating_unit_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_operational_divisions
    ADD CONSTRAINT user_operating_units_operating_unit_id_foreign FOREIGN KEY (operational_division_id) REFERENCES public.operational_divisions(id) ON DELETE CASCADE;


--
-- Name: user_operational_divisions user_operating_units_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_operational_divisions
    ADD CONSTRAINT user_operating_units_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: users users_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE SET NULL;


--
-- Name: vacation_entitlements vacation_entitlements_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vacation_entitlements
    ADD CONSTRAINT vacation_entitlements_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: work_accidents work_accidents_employee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.work_accidents
    ADD CONSTRAINT work_accidents_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES public.employees(id) ON DELETE CASCADE;


--
-- Name: zlb_books zlb_books_zlb_configuration_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_books
    ADD CONSTRAINT zlb_books_zlb_configuration_id_foreign FOREIGN KEY (zlb_configuration_id) REFERENCES public.zlb_configurations(id) ON DELETE CASCADE;


--
-- Name: zlb_books zlb_books_zugleiter_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_books
    ADD CONSTRAINT zlb_books_zugleiter_user_id_foreign FOREIGN KEY (zugleiter_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: zlb_configurations zlb_configurations_inf_line_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_configurations
    ADD CONSTRAINT zlb_configurations_inf_line_id_foreign FOREIGN KEY (inf_line_id) REFERENCES public.inf_lines(id) ON DELETE SET NULL;


--
-- Name: zlb_entries zlb_entries_end_station_config_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_entries
    ADD CONSTRAINT zlb_entries_end_station_config_id_foreign FOREIGN KEY (end_station_config_id) REFERENCES public.zlb_station_configs(id) ON DELETE SET NULL;


--
-- Name: zlb_entries zlb_entries_inf_train_path_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_entries
    ADD CONSTRAINT zlb_entries_inf_train_path_id_foreign FOREIGN KEY (inf_train_path_id) REFERENCES public.inf_train_paths(id) ON DELETE SET NULL;


--
-- Name: zlb_entries zlb_entries_start_station_config_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_entries
    ADD CONSTRAINT zlb_entries_start_station_config_id_foreign FOREIGN KEY (start_station_config_id) REFERENCES public.zlb_station_configs(id) ON DELETE SET NULL;


--
-- Name: zlb_entries zlb_entries_zlb_book_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_entries
    ADD CONSTRAINT zlb_entries_zlb_book_id_foreign FOREIGN KEY (zlb_book_id) REFERENCES public.zlb_books(id) ON DELETE CASCADE;


--
-- Name: zlb_entry_messages zlb_entry_messages_recorded_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_entry_messages
    ADD CONSTRAINT zlb_entry_messages_recorded_by_user_id_foreign FOREIGN KEY (recorded_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: zlb_entry_messages zlb_entry_messages_zlb_entry_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_entry_messages
    ADD CONSTRAINT zlb_entry_messages_zlb_entry_id_foreign FOREIGN KEY (zlb_entry_id) REFERENCES public.zlb_entries(id) ON DELETE CASCADE;


--
-- Name: zlb_entry_messages zlb_entry_messages_zlb_station_config_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_entry_messages
    ADD CONSTRAINT zlb_entry_messages_zlb_station_config_id_foreign FOREIGN KEY (zlb_station_config_id) REFERENCES public.zlb_station_configs(id) ON DELETE CASCADE;


--
-- Name: zlb_entry_ril408 zlb_entry_ril408_zlb_entry_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_entry_ril408
    ADD CONSTRAINT zlb_entry_ril408_zlb_entry_id_foreign FOREIGN KEY (zlb_entry_id) REFERENCES public.zlb_entries(id) ON DELETE CASCADE;


--
-- Name: zlb_entry_ril408 zlb_entry_ril408_zlb_station_config_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_entry_ril408
    ADD CONSTRAINT zlb_entry_ril408_zlb_station_config_id_foreign FOREIGN KEY (zlb_station_config_id) REFERENCES public.zlb_station_configs(id) ON DELETE CASCADE;


--
-- Name: zlb_remarks zlb_remarks_recorded_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_remarks
    ADD CONSTRAINT zlb_remarks_recorded_by_user_id_foreign FOREIGN KEY (recorded_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: zlb_remarks zlb_remarks_zlb_entry_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_remarks
    ADD CONSTRAINT zlb_remarks_zlb_entry_id_foreign FOREIGN KEY (zlb_entry_id) REFERENCES public.zlb_entries(id) ON DELETE CASCADE;


--
-- Name: zlb_section_lock_logs zlb_section_lock_logs_action_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_section_lock_logs
    ADD CONSTRAINT zlb_section_lock_logs_action_by_user_id_foreign FOREIGN KEY (action_by_user_id) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: zlb_section_lock_logs zlb_section_lock_logs_zlb_section_lock_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_section_lock_logs
    ADD CONSTRAINT zlb_section_lock_logs_zlb_section_lock_id_foreign FOREIGN KEY (zlb_section_lock_id) REFERENCES public.zlb_section_locks(id) ON DELETE CASCADE;


--
-- Name: zlb_section_locks zlb_section_locks_locked_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_section_locks
    ADD CONSTRAINT zlb_section_locks_locked_by_user_id_foreign FOREIGN KEY (locked_by_user_id) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: zlb_section_locks zlb_section_locks_unlocked_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_section_locks
    ADD CONSTRAINT zlb_section_locks_unlocked_by_user_id_foreign FOREIGN KEY (unlocked_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: zlb_section_locks zlb_section_locks_zlb_book_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_section_locks
    ADD CONSTRAINT zlb_section_locks_zlb_book_id_foreign FOREIGN KEY (zlb_book_id) REFERENCES public.zlb_books(id) ON DELETE CASCADE;


--
-- Name: zlb_section_locks zlb_section_locks_zlb_station_config_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_section_locks
    ADD CONSTRAINT zlb_section_locks_zlb_station_config_id_foreign FOREIGN KEY (zlb_station_config_id) REFERENCES public.zlb_station_configs(id) ON DELETE CASCADE;


--
-- Name: zlb_station_configs zlb_station_configs_inf_element_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_station_configs
    ADD CONSTRAINT zlb_station_configs_inf_element_id_foreign FOREIGN KEY (inf_element_id) REFERENCES public.inf_elements(id) ON DELETE SET NULL;


--
-- Name: zlb_station_configs zlb_station_configs_zlb_configuration_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_station_configs
    ADD CONSTRAINT zlb_station_configs_zlb_configuration_id_foreign FOREIGN KEY (zlb_configuration_id) REFERENCES public.zlb_configurations(id) ON DELETE CASCADE;


--
-- Name: zlb_station_location_messages zlb_station_location_messages_zlb_station_config_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_station_location_messages
    ADD CONSTRAINT zlb_station_location_messages_zlb_station_config_id_foreign FOREIGN KEY (zlb_station_config_id) REFERENCES public.zlb_station_configs(id) ON DELETE CASCADE;


--
-- Name: zlb_telephone_books zlb_telephone_books_obffdl_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_telephone_books
    ADD CONSTRAINT zlb_telephone_books_obffdl_user_id_foreign FOREIGN KEY (obffdl_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: zlb_telephone_books zlb_telephone_books_zlb_configuration_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_telephone_books
    ADD CONSTRAINT zlb_telephone_books_zlb_configuration_id_foreign FOREIGN KEY (zlb_configuration_id) REFERENCES public.zlb_configurations(id) ON DELETE CASCADE;


--
-- Name: zlb_telephone_books zlb_telephone_books_zlb_station_config_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_telephone_books
    ADD CONSTRAINT zlb_telephone_books_zlb_station_config_id_foreign FOREIGN KEY (zlb_station_config_id) REFERENCES public.zlb_station_configs(id) ON DELETE CASCADE;


--
-- Name: zlb_telephone_entries zlb_telephone_entries_created_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_telephone_entries
    ADD CONSTRAINT zlb_telephone_entries_created_by_user_id_foreign FOREIGN KEY (created_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: zlb_telephone_entries zlb_telephone_entries_invalidated_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_telephone_entries
    ADD CONSTRAINT zlb_telephone_entries_invalidated_by_user_id_foreign FOREIGN KEY (invalidated_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: zlb_telephone_entries zlb_telephone_entries_zlb_telephone_book_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_telephone_entries
    ADD CONSTRAINT zlb_telephone_entries_zlb_telephone_book_id_foreign FOREIGN KEY (zlb_telephone_book_id) REFERENCES public.zlb_telephone_books(id) ON DELETE CASCADE;


--
-- Name: zlb_telephone_entry_logs zlb_telephone_entry_logs_action_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_telephone_entry_logs
    ADD CONSTRAINT zlb_telephone_entry_logs_action_by_user_id_foreign FOREIGN KEY (action_by_user_id) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: zlb_telephone_entry_logs zlb_telephone_entry_logs_zlb_telephone_entry_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.zlb_telephone_entry_logs
    ADD CONSTRAINT zlb_telephone_entry_logs_zlb_telephone_entry_id_foreign FOREIGN KEY (zlb_telephone_entry_id) REFERENCES public.zlb_telephone_entries(id) ON DELETE CASCADE;


--
-- PostgreSQL database dump complete
--

\unrestrict ZcB6GlbpgIBds1PbBOIk7aOpjnWrXIv9Gg8MVxba1BfzLNJe6nSLrZceW2eiQqh

--
-- PostgreSQL database dump
--

\restrict 5bAMk4fQFux1e1UCdWIYx4V1VaVwgGluAoAeDgqoMEoa7qdvsDGJ4XPTB3dk8ce

-- Dumped from database version 16.14 (Ubuntu 16.14-0ubuntu0.24.04.1)
-- Dumped by pg_dump version 16.14 (Ubuntu 16.14-0ubuntu0.24.04.1)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Data for Name: migrations; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.migrations (id, migration, batch) FROM stdin;
1	0001_01_01_000000_create_users_table	1
2	0001_01_01_000001_create_cache_table	1
3	0001_01_01_000002_create_jobs_table	1
6	2025_09_17_203032_create_operating_units_table	1
8	2025_09_17_203114_update_users_table_for_tenancy	1
9	2025_09_17_203136_create_user_operating_units_table	1
10	2025_09_17_203328_create_permission_tables	1
11	2025_09_17_203337_create_customer_columns	1
13	2025_09_18_063913_create_operational_points_table	1
14	2025_09_18_063928_create_tracks_table	1
15	2025_09_18_065304_create_notifications_table	1
16	2025_09_18_065430_fix_notifications_data_column	1
17	2025_09_18_100000_create_employees_table	1
18	2025_09_18_100001_create_qualifications_table	1
19	2025_09_18_100002_create_medical_examinations_table	1
20	2025_09_18_100003_create_work_time_planning_table	1
21	2025_09_18_100004_create_trainings_documents_table	1
22	2025_09_19_075613_create_translations_table	1
23	2025_09_22_112144_create_event_types_table	1
24	2025_09_22_112414_create_severity_levels_table	1
25	2025_09_22_112435_create_monitoring_cycles_table	1
26	2025_09_22_112435_create_security_events_table	1
27	2025_09_22_112435_create_suspension_reasons_table	1
28	2025_09_22_112436_create_design_themes_table	1
29	2025_09_22_112437_create_employee_hierarchies_table	1
30	2025_09_22_112437_create_employee_monitorings_table	1
31	2025_09_22_112437_create_employee_suspensions_table	1
32	2025_09_22_112438_create_event_statuses_table	1
33	2025_09_22_112941_add_deleted_at_to_qualification_types_table	1
36	2025_09_22_113335_create_employee_functions_table	1
37	2025_09_22_113418_create_medical_examination_types_table	1
38	2025_09_22_195600_restructure_employee_functions_as_reference_table	1
39	2025_09_23_080242_create_competency_types_table	1
40	2025_09_23_080306_update_employee_qualifications_for_competency_types	1
41	2025_09_23_080418_add_is_driver_function_to_employee_functions_table	1
42	2025_09_23_080449_remove_tenant_id_from_employee_functions_table	1
43	2025_09_23_082004_update_medical_examinations_to_use_type_reference	1
44	2025_09_23_082038_remove_tenant_id_from_medical_examination_types_table	1
45	2025_09_23_084752_rename_operating_units_to_operational_divisions	1
46	2025_09_23_084810_create_deployment_locations_table	1
47	2025_09_23_084827_add_deployment_location_to_employees_table	1
48	2025_09_23_102324_remove_tenant_id_from_operational_divisions_table	1
49	2025_09_23_104029_add_additional_certificate_section_to_competency_types_table	1
50	2025_09_23_113206_modify_event_types_table_remove_tenant_id_add_german_fields	1
51	2025_09_23_113402_create_event_factors_table	1
52	2025_09_23_165707_update_user_operating_units_to_operational_divisions	1
53	2025_09_23_173709_create_employee_division_assignments_table	1
54	2025_09_23_174211_add_operational_division_to_employee_function_assignments	1
55	2025_09_23_175334_create_function_assignment_division_visibility_table	1
56	2025_09_24_205449_update_employee_qualifications_to_use_qualification_types	1
57	2025_09_24_205652_drop_competency_types_table	1
58	2025_09_24_211458_create_monitoring_events_table	1
59	2025_09_24_211529_update_monitoring_cycles_table_for_events_and_criteria	1
60	2025_09_24_211603_update_employee_monitorings_table_for_model_sync	1
61	2025_09_24_211833_create_employee_monitoring_event_executions_table	1
62	2025_09_24_211850_create_monitoring_event_criteria_results_table	1
63	2025_09_24_212133_update_monitoring_events_table_for_cycle_definitions	1
64	2025_09_24_212516_create_monitoring_event_types_table	1
65	2025_09_24_212530_correct_monitoring_structure_move_criteria_to_events	1
66	2025_09_25_160915_add_category_to_monitoring_event_types_table	1
67	2025_09_25_161719_update_monitoring_event_types_for_role_visibility	1
68	2025_09_25_162728_remove_tenant_id_from_monitoring_events_table	1
69	2025_09_25_163027_make_description_nullable_in_monitoring_events_table	1
70	2025_09_25_163403_add_timing_fields_to_monitoring_events_table	1
71	2025_09_25_164007_add_absolute_scheduling_to_monitoring_events_table	1
72	2025_09_25_164450_add_recurrence_to_monitoring_events_table	1
73	2025_09_25_164839_create_monitoring_event_sequences_table	1
74	2025_09_25_173754_create_function_assignment_division_visibilities_table	1
75	2025_09_25_174132_make_driving_licenses_classes_nullable	1
76	2025_09_25_175205_add_deleted_at_to_security_events_table	1
77	2025_09_25_180119_remove_tenant_id_from_lookup_tables	1
78	2025_09_25_180719_add_event_number_to_security_events_table	1
79	2025_09_25_180817_add_title_to_security_events_table	1
80	2025_09_25_181029_add_foreign_keys_to_security_events_table	1
81	2025_09_25_181240_create_security_event_involved_persons_table	1
82	2025_09_25_181821_fix_suspension_reasons_table	1
83	2025_09_26_055913_update_medical_examinations_table_use_type_relation	1
84	2025_09_26_170038_add_absolute_window_start_fields_to_monitoring_events_table	1
85	2025_09_26_171042_add_relative_window_start_fields_to_monitoring_events_table	1
86	2025_09_27_070326_add_planned_date_and_event_details_to_employee_monitoring_event_executions_table	1
87	2025_09_27_072924_make_executed_at_and_executor_nullable_in_employee_monitoring_event_executions	1
88	2025_09_27_073240_remove_tenant_id_from_employee_monitoring_tables	1
89	2025_09_27_073600_add_window_and_due_date_columns_to_employee_monitoring_event_executions	1
90	2025_09_28_084915_rename_actual_date_to_planned_date_in_employee_monitoring_event_executions	1
91	2025_09_28_085400_add_missing_columns_to_suspension_reasons_table	1
92	2025_09_28_085557_update_employee_suspensions_schema	1
93	2025_09_28_085930_add_incident_reference_to_employee_suspensions	1
94	2025_09_28_090653_remove_suspension_type_from_employee_suspensions	1
95	2025_09_28_091113_create_suspension_action_plan_tasks_table	1
96	2025_09_28_091144_create_suspension_workflow_steps_table	1
97	2025_09_28_091631_create_action_plan_task_types_table	1
98	2025_09_28_091651_update_suspension_action_plan_tasks_add_task_type_reference	1
99	2025_09_28_184839_add_additional_certificate_section_to_qualification_types_table	1
100	2025_09_28_185238_add_jru_number_to_employees_table	1
101	2025_09_28_185641_remove_tenant_id_from_qualification_types_table	1
102	2025_09_28_190635_create_additional_certificates_table	1
103	2025_09_28_190837_create_additional_certificate_language_skills_table	1
104	2025_09_28_191011_create_additional_certificate_qualifications_table	1
105	2025_09_28_191901_add_unique_constraint_to_additional_certificates_table	1
106	2025_09_29_060940_add_passport_photo_to_employees_table	1
107	2025_10_05_082352_create_employee_action_plans_table	1
108	2025_10_05_082413_rename_suspension_action_plan_tasks_to_employee_action_plan_tasks	1
109	2025_10_05_082946_rename_action_plan_task_types_to_employee_action_plan_task_types	1
110	2025_10_05_084210_move_jru_number_from_employees_to_driving_licenses	1
111	2025_10_05_085714_add_sync_fields_to_employee_monitoring_event_executions_table	1
112	2025_10_05_085802_add_criteria_type_support_to_monitoring_event_criteria_results	1
113	2025_10_05_163734_add_text_templates_to_monitoring_events_table	1
114	2025_10_11_164114_make_email_nullable_in_employees_table	1
115	2025_10_11_164630_make_phone_nullable_in_employees_table	1
116	2025_10_11_164817_make_address_fields_nullable_in_employees_table	1
117	2025_10_11_164956_make_examining_doctor_nullable_in_medical_examinations_table	1
118	2025_10_11_171431_make_issuing_authority_nullable_in_driving_licenses_table	1
119	2025_10_12_103935_fix_supervisor_id_type_in_employees_table	1
120	2025_10_12_132311_add_in_progress_status_to_additional_certificates_table	1
123	2025_10_12_154219_add_address_fields_to_operational_divisions_table	1
124	2025_10_12_200000_create_nationalities_enumeration_table	1
126	2025_10_12_220000_add_all_nationalities	1
127	2025_10_16_143348_add_columns_to_design_themes_table	1
130	2025_10_16_192128_create_system_settings_table	1
140	2025_10_23_193544_add_two_factor_columns_to_users_table	1
141	2025_10_23_195207_add_employee_id_to_users_table	1
142	2025_10_24_061953_add_signature_to_users_table	1
143	2025_10_24_062014_create_authority_report_settings_table	1
144	2025_10_24_062031_create_authority_reports_table	1
145	2025_10_24_062115_add_send_authority_email_to_monitoring_event_types	1
146	2025_10_24_094604_create_personal_access_tokens_table	1
147	2025_10_24_094826_create_api_keys_table	1
148	2025_10_24_094922_create_api_request_logs_table	1
149	2025_10_24_095142_create_sync_queue_table	1
150	2025_10_24_213935_create_onboarding_tokens_table	1
151	2025_10_24_213955_add_device_binding_to_personal_access_tokens	1
154	2025_10_25_173308_remove_tenant_id_from_users_table	1
158	2025_11_02_183310_remove_tenant_id_from_authority_report_settings_table	2
159	2025_11_04_190605_add_pdf_template_fields_to_authority_report_settings_table	3
160	2025_11_09_100000_create_employee_field_requirements_table	4
161	2025_11_04_181341_remove_all_tenant_id_columns_from_tenant_database	5
162	2025_11_07_175641_add_contact_person_fields_to_authority_report_settings_table	5
163	2025_11_23_095516_make_employee_number_nullable_in_employees_table	6
164	2025_12_14_141850_add_icon_to_monitoring_event_types_table	7
165	2025_11_12_191150_fix_employee_action_plan_tasks_sort_order	8
166	2025_11_14_192403_add_allocated_status_to_employee_monitoring_event_executions_table	8
167	2026_01_14_100001_create_training_content_types_table	9
168	2026_01_14_100002_create_training_routes_and_locations_table	9
169	2026_01_14_100003_create_training_assignments_table	9
170	2026_01_14_100004_create_training_learning_records_table	9
171	2026_01_14_100005_create_training_feedback_forms_table	9
172	2026_01_14_100006_create_training_manager_function_assignments_table	9
173	2026_01_15_100001_create_exam_types_table	9
174	2026_01_15_100002_create_exam_forms_table	9
175	2026_01_15_100003_create_exam_certificates_infrastructure_table	9
176	2026_01_15_100004_create_exam_registrations_table	9
177	2026_01_15_100005_create_exam_sessions_table	9
178	2026_01_15_100006_create_exam_assessments_table	9
179	2026_01_15_100007_create_exam_certificates_table	9
180	2026_01_18_000001_change_json_to_jsonb_columns	10
181	2026_01_18_000002_fix_missing_columns_and_softdeletes	11
182	2026_01_18_100002_add_minimum_duration_to_training_content_types	12
183	2026_01_18_100001_add_details_to_training_learning_records	13
184	2026_01_18_100003_add_alternative_ratio_to_training_content_types	14
185	2026_01_18_120001_create_exam_assessment_form_competencies_table	15
186	2026_01_18_120002_remove_unnecessary_columns_from_exam_assessment_form_competencies	16
187	2026_01_25_100001_create_infrastructure_base_tables	17
188	2026_01_25_100002_create_infrastructure_attributes_tables	17
189	2026_01_25_100003_create_infrastructure_access_and_restrictions_tables	17
190	2026_01_25_100004_seed_default_element_types	17
191	2026_01_25_100005_seed_default_element_type_attributes	17
192	2026_01_25_100006_add_notes_to_user_line_assignments	18
193	2026_01_25_100007_update_infrastructure_for_external_elements	19
194	2026_01_26_100001_add_complete_railml_attributes	20
195	2026_01_26_100002_add_transition_and_vertical_curve_types	21
196	2026_01_26_100003_add_vzg_and_timetable_flags_to_element_types	22
197	2026_01_26_100004_add_schematic_visualization_fields	23
198	2026_01_26_100005_create_symbol_library_table	24
199	2026_02_02_045110_make_inf_elements_code_name_nullable	25
200	2026_02_04_110617_add_map_visibility_fields_to_inf_element_types	26
201	2026_02_08_180000_change_speed_restriction_validity_to_datetime	27
202	2026_02_08_190000_add_is_signaled_to_speed_restrictions	28
203	2026_02_09_070000_make_speed_restriction_km_nullable	29
204	2026_02_12_100001_create_inspection_management_tables	30
205	2026_02_12_120000_move_interval_months_to_inspection_events	31
206	2026_02_13_100001_add_window_fields_to_inspection_tables	32
207	2026_02_13_110000_create_inf_defect_severity_types_table	33
208	2026_02_13_200001_create_timetable_management_tables	34
209	2026_02_13_200002_add_timetable_flags_to_inf_elements	34
210	2026_02_13_210000_create_email_logs_table	35
211	2026_02_13_120000_create_inf_timetable_stop_defaults	36
212	2026_02_13_120000_create_inf_train_path_day_variations_table	37
222	2026_02_28_100000_add_user_notes_to_inf_defects	47
223	2026_02_28_110000_add_glm_section_fields_to_inf_defects	47
226	2026_02_28_100000_create_zlb_configurations_table	50
227	2026_02_28_100001_create_zlb_station_configs_table	50
228	2026_02_28_100002_create_zlb_books_table	50
229	2026_02_28_100003_create_zlb_entries_table	50
230	2026_02_28_100004_create_zlb_entry_messages_table	50
231	2026_02_28_100005_create_zlb_entry_ril408_table	50
232	2026_02_28_100006_create_zlb_remarks_table	50
233	2026_02_28_100007_create_zlb_section_locks_table	50
234	2026_02_28_100008_create_zlb_section_lock_logs_table	50
236	2026_02_28_100010_create_zlb_telephone_books_table	50
237	2026_02_28_100011_create_zlb_telephone_entries_table	50
238	2026_02_28_100012_create_zlb_telephone_entry_logs_table	50
239	2026_02_28_100014_add_zmb_code_to_inf_zuglaufmeldung_types_table	50
240	2026_02_28_100013_add_track_code_to_zlb_entry_messages	51
242	2026_03_01_000002_create_zlb_station_location_messages_table	53
243	2026_03_01_100000_add_route_to_zlb_entries	54
244	2026_03_02_100001_change_zlb_entry_messages_type_to_string	55
245	2026_03_10_000001_create_inf_level_crossing_buvne_tables	56
246	2026_03_18_000001_add_bue4_positions_to_inf_level_crossing_sight_results	57
247	2026_03_20_000001_add_schematic_label_rotated_to_inf_element_types	58
248	2026_03_10_000002_migrate_road_type_technical_security_to_element_attributes	59
249	2026_03_10_000003_add_braking_table_to_inf_level_crossings	60
250	2026_03_10_000004_add_crossing_angle_to_inf_level_crossings	60
251	2026_03_20_000002_add_lf7_speeds_to_inf_level_crossing_sight_results	61
252	2026_05_14_200001_add_trassenflix_sync_fields	62
253	2026_05_14_100000_create_inf_inspection_checklists	63
254	2026_05_19_201157_fix_json_to_jsonb_in_inspection_tables	64
255	2026_05_20_000001_drop_tenant_id_from_zlb_configurations	65
256	2026_05_20_000002_drop_tenant_id_from_zlb_and_inf_tables	66
257	2025_11_15_102011_create_api_keys_table	67
258	2025_11_15_102312_update_api_keys_table_for_module_based_access	67
259	2025_11_16_073301_create_function_monitoring_event_type_permissions_table	66
260	2026_06_20_100001_create_inf_vehicle_types_table	68
261	2026_02_13_100000_add_zlm_text_to_train_path_stops	68
262	2026_02_13_110000_add_schluessel_umlauf_to_train_path_stops	69
263	2026_02_25_212529_create_inf_train_path_umlaeufe	70
264	2026_03_06_074606_add_is_station_release_to_inf_zuglaufmeldung_types	70
265	2026_05_11_100000_create_audit_logs_table	70
266	2026_05_17_000001_migrate_train_path_order_statuses	70
267	2026_05_17_000002_add_is_processed_to_inf_train_paths	71
268	2026_06_05_000001_restore_tenant_id_to_users_table	72
269	2026_06_05_000002_add_tenant_id_to_employees_table	72
270	2026_07_09_000001_create_settings_table	72
271	2026_07_09_000002_create_installed_modules_table	73
272	2026_07_09_120000_remove_tenant_id_from_onboarding_tokens_table	74
273	2026_07_09_120100_remove_tenant_id_from_authority_reports_table	75
274	2026_07_09_120200_remove_tenant_id_from_suspension_reasons_table	75
275	2026_07_09_120300_remove_tenant_id_from_employee_function_assignments_table	75
276	2026_07_09_120400_remove_tenant_id_from_monitoring_event_types_table	75
277	2026_07_09_120500_remove_tenant_id_from_monitoring_event_criteria_results_table	75
278	2026_07_09_120600_remove_required_repetitions_from_deployment_location_route_requirements	75
279	2026_07_09_120700_nest_learning_requirements_under_route_requirements	76
280	2026_07_09_120800_create_training_route_location_default_learning_requirements	77
281	2026_07_10_100001_add_mobile_training_fields	78
282	2026_07_10_100002_split_route_location_item_completion_by_direction	79
286	2026_07_10_120000_add_name_de_to_personnel_lookup_tables	80
287	2026_07_10_120001_add_name_de_to_training_exam_lookup_tables	80
288	2026_07_10_120002_add_name_de_to_inspection_lookup_tables	80
289	2026_07_13_000001_add_imprint_text_to_settings_table	81
290	2026_07_14_090000_drop_cashier_columns_from_users_table	82
293	2026_08_10_120000_widen_api_keys_key_prefix_column	84
294	2026_08_10_130000_add_travel_time_calculation_method_to_inf_lines_table	85
295	2026_08_11_100000_drop_schluesselumlauf_tables_and_column	86
299	2026_08_11_120000_drop_glm_tables_and_column	88
312	2026_02_13_200002_create_inf_timetable_stop_defaults	90
313	2026_02_13_200003_create_inf_train_path_day_variations_table	90
314	2026_05_14_200001_add_reservail_sync_fields	91
315	2026_08_05_215218_drop_unused_two_factor_columns_from_users_table	91
316	2026_08_11_130000_drop_zlb_command_tables	92
\.


--
-- Name: migrations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.migrations_id_seq', 316, true);


--
-- PostgreSQL database dump complete
--

\unrestrict 5bAMk4fQFux1e1UCdWIYx4V1VaVwgGluAoAeDgqoMEoa7qdvsDGJ4XPTB3dk8ce

