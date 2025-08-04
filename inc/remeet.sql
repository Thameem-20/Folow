-- USERS: Admins and Members
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'member') NOT NULL DEFAULT 'member',
    created_by INT DEFAULT NULL, -- NULL for admin, admin's id for members
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- CATEGORIES: Created by Admin
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
);

-- MEETINGS: Belong to a Category
CREATE TABLE meetings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    due_date DATE NOT NULL,
    followup_status ENUM('Upcoming', 'Overdue', 'Completed') DEFAULT 'Upcoming',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- PARTICIPANTS: Users assigned to meetings
CREATE TABLE participants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    meeting_id INT NOT NULL,
    user_id INT NOT NULL,
    whatsapp VARCHAR(20),
    FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ACTION ITEMS: Tasks assigned to users in a meeting
CREATE TABLE action_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    meeting_id INT NOT NULL,
    task VARCHAR(255) NOT NULL,
    assignee_user_id INT NOT NULL,
    status ENUM('Pending', 'Completed') DEFAULT 'Pending',
    FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE CASCADE,
    FOREIGN KEY (assignee_user_id) REFERENCES users(id) ON DELETE CASCADE
);


ALTER TABLE action_items
ADD COLUMN assignee_name VARCHAR(255) DEFAULT NULL AFTER assignee_user_id;

ALTER TABLE action_items
MODIFY COLUMN assignee_user_id INT NULL;

ALTER TABLE action_items
ADD COLUMN assignee_email VARCHAR(255) DEFAULT NULL AFTER assignee_name;

ALTER TABLE action_items
ADD COLUMN due_date DATE DEFAULT NULL AFTER assignee_email;


CREATE TABLE meeting_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    meeting_id INT NOT NULL,
    user_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

ALTER TABLE categories ADD COLUMN type VARCHAR(10) DEFAULT NULL;
ALTER TABLE meetings ADD COLUMN location VARCHAR(10) DEFAULT NULL;
ALTER TABLE meetings ADD COLUMN meeting_no VARCHAR(50) DEFAULT NULL;

ALTER TABLE meetings ADD COLUMN created_by INT DEFAULT NULL;


CREATE TABLE meeting_categories (
    meeting_id INT NOT NULL,
    category_id INT NOT NULL,
    PRIMARY KEY (meeting_id, category_id),
    FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);