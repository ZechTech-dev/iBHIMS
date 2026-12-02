<?php
// Validate new passwords; login continues accepting existing passwords.
function passwordValidationError(string $password): ?string
{
    if (!preg_match('/\A.{8,}\z/us', $password) || strlen($password) > 72
        || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)
        || !preg_match('/[0-9]/', $password) || !preg_match('/[^a-zA-Z0-9\s]/', $password)
        || preg_match('/\s/', $password)) {
        return 'Use at least 8 characters (maximum 72 bytes) with an uppercase letter, a lowercase letter, a number and a symbol, without spaces.';
    }
    return null;
}
