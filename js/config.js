/**
 * AM University Management System - API Configuration
 * Supports Local development (XAMPP / PHP server) and Production (AWS EC2 / Vercel)
 */

const API_CONFIG = {
  get baseUrl() {
    const customUrl = localStorage.getItem('amu_custom_api_url');
    if (customUrl && !customUrl.includes('YOUR_AWS_EC2_IP_OR_DOMAIN')) {
      return customUrl;
    }

    const host = window.location.hostname;
    const protocol = window.location.protocol;

    // 1. Local development (file:// or localhost)
    if (protocol === 'file:' || !host || host === 'localhost' || host === '127.0.0.1') {
      return 'http://localhost:8000/api';
    }

    // 2. Vercel Production: Use relative /api (Proxied seamlessly by Vercel edge rewrites to AWS EC2)
    if (host.includes('vercel.app')) {
      return '/api';
    }

    // 3. Direct AWS EC2 IP fallback
    return 'http://16.179.136.13/api';
  },

  setCustomApiUrl(url) {
    if (!url) {
      localStorage.removeItem('amu_custom_api_url');
    } else {
      localStorage.setItem('amu_custom_api_url', url.replace(/\/+$/, ''));
    }
  }
};
