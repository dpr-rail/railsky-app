#!/bin/bash

# Pre-Commit Hook für Railsky
# Installieren mit: cp pre-commit-hook.sh .git/hooks/pre-commit && chmod +x .git/hooks/pre-commit

echo "🔍 Running pre-commit checks..."

# Change to repo root (works whether this runs as a plain script or as the
# installed .git/hooks/pre-commit, where $0's directory is .git/hooks, not
# the repo root)
cd "$(git rev-parse --show-toplevel)" || exit 1

# 1. Laravel Pint (Code Style)
echo ""
echo "→ Checking code style (Laravel Pint)..."
if [ -f "./vendor/bin/pint" ]; then
    ./vendor/bin/pint --test
    if [ $? -ne 0 ]; then
        echo "❌ Code style violations found."
        echo "   Run './vendor/bin/pint' to fix automatically."
        exit 1
    fi
    echo "✓ Code style OK"
else
    echo "⚠️  Laravel Pint not found, skipping..."
fi

# 2. Unit Tests (schnelle Tests)
echo ""
echo "→ Running unit tests..."
if [ -f "./vendor/bin/pest" ]; then
    ./vendor/bin/pest --testsuite=Unit --bail
    if [ $? -ne 0 ]; then
        echo "❌ Unit tests failed."
        exit 1
    fi
    echo "✓ Unit tests passed"
else
    echo "⚠️  Pest not found, skipping tests..."
fi

# 3. PHP Syntax Check (schnell)
echo ""
echo "→ Checking PHP syntax..."
SYNTAX_ERRORS=0
for file in $(git diff --cached --name-only --diff-filter=ACMR | grep "\.php$"); do
    php -l "$file" > /dev/null 2>&1
    if [ $? -ne 0 ]; then
        echo "❌ Syntax error in: $file"
        SYNTAX_ERRORS=1
    fi
done

if [ $SYNTAX_ERRORS -eq 1 ]; then
    exit 1
fi
echo "✓ PHP syntax OK"

# 4. Composer Validate (wenn composer.json geändert wurde)
echo ""
if git diff --cached --name-only | grep -q "composer.json"; then
    echo "→ Validating composer.json..."
    composer validate --strict
    if [ $? -ne 0 ]; then
        echo "❌ composer.json validation failed."
        exit 1
    fi
    echo "✓ composer.json OK"
fi

echo ""
echo "✅ All pre-commit checks passed!"
exit 0
