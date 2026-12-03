<?php
/**
 * TastyBite - Authentication helpers.
 */

function authenticate_customer(string $email, string $password): ?array
{
    $user = db_one('SELECT * FROM users WHERE email = ? AND role = ? LIMIT 1', [$email, 'customer']);

    if (!$user || !password_verify($password, $user['password'])) {
        return null;
    }

    if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
        db_exec('UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?', [
            password_hash($password, PASSWORD_DEFAULT),
            (int) $user['id'],
        ]);
    }

    return $user;
}

function authenticate_admin(string $email, string $password): ?array
{
    $admin = db_one('SELECT * FROM users WHERE email = ? AND role = ? LIMIT 1', [$email, 'admin']);

    if (!$admin || !password_verify($password, $admin['password'])) {
        return null;
    }

    if (password_needs_rehash($admin['password'], PASSWORD_DEFAULT)) {
        db_exec('UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?', [
            password_hash($password, PASSWORD_DEFAULT),
            (int) $admin['id'],
        ]);
    }

    return $admin;
}

function start_customer_session(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['customer_id']   = (int) $user['id'];
    $_SESSION['customer_name'] = $user['name'];
    $_SESSION['customer_email']= $user['email'];
    $_SESSION['customer_role'] = 'customer';
}

function start_admin_session(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id']    = (int) $admin['id'];
    $_SESSION['admin_name']  = $admin['name'];
    $_SESSION['admin_email'] = $admin['email'];
    $_SESSION['admin_role']  = 'admin';
}

function destroy_customer_session(): void
{
    unset(
        $_SESSION['customer_id'],
        $_SESSION['customer_name'],
        $_SESSION['customer_email'],
        $_SESSION['customer_role']
    );
    session_regenerate_id(true);
}

function destroy_admin_session(): void
{
    unset(
        $_SESSION['admin_id'],
        $_SESSION['admin_name'],
        $_SESSION['admin_email'],
        $_SESSION['admin_role']
    );
    session_regenerate_id(true);
}
