-- RailML 3.3 Infrastructure Schema Migration Runner
-- This script runs all migration files in the correct order
--
-- Usage:
--   psql -d your_database -f run_migrations.sql
--
-- Prerequisites:
--   - PostgreSQL 12+ with JSONB support
--   - Sufficient permissions to create schemas and tables

\echo 'Starting RailML 3.3 Infrastructure Schema Migration...'
\echo ''

-- Check PostgreSQL version
SELECT version();

\echo ''
\echo '==================================================================='
\echo 'Step 1: Creating base infrastructure schema and inheritance tables'
\echo '==================================================================='
\i 001_base_infrastructure_schema.sql

\echo ''
\echo '==================================================================='
\echo 'Step 2: Creating enumeration lookup tables'
\echo '==================================================================='
\i 002_enumeration_lookup_tables.sql

\echo ''
\echo '==================================================================='
\echo 'Step 3: Creating topology and network structure tables'
\echo '==================================================================='
\i 003_topology_and_network_tables.sql

\echo ''
\echo '==================================================================='
\echo 'Step 4: Creating functional infrastructure tables'
\echo '==================================================================='
\i 004_functional_infrastructure_tables.sql

\echo ''
\echo '==================================================================='
\echo 'Step 5: Creating electrification and technical systems'
\echo '==================================================================='
\i 005_electrification_and_technical_systems.sql

\echo ''
\echo '==================================================================='
\echo 'Step 6: Creating physical facilities and extension mechanisms'
\echo '==================================================================='
\i 006_physical_facilities_and_extensions.sql

\echo ''
\echo '==================================================================='
\echo 'Migration Complete - Schema Verification'
\echo '==================================================================='

-- Verify schema creation
\d+ railml_infrastructure.

-- Count tables created
SELECT schemaname, count(*) as table_count
FROM pg_tables
WHERE schemaname = 'railml_infrastructure'
GROUP BY schemaname;

-- Count enum tables
SELECT count(*) as enum_table_count
FROM pg_tables
WHERE schemaname = 'railml_infrastructure'
AND tablename LIKE 'enum_%';

-- Verify views
SELECT count(*) as view_count
FROM pg_views
WHERE schemaname = 'railml_infrastructure';

-- Check indexes
SELECT count(*) as index_count
FROM pg_indexes
WHERE schemaname = 'railml_infrastructure';

\echo ''
\echo 'Schema migration completed successfully!'
\echo 'Schema: railml_infrastructure'
\echo ''
\echo 'Key tables created:'
\echo '- Base inheritance structure (base_elements, infrastructure_entities, etc.)'
\echo '- Enumeration lookup tables (enum_*)'
\echo '- Topology and network tables (networks, net_elements, etc.)'
\echo '- Functional infrastructure (tracks, switches, signals, platforms, etc.)'
\echo '- Technical systems (electrification, ETCS, balises, radio, etc.)'
\echo '- Physical facilities and extensions'
\echo ''
\echo 'Features available:'
\echo '- Multilingual support through translation tables'
\echo '- Extensible attribute system via JSONB'
\echo '- Comprehensive enumeration support'
\echo '- Performance-optimized indexing'
\echo '- Flexible inheritance patterns'
\echo ''
\echo 'Next steps:'
\echo '1. Review the schema documentation in README.md'
\echo '2. Import your RailML data using the established patterns'
\echo '3. Add custom enumerations and extensions as needed'
\echo ''