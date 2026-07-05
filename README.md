# LearnLoop – Notes Sharing Portal
> Built with PHP, MySQL, HTML/CSS/JS, Bootstrap 5, Tailwind-compatible

---

## 📁 Project Structure

```
learnloop/
├── index.php                  ← Splash + Login/Signup page
├── auth.php                   ← Handles login, signup, logout
├── teacher_dashboard.php      ← Teacher: upload & manage notes
├── student_dashboard.php      ← Student: browse, search, bookmark, download
├── download.php               ← Serve PDF & track download count
├── learnloop.sql              ← Database schema (import this first)
├── includes/
│   └── config.php             ← DB connection, subjects map, helpers
└── uploads/                   ← PDF files stored here (auto-created)
```

---

## ⚙️ Setup Steps (XAMPP)

### 1. Copy project to XAMPP
Place the entire `learnloop/` folder inside:
```
C:\xampp\htdocs\learnloop\
```

### 2. Create the database
- Open **phpMyAdmin** → `http://localhost/phpmyadmin`
- Create a new database named **`learnloop`**
- Click **Import** → choose `learnloop.sql` → click **Go**

### 3. Configure DB credentials (if needed)
Open `includes/config.php` and update if your MySQL has a password:
```php
define('DB_PASS', 'your_password_here');
```

### 4. Create uploads folder & set permissions
The `uploads/` folder is created automatically on first upload.
On Linux/Mac, ensure it is writable:
```bash
chmod 755 learnloop/uploads
```

### 5. Run the project
Visit: `http://localhost/learnloop/`

---

## 🎓 Departments & Subjects

| Dept  | Subjects |
|-------|---------|
| BBA   | Business Communication, Financial Accounting, Marketing Management, HRM, Business Law, Entrepreneurship, Organisational Behaviour, Business Ethics |
| BCA   | Programming in C, Data Structures, DBMS, Computer Networks, Web Technologies, Software Engineering, Operating Systems, Artificial Intelligence |
| BCOM  | Financial Accounting, Business Economics, Corporate Law, Taxation, Financial Management, Auditing, Cost Accounting, Business Statistics |
| BSC   | Mathematics, Physics, Chemistry, Biology, Statistics, Computer Science, Environmental Science, Biotechnology |
| BA    | English Literature, History, Political Science, Sociology, Psychology, Economics, Philosophy, Geography |

To add/edit subjects, update `DEPT_SUBJECTS` in `includes/config.php`.

---

## 👥 User Roles

| Role    | Can Do |
|---------|--------|
| Teacher | Sign up with any department · Upload PDFs (any dept + semester) · View/delete own notes |
| Student | Sign up with their department & semester · Browse notes filtered to their dept · Filter by semester · Search · Bookmark · Download |

---

## 🔐 Security Notes
- Passwords are hashed using `password_hash()` (bcrypt)
- File uploads are restricted to `.pdf` with MIME-type check
- Students can only download notes from their own department
- All user input is sanitized with `htmlspecialchars()` and prepared statements

---

## 🚀 To Extend Later
- Add an **Admin** role to manage all users & notes
- Add **email verification** on signup
- Add **PDF preview** inline using PDF.js
- Add **AI-powered Q&A** on notes (Ask AI button)
- Add **notification** when teacher uploads new notes
