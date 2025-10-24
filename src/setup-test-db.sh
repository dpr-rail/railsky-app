#!/bin/bash

echo "🗄️  Setting up Test Database for RailSky App"
echo "=============================================="
echo ""

# Check if running as root or with sudo
if [ "$EUID" -ne 0 ]; then
    echo "❌ This script needs to be run with sudo"
    echo "Usage: sudo ./setup-test-db.sh"
    exit 1
fi

echo "1️⃣  Dropping existing railsky_test database (if exists)..."
sudo -u postgres psql -c "DROP DATABASE IF EXISTS railsky_test;" 2>&1 | grep -v "does not exist"

echo "2️⃣  Creating railsky_test database..."
sudo -u postgres psql -c "CREATE DATABASE railsky_test OWNER railsky;"

if [ $? -eq 0 ]; then
    echo "✅ Database railsky_test created successfully"
else
    echo "❌ Failed to create database"
    exit 1
fi

echo ""
echo "3️⃣  Running migrations on test database..."
cd /home/daniel/railsky-app/src
sudo -u daniel php artisan migrate --database=pgsql --env=testing --force

if [ $? -eq 0 ]; then
    echo "✅ Migrations completed successfully"
else
    echo "❌ Migrations failed"
    exit 1
fi

echo ""
echo "✅ Test database setup complete!"
echo ""
echo "You can now run tests with: composer test:unit"
echo ""
