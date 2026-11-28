#!/usr/bin/env bash
# ==============================================================================
# AM University Management System - Automated Docker Deployment on AWS EC2
# Sets up Docker, Docker Compose, builds the container, and starts the services
# ==============================================================================

set -e

echo "=========================================================================="
echo " Starting Dockerized Deployment of AM University on AWS EC2..."
echo "=========================================================================="

# 1. Update Ubuntu packages
sudo apt update -y && sudo apt upgrade -y

# 2. Install Docker and Docker Compose
echo "Installing Docker and Docker Compose..."
sudo apt install -y docker.io docker-compose-v2 git

# 3. Start and enable Docker service
sudo systemctl enable docker
sudo systemctl start docker

# Add current user to docker group (so docker commands can run without sudo)
sudo usermod -aG docker $USER || true

# 4. Stop any existing Apache or MySQL that might conflict with Port 80 / 3306
sudo systemctl stop apache2 2>/dev/null || true
sudo systemctl disable apache2 2>/dev/null || true

# 5. Build and Run with Docker Compose
echo "Building and launching Docker containers..."
sudo docker compose down --remove-orphans 2>/dev/null || true
sudo docker compose up -d --build

# 6. Verify running containers
echo "=========================================================================="
echo " Docker Containers Status:"
sudo docker ps
echo "=========================================================================="

echo "✅ Docker deployment completed successfully!"
echo "API is live at: http://$(curl -s ifconfig.me)/index.php"
