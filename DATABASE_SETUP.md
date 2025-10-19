# Backend Database Setup - Phase 1 Complete ✅

## 📊 Database Schema Created

### Tables Created:
1. **users** - User management with RACI roles
2. **contacts** - External contact management (Zalo, Email, Phone)
3. **tasks** - Task management with RACI relationships
4. **password_reset_tokens** - Password reset functionality
5. **failed_jobs** - Failed job tracking
6. **personal_access_tokens** - API token management

---

## 📋 Users Table

```sql
CREATE TABLE users (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    role ENUM('developer', 'mentor', 'client', 'manager') DEFAULT 'developer',
    avatar_url VARCHAR(255) NULLABLE,
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP WITH TIME ZONE,
    updated_at TIMESTAMP WITH TIME ZONE
);
```

**Roles:**
- `developer` - Executes tasks (Responsible)
- `mentor` - Reviews and approves tasks (Accountable)
- `client` - Receives updates (Informed)
- `manager` - Manages team and analytics

---

## 📋 Contacts Table

```sql
CREATE TABLE contacts (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    display_name VARCHAR(150) NOT NULL,
    channel ENUM('zalo', 'email', 'phone', 'other') DEFAULT 'zalo',
    channel_uid VARCHAR(150) NULLABLE,
    note TEXT NULLABLE,
    created_at TIMESTAMP WITH TIME ZONE,
    updated_at TIMESTAMP WITH TIME ZONE
);
```

**Channels:**
- `zalo` - Zalo messaging
- `email` - Email communication
- `phone` - Phone contact
- `other` - Other channels

---

## 📋 Tasks Table

```sql
CREATE TABLE tasks (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT NULLABLE,
    status ENUM('todo', 'doing', 'review', 'approval', 'reopen', 'done') DEFAULT 'todo',
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    
    -- RACI Relationships
    responsible_id BIGINT NULLABLE FOREIGN KEY -> users.id,
    consulted_id BIGINT NULLABLE FOREIGN KEY -> users.id,
    accountable_id BIGINT NULLABLE FOREIGN KEY -> users.id,
    accountable_contact_id BIGINT NULLABLE FOREIGN KEY -> contacts.id,
    
    -- JSON Fields
    informed_user_ids JSON NULLABLE,
    approval_proof JSON NULLABLE,
    attachments JSON NULLABLE,
    
    -- Dates
    start_date DATE NULLABLE,
    due_date DATE NULLABLE,
    completed_at DATE NULLABLE,
    
    -- Status Tracking
    mentor_review_pending BOOLEAN DEFAULT false,
    mentor_comment TEXT NULLABLE,
    client_feedback TEXT NULLABLE,
    
    created_at TIMESTAMP WITH TIME ZONE,
    updated_at TIMESTAMP WITH TIME ZONE
);
```

**Status Workflow:**
```
todo → doing → review → approval → done
         ↓
       reopen
```

**Priority Levels:**
- `low` - Low priority
- `medium` - Medium priority (default)
- `high` - High priority
- `urgent` - Urgent priority

---

## 🔗 RACI Relationships

### Task RACI Model:
- **Responsible** (`responsible_id`) - Developer who does the work
- **Accountable** (`accountable_id`) - Mentor who reviews and approves
- **Consulted** (`consulted_id`) - Mentor for feedback
- **Informed** (`informed_user_ids`) - Clients who receive updates

### Foreign Key Constraints:
- `responsible_id` → `users.id` (ON DELETE SET NULL)
- `consulted_id` → `users.id` (ON DELETE SET NULL)
- `accountable_id` → `users.id` (ON DELETE SET NULL)
- `accountable_contact_id` → `contacts.id` (ON DELETE SET NULL)

---

## 🎯 Eloquent Models Created

### User Model (`app/Models/User.php`)
```php
// Relationships
$user->responsibleTasks()    // Tasks where user is responsible
$user->consultedTasks()      // Tasks where user is consulted
$user->accountableTasks()    // Tasks where user is accountable
$user->informedTasks()       // Tasks where user is informed
```

### Contact Model (`app/Models/Contact.php`)
```php
// Relationships
$contact->accountableTasks() // Tasks where contact is accountable
```

### Task Model (`app/Models/Task.php`)
```php
// Relationships
$task->responsible()         // User who is responsible
$task->consulted()          // User who is consulted
$task->accountable()        // User who is accountable
$task->accountableContact() // Contact who is accountable
```

---

## 🚀 Migration Commands

### Run Migrations:
```bash
php artisan migrate
```

### Rollback Migrations:
```bash
php artisan migrate:rollback
```

### Fresh Migration (Drop & Recreate):
```bash
php artisan migrate:fresh
```

### Check Migration Status:
```bash
php artisan migrate:status
```

---

## 📝 Migration Files

1. **2014_10_12_000000_create_users_table.php**
   - Creates users table with RACI roles

2. **2014_10_12_100000_create_password_reset_tokens_table.php**
   - Laravel default password reset table

3. **2019_08_19_000000_create_failed_jobs_table.php**
   - Laravel default failed jobs table

4. **2019_12_14_000001_create_personal_access_tokens_table.php**
   - Laravel Sanctum API tokens table

5. **2025_10_18_081652_create_core_tables.php**
   - Creates contacts and tasks tables with relationships

---

## ✅ Acceptance Criteria Met

- ✅ Users table created with RACI roles
- ✅ Contacts table created with channel support
- ✅ Tasks table created with RACI relationships
- ✅ Foreign key relationships established
- ✅ JSON fields for flexible data storage
- ✅ Enum types for status and priority
- ✅ Timestamps with timezone support
- ✅ Migration execution successful
- ✅ Rollback support implemented
- ✅ Eloquent models created with relationships

---

## 🔄 Next Steps

### Phase 2: Backend Models
- Create factories for testing
- Create seeders for sample data
- Add model scopes and methods
- Add model events and observers

### Phase 3: Backend API
- Create API controllers
- Create API routes
- Create API resources
- Create API requests/form validation

### Phase 4: Backend Infrastructure
- Setup authentication (Sanctum)
- Setup broadcasting (Echo)
- Setup job queues
- Setup notifications

---

## 📚 Database Connection

**Current Configuration:**
- **Driver**: PostgreSQL
- **Host**: 103.97.126.78
- **Port**: 5432
- **Database**: raci
- **Username**: raci

**Configuration File**: `backend/.env`

---

## 🎉 Status

**Phase 1: Backend Database** ✅ COMPLETE

All core database tables have been created successfully with proper relationships and constraints.

---

**Created**: October 18, 2025  
**Status**: ✅ Ready for Phase 2 (Backend Models)

