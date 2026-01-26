[<img src="public/resources/svg/haxor_no-white.svg" width="250" style="display:inline-block"/>](public/resources/svg/haxor_no-white.svg)
# Todo Haxor

Simple Laravel app for realtime colaboration on todo-lists using Websockets.
Test build

- Build with Laravel 11

## Installation
Install dependencies
```bash
composer install
npm install 
```
## MySQL / MariaDB setup
```sql
-- Crate DB
CREATE DATABASE todohaxor;

-- Local database user
CREATE USER todohaxor@localhost IDENTIFIED BY 'todohaxor';
GRANT ALL PRIVILEGES ON todohaxor.* TO todohaxor@localhost;
FLUSH PRIVILEGES;

-- WSL database user
CREATE USER todohaxor@'%' IDENTIFIED BY 'todohaxor';
GRANT ALL PRIVILEGES ON todohaxor.* TO todohaxor@'%';
FLUSH PRIVILEGES;
```

## DDev setup
To start the the DDev instance, simply run:
```bash
ddev start
```

When using DDev, prefix all PHP/Artisan commands with `ddev`:
```bash
ddev php artisan migrate
ddev composer install
ddev php artisan test
```

## Testing
Tests run on a separate `db_test` database to avoid affecting production data. The test database is automatically configured in `phpunit.xml`.

**The test database is automatically created when DDev starts** via a post-start hook in `.ddev/config.yaml`, so no manual setup is required.

To run all tests:
```bash
ddev php artisan test
```

To run specific test files:
```bash
ddev php artisan test tests/Feature/UserManagementTest.php
```

To run with compact output:
```bash
ddev php artisan test --compact
```

The test database (`db_test`) is automatically created and configured with the necessary permissions during the DDev setup. Each test run uses the `RefreshDatabase` trait to ensure a clean database state.

## Websockets
To make the app work it does need to have access to a pusher compliant messaging service. Change the credentials in the .env file accordingy.

## Setup
On a fresh install, you need to change the DB values in the .env file and then run the migrations to create DB tables.
You also need to generate the security key.

**With DDev:**
```bash
ddev php artisan migrate
ddev php artisan key:generate
```

**Without DDev:**
```bash
php artisan migrate
php artisan key:generate
```

## Create Admin user
Admin users can add more users via the web GUI. To create the Admin user run the following command:

**With DDev:**
```bash
ddev php artisan haxor:create-admin
```

**Without DDev:**
```bash
php artisan haxor:create-admin
```
