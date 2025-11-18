# Wemotions Backend

A production-grade RESTful backend API for the Wemotions project, built using PHP 8+ with the Symfony framework.  
This backend provides robust user authentication, role-based access control, and is optimized for large uploads and high concurrency.

---

## 🚀 Features

- User registration and authentication (JWT)
- Role-based access control (User, Creator, Admin)
- Secure password handling (bcrypt/argon2)
- RESTful API architecture
- Built-in error handling and validation
- Database support via Doctrine ORM (PostgreSQL)
- Optimized for 5,000+ concurrent users and fast API/database responses

---

## 📂 Project Structure

src/
├── Controller/ # REST API Controllers
├── Entity/ # Doctrine Entities (User, etc.)
├── Repository/ # Custom Database Repositories
├── Service/ # Business Logic (RBAC, etc.)
config/
├── packages/ # Symfony/Doctrine/JWT configs
migrations/ # DB version control
public/ # Public web root (for assets)

text

---

## 🔑 API Endpoints

| Method | Endpoint                | Auth | Description                |
|--------|-------------------------|------|----------------------------|
| POST   | `/api/auth/register`    | No   | Register new user          |
| POST   | `/api/auth/login`       | No   | Obtain JWT token           |
| GET    | `/api/auth/verify`      | Yes  | Verify/login check via JWT |
| POST   | `/api/auth/logout`      | Yes  | Logout (client-side JWT)   |

---

## ⚙️ Getting Started

1. **Clone the repository:**
git clone https://github.com/SRohitha11/wemotions-backend.git
cd wemotions-backend

text

2. **Install dependencies:**
composer install

text

3. **Environment setup:**
- Copy `.env` or create it based on `.env.example`.
- Configure your database settings for PostgreSQL.

4. **Database setup:**
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate

text

5. **Run development server:**
symfony server:start

text
_or_
php -S 127.0.0.1:8000 -t public

text

---

## 🧪 How to Test

Use [Postman](https://www.postman.com/) or [curl](https://curl.se/) for API requests, e.g.:

**Register:**
POST /api/auth/register
{
"email": "user@example.com",
"password": "password123"
}

text

**Login:**
POST /api/auth/login
{
"email": "user@example.com",
"password": "password123"
}

text

**Verify Token (with Bearer token):**
GET /api/auth/verify
Authorization: Bearer <your-jwt>

text

---

## 🛡️ Security

- Password hashing using best-practice algorithms
- JWT authentication for stateless APIs
- Access control via Symfony security and custom services

---

## 🛠️ Tech Stack

- PHP 8+
- Symfony 6/7
- Doctrine ORM (PostgreSQL)
- LexikJWTAuthenticationBundle and/or firebase/php-jwt for JWT
- Composer for dependency management

---

## 👤 Author

**SRohitha11**  
_Replace this section with your full name, LinkedIn, or email if desired._

---

## 📄 License

This project is MIT licensed. See [LICENSE](LICENSE) for details.

---

## 🌟

If you found this helpful or learned something, give the repo a star!
