#!/usr/bin/env bash
# ==============================================================================
# AM University Management System - Automated AWS EC2 Deployment Script
# Target OS: Ubuntu 22.04 LTS / 24.04 LTS (AWS EC2 Free Tier / Lightsail)
# ==============================================================================

set -e

echo "=========================================================="
echo " Starting AM University Backend Setup on AWS EC2..."
echo "=========================================================="

# 1. Update package lists
sudo apt update -y && sudo apt upgrade -y

# 2. Install Apache web server
sudo apt install -y apache2

# 3. Enable Apache modules for rewrite and headers (required for CORS)
sudo a2enmod rewrite headers ssl

# 4. Install PHP and required extensions
sudo apt install -y php libapache2-mod-php php-mysql php-sqlite3 php-curl php-json php-mbstring php-xml php-zip

# 5. Install MySQL Server
sudo apt install -y mysql-server

# 6. Start and enable services
sudo systemctl enable apache2
sudo systemctl start apache2
sudo systemctl enable mysql
sudo systemctl start mysql

# 7. Create MySQL Database and User
DB_NAME="am_university_db"
DB_USER="amu_user"
DB_PASS="AMU_Secure_Password_2026!"

echo "Configuring MySQL Database..."
sudo mysql -e "CREATE DATABASE IF NOT EXISTS ${DB_NAME} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
sudo mysql -e "CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';"
sudo mysql -e "GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'localhost';"
sudo mysql -e "FLUSH PRIVILEGES;"

# 8. Setup Application Directory
APP_DIR="/var/www/am-university/backend"
sudo mkdir -p ${APP_DIR}

# Copy backend files if running from repo clone
if [ -d "./backend" ]; then
    echo "Copying backend source files to ${APP_DIR}..."
    sudo cp -r ./backend/* ${APP_DIR}/
    sudo chown -R www-data:www-data /var/www/am-university
    sudo chmod -R 755 /var/www/am-university
fi

# 9. Import Database Schema
if [ -f "${APP_DIR}/database/schema.sql" ]; then
    echo "Importing MySQL schema..."
    sudo mysql ${DB_NAME} < "${APP_DIR}/database/schema.sql"
fi

# 10. Configure Apache VirtualHost
cat << 'EOF' | sudo tee /etc/apache2/sites-available/am-university.conf
<VirtualHost *:80>
    ServerAdmin webmaster@localhost
    DocumentRoot /var/www/am-university/backend

    <Directory /var/www/am-university/backend>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted

        # CORS Headers for Vercel
        Header set Access-Control-Allow-Origin "*"
        Header set Access-Control-Allow-Methods "GET, POST, PUT, DELETE, OPTIONS"
        Header set Access-Control-Allow-Headers "Content-Type, Authorization, X-Requested-With"
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/am_university_error.log
    CustomLog ${APACHE_LOG_DIR}/am_university_access.log combined
</VirtualHost>
EOF

# Disable default site, enable new site, and reload Apache
sudo a2dissite 000-default.conf || true
sudo a2ensite am-university.conf
sudo systemctl restart apache2

echo "=========================================================="
echo "✅ AWS EC2 PHP Backend setup is COMPLETE!"
echo "Your API is now live at: http://YOUR_EC2_PUBLIC_IP/api/"
echo "Test endpoint: http://YOUR_EC2_PUBLIC_IP/index.php"
echo "=========================================================="
