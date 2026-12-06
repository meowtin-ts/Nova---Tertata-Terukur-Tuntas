-- =============================================================================
-- Nova Workspace — Fix ALL Foreign Key Constraints Referencing public.users(id)
-- Jalankan script ini di Supabase SQL Editor agar akun user dapat dihapus
-- langsung dari Supabase Table Editor maupun dari aplikasi tanpa error FK.
-- =============================================================================

DO $$
DECLARE
    r RECORD;
    col_name TEXT;
    col_nullable TEXT;
    delete_rule TEXT;
BEGIN
    FOR r IN
        SELECT
            c.conname AS constraint_name,
            n.nspname AS schema_name,
            t.relname AS table_name,
            a.attname AS column_name
        FROM pg_constraint c
        JOIN pg_class t ON c.conrelid = t.oid
        JOIN pg_namespace n ON t.relnamespace = n.oid
        JOIN pg_attribute a ON a.attrelid = t.oid AND a.attnum = ANY(c.conkey)
        WHERE c.contype = 'f'
          AND c.confrelid = 'public.users'::regclass
          AND n.nspname = 'public'
    LOOP
        col_name := r.column_name;

        SELECT is_nullable INTO col_nullable
        FROM information_schema.columns
        WHERE table_schema = r.schema_name
          AND table_name = r.table_name
          AND column_name = col_name;

        -- Kolom kepemilikan wajib / personal data -> CASCADE; referensi opsional -> SET NULL
        IF r.table_name IN ('notifications', 'project_tasks', 'user_settings', 'chatbot_conversations', 'chatbot_messages', 'sessions')
           AND col_name = 'user_id' THEN
            delete_rule := 'ON DELETE CASCADE';
        ELSIF col_nullable = 'NO' THEN
            delete_rule := 'ON DELETE CASCADE';
        ELSE
            delete_rule := 'ON DELETE SET NULL';
        END IF;

        EXECUTE format(
            'ALTER TABLE %I.%I DROP CONSTRAINT IF EXISTS %I',
            r.schema_name, r.table_name, r.constraint_name
        );

        EXECUTE format(
            'ALTER TABLE %I.%I ADD CONSTRAINT %I FOREIGN KEY (%I) REFERENCES public.users(id) %s',
            r.schema_name, r.table_name, r.constraint_name, col_name, delete_rule
        );
    END LOOP;
END $$;
