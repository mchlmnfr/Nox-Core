-- NOX Core
-- Purpose: Creates the schema owner, the application account and the schema.
-- A database administrator runs this once with psql, connected to the application database.
-- Connect as a superuser, usually postgres. Other accounts get "must be able to SET ROLE".
-- Set both passwords afterwards with the psql command \password, so that none is stored here.
-- Names are placeholders. Change them here and in the environment file.

CREATE ROLE nox_core_owner LOGIN;
CREATE ROLE nox_core_app LOGIN;
CREATE SCHEMA nox_core AUTHORIZATION nox_core_owner;
