-- Se corre UNA VEZ por proyecto de Supabase (pruebas y produccion), en el SQL Editor,
-- ANTES del primer `php artisan migrate`.

-- Laravel crea sus tablas en el esquema de DB_SCHEMA. No se usa 'public' a proposito:
-- ese esquema queda expuesto por la API REST del proyecto (anon key) y las tablas del
-- backend serian consultables desde fuera de Laravel.
create schema if not exists okd;

-- Cinturon y tirantes: los roles de la API de Supabase no deben poder ni ver el esquema.
revoke all on schema okd from anon, authenticated;
alter default privileges in schema okd revoke all on tables from anon, authenticated;
alter default privileges in schema okd revoke all on sequences from anon, authenticated;

-- Busqueda sin tildes ("jose" encuentra "José"), como hacia utf8mb4_unicode_ci en MySQL.
-- En Supabase el esquema 'extensions' ya existe; en un PostgreSQL local, no.
create schema if not exists extensions;
create extension if not exists unaccent with schema extensions;
