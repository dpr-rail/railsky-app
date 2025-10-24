#!/bin/bash

echo "🔄 Restoring Production Database"
echo "================================"
echo ""
echo "⚠️  WARNING: This will reset the production database!"
echo "Press Ctrl+C to cancel, or Enter to continue..."
read

echo "1️⃣  Dropping and recreating production database..."
PGPASSWORD=railsky psql -h localhost -U railsky -d postgres -c "DROP DATABASE IF EXISTS railsky;" 2>&1 | grep -v "does not exist"
PGPASSWORD=railsky psql -h localhost -U railsky -d postgres -c "CREATE DATABASE railsky OWNER railsky;"

if [ $? -ne 0 ]; then
    echo "❌ Failed to recreate database. Trying with sudo..."
    sudo -u postgres psql -c "DROP DATABASE IF EXISTS railsky;"
    sudo -u postgres psql -c "CREATE DATABASE railsky OWNER railsky;"
fi

echo ""
echo "2️⃣  Running migrations..."
php artisan migrate --force

if [ $? -eq 0 ]; then
    echo "✅ Migrations completed successfully"
else
    echo "❌ Migrations failed"
    exit 1
fi

echo ""
echo "3️⃣  Do you want to seed the database with demo data? (y/n)"
read -r response
if [ "$response" = "y" ]; then
    php artisan db:seed --force
    echo "✅ Database seeded"
fi

echo ""
echo "✅ Production database restored!"
echo ""
