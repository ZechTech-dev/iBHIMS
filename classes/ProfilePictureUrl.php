<?php

/** Return a browser URL for either profile or employee uploaded photos. */
function profilePictureUrl(?string $storedPath): ?string
{
    $path = ltrim(trim((string) $storedPath), '/');
    if ($path === '' || strcasecmp($path, 'Not Stated') === 0) {
        return null;
    }

    if (str_starts_with($path, 'iBHIMS/')) {
        $path = substr($path, strlen('iBHIMS/'));
    }

    if (!preg_match('~\A(?:Assets/uploads/employees|uploads/profile-pictures)/[A-Za-z0-9_.-]+\.(?:jpe?g|png|gif|webp)\z~i', $path)) {
        return null;
    }

    // Older accounts may point at files that were deleted or never copied over.
    if (!is_file(__DIR__ . '/../' . $path)) {
        return null;
    }

    return '/iBHIMS/' . $path;
}
