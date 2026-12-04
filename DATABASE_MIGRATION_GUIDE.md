# 🗄️ Database Migration Guide - Supabase Baru

## ⚠️ Current Issue
**Password authentication failed** untuk Supabase baru.

Connection details yang diberikan:
```
host=aws-0-ap-southeast-1.pooler.supabase.com
port=5432
database=postgres
user=postgres.cwqtyhodvmbflgupzfyo
```

---

## 🔧 Langkah Fix Database Connection

### 1. Dapatkan Password & Connection String Lengkap

**Di Supabase Dashboard:**
1. Login ke https://supabase.com
2. Pilih project: `postgres.cwqtyhodvmbflgupzfyo`
3. Settings → Database → Connection Pooler
4. Mode: **Transaction** (untuk Laravel)
5. Copy **Connection String**:
   ```
   postgresql://postgres.cwqtyhodvmbflgupzfyo:[PASSWORD]@aws-0-ap-southeast-1.pooler.supabase.com:5432/postgres
   ```

### 2. Update `.env`

Replace di `.env` (line 21-27):
```env
DB_CONNECTION=pgsql
DB_HOST=aws-0-ap-southeast-1.pooler.supabase.com
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres.cwqtyhodvmbflgupzfyo
DB_PASSWORD="[PASSWORD_DARI_SUPABASE]"
DB_SSLMODE=require
```

**PENTING:** 
- Gunakan password dari **Connection Pooler** (bukan database password biasa)
- Wrap password dengan quotes jika ada karakter spesial: `DB_PASSWORD="pass!word123"`

### 3. Test Koneksi

```bash
# Clear cache config
php artisan config:clear

# Test koneksi
php artisan db:show

# Expected output:
# PostgreSQL ................ 15.x
# Database .................. postgres
# Host ...................... aws-0-ap-southeast-1.pooler.supabase.com
```

### 4. Verifikasi Data Import

```bash
# Check table counts
php artisan tinker
```

```php
// Di tinker:
DB::table('users')->count();           // Expected: 4
DB::table('clients')->count();         // Expected: 5
DB::table('projects')->count();        // Expected: 3-4
DB::table('minutes_of_meetings')->count(); // Expected: 1
DB::table('project_tasks')->count();   // Expected: 2
exit
```

### 5. Run Migrations (Jika Perlu)

```bash
# Check pending migrations
php artisan migrate:status

# Run migrations if needed
php artisan migrate --force
```

---

## 📊 Verifikasi Data Import Lengkap

### A. Check Users
```sql
SELECT id, name, email, role FROM users ORDER BY id;
```
**Expected:** 4 users (admin, manager, staff)

### B. Check Projects (Include Soft Deleted)
```sql
SELECT id, project_name, status, deleted_at FROM projects ORDER BY id;
```
**Expected:** 3-4 projects (2 dengan `deleted_at` NULL, 1-2 soft-deleted)

### C. Check Foreign Key Relationships
```sql
-- Projects dengan client
SELECT p.id, p.project_name, c.client_name 
FROM projects p 
LEFT JOIN clients c ON p.client_id = c.id;

-- Tasks dengan user
SELECT pt.id, pt.nama, u.name as assigned_to
FROM project_tasks pt
LEFT JOIN users u ON pt.user_id = u.id;
```

### D. Check Indexes (Performance)
```sql
SELECT 
    tablename, 
    indexname 
FROM pg_indexes 
WHERE schemaname = 'public' 
    AND tablename IN ('projects', 'project_tasks', 'minutes_of_meetings')
ORDER BY tablename, indexname;
```
**Expected:** 15+ indexes dari migration `2026_12_04_055814_add_performance_indexes_to_tables`

---

## 🚨 Common Issues & Solutions

### Issue 1: "password authentication failed"
**Cause:** Wrong password atau menggunakan Direct Connection password bukan Pooler password  
**Fix:** Gunakan password dari **Connection Pooler** (Transaction mode)

### Issue 2: "SSL connection required"
**Cause:** Missing `DB_SSLMODE=require`  
**Fix:** Add `DB_SSLMODE=require` di `.env`

### Issue 3: "relation does not exist"
**Cause:** Tables belum di-import atau migrations belum run  
**Fix:** 
```bash
# Option A: Import SQL dump
psql [CONNECTION_STRING] < backup.sql

# Option B: Run migrations fresh
php artisan migrate:fresh --seed
```

### Issue 4: "column does not exist" (audio_tracks)
**Cause:** Schema mismatch antara local migration vs imported database  
**Fix:** Already handled in commit `95d84f7` dan `e1b0c3a`

---

## 📋 Checklist After Migration

```bash
✅ Password benar dari Supabase Pooler
✅ php artisan config:clear berhasil
✅ php artisan db:show tampilkan info database
✅ Table counts match expected values
✅ Foreign keys intact (JOIN queries work)
✅ Indexes exist (pg_indexes check)
✅ App dapat load dashboard tanpa error
✅ Audio tracks query works (upload_by column)
✅ Soft deletes work (projects with deleted_at)
```

---

## 🔄 Alternative: Reset & Migrate Fresh

**Jika import data bermasalah, reset database:**

```bash
# 1. Drop all tables di Supabase (via SQL Editor)
DROP SCHEMA public CASCADE;
CREATE SCHEMA public;

# 2. Run migrations dari scratch
php artisan migrate:fresh

# 3. Seed data (if seeder available)
php artisan db:seed

# 4. Manual insert critical data
# - Create admin user
# - Create sample client
# - Create sample project
```

---

## 📞 Next Steps

1. **Dapatkan password Supabase yang benar**
   - Supabase Dashboard → Settings → Database → Connection Pooler
   - Copy password dari connection string

2. **Update .env dengan password baru**

3. **Test koneksi:**
   ```bash
   php artisan config:clear
   php artisan db:show
   ```

4. **Verifikasi data sesuai checklist di atas**

5. **Report back hasil verifikasi:**
   - Total users, clients, projects, MoM, tasks
   - Soft deleted projects count
   - Any missing data or schema issues

---

**Current Status:** ⏳ Waiting for correct Supabase password
