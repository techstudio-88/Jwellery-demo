<?php

return [
    // Set ADMIN_PASSWORD_HASH to a bcrypt/Argon hash in the deployment secret manager.
    // The admin password is never stored in application code or the database.
    'password_hash' => env('ADMIN_PASSWORD_HASH', ''),
];
