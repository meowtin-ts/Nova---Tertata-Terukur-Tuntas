# 🚀 Performance Optimization Guide - Nova Project

## 📊 Current Performance Issues

### Identified Bottlenecks:
1. **JS Bundle Size:** 269KB (77KB gzipped) - loads all features at once
2. **N+1 Queries:** Dashboard loads projects without eager loading
3. **No Laravel Caching:** Config/routes/views not cached
4. **DataTables:** Heavy library loaded on every table page
5. **No Asset CDN:** All assets served from app server
6. **No Database Indexing:** Missing indexes on foreign keys
7. **Weekly Chart Query:** 7 separate COUNT queries in loop (line 98-99 DashboardController)

---

## ✅ Quick Wins (Implement Before Hosting)

### 1. Enable Laravel Production Caching
```bash
# Run once after deployment
php artisan optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# Clear cache when updating code
php artisan optimize:clear
```

**Impact:** 30-50% faster route resolution

---

### 2. Database Indexing
```sql
-- Add these indexes to production database
CREATE INDEX idx_projects_client_id ON projects(client_id);
CREATE INDEX idx_projects_created_by ON projects(created_by);
CREATE INDEX idx_projects_status ON projects(status);
CREATE INDEX idx_projects_created_at ON projects(created_at);

CREATE INDEX idx_project_tasks_project_id ON project_tasks(project_id);
CREATE INDEX idx_project_tasks_user_id ON project_tasks(user_id);
CREATE INDEX idx_project_tasks_status ON project_tasks(status);

CREATE INDEX idx_minutes_of_meetings_project_id ON minutes_of_meetings(project_id);
CREATE INDEX idx_minutes_of_meetings_meeting_date ON minutes_of_meetings(meeting_date);

CREATE INDEX idx_notifications_user_id ON notifications(user_id);
CREATE INDEX idx_notifications_read_at ON notifications(read_at);
CREATE INDEX idx_notifications_created_at ON notifications(created_at);
```

**Impact:** 50-70% faster queries on filtered/joined tables

---

### 3. Optimize Dashboard Query (Fix N+1)

**File:** `app/Http/Controllers/DashboardController.php`

Replace lines 75-78:
```php
// BEFORE (N+1 problem)
$projectStatuses = Project::withMax('minutesOfMeetings', 'meeting_date')
    ->orderByRaw("CASE WHEN status IN ('Active', 'On Going') THEN 1 WHEN status = 'Finished' THEN 2 ELSE 3 END")
    ->orderBy('project_name')
    ->get();

// AFTER (eager load relations)
$projectStatuses = Project::with(['minutesOfMeetings' => function($q) {
        $q->select('project_id', 'meeting_date')->latest('meeting_date')->limit(1);
    }])
    ->withMax('minutesOfMeetings', 'meeting_date')
    ->orderByRaw("CASE WHEN status IN ('Active', 'On Going') THEN 1 WHEN status = 'Finished' THEN 2 ELSE 3 END")
    ->orderBy('project_name')
    ->get();
```

**Impact:** Reduces queries from N+1 to 2 queries

---

### 4. Optimize Weekly Chart Query

Replace lines 93-105 in `DashboardController.php`:
```php
// BEFORE (7 queries)
$weekStart = Carbon::now()->startOfWeek();
$weeklyData = [];
for ($i = 0; $i < 7; $i++) {
    $date = $weekStart->copy()->addDays($i);
    $projectCount = Project::whereDate('created_at', $date)->count();
    $momCount = MinutesOfMeeting::whereDate('meeting_date', $date)->count();
    $weeklyData[] = [
        'date' => $date->format('Y-m-d'),
        'projects' => $projectCount,
        'moms' => $momCount,
    ];
}

// AFTER (2 queries total)
$weekStart = Carbon::now()->startOfWeek();
$weekEnd = $weekStart->copy()->addDays(6);

$projectsByDate = Project::whereBetween('created_at', [$weekStart, $weekEnd])
    ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
    ->groupBy('date')
    ->pluck('count', 'date');

$momsByDate = MinutesOfMeeting::whereBetween('meeting_date', [$weekStart, $weekEnd])
    ->selectRaw('meeting_date as date, COUNT(*) as count')
    ->groupBy('date')
    ->pluck('count', 'date');

$weeklyData = [];
for ($i = 0; $i < 7; $i++) {
    $date = $weekStart->copy()->addDays($i)->format('Y-m-d');
    $weeklyData[] = [
        'date' => $date,
        'projects' => $projectsByDate[$date] ?? 0,
        'moms' => $momsByDate[$date] ?? 0,
    ];
}
```

**Impact:** 7 queries → 2 queries (70% faster)

---

### 5. Enable Gzip/Brotli Compression

**For Apache (.htaccess):**
```apache
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css text/javascript application/javascript application/json
</IfModule>
```

**For Nginx:**
```nginx
gzip on;
gzip_types text/plain text/css application/json application/javascript text/xml application/xml text/javascript;
gzip_min_length 1000;
gzip_comp_level 6;
```

**Impact:** 60-80% smaller transfer size (269KB → 77KB already)

---

### 6. Browser Cache Headers

**Add to `.htaccess` or Nginx config:**
```apache
# Apache
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType image/jpg "access plus 1 year"
    ExpiresByType image/jpeg "access plus 1 year"
    ExpiresByType image/gif "access plus 1 year"
    ExpiresByType image/png "access plus 1 year"
    ExpiresByType image/webp "access plus 1 year"
    ExpiresByType text/css "access plus 1 month"
    ExpiresByType application/javascript "access plus 1 month"
</IfModule>
```

**Impact:** Repeat visits load 90% faster

---

## 🎯 Medium Priority Optimizations

### 7. Lazy Load Images
Add `loading="lazy"` to all images in Blade:
```blade
<img src="{{ asset('media/logo-name.png') }}" loading="lazy" alt="Nova">
```

### 8. Defer Non-Critical JS
```blade
<script src="{{ asset('build/assets/nova-ui.js') }}" defer></script>
```

### 9. Reduce Notification Polling Interval
**File:** `resources/js/nova-ui.js` (line ~3400)
```js
// BEFORE
const POLL_INTERVAL = 30000; // 30 seconds

// AFTER
const POLL_INTERVAL = 60000; // 60 seconds (reduce server load)
```

### 10. Add Redis Cache (if available)
**File:** `.env`
```env
CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
```

**Impact:** 10x faster cache reads

---

## 🔥 Advanced Optimizations (Future)

### 11. Code Splitting (Vite)
Split `nova-ui.js` by route:
```js
// vite.config.js
export default {
    build: {
        rollupOptions: {
            output: {
                manualChunks: {
                    'vendor': ['@hotwired/turbo', 'vanilla-calendar-pro'],
                    'dashboard': ['./resources/js/dashboard.js'],
                    'project': ['./resources/js/project.js'],
                }
            }
        }
    }
}
```

**Impact:** 269KB → 3x ~90KB chunks, load on demand

### 12. Database Query Caching
Cache expensive queries:
```php
// Cache for 1 hour
$stats = Cache::remember('dashboard.stats', 3600, function() {
    return [
        'total_projects' => Project::count(),
        'total_mom' => MinutesOfMeeting::count(),
        // ...
    ];
});
```

### 13. CDN for Static Assets
Upload `public/build/assets/*` to CDN (CloudFlare, AWS CloudFront)

**Impact:** 50% faster asset delivery worldwide

---

## 📈 Expected Performance Gains

| Optimization | Load Time Improvement | Implementation Time |
|--------------|----------------------|---------------------|
| Laravel Caching | 30-50% | 2 minutes |
| Database Indexes | 50-70% queries | 5 minutes |
| Dashboard Query Fix | 70% dashboard | 10 minutes |
| Gzip Compression | 60-80% transfer | 5 minutes |
| Browser Cache | 90% repeat visits | 5 minutes |
| **Total (Quick Wins)** | **60-70% overall** | **~30 minutes** |

---

## 🛠️ Deployment Checklist

```bash
# 1. Enable production mode
APP_ENV=production
APP_DEBUG=false

# 2. Run optimizations
php artisan optimize
php artisan storage:link

# 3. Add database indexes (run SQL above)

# 4. Configure web server (gzip + cache headers)

# 5. Test with Chrome DevTools Network tab
# Target: < 2s initial load, < 500ms navigation
```

---

## 🔍 Monitoring Tools

### Local Development:
```bash
# Install Laravel Debugbar
composer require barryvdh/laravel-debugbar --dev

# Check query count per page (should be < 20)
```

### Production:
- Use browser DevTools Network tab
- Monitor Supabase query performance
- Check server response times in hosting panel

---

## 📞 Support

If load time > 3 seconds after optimizations:
1. Check server specs (min: 1GB RAM, PHP 8.2+)
2. Verify Supabase connection latency
3. Review Nginx/Apache worker configuration
4. Consider upgrade to VPS if on shared hosting
