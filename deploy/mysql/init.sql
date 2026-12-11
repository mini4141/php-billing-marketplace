-- Local stand-in only: one server, two databases (the apps share messages, never tables), one app user.
CREATE DATABASE IF NOT EXISTS marketplace CHARACTER SET utf8mb4;
CREATE DATABASE IF NOT EXISTS billing CHARACTER SET utf8mb4;
GRANT ALL PRIVILEGES ON marketplace.* TO 'app'@'%';
GRANT ALL PRIVILEGES ON billing.* TO 'app'@'%';
