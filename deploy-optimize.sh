#!/bin/bash
# Nova Project - Production Deployment Optimization Script
# Run this ONCE after deploying to production server

echo "🚀 Starting Nova Production Optimization..."

# 1. Enable Laravel Production Caching
echo "📦 Caching Laravel configuration..."
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 2. Run database migrations with indexes
echo "🗄️  Adding database performance indexes..."
php artisan migrate --force

# 3. Create storage link if not exists
php artisan storage:link

# 4. Set correct permissions
echo "🔒 Setting file permissions..."
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# 5. Optimize composer autoloader
echo "🎯 Optimizing Composer autoloader..."
composer install --no-dev --optimize-autoloader

# 6. Clear all caches before starting
echo "🧹 Clearing old caches..."
php artisan optimize:clear

# 7. Final optimization
php artisan optimize

echo "✅ Production optimization complete!"
echo ""
echo "📊 Next Steps:"
echo "1. Configure web server (Nginx/Apache) with gzip compression"
echo "2. Add browser cache headers (see PERFORMANCE_OPTIMIZATION.md)"
echo "3. Test with Chrome DevTools Network tab"
echo "4. Monitor query performance in first 24h"
echo ""
echo "🎯 Target Performance:"
echo "- Initial load: < 2 seconds"
echo "- Page navigation: < 500ms"
echo "- Database queries per page: < 20"
