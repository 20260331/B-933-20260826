#!/usr/bin/env bash
set -e

echo "🔧 Copying .env file..."
cp -n .env.example .env || true

echo "🔑 Generating application key..."
php artisan key:generate --force || true

echo "⏳ Waiting for database connection..."
max_tries=30
count=0
until php -r "new PDO('mysql:host=db;dbname=gym_system', 'root', 'root123');" 2>/dev/null || [ $count -eq $max_tries ]; do
    count=$((count+1))
    echo "⏳ Attempt $count/$max_tries - Database is unavailable - sleeping"
    sleep 2
done

if [ $count -eq $max_tries ]; then
    echo "❌ Database connection failed after $max_tries attempts"
    exit 1
fi

echo "✅ Database is ready!"

echo "🔄 Running migrations..."
php artisan migrate --force || true

echo "🌱 Seeding database..."
php artisan db:seed --force || true

echo "✅ Application is ready!"

# 由supervisord接管，不需要这里启动
exec "$@"
