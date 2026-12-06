-- =============================================================================
-- Nova Workspace — Complete Supabase (PostgreSQL) Database Schema
-- Compatible with Supabase PostgreSQL 15+ (public schema)
-- =============================================================================

-- 1. USERS
CREATE TABLE IF NOT EXISTS public.users (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    google_id VARCHAR(255) NULL,
    email_verified_at TIMESTAMP WITHOUT TIME ZONE NULL,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(100) NULL,
    photo VARCHAR(255) NULL,
    pic_user VARCHAR(255) NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'staff' CHECK (role IN ('admin', 'manager', 'staff')),
    manager_id BIGINT NULL REFERENCES public.users(id) ON DELETE SET NULL,
    banner VARCHAR(255) NULL,
    photo_pos_x NUMERIC(5,2) NOT NULL DEFAULT 50.00,
    photo_pos_y NUMERIC(5,2) NOT NULL DEFAULT 50.00,
    photo_zoom NUMERIC(4,2) NOT NULL DEFAULT 1.00,
    banner_pos_x NUMERIC(5,2) NOT NULL DEFAULT 50.00,
    banner_pos_y NUMERIC(5,2) NOT NULL DEFAULT 50.00,
    banner_zoom NUMERIC(4,2) NOT NULL DEFAULT 1.00,
    created_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS users_role_index ON public.users (role);
CREATE INDEX IF NOT EXISTS users_manager_id_index ON public.users (manager_id);

-- 2. PASSWORD RESET TOKENS & SESSIONS (Laravel Auth + Session Driver)
CREATE TABLE IF NOT EXISTS public.password_reset_tokens (
    email VARCHAR(255) PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP WITHOUT TIME ZONE NULL
);

CREATE TABLE IF NOT EXISTS public.sessions (
    id VARCHAR(255) PRIMARY KEY,
    user_id BIGINT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    payload TEXT NOT NULL,
    last_activity INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS sessions_user_id_index ON public.sessions (user_id);
CREATE INDEX IF NOT EXISTS sessions_last_activity_index ON public.sessions (last_activity);

-- 3. CACHE & QUEUE TABLES
CREATE TABLE IF NOT EXISTS public.cache (
    key VARCHAR(255) PRIMARY KEY,
    value TEXT NOT NULL,
    expiration INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS public.cache_locks (
    key VARCHAR(255) PRIMARY KEY,
    owner VARCHAR(255) NOT NULL,
    expiration INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS public.jobs (
    id BIGSERIAL PRIMARY KEY,
    queue VARCHAR(255) NOT NULL,
    payload TEXT NOT NULL,
    attempts SMALLINT NOT NULL,
    reserved_at INTEGER NULL,
    available_at INTEGER NOT NULL,
    created_at INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS jobs_queue_index ON public.jobs (queue);

CREATE TABLE IF NOT EXISTS public.job_batches (
    id VARCHAR(255) PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    total_jobs INTEGER NOT NULL,
    pending_jobs INTEGER NOT NULL,
    failed_jobs INTEGER NOT NULL,
    failed_job_ids TEXT NOT NULL,
    options TEXT NULL,
    cancelled_at INTEGER NULL,
    created_at INTEGER NOT NULL,
    finished_at INTEGER NULL
);

CREATE TABLE IF NOT EXISTS public.failed_jobs (
    id BIGSERIAL PRIMARY KEY,
    uuid VARCHAR(255) NOT NULL UNIQUE,
    connection TEXT NOT NULL,
    queue TEXT NOT NULL,
    payload TEXT NOT NULL,
    exception TEXT NOT NULL,
    failed_at TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW()
);

-- 4. CLIENTS
CREATE TABLE IF NOT EXISTS public.clients (
    id BIGSERIAL PRIMARY KEY,
    client_code VARCHAR(255) NOT NULL UNIQUE,
    client_name VARCHAR(255) NOT NULL,
    client_type VARCHAR(255) NULL,
    pic_name VARCHAR(255) NULL,
    email VARCHAR(255) NULL,
    phone VARCHAR(255) NULL,
    address TEXT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW()
);

-- 5. PROJECTS
CREATE TABLE IF NOT EXISTS public.projects (
    id BIGSERIAL PRIMARY KEY,
    project_code VARCHAR(255) NOT NULL UNIQUE,
    project_name VARCHAR(255) NOT NULL,
    client_id BIGINT NOT NULL REFERENCES public.clients(id) ON DELETE CASCADE,
    description TEXT NULL,
    start_date DATE NULL,
    end_date DATE NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'planning' CHECK (status IN ('planning', 'running', 'completed', 'cancelled')),
    phase VARCHAR(50) NOT NULL DEFAULT 'pra' CHECK (phase IN ('pra', 'pelaksanaan', 'pasca')),
    project_type VARCHAR(255) NULL,
    priority VARCHAR(50) NOT NULL DEFAULT 'medium' CHECK (priority IN ('low', 'medium', 'high')),
    progress SMALLINT NOT NULL DEFAULT 0,
    contract_number VARCHAR(255) NULL,
    contract_value NUMERIC(15,2) NULL,
    wbs_code VARCHAR(255) NULL,
    pic_internal VARCHAR(255) NULL,
    pic_client VARCHAR(255) NULL,
    risk_level VARCHAR(50) NOT NULL DEFAULT 'low' CHECK (risk_level IN ('low', 'medium', 'high')),
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_by BIGINT NULL REFERENCES public.users(id) ON DELETE SET NULL,
    updated_by BIGINT NULL REFERENCES public.users(id) ON DELETE SET NULL,
    created_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW(),
    deleted_at TIMESTAMP WITHOUT TIME ZONE NULL
);
CREATE INDEX IF NOT EXISTS projects_client_id_index ON public.projects (client_id);
CREATE INDEX IF NOT EXISTS projects_created_by_index ON public.projects (created_by);
CREATE INDEX IF NOT EXISTS projects_status_index ON public.projects (status);
CREATE INDEX IF NOT EXISTS projects_created_at_index ON public.projects (created_at);
CREATE INDEX IF NOT EXISTS projects_deleted_at_index ON public.projects (deleted_at);

-- 6. PROJECT DOCUMENTS
CREATE TABLE IF NOT EXISTS public.project_documents (
    id BIGSERIAL PRIMARY KEY,
    project_id BIGINT NOT NULL REFERENCES public.projects(id) ON DELETE CASCADE,
    name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    description VARCHAR(255) NULL,
    created_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS project_documents_project_id_index ON public.project_documents (project_id);

-- 7. PROJECT TASKS
CREATE TABLE IF NOT EXISTS public.project_tasks (
    id BIGSERIAL PRIMARY KEY,
    project_id BIGINT NOT NULL REFERENCES public.projects(id) ON DELETE CASCADE,
    nama VARCHAR(255) NOT NULL,
    note TEXT NOT NULL,
    deadline DATE NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'planning',
    previous_status VARCHAR(50) NULL,
    phase VARCHAR(50) NOT NULL DEFAULT 'pra',
    user_id BIGINT NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    updated_by INTEGER NULL,
    created_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS project_tasks_project_id_index ON public.project_tasks (project_id);
CREATE INDEX IF NOT EXISTS project_tasks_user_id_index ON public.project_tasks (user_id);
CREATE INDEX IF NOT EXISTS project_tasks_status_index ON public.project_tasks (status);
CREATE INDEX IF NOT EXISTS project_tasks_deadline_index ON public.project_tasks (deadline);

-- 8. MINUTES OF MEETINGS
CREATE TABLE IF NOT EXISTS public.minutes_of_meetings (
    id BIGSERIAL PRIMARY KEY,
    project_id BIGINT NOT NULL REFERENCES public.projects(id) ON DELETE CASCADE,
    meeting_date DATE NOT NULL,
    meeting_time TIME WITHOUT TIME ZONE NULL,
    location VARCHAR(255) NULL,
    topic VARCHAR(255) NOT NULL,
    category VARCHAR(50) NOT NULL DEFAULT 'notulensi',
    participants TEXT NULL,
    discussion_result TEXT NULL,
    developer_tasks TEXT NULL,
    client_tasks TEXT NULL,
    attachments TEXT NULL,
    note TEXT NULL,
    created_by BIGINT NULL REFERENCES public.users(id) ON DELETE SET NULL,
    created_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS minutes_of_meetings_project_id_index ON public.minutes_of_meetings (project_id);
CREATE INDEX IF NOT EXISTS minutes_of_meetings_meeting_date_index ON public.minutes_of_meetings (meeting_date);
CREATE INDEX IF NOT EXISTS minutes_of_meetings_created_at_index ON public.minutes_of_meetings (created_at);
CREATE INDEX IF NOT EXISTS minutes_of_meetings_category_index ON public.minutes_of_meetings (category);

-- 9. NOTIFICATIONS
CREATE TABLE IF NOT EXISTS public.notifications (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    actor_id BIGINT NULL REFERENCES public.users(id) ON DELETE SET NULL,
    type VARCHAR(80) NOT NULL,
    title_key VARCHAR(255) NULL,
    body_key VARCHAR(255) NULL,
    params JSON NULL,
    title VARCHAR(255) NOT NULL,
    body TEXT NULL,
    url VARCHAR(255) NULL,
    notifiable_type VARCHAR(255) NULL,
    notifiable_id BIGINT NULL,
    read_at TIMESTAMP WITHOUT TIME ZONE NULL,
    created_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS notifications_user_id_read_at_index ON public.notifications (user_id, read_at);
CREATE INDEX IF NOT EXISTS notifications_notifiable_index ON public.notifications (notifiable_type, notifiable_id);
CREATE INDEX IF NOT EXISTS notifications_created_at_index ON public.notifications (created_at);

-- 10. AUDIO TRACKS (PLAYLIST)
CREATE TABLE IF NOT EXISTS public.audio_tracks (
    id BIGSERIAL PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    filename VARCHAR(255) NOT NULL,
    path VARCHAR(255) NOT NULL,
    disk VARCHAR(32) NOT NULL DEFAULT 'public',
    sort_order INTEGER NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    uploaded_by BIGINT NULL REFERENCES public.users(id) ON DELETE SET NULL,
    created_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW()
);

-- 11. USER SETTINGS (PER-USER PREFERENCES)
CREATE TABLE IF NOT EXISTS public.user_settings (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL UNIQUE REFERENCES public.users(id) ON DELETE CASCADE,
    theme VARCHAR(20) NOT NULL DEFAULT 'light',
    language VARCHAR(10) NOT NULL DEFAULT 'id',
    notifications_enabled BOOLEAN NOT NULL DEFAULT TRUE,
    email_notifications BOOLEAN NOT NULL DEFAULT TRUE,
    music_enabled BOOLEAN NOT NULL DEFAULT FALSE,
    music_volume NUMERIC(3,2) NOT NULL DEFAULT 0.45,
    sidebar_collapsed BOOLEAN NOT NULL DEFAULT FALSE,
    timezone VARCHAR(64) NOT NULL DEFAULT 'Asia/Jakarta',
    date_format VARCHAR(32) NOT NULL DEFAULT 'D MMM YYYY',
    items_per_page SMALLINT NOT NULL DEFAULT 10,
    created_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW()
);

-- 12. APP SETTINGS (WORKSPACE CONFIGURATION CRUD)
CREATE TABLE IF NOT EXISTS public.app_settings (
    id BIGSERIAL PRIMARY KEY,
    setting_key VARCHAR(255) NOT NULL UNIQUE,
    setting_label VARCHAR(255) NOT NULL,
    setting_value TEXT NULL,
    setting_group VARCHAR(50) NOT NULL DEFAULT 'general',
    description TEXT NULL,
    is_system BOOLEAN NOT NULL DEFAULT FALSE,
    updated_by BIGINT NULL REFERENCES public.users(id) ON DELETE SET NULL,
    created_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS app_settings_setting_group_index ON public.app_settings (setting_group);

-- 13. CHATBOT CONVERSATIONS (PER-ACCOUNT CHAT HISTORY)
CREATE TABLE IF NOT EXISTS public.chatbot_conversations (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    title VARCHAR(160) NOT NULL DEFAULT 'Percakapan Baru',
    created_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS chatbot_conversations_user_id_updated_at_index ON public.chatbot_conversations (user_id, updated_at);

-- 14. CHATBOT MESSAGES
CREATE TABLE IF NOT EXISTS public.chatbot_messages (
    id BIGSERIAL PRIMARY KEY,
    conversation_id BIGINT NOT NULL REFERENCES public.chatbot_conversations(id) ON DELETE CASCADE,
    user_id BIGINT NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    role VARCHAR(20) NOT NULL,
    content TEXT NOT NULL,
    meta JSON NULL,
    created_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITHOUT TIME ZONE NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS chatbot_messages_conversation_id_id_index ON public.chatbot_messages (conversation_id, id);
CREATE INDEX IF NOT EXISTS chatbot_messages_user_id_created_at_index ON public.chatbot_messages (user_id, created_at);
