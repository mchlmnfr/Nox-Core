-- NOX Core
-- Purpose: Drops the core tables. All stored data is lost.
-- Never run in production. The migration refuses to do so.

DROP TABLE core_user_dashboard_widgets CASCADE;
DROP TABLE core_notification_preferences CASCADE;
DROP TABLE core_email_deliveries CASCADE;
DROP TABLE core_notifications CASCADE;
DROP TABLE core_notification_templates CASCADE;
DROP TABLE core_audit_logs CASCADE;
DROP TABLE core_user_preferences CASCADE;
DROP TABLE core_files CASCADE;
DROP TABLE core_settings CASCADE;
DROP TABLE core_user_org_assignments CASCADE;
DROP TABLE core_positions CASCADE;
DROP TABLE core_org_units CASCADE;
DROP TABLE core_org_unit_types CASCADE;
DROP TABLE core_user_roles CASCADE;
DROP TABLE core_role_permissions CASCADE;
DROP TABLE core_roles CASCADE;
DROP TABLE core_permissions CASCADE;
DROP TABLE core_permission_groups CASCADE;
DROP TABLE core_modules CASCADE;
DROP TABLE core_user_sessions CASCADE;
DROP TABLE core_sessions CASCADE;
DROP TABLE core_login_attempts CASCADE;
DROP TABLE core_auth_tokens CASCADE;
DROP TABLE core_mfa_recovery_codes CASCADE;
DROP TABLE core_user_mfa_methods CASCADE;
DROP TABLE core_user_identities CASCADE;
DROP TABLE core_auth_providers CASCADE;
DROP TABLE core_password_history CASCADE;
DROP TABLE core_user_credentials CASCADE;
DROP TABLE core_users CASCADE;
DROP FUNCTION CoreRejectOrgCycle();
DROP FUNCTION CoreRejectAuditChange();
