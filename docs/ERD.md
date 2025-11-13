# Entity Relationship Diagram (ERD)

## Database Schema - Simple Library Web App

```mermaid
erDiagram
    users ||--o{ borrow_requests : "requests/borrows"
    books ||--o{ book_copies : "has copies"
    book_copies ||--o{ borrow_requests : "borrowed via"
    categories ||--o{ books : "categorizes"
    racks ||--o{ books : "stores"
    
    users {
        int id PK
        string name
        string email UK
        string password
        enum role "petugas, pengunjung"
        datetime created_at
        datetime updated_at
    }
    
    books {
        int id PK
        string title
        string author
        string publisher
        int publication_year
        string isbn UK
        text description
        string cover_image
        int category_id FK
        int rack_id FK
        boolean is_available
        datetime created_at
        datetime updated_at
    }
    
    book_copies {
        int id PK
        int book_id FK
        string copy_code UK
        enum status "available, borrowed, lost, damaged"
        enum book_condition "good, fair, poor"
        datetime created_at
        datetime updated_at
    }
    
    borrow_requests {
        int id PK
        int user_id FK
        int book_id FK
        int book_copy_id FK
        datetime request_date
        datetime loan_date
        datetime due_date
        datetime returned_date
        enum status "requested, approved, rejected, returned"
        text notes
        decimal fine_amount
        datetime created_at
        datetime updated_at
    }
    
    categories {
        int id PK
        string name UK
        text description
        datetime created_at
        datetime updated_at
    }
    
    racks {
        int id PK
        string code UK
        string location
        int capacity
        datetime created_at
        datetime updated_at
    }
    
    settings {
        int id PK
        string key UK
        text value
        datetime updated_at
    }
```

## Relationships Explained

### One-to-Many Relationships

1. **users → borrow_requests**
   - One user can have multiple borrow requests
   - Each request belongs to one user

2. **books → book_copies**
   - One book can have multiple physical copies (eksemplar)
   - Each copy belongs to one book

3. **book_copies → borrow_requests**
   - One copy can be borrowed multiple times (over time)
   - Each request is for one specific copy

4. **categories → books**
   - One category can contain multiple books
   - Each book belongs to one category

5. **racks → books**
   - One rack can store multiple books
   - Each book is stored in one rack

## Indexes

```sql
-- Primary Keys (auto-indexed)
id on all tables

-- Foreign Keys
user_id on borrow_requests
book_id on borrow_requests, book_copies
book_copy_id on borrow_requests
category_id on books
rack_id on books

-- Unique Keys
email on users
isbn on books
copy_code on book_copies
name on categories
code on racks
key on settings

-- Performance Indexes
status on borrow_requests
status on book_copies
is_available on books
```

## Cardinality

```
users (1) ←→ (∞) borrow_requests
books (1) ←→ (∞) book_copies
book_copies (1) ←→ (∞) borrow_requests
categories (1) ←→ (∞) books
racks (1) ←→ (∞) books
```

## Data Types

- **id**: INT UNSIGNED AUTO_INCREMENT
- **string**: VARCHAR(255)
- **text**: TEXT
- **datetime**: DATETIME
- **enum**: ENUM('value1', 'value2', ...)
- **boolean**: TINYINT(1)
- **int**: INT UNSIGNED
- **decimal**: DECIMAL(10,2)

## Constraints

### NOT NULL
- All `id` fields
- All `name`/`title` fields
- All `email` fields
- All `*_id` foreign keys
- All `status` fields
- All timestamp fields

### DEFAULT VALUES
- `created_at`: CURRENT_TIMESTAMP
- `updated_at`: CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
- `is_available`: 1 (true)
- `status` fields: First enum value
- `book_condition`: 'good'

### ON DELETE
- **CASCADE**: When book deleted, delete its copies
- **RESTRICT**: Prevent deletion if referenced (users with active loans)
- **SET NULL**: Optional (not used in this schema)
