# 🚀 Deployment & Operations Guide - AM University Management System

Yeh guide aapko step-by-step batayegi ke:
1. **Local Machine par Backend aur Frontend kaise chalana hai.**
2. **Frontend ko Vercel par kaise deploy karna hai.**
3. **PHP Backend ko AWS (EC2 / Lightsail) par kaise deploy karna hai.**
4. **Vercel Frontend aur AWS Backend ko aapas mein kaise connect karna hai.**

---

## 📁 1. Project Structure Overview

```text
university management system/
│
├── 🌐 FRONTEND (Vercel Ready)
│   ├── index.html            -> Home page (Dynamic announcements & live counters)
│   ├── admissions.html       -> Online admission application form + Status tracker
│   ├── portal-login.html     -> Unified Portal Login (Student & Admin)
│   ├── student-portal.html   -> Complete student dashboard (Attendance, GPA, Fee vouchers)
│   ├── admin-portal.html     -> Admin dashboard (Approve/Reject admissions, circulars, feedback)
│   ├── events.html           -> Upcoming & past events + Interactive RSVP registration
│   ├── contact.html          -> Contact form + Dynamic student reviews/testimonials
│   ├── about.html, modules.html, departments.html, gallery.html, sitemap.html
│   ├── style.css             -> Responsive institutional CSS styles
│   ├── js/
│   │   ├── config.js         -> API Base URL configuration (Local / AWS switch)
│   │   └── api.js            -> Clean fetch API client
│   └── vercel.json           -> Vercel deployment configuration
│
└── ⚙️ BACKEND (AWS Ready - PHP 8+)
    ├── config/
    │   ├── cors.php          -> Cross-Origin Resource Sharing handler for Vercel
    │   └── database.php      -> PDO Connection (MySQL with auto SQLite fallback & migrations)
    ├── database/
    │   └── schema.sql        -> Production MySQL database schema
    ├── api/
    │   ├── auth.php          -> Student & Admin login authentication
    │   ├── admissions.php    -> Online application submission, tracking & admin decisions
    │   ├── contact.php       -> Reviews submission & moderation
    │   ├── announcements.php -> Home notices API
    │   ├── events.php        -> Campus events & RSVP counter
    │   ├── student.php       -> Student courses, attendance %, GPA & fee vouchers
    │   └── admin.php         -> Admin KPI analytics
    ├── index.php             -> API Health check & endpoint directory
    └── aws-setup/
        ├── deploy-aws.sh     -> 1-Click automated bash deployment script for Ubuntu EC2
        ├── apache-vhost.conf -> Apache VirtualHost config with CORS
        └── nginx-vhost.conf  -> Nginx server block config
```

---

## 💻 2. Local Testing (Apne Computer Par Run Karna)

Aapke computer par PHP (XAMPP) pehle se installed hai!

### Step 1: Backend Server Start Karein
Sirf folder mein maujood **`run-local.bat`** file par double-click karein:
- Ya terminal mein yeh command chalayein:
  ```powershell
  & "C:\xampp\php\php.exe" -S localhost:8000 -t backend
  ```
- Backend API live ho jayegi: `http://localhost:8000/index.php`

### Step 2: Website Open Karein
- Kisi bhi browser mein `index.html` open karein!
- Ya **Portal Login** par jayein: `portal-login.html`

### 🔑 Demo Accounts (Already Seeded):
| Role | Email | Password | Features Access |
|---|---|---|---|
| **Student (Ahmad Riaz)** | `inft231101090@amuniversity.edu.pk` | `student123` | Courses, Attendance %, Fee Voucher, Pay Online |
| **Student (Rana Asad)** | `inft231101101@amuniversity.edu.pk` | `student123` | Courses, Attendance %, Fee Voucher |
| **Administrator** | `admin@amuniversity.edu.pk` | `admin123` | Approve/Reject admissions, Post circulars, View reviews |

---

## ☁️ 3. AWS par PHP Backend Deploy Karna

Aap AWS par **EC2 (Ubuntu Free Tier)** ya **AWS Lightsail ($3.50/mo)** use kar sakte hain:

### Step 1: AWS EC2 Instance Launch Karein
1. [AWS Console](https://console.aws.amazon.com/) mein login karein.
2. **EC2** par jayein aur **Launch Instance** par click karein.
3. Settings select karein:
   - **OS:** Ubuntu 22.04 LTS ya 24.04 LTS
   - **Instance Type:** `t2.micro` ya `t3.micro` (Free tier eligible)
   - **Key Pair:** Apni `.pem` key create ya select karein (e.g. `amu-key.pem`).
4. **Network Settings (Security Group):**
   - Inbound Rules mein yeh 3 ports allow karein:
     - `SSH (Port 22)` - Anywhere / My IP
     - `HTTP (Port 80)` - Anywhere (0.0.0.0/0)
     - `HTTPS (Port 443)` - Anywhere (0.0.0.0/0)
5. **Launch Instance** par click karein.

### Step 2: EC2 Instance mein SSH Login Karein
Terminal ya PowerShell se connect karein:
```bash
ssh -i "amu-key.pem" ubuntu@<YOUR-EC2-PUBLIC-IP>
```

### Step 3: Backend Upload Karein aur Auto-Deploy Run Karein
Aap apna code GitHub se clone kar sakte hain ya SCP se upload kar sakte hain:
```bash
# Repo clone karein:
git clone https://github.com/YOUR_USERNAME/university-management-system.git
cd university-management-system

# Script ko executable banayein aur run karein:
chmod +x backend/aws-setup/deploy-aws.sh
./backend/aws-setup/deploy-aws.sh
```

`deploy-aws.sh` script automatically:
- Apache, PHP 8.x, MySQL install karega.
- Database create karke `schema.sql` import karega.
- CORS headers configure karega taakay Vercel frontend bina kisi issue ke connect ho sakay!
- Apache server restart kar dega.

### Step 4: Backend Test Karein
Browser mein apna EC2 Public IP kholein:
`http://<YOUR-EC2-PUBLIC-IP>/index.php`

Agar JSON output dikhe (`status: "online"`), to aapka AWS PHP backend kamyabi se live hai! 🎉

---

## 🔺 4. Vercel par Frontend Deploy Karna

Vercel static HTML/JS websites ke liye fastest aur bilkul free hosting platform hai:

### Option A: GitHub ke Zariye (Recommended & Automatic)
1. Apne project ko GitHub repository par push karein:
   ```bash
   git init
   git add .
   git commit -m "Full stack university management system"
   git branch -M main
   git remote add origin https://github.com/YOUR_USERNAME/university-management-system.git
   git push -u origin main
   ```
2. [Vercel.com](https://vercel.com) par jayein aur GitHub se login karein.
3. **"Add New..."** -> **"Project"** par click karein.
4. Apni repository select karein (`university-management-system`).
5. **Root Directory:** `./` (default rehne dein).
6. **Deploy** button dabayein!
7. 30 seconds ke andar aapki website live ho jayegi (e.g. `https://am-university.vercel.app`).

### Option B: Vercel CLI ke Zariye
Agar aapke paas Node.js installed hai:
```bash
npm i -g vercel
vercel login
vercel --prod
```

---

## 🔗 5. Vercel Frontend ko AWS Backend se Connect Karna

1. `js/config.js` file open karein.
2. Line 18 par apna AWS EC2 Public IP ya domain paste karein:
   ```javascript
   // js/config.js
   return 'http://YOUR_AWS_EC2_PUBLIC_IP/api';
   // Example: return 'http://13.233.120.45/api';
   ```
3. Change commit karke push karein. Vercel khud ba khud 10 seconds mein update ho jayega!

**Alternative (Direct Browser Settings):**
Agar aap code edit kiye baghair test karna chahein, to website ke `portal-login.html` page par neeche **"⚙️ Backend API Endpoint Settings"** ka option maujood hai jahan aap apna AWS URL paste karke "Save URL" daba sakte hain!

---

## 🛡️ 6. (Optional) Free SSL / HTTPS lagana

Vercel frontend par HTTPS pehle se hota hai. Agar aap chahein ke AWS backend par bhi free HTTPS ho:
1. Apne domain ka subdomain banayein (e.g. `api.amuniversity.edu.pk`) aur DNS mein EC2 ka Public IP point karein.
2. EC2 terminal par Certbot chalayein:
   ```bash
   sudo apt install -y certbot python3-certbot-apache
   sudo certbot --apache -d api.yourdomain.com
   ```
3. Ab aapka backend `https://api.yourdomain.com/api` ban jayega!
