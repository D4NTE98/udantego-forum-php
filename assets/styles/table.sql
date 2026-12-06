CREATE DATABASE social_app;

USE social_app;

CREATE TABLE forum_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    account_type ENUM('user', 'mod', 'admin') DEFAULT 'user' NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE forum_users ADD COLUMN is_online TINYINT(1) DEFAULT 0;
ALTER TABLE forum_users ADD COLUMN last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP;


CREATE TABLE forum_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT,
    user_id INT NOT NULL,
    subcategory_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subcategory_id) REFERENCES forum_subcategories(id) ON DELETE CASCADE
);

CREATE TABLE forum_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    permissions ENUM('user', 'mod', 'admin') DEFAULT 'user' NOT NULL
);

CREATE TABLE forum_subcategories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    category_id INT NOT NULL,
    FOREIGN KEY (category_id) REFERENCES forum_categories(id) ON DELETE CASCADE
);

ALTER TABLE forum_posts ADD category_id INT NOT NULL;
ALTER TABLE forum_posts ADD FOREIGN KEY (category_id) REFERENCES forum_categories(id);

INSERT INTO forum_categories (name, permissions) VALUES
('General', 'user'),
('Moderators', 'mod'),
('Admin Only', 'admin');


CREATE TABLE forum_chat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES forum_users(id)
);

CREATE TABLE forum_admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO forum_admins (username, password_hash) VALUES 
('D4NTE', SHA2('admin123@', 256));


ALTER TABLE forum_posts
ADD COLUMN parent_post_id INT NULL;

CREATE TABLE `forum_subposts` (
    `id` INT(11) AUTO_INCREMENT PRIMARY KEY,     
    `post_id` INT(11) NOT NULL,                    
    `user_id` INT(11) NOT NULL,                   
    `content` TEXT NOT NULL,                    
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, 
    FOREIGN KEY (`post_id`) REFERENCES `forum_posts`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `forum_users`(`id`) ON DELETE CASCADE   
);

CREATE TABLE forum_reputations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES forum_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES forum_users(id) ON DELETE CASCADE,
    UNIQUE (post_id, user_id, DATE(timestamp)) 
);

CREATE TABLE forum_groups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    permission_level INT NOT NULL,
    users TEXT, -- Lista użytkowników przypisanych do grupy (np. jako JSON lub CSV)
    category ENUM('Administracyjne', 'Serwerowe', 'Forumowe', 'Premium', 'Podstawowe') NOT NULL
);

INSERT INTO forum_groups (name, permission_level, users, category) VALUES
('Administrator', 100, '[]', 'Administracyjne'),
('Moderator', 90, '[]', 'Administracyjne'),
('VIP', 50, '[]', 'Premium'),
('Użytkownik', 10, '[]', 'Podstawowe'),
('Developer', 80, '[]', 'Serwerowe'),
('Support', 70, '[]', 'Forumowe');

CREATE TABLE forum_servers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    owners VARCHAR(255) NOT NULL,
    manager VARCHAR(255) NOT NULL,
    type ENUM('Minecraft', 'CS 1.6', 'CS2') NOT NULL,
    online_players INT DEFAULT 0
);

INSERT INTO forum_servers (ip, name, owners, manager, type) VALUES
('mc.udantego.pl', 'Minecraft Survival', 'D4NTE, PrezeSowa', 'D4NTE', 'Minecraft'),
('cs.udantego.pl', 'CS 1.6 Classic', 'D4NTE', 'PrezeSowa', 'CS 1.6'),
('cs2.udantego.pl', 'CS2 Competitive', 'PrezeSowa', 'D4NTE', 'CS2');

ALTER TABLE `forum_posts`
ADD COLUMN `status` ENUM('active', 'hidden', 'archived', 'trash') NOT NULL DEFAULT 'active' AFTER `content`,
ADD COLUMN `deleted_at` TIMESTAMP NULL DEFAULT NULL AFTER `status`,
ADD COLUMN `hidden_by` VARCHAR(255) NULL AFTER `deleted_at`,
ADD COLUMN `archived_by` VARCHAR(255) NULL AFTER `hidden_by`,
ADD COLUMN `moved_to_trash_by` VARCHAR(255) NULL AFTER `archived_by`,
ADD COLUMN `delete_after_days` INT NULL DEFAULT NULL AFTER `moved_to_trash_by`;

ALTER TABLE `forum_subposts`
ADD COLUMN `status` ENUM('active', 'hidden', 'archived', 'trash') NOT NULL DEFAULT 'active' AFTER `content`,
ADD COLUMN `deleted_at` TIMESTAMP NULL DEFAULT NULL AFTER `status`,
ADD COLUMN `hidden_by` VARCHAR(255) NULL AFTER `deleted_at`,
ADD COLUMN `archived_by` VARCHAR(255) NULL AFTER `hidden_by`,
ADD COLUMN `moved_to_trash_by` VARCHAR(255) NULL AFTER `archived_by`,
ADD COLUMN `delete_after_days` INT NULL DEFAULT NULL AFTER `moved_to_trash_by`;

CREATE TABLE forum_conversations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    creator_id INT NOT NULL,
    initial_recipient_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    FOREIGN KEY (creator_id) REFERENCES forum_users(id) ON DELETE CASCADE,
    FOREIGN KEY (initial_recipient_id) REFERENCES forum_users(id) ON DELETE CASCADE
);

CREATE TABLE forum_conversations_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT NOT NULL,
    user_id INT NOT NULL,
    FOREIGN KEY (conversation_id) REFERENCES forum_conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES forum_users(id) ON DELETE CASCADE
);

CREATE TABLE forum_conversations_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT NOT NULL,
    sender_id INT NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES forum_conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES forum_users(id) ON DELETE CASCADE
);

-- odznaki
CREATE TABLE forum_badges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    icon VARCHAR(255) NOT NULL, -- Ścieżka do ikony odznaki
    criteria ENUM('posts', 'activity', 'membership', 'custom') NOT NULL, -- Kryterium przyznania
    threshold INT DEFAULT NULL, -- Ilość wymagana do uzyskania odznaki (np. 100 postów)
    is_manual BOOLEAN DEFAULT FALSE -- Czy odznaka jest przyznawana ręcznie
);

CREATE TABLE forum_user_badges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    badge_id INT NOT NULL,
    granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    granted_by INT DEFAULT NULL, -- Jeśli przyznane ręcznie, to kto je nadał
    FOREIGN KEY (user_id) REFERENCES forum_users(id) ON DELETE CASCADE,
    FOREIGN KEY (badge_id) REFERENCES forum_badges(id) ON DELETE CASCADE
);

CREATE TABLE forum_profile_views (
    id INT AUTO_INCREMENT PRIMARY KEY,
    viewer_id INT NOT NULL,
    viewed_id INT NOT NULL,
    viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_view (viewer_id, viewed_id),
    FOREIGN KEY (viewer_id) REFERENCES forum_users(id) ON DELETE CASCADE,
    FOREIGN KEY (viewed_id) REFERENCES forum_users(id) ON DELETE CASCADE
);

CREATE TABLE `forum_notifications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL,
    `type` VARCHAR(50) NOT NULL,
    `message` TEXT NOT NULL,
    `url` VARCHAR(255) DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `is_read` TINYINT(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `forum_pms` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `sender` VARCHAR(50) NOT NULL,
  `receiver` VARCHAR(50) NOT NULL,
  `message` TEXT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE forum_reputation_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    from_username VARCHAR(64) NOT NULL,
    to_username VARCHAR(64) NOT NULL,
    post_type ENUM('post', 'subpost') NOT NULL,
    post_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_vote (from_username, post_type, post_id)
);

CREATE TABLE `forum_warnings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `warned_user` VARCHAR(50) NOT NULL,
  `warned_by` VARCHAR(50) NOT NULL,
  `points` INT DEFAULT 1,
  `reason` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE `forum_moderation_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `moderator` VARCHAR(64) NOT NULL,
  `action` TEXT NOT NULL,
  `target_id` INT DEFAULT NULL,
  `target_type` ENUM('post', 'subpost', 'chat', 'user') DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE `forum_helpchat` (
  `id` int(11) NOT NULL,
  `username` varchar(64) NOT NULL,
  `message` text NOT NULL,
  `response` text DEFAULT NULL,
  `status` enum('open','closed') DEFAULT 'open',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE forum_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    event_date DATE NOT NULL,
    icon VARCHAR(100) DEFAULT NULL,
    created_by VARCHAR(64) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE forum_posts ADD attachments TEXT DEFAULT NULL;

CREATE TABLE IF NOT EXISTS forum_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value VARCHAR(255) NOT NULL
);

INSERT INTO forum_settings (setting_key, setting_value) VALUES
('christmas', '0'),
('techpause', '0');

CREATE TABLE `forum_announcements` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `content` TEXT NOT NULL,
  `author` VARCHAR(64) NOT NULL,
  `type` ENUM('info', 'update', 'warning', 'event') NOT NULL DEFAULT 'info',
  `icon` VARCHAR(64) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE forum_subcategories ADD COLUMN parent_id INT DEFAULT NULL;
ALTER TABLE forum_categories ADD `order` INT(11) NOT NULL DEFAULT 0;

INSERT INTO `forum_groups` (`id`, `name`, `permission_level`, `users`, `category`, `style`, `visualName`, `icon`, `icon_animation`, `group_effect_class`) VALUES
(1, 'creator', 100, '[]', 'Administracyjne', 'color:rgb(141, 26, 26); font-weight: bold;', '★ Założyciel Sieci', 'fa-solid fa-crown', 'fa-beat', 'glow-text'),
(2, 'owner', 90, '[]', 'Administracyjne', 'color:rgb(179, 18, 18); font-weight: bold;', '★ Właściciel', 'fa-solid fa-chess-king', 'fa-shake', 'pulse-text'),
(3, 'VIP', 50, '[]', 'Premium', 'color: yellow;', 'VIP', 'fa-solid fa-diamond', 'fa-bounce', 'shine-text'),
(4, 'user', 10, '[]', 'Podstawowe', 'color: gray;', 'Użytkownik', 'fa-solid fa-user', '', ''),
(5, 'Admin CS 1.6', 10, '[]', 'Serwerowe', 'color: gray;', 'Admin CS 1.6', 'fa-solid fa-shield-halved', '', ''),
(6, 'Support', 30, '[]', 'Forumowe', 'color:rgb(140, 90, 30); font-weight: bold;', 'Support', 'fa-solid fa-headset', 'fa-beat-fade', 'glow-text'),
(7, 'admin', 90, '[]', 'Administracyjne', 'color:rgb(243, 24, 24); font-weight: bold;', 'Administrator', 'fa-solid fa-screwdriver-wrench', 'fa-spin', 'glow-text'),
(8, 'mod', 90, '[]', 'Administracyjne', 'color:rgb(58, 201, 118); font-weight: bold;', 'Moderator', 'fa-solid fa-gavel', '', 'pulse-text'),
(9, 'Kobieta', 10, '[],', 'Podstawowe', 'color:rgb(201, 58, 194); font-weight: bold;', '♡ Kobieta', 'fa-solid fa-venus', '', ''),
(10, 'BOT', 30, '[]', 'Forumowe', 'color:rgb(0, 144, 255); font-weight: bold;', '🤖 BOT', 'fa-solid fa-robot', 'fa-spin', 'glow-text'),
(11, 'Zasłużony(a)', 10, '[],', 'Administracyjne', 'color:rgb(222, 117, 177); font-weight: bold;', '❤ Zasłużony(a)', 'fa-solid fa-heart', 'fa-beat', 'shine-text');
