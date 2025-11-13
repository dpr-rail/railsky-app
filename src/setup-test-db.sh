#!/bin/bash

echo "🗄️  Setting up Test Database for RailSky App"
echo "=============================================="
echo ""

# Check if psql is installed
if ! [ -x "$(command -v psql)" ]; then
  echo 'Error: psql is not installed.' >&2
  exit 1
fi

echo "This script will attempt to drop and create the 'railsky_test' database."
echo "You may be prompted for your password."
echo ""

echo "1️⃣  Dropping existing railsky_test database (if exists)..."
psql -U postgres -c "DROP DATABASE IF EXISTS railsky_test;" 2>&1 | grep -v "does not exist"

echo "2️⃣  Creating railsky_test database..."
psql -U postgres -c "CREATE DATABASE railsky_test OWNER railsky;"

if [ $? -eq 0 ]; then
    echo "✅ Database railsky_test created successfully"
else
    echo "❌ Failed to create database"
    exit 1
fi

echo ""
echo "3️⃣  Running migrations on test database..."
php artisan migrate --database=pgsql --env=testing --force

if [ $? -eq 0 ]; then
    echo "✅ Migrations completed successfully"
else
    echo "❌ Migrations failed"
    exit 1
fi

echo ""
echo "✅ Test database setup complete!"
echo ""
echo "You can now run tests with: vendor/bin/pest"
echo ""