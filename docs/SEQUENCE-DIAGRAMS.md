# Sequence Diagrams

## 1. User Login Sequence

```mermaid
sequenceDiagram
    actor User
    participant Browser
    participant LoginPage
    participant AuthService
    participant Database
    participant Session
    participant Dashboard
    
    User->>Browser: Open website
    Browser->>LoginPage: GET /login.php
    LoginPage-->>Browser: Display login form
    
    User->>Browser: Enter credentials & submit
    Browser->>LoginPage: POST /login.php
    LoginPage->>AuthService: validate_credentials(email, password)
    
    AuthService->>Database: SELECT * FROM users WHERE email = ?
    Database-->>AuthService: User data
    
    AuthService->>AuthService: password_verify(input, hash)
    
    alt Password Valid
        AuthService->>Session: session_regenerate_id()
        Session-->>AuthService: New session ID
        AuthService->>Session: Set user data in $_SESSION
        AuthService->>Database: UPDATE last_login
        AuthService-->>LoginPage: Success + redirect URL
        
        LoginPage->>Dashboard: Redirect based on role
        Dashboard-->>Browser: Display dashboard
        Browser-->>User: Show logged in page
    else Password Invalid
        AuthService-->>LoginPage: Error message
        LoginPage-->>Browser: Show error
        Browser-->>User: Display error
    end
```

## 2. Book Request Sequence (Pengunjung)

```mermaid
sequenceDiagram
    actor Pengunjung
    participant Browser
    participant CatalogPage
    participant LoanService
    participant BookRepo
    participant LoanRepo
    participant Database
    
    Pengunjung->>Browser: Browse catalog
    Browser->>CatalogPage: GET /catalog.php
    CatalogPage->>BookRepo: fetch_available_books()
    BookRepo->>Database: SELECT books with available copies
    Database-->>BookRepo: Books data
    BookRepo-->>CatalogPage: Books array
    CatalogPage-->>Browser: Render book cards
    
    Pengunjung->>Browser: Click "Pinjam" on book
    Browser->>CatalogPage: POST /catalog.php (request_book)
    
    CatalogPage->>LoanService: create_loan_request(user_id, book_id)
    
    LoanService->>BookRepo: check_book_availability(book_id)
    BookRepo->>Database: Check available copies
    Database-->>BookRepo: Copy data
    BookRepo-->>LoanService: Available copy ID
    
    LoanService->>LoanRepo: check_existing_request(user_id, book_id)
    LoanRepo->>Database: Check pending/active requests
    Database-->>LoanRepo: Request count
    LoanRepo-->>LoanService: 0 (no existing)
    
    LoanService->>Database: BEGIN TRANSACTION
    LoanService->>LoanRepo: create_request(data)
    LoanRepo->>Database: INSERT INTO borrow_requests
    Database-->>LoanRepo: Request ID
    LoanService->>Database: COMMIT
    
    LoanService-->>CatalogPage: Success message
    CatalogPage-->>Browser: Redirect to history
    Browser->>Pengunjung: Show success notification
```

## 3. Approve Request Sequence (Petugas)

```mermaid
sequenceDiagram
    actor Petugas
    participant Browser
    participant LoanManagement
    participant LoanService
    participant LoanRepo
    participant CopyRepo
    participant Database
    
    Petugas->>Browser: Open loan management
    Browser->>LoanManagement: GET /kelola_peminjaman.php
    LoanManagement->>LoanService: get_all_requests()
    LoanService->>LoanRepo: fetch_requests_with_details()
    LoanRepo->>Database: SELECT with JOINs
    Database-->>LoanRepo: Requests data
    LoanRepo-->>LoanService: Requests array
    LoanService-->>LoanManagement: Processed data
    LoanManagement-->>Browser: Render table
    
    Petugas->>Browser: Click "Setujui" on request
    Browser->>Browser: Open approve modal
    Petugas->>Browser: Confirm approve
    Browser->>LoanManagement: POST (approve_request)
    
    LoanManagement->>LoanService: approve_request(request_id, loan_days)
    
    LoanService->>LoanRepo: get_request(request_id)
    LoanRepo->>Database: SELECT request
    Database-->>LoanRepo: Request data
    LoanRepo-->>LoanService: Request object
    
    LoanService->>LoanService: Calculate due_date (NOW + 7 days)
    
    LoanService->>Database: BEGIN TRANSACTION
    
    LoanService->>LoanRepo: update_request_status(id, 'approved', dates)
    LoanRepo->>Database: UPDATE borrow_requests
    Database-->>LoanRepo: Rows affected: 1
    
    LoanService->>CopyRepo: update_copy_status(copy_id, 'borrowed')
    CopyRepo->>Database: UPDATE book_copies
    Database-->>CopyRepo: Rows affected: 1
    
    LoanService->>Database: COMMIT
    
    LoanService-->>LoanManagement: Success
    LoanManagement-->>Browser: Refresh page
    Browser->>Petugas: Show success notification
```

## 4. Return Book with Fine Sequence

```mermaid
sequenceDiagram
    actor Petugas
    participant Browser
    participant LoanManagement
    participant LoanService
    participant LoanRepo
    participant CopyRepo
    participant Database
    
    Petugas->>Browser: Click "Kembalikan" on active loan
    Browser->>Browser: Open return modal
    Browser->>Browser: Calculate overdue & fine
    
    Note over Browser: overdue_days = DATEDIFF(NOW, due_date)<br/>fine = overdue_days × Rp 1.000
    
    Browser-->>Petugas: Show calculated fine
    Petugas->>Browser: Confirm return
    Browser->>LoanManagement: POST (return_book)
    
    LoanManagement->>LoanService: process_return(request_id, fine_amount)
    
    LoanService->>LoanRepo: get_request(request_id)
    LoanRepo->>Database: SELECT request
    Database-->>LoanRepo: Request data
    LoanRepo-->>LoanService: Request object
    
    LoanService->>LoanService: Validate fine calculation
    
    LoanService->>Database: BEGIN TRANSACTION
    
    LoanService->>LoanRepo: update_return(id, fine, returned_date)
    LoanRepo->>Database: UPDATE borrow_requests<br/>SET status='returned',<br/>returned_date=NOW,<br/>fine_amount=?
    Database-->>LoanRepo: Success
    
    LoanService->>CopyRepo: update_copy_status(copy_id, 'available')
    CopyRepo->>Database: UPDATE book_copies<br/>SET status='available'
    Database-->>CopyRepo: Success
    
    LoanService->>Database: COMMIT
    
    alt Fine > 0
        LoanService->>LoanService: Log fine transaction
        Note over LoanService: Fine recorded for user
    end
    
    LoanService-->>LoanManagement: Success + fine details
    LoanManagement-->>Browser: Refresh page
    Browser->>Petugas: Show success with fine info
```

## 5. Book Management (CRUD) Sequence

```mermaid
sequenceDiagram
    actor Petugas
    participant Browser
    participant BookPage
    participant BookService
    participant BookRepo
    participant FileSystem
    participant Database
    
    Note over Petugas,Database: CREATE Operation
    
    Petugas->>Browser: Fill add book form + upload cover
    Browser->>BookPage: POST (add_book)
    
    BookPage->>BookPage: Validate CSRF token
    BookPage->>BookPage: Validate file upload
    
    BookPage->>FileSystem: Validate image type & size
    FileSystem-->>BookPage: Valid
    
    BookPage->>FileSystem: Generate unique filename
    FileSystem-->>BookPage: filename.jpg
    
    BookPage->>FileSystem: move_uploaded_file()
    FileSystem-->>BookPage: Success
    
    BookPage->>BookService: create_book(data, cover_path)
    BookService->>BookRepo: insert_book(data)
    BookRepo->>Database: INSERT INTO books
    Database-->>BookRepo: Book ID
    BookRepo-->>BookService: Book object
    BookService-->>BookPage: Success
    
    BookPage-->>Browser: Redirect with success
    Browser->>Petugas: Show success notification
    
    Note over Petugas,Database: UPDATE Operation
    
    Petugas->>Browser: Click edit, modify form
    Browser->>BookPage: POST (edit_book)
    
    BookPage->>BookService: update_book(id, data)
    BookService->>BookRepo: get_book(id)
    BookRepo->>Database: SELECT * FROM books WHERE id=?
    Database-->>BookRepo: Existing book data
    
    alt Cover changed
        BookService->>FileSystem: Delete old cover
        FileSystem-->>BookService: Deleted
        BookService->>FileSystem: Upload new cover
        FileSystem-->>BookService: New path
    end
    
    BookService->>BookRepo: update_book(id, new_data)
    BookRepo->>Database: UPDATE books SET ... WHERE id=?
    Database-->>BookRepo: Success
    BookRepo-->>BookService: Updated book
    BookService-->>BookPage: Success
    
    BookPage-->>Browser: Redirect with success
    Browser->>Petugas: Show success notification
    
    Note over Petugas,Database: DELETE Operation
    
    Petugas->>Browser: Click delete + confirm
    Browser->>BookPage: POST (delete_book)
    
    BookPage->>BookService: delete_book(id)
    BookService->>BookRepo: check_active_loans(book_id)
    BookRepo->>Database: SELECT COUNT(*) FROM borrow_requests<br/>WHERE book_id=? AND status='approved'
    Database-->>BookRepo: 0 (no active loans)
    
    BookService->>Database: BEGIN TRANSACTION
    BookService->>BookRepo: delete_copies(book_id)
    BookRepo->>Database: DELETE FROM book_copies
    BookService->>BookRepo: delete_book(book_id)
    BookRepo->>Database: DELETE FROM books
    BookService->>FileSystem: Delete cover image
    BookService->>Database: COMMIT
    
    BookService-->>BookPage: Success
    BookPage-->>Browser: Redirect with success
    Browser->>Petugas: Show success notification
```

## 6. User Management Sequence

```mermaid
sequenceDiagram
    actor Admin as Petugas (Admin)
    participant Browser
    participant UsersPage
    participant UserService
    participant UserRepo
    participant Database
    
    Note over Admin,Database: View Users
    
    Admin->>Browser: Open users page
    Browser->>UsersPage: GET /users.php
    UsersPage->>UserService: get_all_users()
    UserService->>UserRepo: fetch_users()
    UserRepo->>Database: SELECT * FROM users
    Database-->>UserRepo: Users data
    UserRepo-->>UserService: Users array
    UserService-->>UsersPage: Processed data
    UsersPage-->>Browser: Render user table
    
    Note over Admin,Database: Edit Role
    
    Admin->>Browser: Click edit on user
    Browser->>Browser: Open edit modal
    Admin->>Browser: Select new role + submit
    Browser->>UsersPage: POST (update_role)
    
    UsersPage->>UsersPage: Validate CSRF
    UsersPage->>UserService: update_user_role(user_id, new_role)
    
    UserService->>UserRepo: get_user(user_id)
    UserRepo->>Database: SELECT * FROM users WHERE id=?
    Database-->>UserRepo: User data
    UserRepo-->>UserService: User object
    
    UserService->>UserService: Validate role value
    
    UserService->>UserRepo: update_role(user_id, role)
    UserRepo->>Database: UPDATE users SET role=? WHERE id=?
    Database-->>UserRepo: Success
    UserRepo-->>UserService: Updated user
    
    UserService-->>UsersPage: Success
    UsersPage-->>Browser: Refresh page
    Browser->>Admin: Show success notification
    
    Note over Admin,Database: Delete User
    
    Admin->>Browser: Click delete + confirm
    Browser->>UsersPage: POST (delete_user)
    
    UsersPage->>UserService: delete_user(user_id)
    
    UserService->>UserRepo: check_active_loans(user_id)
    UserRepo->>Database: SELECT COUNT(*) FROM borrow_requests<br/>WHERE user_id=? AND status='approved'
    Database-->>UserRepo: Loan count
    
    alt Has active loans
        UserService-->>UsersPage: Error: Cannot delete
        UsersPage-->>Browser: Show error
        Browser->>Admin: Display error message
    else No active loans
        UserService->>Database: BEGIN TRANSACTION
        UserService->>UserRepo: soft_delete_user(user_id)
        UserRepo->>Database: UPDATE users SET deleted_at=NOW()<br/>WHERE id=?
        UserService->>Database: COMMIT
        UserService-->>UsersPage: Success
        UsersPage-->>Browser: Refresh page
        Browser->>Admin: Show success notification
    end
```

## 7. Search & Filter Sequence

```mermaid
sequenceDiagram
    actor User
    participant Browser
    participant CatalogPage
    participant BookService
    participant BookRepo
    participant Database
    
    User->>Browser: Open catalog
    Browser->>CatalogPage: GET /catalog.php
    CatalogPage->>BookService: get_books(filters)
    BookService->>BookRepo: fetch_books(null)
    BookRepo->>Database: SELECT * FROM books<br/>JOIN categories<br/>WHERE is_available=1
    Database-->>BookRepo: All available books
    BookRepo-->>BookService: Books array
    BookService-->>CatalogPage: Books data
    CatalogPage-->>Browser: Render all books
    
    Note over User,Database: Apply Search
    
    User->>Browser: Type search keyword
    Browser->>CatalogPage: GET /catalog.php?search=keyword
    CatalogPage->>BookService: get_books({search: 'keyword'})
    BookService->>BookRepo: fetch_books({search: 'keyword'})
    BookRepo->>Database: SELECT * FROM books<br/>WHERE (title LIKE ? OR author LIKE ?)<br/>AND is_available=1
    Database-->>BookRepo: Filtered books
    BookRepo-->>BookService: Books array
    BookService-->>CatalogPage: Filtered data
    CatalogPage-->>Browser: Render filtered books
    
    Note over User,Database: Apply Category Filter
    
    User->>Browser: Select category
    Browser->>CatalogPage: GET /catalog.php?category=X
    CatalogPage->>BookService: get_books({category: X})
    BookService->>BookRepo: fetch_books({category: X})
    BookRepo->>Database: SELECT * FROM books<br/>WHERE category_id=?<br/>AND is_available=1
    Database-->>BookRepo: Category books
    BookRepo-->>BookService: Books array
    BookService-->>CatalogPage: Filtered data
    CatalogPage-->>Browser: Render category books
    
    Note over User,Database: Combined Filters
    
    User->>Browser: Apply multiple filters
    Browser->>CatalogPage: GET /catalog.php?search=X&category=Y
    CatalogPage->>BookService: get_books({search: X, category: Y})
    BookService->>BookRepo: fetch_books(filters)
    BookRepo->>Database: SELECT * FROM books<br/>WHERE (title LIKE ? OR author LIKE ?)<br/>AND category_id=?<br/>AND is_available=1
    Database-->>BookRepo: Filtered results
    BookRepo-->>BookService: Books array
    BookService-->>CatalogPage: Final data
    CatalogPage-->>Browser: Render results
    Browser->>User: Display filtered books
```

## 8. Real-time Statistics Update Sequence

```mermaid
sequenceDiagram
    actor Petugas
    participant Browser
    participant Dashboard
    participant ReportService
    participant LoanRepo
    participant BookRepo
    participant Database
    
    Petugas->>Browser: Open dashboard
    Browser->>Dashboard: GET /dashboard_petugas.php
    
    Dashboard->>ReportService: get_library_summary()
    
    par Parallel Statistics Queries
        ReportService->>LoanRepo: count_pending_requests()
        LoanRepo->>Database: SELECT COUNT(*) WHERE status='requested'
        Database-->>LoanRepo: Pending count
        LoanRepo-->>ReportService: 5
        
        ReportService->>LoanRepo: count_active_loans()
        LoanRepo->>Database: SELECT COUNT(*) WHERE status='approved'
        Database-->>LoanRepo: Active count
        LoanRepo-->>ReportService: 12
        
        ReportService->>LoanRepo: count_overdue_loans()
        LoanRepo->>Database: SELECT COUNT(*) WHERE due_date < NOW()
        Database-->>LoanRepo: Overdue count
        LoanRepo-->>ReportService: 3
        
        ReportService->>LoanRepo: sum_total_fines()
        LoanRepo->>Database: SELECT SUM(fine_amount)
        Database-->>LoanRepo: Fine sum
        LoanRepo-->>ReportService: Rp 15.000
        
        ReportService->>BookRepo: count_total_books()
        BookRepo->>Database: SELECT COUNT(*) FROM books
        Database-->>BookRepo: Book count
        BookRepo-->>ReportService: 50
        
        ReportService->>BookRepo: count_total_copies()
        BookRepo->>Database: SELECT COUNT(*) FROM book_copies
        Database-->>BookRepo: Copy count
        BookRepo-->>ReportService: 120
    end
    
    ReportService->>ReportService: Build statistics array
    ReportService-->>Dashboard: Statistics object
    
    Dashboard->>Dashboard: Render 6 gradient cards
    Dashboard-->>Browser: HTML with statistics
    Browser->>Petugas: Display dashboard
```

## 9. Cancel Request Sequence (Pengunjung)

```mermaid
sequenceDiagram
    actor Pengunjung
    participant Browser
    participant HistoryPage
    participant LoanService
    participant LoanRepo
    participant Database
    
    Pengunjung->>Browser: Open history
    Browser->>HistoryPage: GET /history_pengunjung.php
    HistoryPage->>LoanService: get_user_requests(user_id)
    LoanService->>LoanRepo: fetch_user_requests(user_id)
    LoanRepo->>Database: SELECT * FROM borrow_requests<br/>WHERE user_id=?
    Database-->>LoanRepo: Requests data
    LoanRepo-->>LoanService: Requests array
    LoanService-->>HistoryPage: User requests
    HistoryPage-->>Browser: Render request cards
    
    Pengunjung->>Browser: Click "Batalkan" on pending request
    Browser->>Browser: Show confirmation dialog
    Pengunjung->>Browser: Confirm cancel
    Browser->>HistoryPage: POST (cancel_request)
    
    HistoryPage->>HistoryPage: Validate CSRF
    HistoryPage->>LoanService: cancel_request(request_id, user_id)
    
    LoanService->>LoanRepo: get_request(request_id)
    LoanRepo->>Database: SELECT * FROM borrow_requests<br/>WHERE id=?
    Database-->>LoanRepo: Request data
    LoanRepo-->>LoanService: Request object
    
    LoanService->>LoanService: Validate ownership (user_id matches)
    LoanService->>LoanService: Validate status (must be 'requested')
    
    LoanService->>LoanRepo: update_request_status(id, 'cancelled')
    LoanRepo->>Database: UPDATE borrow_requests<br/>SET status='cancelled',<br/>returned_date=NOW(),<br/>notes='Cancelled by user'<br/>WHERE id=?
    Database-->>LoanRepo: Success
    LoanRepo-->>LoanService: Updated request
    
    LoanService-->>HistoryPage: Success
    HistoryPage-->>Browser: Refresh page
    Browser->>Pengunjung: Show success notification
```
