<?php
require_once __DIR__ . '/../config/database.php';

function ensureUserStoreSchema(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(50) NOT NULL,
        last_name VARCHAR(50) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL DEFAULT '',
        phone VARCHAR(20),
        address TEXT,
        city VARCHAR(50),
        state VARCHAR(50),
        zip VARCHAR(20),
        country VARCHAR(50),
        date_of_birth DATE,
        occupation VARCHAR(100),
        employee_id VARCHAR(50) UNIQUE,
        account_type VARCHAR(50) DEFAULT 'Premium Checking',
        account_number VARCHAR(20) UNIQUE NOT NULL,
        balance DECIMAL(15,2) DEFAULT 0.00,
        savings_balance DECIMAL(15,2) DEFAULT 0.00,
        rewards_points INT DEFAULT 0,
        profile_picture VARCHAR(255),
        bio TEXT,
        joined_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        last_login DATETIME,
        status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
        pin_code VARCHAR(4) DEFAULT '2233',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        username VARCHAR(100),
        transfer_restricted BOOLEAN NOT NULL DEFAULT FALSE,
        site_data LONGTEXT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $columns = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('username', $columns, true)) {
        $pdo->exec('ALTER TABLE users ADD COLUMN username VARCHAR(100) NULL');
    }
    if (!in_array('transfer_restricted', $columns, true)) {
        $pdo->exec('ALTER TABLE users ADD COLUMN transfer_restricted BOOLEAN NOT NULL DEFAULT FALSE');
    }
    if (!in_array('site_data', $columns, true)) {
        $pdo->exec('ALTER TABLE users ADD COLUMN site_data LONGTEXT NULL');
    }
}

function userStoreNullableString(array $user, string $key): ?string
{
    $value = trim((string) ($user[$key] ?? ''));
    return $value === '' ? null : $value;
}

function userStoreDate(array $user, string $key): ?string
{
    $value = trim((string) ($user[$key] ?? ''));
    if ($value === '') {
        return null;
    }

    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $value : null;
}

function saveAllUsersToDatabase(array $users): void
{
    $pdo = getDBConnection();
    ensureUserStoreSchema($pdo);
    $pdo->beginTransaction();

    try {
        $statement = $pdo->prepare(
            'INSERT INTO users
                (id, first_name, last_name, email, password, phone, address, city, state, zip, country,
                 date_of_birth, occupation, employee_id, account_type, account_number, balance, savings_balance,
                 rewards_points, profile_picture, bio, joined_date, status, pin_code, username,
                 transfer_restricted, site_data)
             VALUES
                (:id, :first_name, :last_name, :email, :password, :phone, :address, :city, :state, :zip, :country,
                 :date_of_birth, :occupation, :employee_id, :account_type, :account_number, :balance, :savings_balance,
                 :rewards_points, :profile_picture, :bio, :joined_date, :status, :pin_code, :username,
                 :transfer_restricted, :site_data)
             ON DUPLICATE KEY UPDATE
                first_name = VALUES(first_name),
                last_name = VALUES(last_name),
                email = VALUES(email),
                password = VALUES(password),
                phone = VALUES(phone),
                address = VALUES(address),
                city = VALUES(city),
                state = VALUES(state),
                zip = VALUES(zip),
                country = VALUES(country),
                date_of_birth = VALUES(date_of_birth),
                occupation = VALUES(occupation),
                employee_id = VALUES(employee_id),
                account_type = VALUES(account_type),
                account_number = VALUES(account_number),
                balance = VALUES(balance),
                savings_balance = VALUES(savings_balance),
                rewards_points = VALUES(rewards_points),
                profile_picture = VALUES(profile_picture),
                bio = VALUES(bio),
                joined_date = VALUES(joined_date),
                status = VALUES(status),
                pin_code = VALUES(pin_code),
                username = VALUES(username),
                transfer_restricted = VALUES(transfer_restricted),
                site_data = VALUES(site_data)'
        );

        foreach ($users as $id => $user) {
            if (!is_array($user) || !ctype_digit((string) $id) || (int) $id < 1) {
                continue;
            }

            $storedPassword = (string) ($user['password'] ?? '');
            if ($storedPassword !== '' && password_get_info($storedPassword)['algo'] === null) {
                $user['password'] = password_hash($storedPassword, PASSWORD_DEFAULT);
            }

            $encodedData = json_encode($user, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($encodedData === false) {
                throw new RuntimeException('Unable to encode user data for database storage.');
            }

            $statement->execute([
                ':id' => (int) $id,
                ':first_name' => (string) ($user['first_name'] ?? ''),
                ':last_name' => (string) ($user['last_name'] ?? ''),
                ':email' => (string) ($user['email'] ?? ''),
                ':password' => (string) ($user['password'] ?? ''),
                ':phone' => userStoreNullableString($user, 'phone'),
                ':address' => userStoreNullableString($user, 'address'),
                ':city' => userStoreNullableString($user, 'city'),
                ':state' => userStoreNullableString($user, 'state'),
                ':zip' => userStoreNullableString($user, 'zip'),
                ':country' => userStoreNullableString($user, 'country'),
                ':date_of_birth' => userStoreDate($user, 'dob') ?? userStoreDate($user, 'date_of_birth'),
                ':occupation' => userStoreNullableString($user, 'occupation'),
                ':employee_id' => userStoreNullableString($user, 'employee_id'),
                ':account_type' => (string) ($user['account_type'] ?? 'Premium Checking'),
                ':account_number' => (string) ($user['account_number'] ?? ''),
                ':balance' => (float) ($user['balance'] ?? 0),
                ':savings_balance' => (float) ($user['savings_balance'] ?? 0),
                ':rewards_points' => (int) ($user['rewards_points'] ?? 0),
                ':profile_picture' => userStoreNullableString($user, 'profile_picture'),
                ':bio' => userStoreNullableString($user, 'bio'),
                ':joined_date' => userStoreDate($user, 'joined_date') ?? date('Y-m-d'),
                ':status' => in_array(($user['status'] ?? 'active'), ['active', 'inactive', 'suspended'], true)
                    ? ($user['status'] ?? 'active')
                    : 'active',
                ':pin_code' => (string) ($user['pin_code'] ?? '2233'),
                ':username' => (string) ($user['username'] ?? ''),
                ':transfer_restricted' => !empty($user['transfer_restricted']) ? 1 : 0,
                ':site_data' => $encodedData,
            ]);
        }

        if ($users) {
            $ids = [];
            foreach ($users as $id => $user) {
                if (is_array($user) && ctype_digit((string) $id) && (int) $id > 0) {
                    $ids[] = (int) $id;
                }
            }
            if ($ids) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $delete = $pdo->prepare("DELETE FROM users WHERE site_data IS NOT NULL AND id NOT IN ($placeholders)");
                $delete->execute($ids);
            }
        } else {
            $pdo->exec('DELETE FROM users WHERE site_data IS NOT NULL');
        }

        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function loadAllUsersFromDatabase(): array
{
    $pdo = getDBConnection();
    ensureUserStoreSchema($pdo);
    $pdo->exec("CREATE TABLE IF NOT EXISTS site_migrations (
        migration_key VARCHAR(100) PRIMARY KEY,
        completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $migrationKey = 'user_data_json_import_v1';
    $migration = $pdo->prepare('SELECT migration_key FROM site_migrations WHERE migration_key = ?');
    $migration->execute([$migrationKey]);
    if (!$migration->fetchColumn()) {
        $legacyFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'user_data.json';
        if (is_file($legacyFile)) {
            $legacyUsers = json_decode((string) file_get_contents($legacyFile), true);
            if (is_array($legacyUsers) && $legacyUsers) {
                saveAllUsersToDatabase($legacyUsers);
            }
        }
        $markMigration = $pdo->prepare('INSERT INTO site_migrations (migration_key) VALUES (?)');
        $markMigration->execute([$migrationKey]);
    }

    $rows = $pdo->query('SELECT id, site_data FROM users WHERE site_data IS NOT NULL ORDER BY id')->fetchAll();
    $users = [];
    foreach ($rows as $row) {
        $data = json_decode((string) ($row['site_data'] ?? ''), true);
        if (is_array($data)) {
            $users[(int) $row['id']] = $data;
        }
    }
    return $users;
}
