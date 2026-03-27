<?php
// ============================================================
// config/app.php — Application Constants
// ============================================================

declare(strict_types=1);

define('APP_NAME', 'Prompt Repository');
define('APP_TAGLINE', 'The Knowledge Base of Performant Prompts');
define('APP_VERSION', '1.0.0');

// Session lifetime: 2 hours
define('SESSION_LIFETIME', 7200);

// Pagination
define('PROMPTS_PER_PAGE', 9);

// Security
define('CSRF_TOKEN_LENGTH', 32);
