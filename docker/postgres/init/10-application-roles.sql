\set ON_ERROR_STOP on
\getenv bootstrap_user POSTGRES_USER
\getenv database_name POSTGRES_DB
\getenv runtime_user DB_RUNTIME_USERNAME
\getenv runtime_password DB_RUNTIME_PASSWORD
\getenv provisioner_user DB_PROVISIONER_USERNAME
\getenv provisioner_password DB_PROVISIONER_PASSWORD

SELECT :'runtime_user' <> :'bootstrap_user'
   AND length(:'runtime_password') >= 32
   AND :'provisioner_user' <> :'runtime_user'
   AND :'provisioner_user' <> :'bootstrap_user'
   AND length(:'provisioner_password') >= 32 AS valid_role_configuration
\gset

\if :valid_role_configuration
SELECT format(
    'CREATE ROLE %I LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT PASSWORD %L',
    :'runtime_user', :'runtime_password'
)
WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = :'runtime_user')
\gexec

SELECT format(
    'ALTER ROLE %I WITH LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT PASSWORD %L',
    :'runtime_user', :'runtime_password'
)
\gexec

SELECT format(
    'CREATE ROLE %I LOGIN NOSUPERUSER CREATEDB CREATEROLE NOINHERIT PASSWORD %L',
    :'provisioner_user', :'provisioner_password'
)
WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = :'provisioner_user')
\gexec

SELECT format(
    'ALTER ROLE %I WITH LOGIN NOSUPERUSER CREATEDB CREATEROLE NOINHERIT PASSWORD %L',
    :'provisioner_user', :'provisioner_password'
)
\gexec

-- Transfer only application-owned objects. REASSIGN OWNED also includes
-- system-owned objects in the database and PostgreSQL correctly rejects that.
SELECT format(
    'ALTER %s %I.%I OWNER TO %I',
    CASE c.relkind WHEN 'S' THEN 'SEQUENCE' WHEN 'v' THEN 'VIEW' WHEN 'm' THEN 'MATERIALIZED VIEW' WHEN 'f' THEN 'FOREIGN TABLE' ELSE 'TABLE' END,
    n.nspname, c.relname, :'runtime_user'
)
FROM pg_class AS c
JOIN pg_namespace AS n ON n.oid = c.relnamespace
WHERE n.nspname = 'public'
  AND c.relowner = (SELECT oid FROM pg_roles WHERE rolname = :'bootstrap_user')
  AND c.relkind IN ('r', 'p', 'S', 'v', 'm', 'f')
  AND (c.relkind <> 'S' OR NOT EXISTS (
      SELECT 1 FROM pg_depend AS d
      WHERE d.classid = 'pg_class'::regclass
        AND d.objid = c.oid
        AND d.refclassid = 'pg_class'::regclass
        AND d.deptype IN ('a', 'i')
  ))
ORDER BY CASE c.relkind WHEN 'S' THEN 2 ELSE 1 END
\gexec

SELECT format(
    'ALTER %s %I.%I OWNER TO %I',
    CASE WHEN t.typtype = 'd' THEN 'DOMAIN' ELSE 'TYPE' END,
    n.nspname, t.typname, :'runtime_user'
)
FROM pg_type AS t
JOIN pg_namespace AS n ON n.oid = t.typnamespace
WHERE n.nspname = 'public'
  AND t.typowner = (SELECT oid FROM pg_roles WHERE rolname = :'bootstrap_user')
  AND t.typrelid = 0
  AND t.typtype IN ('d', 'e', 'r', 'm')
\gexec

SELECT format('ALTER DATABASE %I OWNER TO %I', :'database_name', :'runtime_user')
\gexec
SELECT format('REVOKE CONNECT, TEMPORARY ON DATABASE %I FROM PUBLIC', :'database_name')
\gexec
SELECT format('GRANT CONNECT ON DATABASE %I TO %I', :'database_name', :'runtime_user')
\gexec
SELECT format('GRANT CONNECT ON DATABASE %I TO %I', :'database_name', :'provisioner_user')
\gexec
SELECT format('REVOKE ALL ON SCHEMA public FROM PUBLIC')
\gexec
SELECT format('ALTER SCHEMA public OWNER TO %I', :'runtime_user')
\gexec
SELECT format('GRANT USAGE, CREATE ON SCHEMA public TO %I', :'runtime_user')
\gexec
\else
\echo 'Database role configuration is invalid. Use distinct role names and passwords of at least 32 characters.'
\quit 3
\endif
