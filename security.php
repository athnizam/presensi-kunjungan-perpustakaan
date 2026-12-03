<?php
declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_token_valid(): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $formToken = $_POST['csrf_token'] ?? '';
    return is_string($sessionToken) && $sessionToken !== ''
        && is_string($formToken) && $formToken !== ''
        && hash_equals($sessionToken, $formToken);
}

function parse_datetime_local(string $value): ?DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $value);
    $errors = DateTimeImmutable::getLastErrors();

    if ($date === false
        || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        || $date->format('Y-m-d\\TH:i') !== $value) {
        return null;
    }
    return $date;
}
