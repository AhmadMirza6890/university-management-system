/**
 * AM University Management System - API Configuration
 * Supports Local development (XAMPP / PHP server) and Production (AWS EC2 / Elastic Beanstalk / Lightsail)
 */

const API_CONFIG = {
  // Automatically choose API endpoint based on environment
  get baseUrl() {
    const customUrl = localStorage.getItem('amu_custom_api_url');
    // If a valid custom URL exists (and not the placeholder)
    if (customUrl && !customUrl.includes('YOUR_AWS_EC2_IP_OR_DOMAIN')) {
      return customUrl;
    }

    const host = window.location.hostname;
    const protocol = window.location.protocol;

    // 1. Local environment: opened via file:// (double click) or localhost/127.0.0.1
    if (protocol === 'file:' || !host || host === 'localhost' || host === '127.0.0.1') {
      return 'http://localhost:8000/api';
    }

    // 2. Production (when deployed to Vercel or live web server)
    // Replace this string with your live AWS EC2 Public IP or API domain
    return 'http://YOUR_AWS_EC2_IP_OR_DOMAIN/api';
  },

  setCustomApiUrl(url) {
    if (!url) {
      localStorage.removeItem('amu_custom_api_url');
    } else {
      localStorage.setItem('amu_custom_api_url', url.replace(/\/+$/, ''));
    }
  }
};
