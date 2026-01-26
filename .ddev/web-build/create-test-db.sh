#!/bin/bash
# Create test database and grant permissions if it doesn't exist
# This script runs during ddev start

mysql -uroot -proot -hdb -e "CREATE DATABASE IF NOT EXISTS db_test;" 2>/dev/null || true
mysql -uroot -proot -hdb -e "GRANT ALL PRIVILEGES ON db_test.* TO 'db'@'%'; FLUSH PRIVILEGES;" 2>/dev/null || true

echo "Test database (db_test) setup complete"
