-- ============================================================
-- Prompt Repository - DevGenius Solutions
-- Database Schema & Seed Data
-- ============================================================

CREATE DATABASE IF NOT EXISTS prompt_repository
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE prompt_repository;

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('developer','admin') NOT NULL DEFAULT 'developer',
    avatar_color VARCHAR(7)  NOT NULL DEFAULT '#6c63ff',
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: categories
-- ============================================================
CREATE TABLE IF NOT EXISTS categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80)  NOT NULL UNIQUE,
    slug        VARCHAR(80)  NOT NULL UNIQUE,
    icon        VARCHAR(10)  NOT NULL DEFAULT '📁',
    color       VARCHAR(7)   NOT NULL DEFAULT '#6c63ff',
    description VARCHAR(255) NOT NULL DEFAULT '',
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: prompts
-- ============================================================
CREATE TABLE IF NOT EXISTS prompts (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(200) NOT NULL,
    content      TEXT         NOT NULL,
    description  VARCHAR(500) NOT NULL DEFAULT '',
    model_target VARCHAR(80)  NOT NULL DEFAULT 'All Models',
    is_public    TINYINT(1)   NOT NULL DEFAULT 1,
    copy_count   INT UNSIGNED NOT NULL DEFAULT 0,
    user_id      INT UNSIGNED NOT NULL,
    category_id  INT UNSIGNED NOT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,

    FULLTEXT INDEX idx_search (title, content, description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED: categories
-- ============================================================
INSERT INTO categories (name, slug, icon, color, description) VALUES
('Code',       'code',       '⚡', '#00d4aa', 'Prompts for code generation, debugging and refactoring'),
('Marketing',  'marketing',  '📣', '#ff6b6b', 'Copywriting, ad campaigns and brand messaging'),
('DevOps',     'devops',     '🔧', '#4ecdc4', 'CI/CD, infrastructure, Docker and deployment scripts'),
('SQL',        'sql',        '🗄️', '#45b7d1', 'Database queries, optimization and schema design'),
('Design',     'design',     '🎨', '#f7dc6f', 'UI/UX prompts, wireframes and visual concepts'),
('Testing',    'testing',    '🧪', '#82e0aa', 'Unit tests, integration tests and QA automation'),
('Security',   'security',   '🔒', '#e59866', 'Security audits, pen testing and vulnerability checks'),
('Docs',       'docs',       '📚', '#aab7b8', 'Technical writing, API docs and README generation');

-- ============================================================
-- SEED: users (passwords = "Password123!" hashed)
-- ============================================================
INSERT INTO users (username, email, password, role, avatar_color) VALUES
('admin',       'admin@devgenius.io',   '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',     '#ff6b6b'),
('alice_dev',   'alice@devgenius.io',   '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'developer', '#6c63ff'),
('bob_ops',     'bob@devgenius.io',     '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'developer', '#00d4aa'),
('charlie_dev', 'charlie@devgenius.io', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'developer', '#f7dc6f');

-- ============================================================
-- SEED: prompts
-- ============================================================
INSERT INTO prompts (title, content, description, model_target, user_id, category_id) VALUES
(
    'REST API CRUD Generator',
    'You are a senior backend developer. Generate a complete, production-ready REST API for the following entity: [ENTITY_NAME].\n\nRequirements:\n- Use Express.js with TypeScript\n- Implement all CRUD endpoints (GET, POST, PUT, DELETE)\n- Add input validation with Zod\n- Include error handling middleware\n- Add JSDoc comments for each route\n- Follow RESTful naming conventions\n\nEntity fields: [FIELDS]\n\nReturn only the code, no explanations.',
    'Generates a full CRUD REST API with validation and error handling',
    'GPT-4 / Claude 3',
    2, 1
),
(
    'SQL Query Optimizer',
    'Analyze the following SQL query and provide an optimized version:\n\n```sql\n[PASTE_QUERY_HERE]\n```\n\nTable schemas:\n[PASTE_SCHEMAS]\n\nPlease:\n1. Identify performance bottlenecks\n2. Suggest missing indexes\n3. Rewrite using CTEs if beneficial\n4. Explain each optimization made\n5. Estimate performance improvement',
    'Analyzes and optimizes slow SQL queries with explanations',
    'GPT-4',
    3, 4
),
(
    'Docker Compose Stack Generator',
    'Create a production-ready docker-compose.yml for the following stack:\n\nServices needed: [LIST_SERVICES]\nEnvironment: [dev/staging/prod]\nSpecial requirements: [REQUIREMENTS]\n\nInclude:\n- Health checks for all services\n- Proper network isolation\n- Volume mounts for persistence\n- Environment variable templates (.env.example)\n- Resource limits\n- Restart policies\n\nAlso provide a Makefile with common commands.',
    'Generates complete Docker Compose configurations with best practices',
    'Claude 3 Opus',
    3, 3
),
(
    'Facebook Ad Copy A/B Test',
    'You are a performance marketing expert. Create 3 Facebook ad variations for:\n\nProduct: [PRODUCT_NAME]\nTarget audience: [AUDIENCE]\nPain point: [PAIN_POINT]\nKey benefit: [BENEFIT]\nBudget indicator: [PRICE]\n\nFor each variation provide:\n- Headline (max 40 chars)\n- Primary text (max 125 chars)\n- Description (max 25 chars)\n- CTA button text\n- Hook strategy used\n\nFormat as a comparison table.',
    'Creates 3 A/B test ad variations for Facebook campaigns',
    'GPT-4 / Claude 3',
    2, 2
),
(
    'Unit Test Suite Generator',
    'Generate a comprehensive test suite for the following function/class:\n\n```[LANGUAGE]\n[PASTE_CODE]\n```\n\nTesting framework: [JEST/PYTEST/etc]\n\nCover:\n- Happy path scenarios\n- Edge cases (null, empty, boundary values)\n- Error/exception scenarios\n- Integration points (mock external dependencies)\n\nAim for 90%+ code coverage. Use descriptive test names following the pattern: "should [expected behavior] when [condition]".',
    'Generates comprehensive test suites with edge cases and mocks',
    'All Models',
    4, 6
),
(
    'Security Code Review',
    'Perform a thorough security audit of the following code:\n\n```[LANGUAGE]\n[PASTE_CODE]\n```\n\nCheck for (OWASP Top 10):\n- SQL/NoSQL Injection vulnerabilities\n- XSS attack vectors\n- Broken authentication patterns\n- Sensitive data exposure\n- Insecure dependencies\n- Hardcoded credentials\n\nOutput format:\n- Severity: CRITICAL/HIGH/MEDIUM/LOW\n- Line number\n- Vulnerability description\n- Proof of concept\n- Remediation code',
    'OWASP-based security audit with severity ratings and fixes',
    'GPT-4',
    2, 7
),
(
    'README.md Generator',
    'Create a professional README.md for the following project:\n\nProject name: [NAME]\nDescription: [DESCRIPTION]\nTech stack: [STACK]\nMain features: [FEATURES]\n\nInclude these sections:\n- Badges (build status, coverage, license)\n- Demo GIF placeholder\n- Installation steps\n- Configuration (.env variables table)\n- API documentation\n- Contributing guidelines\n- License\n\nUse emojis strategically. Make it GitHub-starred worthy.',
    'Creates professional, badge-rich README files for projects',
    'Claude 3 / GPT-4',
    4, 8
),
(
    'Database Schema Designer',
    'Design a normalized relational database schema for: [APPLICATION_TYPE]\n\nBusiness rules:\n[BUSINESS_RULES]\n\nDeliver:\n1. Entity-Relationship diagram (ASCII art)\n2. CREATE TABLE statements with:\n   - Proper data types\n   - NOT NULL constraints\n   - Foreign keys with ON DELETE actions\n   - Indexes for common queries\n3. Explain normalization decisions (1NF/2NF/3NF)\n4. List potential query patterns and indexes needed',
    'Designs normalized DB schemas with ER diagrams and DDL',
    'GPT-4',
    3, 4
);
