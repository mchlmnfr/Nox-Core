-- NOX Core
-- Purpose: Creates the core tables. Run by the migration of the same number.
-- The connection uses the schema owner account, and its schema is already selected.
-- Object names and this header stay provisional until the QMU Manual pages arrive.

CREATE TABLE core_users (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  public_id UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE,
  login_name VARCHAR(100) NOT NULL,
  email VARCHAR(254) NOT NULL,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','active','inactive')),
  is_protected BOOLEAN NOT NULL DEFAULT FALSE,
  is_password_change_required BOOLEAN NOT NULL DEFAULT FALSE,
  failed_login_count INTEGER NOT NULL DEFAULT 0 CHECK (failed_login_count >= 0),
  locked_until TIMESTAMPTZ,
  last_login_at TIMESTAMPTZ,
  auth_version INTEGER NOT NULL DEFAULT 1,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  created_by BIGINT REFERENCES core_users(id),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by BIGINT REFERENCES core_users(id),
  deleted_at TIMESTAMPTZ,
  deleted_by BIGINT REFERENCES core_users(id)
);
CREATE UNIQUE INDEX uq_core_users_login_name ON core_users (lower(login_name)) WHERE deleted_at IS NULL;
CREATE UNIQUE INDEX uq_core_users_email ON core_users (lower(email)) WHERE deleted_at IS NULL;
CREATE INDEX ix_core_users_status ON core_users (status) WHERE deleted_at IS NULL;
COMMENT ON TABLE core_users IS 'Application accounts. Lockout is separate from status so an unlock never reactivates an inactive user.';
COMMENT ON COLUMN core_users.public_id IS 'Identifier used in URLs instead of the sequential id.';
COMMENT ON COLUMN core_users.is_protected IS 'Break-glass account that ordinary administrators cannot change.';
COMMENT ON COLUMN core_users.auth_version IS 'Incremented on password, role or status change; sessions holding an older value are rejected.';

CREATE TABLE core_user_credentials (
  user_id BIGINT PRIMARY KEY REFERENCES core_users(id) ON DELETE CASCADE,
  password_hash VARCHAR(255) NOT NULL,
  password_changed_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  expires_at TIMESTAMPTZ
);
COMMENT ON TABLE core_user_credentials IS 'Local password hashes. Absent for users who sign in only through a directory or SSO.';

CREATE TABLE core_password_history (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  user_id BIGINT NOT NULL REFERENCES core_users(id) ON DELETE CASCADE,
  value_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX ix_core_password_history_user ON core_password_history (user_id, created_at DESC);
COMMENT ON TABLE core_password_history IS 'Earlier password hashes, used only to enforce the reuse policy.';

CREATE TABLE core_auth_providers (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  driver VARCHAR(30) NOT NULL,
  name VARCHAR(100) NOT NULL,
  is_enabled BOOLEAN NOT NULL DEFAULT FALSE,
  sort_order INTEGER NOT NULL DEFAULT 0,
  config JSONB NOT NULL DEFAULT '{}'::JSONB CHECK (jsonb_typeof(config) = 'object'),
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  created_by BIGINT REFERENCES core_users(id),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by BIGINT REFERENCES core_users(id)
);
COMMENT ON TABLE core_auth_providers IS 'Configured sign-in providers: local, LDAP, Active Directory, OIDC, SAML.';
COMMENT ON COLUMN core_auth_providers.config IS 'Non-secret settings only. Secrets stay in environment variables and are referenced by name.';

CREATE TABLE core_user_identities (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  user_id BIGINT NOT NULL REFERENCES core_users(id) ON DELETE CASCADE,
  provider_id BIGINT NOT NULL REFERENCES core_auth_providers(id),
  external_subject VARCHAR(255) NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  last_used_at TIMESTAMPTZ,
  CONSTRAINT uq_core_user_identities_subject UNIQUE (provider_id, external_subject),
  CONSTRAINT uq_core_user_identities_user UNIQUE (user_id, provider_id)
);
COMMENT ON TABLE core_user_identities IS 'Links a user to an immutable external identifier, never to an email address alone.';

CREATE TABLE core_user_mfa_methods (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  user_id BIGINT NOT NULL REFERENCES core_users(id) ON DELETE CASCADE,
  kind VARCHAR(20) NOT NULL,
  secret_encrypted TEXT NOT NULL,
  last_used_step BIGINT,
  confirmed_at TIMESTAMPTZ,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  UNIQUE (user_id, kind)
);
COMMENT ON TABLE core_user_mfa_methods IS 'Second factors. TOTP is the first implementation; last_used_step blocks code replay.';

CREATE TABLE core_mfa_recovery_codes (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  user_id BIGINT NOT NULL REFERENCES core_users(id) ON DELETE CASCADE,
  value_hash VARCHAR(255) NOT NULL,
  used_at TIMESTAMPTZ,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX ix_core_mfa_recovery_codes_user ON core_mfa_recovery_codes (user_id) WHERE used_at IS NULL;
COMMENT ON TABLE core_mfa_recovery_codes IS 'Single-use recovery codes, stored hashed.';

CREATE TABLE core_auth_tokens (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  user_id BIGINT NOT NULL REFERENCES core_users(id) ON DELETE CASCADE,
  purpose VARCHAR(30) NOT NULL CHECK (purpose IN ('password_reset','account_activation')),
  value_hash CHAR(64) NOT NULL UNIQUE,
  expires_at TIMESTAMPTZ NOT NULL,
  used_at TIMESTAMPTZ,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  CHECK (expires_at > created_at)
);
CREATE INDEX ix_core_auth_tokens_user ON core_auth_tokens (user_id, purpose) WHERE used_at IS NULL;
COMMENT ON TABLE core_auth_tokens IS 'Single-use, expiring tokens. Only the SHA-256 of the random token is stored.';

CREATE TABLE core_login_attempts (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  user_id BIGINT REFERENCES core_users(id),
  identifier_hash CHAR(64) NOT NULL,
  provider_key VARCHAR(50) NOT NULL,
  is_successful BOOLEAN NOT NULL,
  failure_reason VARCHAR(50),
  ip_address INET,
  attempted_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX ix_core_login_attempts_identifier ON core_login_attempts (identifier_hash, attempted_at DESC);
CREATE INDEX ix_core_login_attempts_ip ON core_login_attempts (ip_address, attempted_at DESC);
COMMENT ON TABLE core_login_attempts IS 'Input for throttling and monitoring. The identifier is a keyed hash because people type passwords into the user name field.';

CREATE TABLE core_sessions (
  id VARCHAR(128) PRIMARY KEY,
  ip_address INET NOT NULL,
  timestamp TIMESTAMPTZ NOT NULL DEFAULT now(),
  data BYTEA NOT NULL DEFAULT ''::BYTEA
);
CREATE INDEX ix_core_sessions_timestamp ON core_sessions (timestamp);
COMMENT ON TABLE core_sessions IS 'Storage for the CodeIgniter database session handler.';

CREATE TABLE core_user_sessions (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  user_id BIGINT NOT NULL REFERENCES core_users(id) ON DELETE CASCADE,
  token_hash CHAR(64) NOT NULL UNIQUE,
  ip_address INET,
  user_agent VARCHAR(500),
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  last_activity_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  expires_at TIMESTAMPTZ NOT NULL,
  revoked_at TIMESTAMPTZ
);
CREATE INDEX ix_core_user_sessions_active ON core_user_sessions (user_id) WHERE revoked_at IS NULL;
COMMENT ON TABLE core_user_sessions IS 'Registry that lets a user or administrator see and revoke sessions.';

CREATE TABLE core_modules (
  code VARCHAR(50) PRIMARY KEY CHECK (code ~ '^[a-z][a-z0-9_]*$'),
  name VARCHAR(100) NOT NULL,
  description TEXT,
  version VARCHAR(30) NOT NULL,
  is_core BOOLEAN NOT NULL DEFAULT FALSE,
  is_enabled BOOLEAN NOT NULL DEFAULT FALSE,
  installed_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by BIGINT REFERENCES core_users(id),
  CHECK (NOT is_core OR is_enabled)
);
COMMENT ON TABLE core_modules IS 'Installed modules and their state. A core module cannot be disabled.';

CREATE TABLE core_permission_groups (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  module_key VARCHAR(50) NOT NULL REFERENCES core_modules(code),
  name VARCHAR(100) NOT NULL,
  sort_order INTEGER NOT NULL DEFAULT 0,
  UNIQUE (module_key, name)
);
COMMENT ON TABLE core_permission_groups IS 'Rows of the permission matrix, grouped by module.';

CREATE TABLE core_permissions (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  module_key VARCHAR(50) NOT NULL REFERENCES core_modules(code),
  group_id BIGINT REFERENCES core_permission_groups(id),
  code VARCHAR(150) NOT NULL UNIQUE CHECK (code ~ '^[a-z0-9_]+\.[a-z0-9_]+\.[a-z0-9_]+$'),
  action VARCHAR(50) NOT NULL,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  is_sensitive BOOLEAN NOT NULL DEFAULT FALSE,
  is_active BOOLEAN NOT NULL DEFAULT TRUE
);
CREATE INDEX ix_core_permissions_module ON core_permissions (module_key);
COMMENT ON TABLE core_permissions IS 'Permissions declared by module manifests, keyed module.resource.action.';
COMMENT ON COLUMN core_permissions.is_sensitive IS 'Granting it needs the permission to grant sensitive permissions.';

CREATE TABLE core_roles (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  public_id UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE,
  name VARCHAR(100) NOT NULL,
  description TEXT,
  is_preset BOOLEAN NOT NULL DEFAULT FALSE,
  is_protected BOOLEAN NOT NULL DEFAULT FALSE,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  created_by BIGINT REFERENCES core_users(id),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by BIGINT REFERENCES core_users(id),
  deleted_at TIMESTAMPTZ,
  deleted_by BIGINT REFERENCES core_users(id)
);
CREATE UNIQUE INDEX uq_core_roles_name ON core_roles (lower(name)) WHERE deleted_at IS NULL;
COMMENT ON TABLE core_roles IS 'Preset and custom roles. Code checks permissions, never role names.';

CREATE TABLE core_role_permissions (
  role_id BIGINT NOT NULL REFERENCES core_roles(id) ON DELETE CASCADE,
  permission_id BIGINT NOT NULL REFERENCES core_permissions(id),
  granted_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  granted_by BIGINT REFERENCES core_users(id),
  PRIMARY KEY (role_id, permission_id)
);
CREATE INDEX ix_core_role_permissions_permission ON core_role_permissions (permission_id);
COMMENT ON TABLE core_role_permissions IS 'Allow-only grants. A missing row means denied.';

CREATE TABLE core_user_roles (
  user_id BIGINT NOT NULL REFERENCES core_users(id) ON DELETE CASCADE,
  role_id BIGINT NOT NULL REFERENCES core_roles(id),
  assigned_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  assigned_by BIGINT REFERENCES core_users(id),
  PRIMARY KEY (user_id, role_id)
);
CREATE INDEX ix_core_user_roles_role ON core_user_roles (role_id);
COMMENT ON TABLE core_user_roles IS 'Role assignments. A user can hold several roles.';

CREATE TABLE core_org_unit_types (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  sort_order INTEGER NOT NULL DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT TRUE
);
COMMENT ON TABLE core_org_unit_types IS 'Configurable level names such as Company, Division, Department, Section and Unit.';

CREATE TABLE core_org_units (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  public_id UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE,
  parent_id BIGINT REFERENCES core_org_units(id),
  type_id BIGINT NOT NULL REFERENCES core_org_unit_types(id),
  code VARCHAR(50) NOT NULL,
  name VARCHAR(150) NOT NULL,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  created_by BIGINT REFERENCES core_users(id),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by BIGINT REFERENCES core_users(id),
  deleted_at TIMESTAMPTZ,
  deleted_by BIGINT REFERENCES core_users(id),
  CHECK (parent_id <> id)
);
CREATE UNIQUE INDEX uq_core_org_units_code ON core_org_units (lower(code)) WHERE deleted_at IS NULL;
CREATE INDEX ix_core_org_units_parent ON core_org_units (parent_id);
COMMENT ON TABLE core_org_units IS 'Organization tree of any depth. A trigger rejects cycles.';

CREATE TABLE core_positions (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  org_unit_id BIGINT REFERENCES core_org_units(id),
  name VARCHAR(150) NOT NULL,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  created_by BIGINT REFERENCES core_users(id),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by BIGINT REFERENCES core_users(id)
);
CREATE INDEX ix_core_positions_unit ON core_positions (org_unit_id);
COMMENT ON TABLE core_positions IS 'Job positions. A null org_unit_id means usable in any unit.';

CREATE TABLE core_user_org_assignments (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  user_id BIGINT NOT NULL REFERENCES core_users(id) ON DELETE CASCADE,
  org_unit_id BIGINT NOT NULL REFERENCES core_org_units(id),
  position_id BIGINT REFERENCES core_positions(id),
  is_primary BOOLEAN NOT NULL DEFAULT FALSE,
  assigned_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  assigned_by BIGINT REFERENCES core_users(id),
  UNIQUE (user_id, org_unit_id)
);
CREATE UNIQUE INDEX uq_core_user_org_primary ON core_user_org_assignments (user_id) WHERE is_primary;
CREATE INDEX ix_core_user_org_unit ON core_user_org_assignments (org_unit_id);
COMMENT ON TABLE core_user_org_assignments IS 'Where a user belongs. At most one assignment is primary.';

CREATE TABLE core_settings (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  module_key VARCHAR(50) NOT NULL REFERENCES core_modules(code),
  code VARCHAR(100) NOT NULL,
  value JSONB NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by BIGINT REFERENCES core_users(id),
  UNIQUE (module_key, code)
);
COMMENT ON TABLE core_settings IS 'Administrator overrides. Defaults, types and validation live in each module manifest.';

CREATE TABLE core_files (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  public_id UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE,
  module_key VARCHAR(50) NOT NULL REFERENCES core_modules(code),
  storage_path VARCHAR(500) NOT NULL UNIQUE,
  original_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(127) NOT NULL,
  size_bytes BIGINT NOT NULL CHECK (size_bytes >= 0),
  sha256 CHAR(64) NOT NULL,
  uploaded_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  uploaded_by BIGINT REFERENCES core_users(id),
  deleted_at TIMESTAMPTZ
);
COMMENT ON TABLE core_files IS 'Metadata for uploads kept outside the web root under generated names.';

CREATE TABLE core_user_preferences (
  user_id BIGINT PRIMARY KEY REFERENCES core_users(id) ON DELETE CASCADE,
  avatar_file_id BIGINT REFERENCES core_files(id),
  theme VARCHAR(10) NOT NULL DEFAULT 'system' CHECK (theme IN ('system','light','dark')),
  timezone VARCHAR(64),
  locale VARCHAR(20),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
COMMENT ON TABLE core_user_preferences IS 'Profile picture, theme and localization choices.';

CREATE TABLE core_audit_logs (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  occurred_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  request_id UUID,
  actor_user_id BIGINT,
  actor_label VARCHAR(200) NOT NULL,
  module_key VARCHAR(50) NOT NULL,
  action VARCHAR(100) NOT NULL,
  record_type VARCHAR(100),
  record_id VARCHAR(100),
  old_values JSONB,
  new_values JSONB,
  outcome VARCHAR(10) NOT NULL DEFAULT 'success' CHECK (outcome IN ('success','failure','denied')),
  ip_address INET
);
CREATE INDEX ix_core_audit_logs_time ON core_audit_logs (occurred_at DESC);
CREATE INDEX ix_core_audit_logs_actor ON core_audit_logs (actor_user_id, occurred_at DESC);
CREATE INDEX ix_core_audit_logs_record ON core_audit_logs (record_type, record_id);
CREATE INDEX ix_core_audit_logs_module ON core_audit_logs (module_key, action, occurred_at DESC);
COMMENT ON TABLE core_audit_logs IS 'Append-only. No foreign keys, so history outlives the records it describes.';

CREATE TABLE core_notification_templates (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  module_key VARCHAR(50) NOT NULL REFERENCES core_modules(code),
  code VARCHAR(100) NOT NULL,
  channel VARCHAR(20) NOT NULL CHECK (channel IN ('in_app','email')),
  locale VARCHAR(20) NOT NULL DEFAULT 'en',
  subject VARCHAR(255),
  body TEXT NOT NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_by BIGINT REFERENCES core_users(id),
  UNIQUE (module_key, code, channel, locale)
);
COMMENT ON TABLE core_notification_templates IS 'Plain placeholder templates. They are never evaluated as PHP.';

CREATE TABLE core_notifications (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  user_id BIGINT NOT NULL REFERENCES core_users(id) ON DELETE CASCADE,
  module_key VARCHAR(50) NOT NULL REFERENCES core_modules(code),
  code VARCHAR(100) NOT NULL,
  title VARCHAR(255) NOT NULL,
  body TEXT NOT NULL,
  action_path VARCHAR(500) CHECK (action_path IS NULL OR (action_path LIKE '/%' AND action_path NOT LIKE '//%')),
  created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  read_at TIMESTAMPTZ
);
CREATE INDEX ix_core_notifications_user ON core_notifications (user_id, created_at DESC);
CREATE INDEX ix_core_notifications_unread ON core_notifications (user_id) WHERE read_at IS NULL;
COMMENT ON TABLE core_notifications IS 'In-app notifications and their history, one row per recipient.';

CREATE TABLE core_email_deliveries (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  user_id BIGINT REFERENCES core_users(id),
  notification_key VARCHAR(100) NOT NULL,
  recipient VARCHAR(254) NOT NULL,
  subject VARCHAR(255) NOT NULL,
  body TEXT,
  status VARCHAR(20) NOT NULL DEFAULT 'queued' CHECK (status IN ('queued','sending','sent','failed')),
  attempts INTEGER NOT NULL DEFAULT 0 CHECK (attempts >= 0),
  available_at TIMESTAMPTZ NOT NULL DEFAULT now(),
  sent_at TIMESTAMPTZ,
  last_error VARCHAR(500),
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX ix_core_email_deliveries_due ON core_email_deliveries (available_at) WHERE status = 'queued';
COMMENT ON TABLE core_email_deliveries IS 'Email outbox. A scheduled command sends it; bodies holding tokens are cleared after sending.';

CREATE TABLE core_notification_preferences (
  user_id BIGINT NOT NULL REFERENCES core_users(id) ON DELETE CASCADE,
  notification_key VARCHAR(100) NOT NULL,
  channel VARCHAR(20) NOT NULL CHECK (channel IN ('in_app','email')),
  is_enabled BOOLEAN NOT NULL,
  PRIMARY KEY (user_id, notification_key, channel)
);
COMMENT ON TABLE core_notification_preferences IS 'Opt-outs per notification and channel. Security notices ignore them.';

CREATE TABLE core_user_dashboard_widgets (
  user_id BIGINT NOT NULL REFERENCES core_users(id) ON DELETE CASCADE,
  code VARCHAR(150) NOT NULL,
  is_visible BOOLEAN NOT NULL DEFAULT TRUE,
  sort_order INTEGER NOT NULL DEFAULT 0,
  config JSONB NOT NULL DEFAULT '{}'::JSONB,
  PRIMARY KEY (user_id, code)
);
COMMENT ON TABLE core_user_dashboard_widgets IS 'Personal layout. Widgets are declared in manifests and gated by a permission.';

-- To stop any change to stored audit entries
CREATE FUNCTION CoreRejectAuditChange() RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
  RAISE EXCEPTION 'core_audit_logs is append-only';
END
$$;
CREATE TRIGGER trg_core_audit_logs_row BEFORE UPDATE OR DELETE ON core_audit_logs
  FOR EACH ROW EXECUTE FUNCTION CoreRejectAuditChange();
CREATE TRIGGER trg_core_audit_logs_truncate BEFORE TRUNCATE ON core_audit_logs
  FOR EACH STATEMENT EXECUTE FUNCTION CoreRejectAuditChange();

-- To keep the organization tree free of cycles
CREATE FUNCTION CoreRejectOrgCycle() RETURNS TRIGGER LANGUAGE plpgsql SET search_path FROM CURRENT AS $$
BEGIN
  -- To accept a top-level unit without checking
  IF NEW.parent_id IS NULL THEN
    RETURN NEW;
  END IF;
  -- To serialize tree changes, so two concurrent moves cannot form a cycle together
  PERFORM pg_advisory_xact_lock(hashtext('core_org_units'));
  -- To reject a parent that sits below the unit being moved
  IF EXISTS (
    WITH RECURSIVE up AS (
      SELECT id, parent_id FROM core_org_units WHERE id = NEW.parent_id
      UNION
      SELECT u.id, u.parent_id FROM core_org_units u JOIN up ON u.id = up.parent_id
    )
    SELECT 1 FROM up WHERE id = NEW.id
  ) THEN
    RAISE EXCEPTION 'organization unit % cannot be placed under its own descendant', NEW.id;
  END IF;
  RETURN NEW;
END
$$;
CREATE TRIGGER trg_core_org_units_cycle BEFORE INSERT OR UPDATE OF parent_id ON core_org_units
  FOR EACH ROW EXECUTE FUNCTION CoreRejectOrgCycle();
