-- NOX Core
-- Purpose: Gives the application account its restricted rights.
-- DO NOT RUN WITHOUT SAD APPROVAL. QMS code review item 18 covers GRANT statements.
-- A database administrator runs this with psql after the core migrations.

GRANT USAGE ON SCHEMA nox_core TO nox_core_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA nox_core TO nox_core_app;
GRANT USAGE ON ALL SEQUENCES IN SCHEMA nox_core TO nox_core_app;
-- To keep the audit log append-only for the application
REVOKE UPDATE, DELETE ON nox_core.core_audit_logs FROM nox_core_app;
-- To keep the application from changing the migration history
REVOKE INSERT, UPDATE, DELETE ON nox_core.core_migrations FROM nox_core_app;
