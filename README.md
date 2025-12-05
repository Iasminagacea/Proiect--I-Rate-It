# I-Rate-It - Rating & Review Platform

A modern and comprehensive entity management platform (restaurants, shops, services, etc.) with a review system, ratings, and advanced administrative features.

## Project Description

**I-Rate-It** is a web application that allows users to:
- Discover various entities (restaurants, shops, services)
- Post and read detailed reviews
- Give ratings and evaluations
- Manage personal profile
- Import and export data
- Access RSS feeds and other resources

Administrators have access to advanced moderation features, entity and user management.


## Available Pages and Features

### For Unauthenticated Users

#### **Home Page**
- `index.html` / `index.php`
- Displays popular entities list
- Navigation and search options
- Access to authentication page

#### **Authentication & Registration**
- `login.html` / `login.php` - Login for existing users
- `register.html` / `register.php` - Create a new account
- Credential validation and secure registration

#### **Entity Viewing**
- `categories.html` / `categories.php` - Browse entities by categories
- `entity-detail.html` / `entity-detail.php` - Complete entity details
  - Display reviews and ratings
  - Statistics and rating charts
  - Information and contact details
- `top-rated.html` / `top-rated.php` - Top rated entities

#### **Documentation**
- `documentation.html` / `documentation.php` - User guide and tutorials

#### **RSS Viewer**
- `rss-viewer.php` - RSS feed viewer



###  For Authenticated Users

#### **Personal Dashboard**
- `dashboard.html` / `dashboard.php`
- View personal reviews
- Statistics and user activity
- Quick access to main features

#### **User Profile**
- `profile.html` / `profile.php`
- View and edit profile data (username, email)
- Review and rating history
- Account settings options

#### **Review Management**
- `add-review.php` - Post new reviews for entities
- `edit-review.php` - Edit personal reviews
- Rating system (1-5 stars)
- Text and images in reviews
- Language validation and filtering

#### **Entity Management**
- `add-entity.html` / `add-entity.php` - Create new entities
  - Contact and location information
  - Categorization
  - Description and images
- `delete-entity.php` - Delete entities

#### **Data Import & Export**
- `import.html` / `import.php`
  - Import entities from CSV/JSON
  - Import reviews from CSV/JSON
  - Automatic data validation
- `export.php`
  - Export entities and reviews
  - CSV and JSON formats
  - Data filtering

#### **PDF Generator**
- `pdf.php` - Export reviews and data to PDF format

#### **RSS Feed Generator**
- `rss.php` - Generate RSS feed with reviews and entities

#### **Logout**
- `logout.php` - Secure logout

---

### For Administrators

#### **Admin Dashboard (Dashboard Extensions)**
- Access to global statistics
- Platform activity monitoring

#### **Admin Entity Management**
- `backend/api/admin-entities.php`
- View all entities
- Edit and delete entities
- Enable/Disable entities

#### **Admin Review Management**
- `backend/api/admin-reviews.php`
- Monitor suspicious reviews
- Delete inappropriate reviews
- Filter and search in reviews

#### **User Management**
- View all users
- Modify roles (user/admin)
- Account banning
- Account claims

#### **Content Moderation**
- Abusive language filtering (language_filter.php)
- Detect banned words from blacklist (banned_words.json)
- Automatic content validation

---

## API Endpoints

### Authentication
- `POST /backend/api/auth.php?action=login` - Login
- `POST /backend/api/auth.php?action=register` - Register
- `POST /backend/api/auth.php?action=logout` - Logout
- `GET /backend/api/auth.php?action=check` - Check session

### Entities
- `GET /backend/api/entities.php` - Get entities list
- `GET /backend/api/entities.php?id={id}` - Get entity details
- `POST /backend/api/entities.php` - Create new entity
- `PUT /backend/api/entities.php` - Update entity
- `DELETE /backend/api/entities.php?id={id}` - Delete entity

### Reviews
- `GET /backend/api/reviews.php` - Get reviews (with filtering)
- `POST /backend/api/reviews.php` - Create new review
- `PUT /backend/api/reviews.php` - Update review
- `DELETE /backend/api/reviews.php?id={id}` - Delete review

### Profile
- `GET /backend/api/profile.php` - Get profile data
- `PUT /backend/api/profile.php` - Update profile

### Dashboard
- `GET /backend/api/dashboard.php` - Get dashboard statistics

---

## Technologies Used

### **Backend**
- **PHP** 7.x/8.x - Server-side programming language
- **PostgreSQL** - Relational database
- **PDO** - Database abstraction layer
- **REST API** - API architecture

### **Frontend**
- **HTML5** - Markup structure
- **CSS3** - Styling and responsive design
- **JavaScript (ES6+)** - Client-side interactivity
- **AJAX** - Asynchronous communication with server

### **Architecture**
- **MVC Pattern** - Model-View-Controller
  - Models: `EntityModel.php`, `ReviewModel.php`, `UserModel.php`
  - Controllers: `EntityController.php`, `ReviewController.php`, `UserController.php`
  - Views: HTML/PHP templates and CSS
- **RESTful API** - Standardized API architecture

### **Security**
- **Password Hashing** - Use of `password_verify()` and `password_hash()`
- **Session Management** - PHP session management
- **Language Filter** - Abusive language filtering
- **Input Validation** - Data validation and sanitization

### **Advanced Features**
- **Import/Export** - CSV and JSON support
- **PDF Generation** - PDF format export
- **RSS Feeds** - RSS feed generation and viewing
- **Categorization** - Entity organization by categories
- **Statistics** - Analysis and aggregates (average rating, distribution, etc.)
- **Multi-language Support** - Language filtering and detection

---

## Project Structure

```
I-Rate-It/
├── frontend/                      # User interface
│   ├── index.html/php            # Home page
│   ├── login.html/php            # Authentication
│   ├── register.html/php         # Registration
│   ├── dashboard.html/php        # User dashboard
│   ├── profile.html/php          # User profile
│   ├── categories.html/php       # Entity categories
│   ├── entity-detail.html/php    # Entity details
│   ├── top-rated.html/php        # Top entities
│   ├── add-entity.html/php       # Add entity
│   ├── edit-review.php           # Edit review
│   ├── import.html/php           # Import data
│   ├── export.php                # Export data
│   ├── pdf.php                   # PDF generator
│   ├── rss.php                   # RSS generator
│   ├── rss-viewer.php            # RSS viewer
│   ├── documentation.html/php    # Documentation
│   ├── logout.php                # Logout
│   ├── ajax.js                   # AJAX functions
│   ├── auth.js                   # Authentication logic
│   ├── script.js                 # Global scripts
│   └── styles/                   # CSS stylesheets
│       ├── styles.css            # Global styles
│       ├── dashboard.css         # Dashboard styling
│       ├── profile.css           # Profile styling
│       ├── reviews.css           # Reviews styling
│       └── ... (other styles)
│
├── backend/                       # Server logic
│   ├── index.php                 # Entry point
│   ├── router.php                # Request routing
│   │
│   ├── api/                      # REST API endpoints
│   │   ├── auth.php              # Authentication
│   │   ├── entities.php          # Entities CRUD
│   │   ├── reviews.php           # Reviews CRUD
│   │   ├── profile.php           # User profile
│   │   ├── dashboard.php         # Dashboard data
│   │   ├── header.php            # HTTP headers
│   │   ├── admin-entities.php    # Admin entities
│   │   └── admin-reviews.php     # Admin reviews
│   │
│   ├── config/                   # Configuration
│   │   ├── config.php            # DB connection
│   │   └── db_setup.php          # Initial DB setup
│   │
│   ├── controller/               # Controllers
│   │   ├── EntityController.php
│   │   ├── ReviewController.php
│   │   └── UserController.php
│   │
│   ├── model/                    # Models
│   │   ├── EntityModel.php
│   │   ├── ReviewModel.php
│   │   ├── UserModel.php
│   │   ├── language_filter.php   # Language filtering
│   │   ├── user_setup.php        # User setup
│   │   ├── banned_words.json     # Banned words
│   │   └── language_filter.php
│   │
│   ├── templates/                # Import/export templates
│   │   ├── entities_template.csv
│   │   ├── entities_template.json
│   │   ├── reviews_template.csv
│   │   └── reviews_template.json
│   │
│   └── view/                     # Common HTML components
│       ├── header.php
│       └── footer.php
│
└── README.md                      # This file
```

---

## How to Use

### For Users

1. **Register** - Create new account from registration page
2. **Login** - Use your credentials to login
3. **Explore** - Browse categories and available entities
4. **Post Reviews** - Add ratings and comments
5. **Manage Profile** - View and edit your account data

### For Administrators

1. **Admin Login** - Use an account with administrator role
2. **Admin Dashboard** - Access the control panel
3. **Moderation** - Manage entities, reviews and users
4. **Import/Export** - Bulk upload or download data

---

## Security

- Passwords hashed with secure algorithms
- Protected sessions
- Input validation on server and client
- Abusive language filtering
- Role-based access controls (user/admin)
- CORS headers configured
