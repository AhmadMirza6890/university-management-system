/**
 * AM University Management System - Frontend API Client
 */

const API = {
  async request(endpoint, options = {}) {
    const url = `${API_CONFIG.baseUrl}/${endpoint.replace(/^\/+/, '')}`;
    const defaultHeaders = {
      'Content-Type': 'application/json',
      'Accept': 'application/json'
    };

    const config = {
      ...options,
      headers: {
        ...defaultHeaders,
        ...(options.headers || {})
      }
    };

    try {
      const response = await fetch(url, config);
      const data = await response.json();
      if (!response.ok) {
        throw new Error(data.message || `HTTP Error ${response.status}`);
      }
      return data;
    } catch (err) {
      console.warn(`API call failed for ${endpoint}:`, err.message);
      throw err;
    }
  },

  // Auth
  async login(email, password) {
    return this.request('auth.php?action=login', {
      method: 'POST',
      body: JSON.stringify({ email, password })
    });
  },

  // Announcements
  async getAnnouncements() {
    return this.request('announcements.php');
  },

  async createAnnouncement(data) {
    return this.request('announcements.php', {
      method: 'POST',
      body: JSON.stringify(data)
    });
  },

  async deleteAnnouncement(id) {
    return this.request(`announcements.php?id=${id}`, {
      method: 'DELETE'
    });
  },

  // Events
  async getEvents() {
    return this.request('events.php');
  },

  async rsvpEvent(eventId, name, email) {
    return this.request('events.php?action=rsvp', {
      method: 'POST',
      body: JSON.stringify({ event_id: eventId, name, email })
    });
  },

  async createEvent(data) {
    return this.request('events.php?action=create', {
      method: 'POST',
      body: JSON.stringify(data)
    });
  },

  // Admissions
  async submitAdmission(formData) {
    return this.request('admissions.php', {
      method: 'POST',
      body: JSON.stringify(formData)
    });
  },

  async trackAdmission(identifier) {
    const param = identifier.includes('-') && identifier.length > 12 ? 'cnic' : 'tracking_id';
    return this.request(`admissions.php?${param}=${encodeURIComponent(identifier)}`);
  },

  async getAllAdmissions() {
    return this.request('admissions.php?all=1');
  },

  async updateAdmissionStatus(id, status, notes = '') {
    return this.request('admissions.php?action=update_status', {
      method: 'POST',
      body: JSON.stringify({ id, status, notes })
    });
  },

  // Contact & Reviews
  async submitContact(formData) {
    return this.request('contact.php', {
      method: 'POST',
      body: JSON.stringify(formData)
    });
  },

  async getReviews(isAdmin = false) {
    return this.request(`contact.php${isAdmin ? '?admin=1' : ''}`);
  },

  // Student Portal
  async getStudentData(userId) {
    return this.request(`student.php?user_id=${userId}`);
  },

  async payFee(voucherId) {
    return this.request('student.php', {
      method: 'POST',
      body: JSON.stringify({ voucher_id: voucherId })
    });
  },

  // Admin Stats
  async getAdminStats() {
    return this.request('admin.php?action=stats');
  }
};
