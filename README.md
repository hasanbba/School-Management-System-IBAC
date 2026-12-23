# SchoolERP — Laravel + Vue SPA (Play → Class 5)

> No hostel/transport. Class Routine only (no class_subject_teacher).

## Run
```
cd backend && php artisan serve --host=127.0.0.1 --port=8002
cd frontend && npm run dev        # 5173
```
Local demo login: admin@school.test / password (local development only)

## Implemented ✅
- Academic Year / Classes (Play,Nursery,1-5) / Sections / Subjects
- Student Registration (photo + guardian) / Teacher CRUD
- Class Routine (class+subject+teacher+day+time)
- Student Attendance / Exam & Marks / Fee Structures & Collection (receipt print) / Accounts Income-Expense / Notices
- Admin Dashboard + Public Website (Home + Notices)

## API
POST /api/login
GET /api/dashboard, /api/students, /api/teachers, /api/routines, /api/attendances, /api/exams, /api/marks, /api/fee-collections, /api/transactions
