# System Architecture Diagram

## High-Level Architecture

```mermaid
graph TB
    subgraph "Client Layer"
        Browser[Web Browser]
    end
    
    subgraph "Presentation Layer"
        Landing[Landing Page]
        Auth[Login/Register]
        DashPetugas[Dashboard Petugas]
        DashPengunjung[Dashboard Pengunjung]
        Pages[Other Pages]
    end
    
    subgraph "Application Layer"
        Components[Frontend Components]
        Layout[Layout Renderer]
        
        subgraph "Services"
            UserService[User Service]
            BookService[Book Service]
            LoanService[Loan Service]
            InventoryService[Inventory Service]
            ReportService[Report Service]
        end
    end
    
    subgraph "Data Access Layer"
        subgraph "Repositories"
            UserRepo[User Repository]
            BookRepo[Book Repository]
            CopyRepo[Book Copy Repository]
            LoanRepo[Loan Repository]
            CategoryRepo[Category Repository]
            RackRepo[Rack Repository]
        end
    end
    
    subgraph "Security Layer"
        Auth2[Authentication]
        CSRF[CSRF Protection]
        Sanitize[Input Sanitization]
        Session[Session Management]
    end
    
    subgraph "Data Layer"
        MySQL[(MySQL Database)]
        Uploads[File Storage]
    end
    
    Browser --> Landing
    Browser --> Auth
    Landing --> Auth
    Auth --> DashPetugas
    Auth --> DashPengunjung
    
    DashPetugas --> Pages
    DashPengunjung --> Pages
    
    Pages --> Components
    Pages --> Layout
    Pages --> Services
    
    Services --> Repositories
    Services --> Security Layer
    
    Repositories --> MySQL
    Pages --> Uploads
    
    Security Layer --> MySQL
    
    style Browser fill:#e1f5ff
    style MySQL fill:#ffe1e1
    style Uploads fill:#fff4e1
    style Security Layer fill:#e1ffe1
```

## Detailed Component Architecture

```mermaid
graph LR
    subgraph "Frontend Components"
        A[render_app_shell_open]
        B[render_app_shell_close]
        C[build_staff_nav_config]
        D[render_header]
        E[render_footer]
    end
    
    subgraph "Service Layer"
        F[handle_user_actions]
        G[handle_book_actions]
        H[handle_staff_loans]
        I[get_library_summary]
        J[handle_inventory_actions]
    end
    
    subgraph "Repository Layer"
        K[fetch_all_users]
        L[fetch_books_with_stats]
        M[fetch_borrow_requests]
        N[fetch_book_copies]
        O[update_user_role]
        P[delete_user]
    end
    
    A --> F
    B --> E
    F --> K
    F --> O
    F --> P
    
    G --> L
    H --> M
    J --> N
    
    style A fill:#bbdefb
    style F fill:#c8e6c9
    style K fill:#fff9c4
```

## Request Flow

```mermaid
sequenceDiagram
    participant Browser
    participant PHP
    participant Service
    participant Repository
    participant Database
    
    Browser->>PHP: HTTP Request
    PHP->>PHP: Session Check
    PHP->>PHP: CSRF Validation
    PHP->>Service: Call Service Method
    Service->>Service: Business Logic
    Service->>Repository: Data Operation
    Repository->>Database: SQL Query
    Database-->>Repository: Result Set
    Repository-->>Service: Processed Data
    Service-->>PHP: Response Data
    PHP->>PHP: Render View
    PHP-->>Browser: HTML Response
```

## Security Flow

```mermaid
graph TD
    A[User Input] --> B{CSRF Token Valid?}
    B -->|No| C[Reject Request]
    B -->|Yes| D{User Authenticated?}
    D -->|No| E[Redirect to Login]
    D -->|Yes| F{Has Permission?}
    F -->|No| G[403 Forbidden]
    F -->|Yes| H[Sanitize Input]
    H --> I[Prepared Statement]
    I --> J[Execute Query]
    J --> K[Sanitize Output]
    K --> L[Render Response]
    
    style A fill:#e3f2fd
    style C fill:#ffebee
    style E fill:#fff3e0
    style G fill:#ffebee
    style L fill:#e8f5e9
```

## File Upload Flow

```mermaid
graph TD
    A[User Selects File] --> B{Valid Extension?}
    B -->|No| C[Reject: Invalid type]
    B -->|Yes| D{Size < 2MB?}
    D -->|No| E[Reject: Too large]
    D -->|Yes| F[Generate Unique Filename]
    F --> G[Move to uploads/]
    G --> H{Move Success?}
    H -->|No| I[Error: Failed to upload]
    H -->|Yes| J[Save path to DB]
    J --> K[Success Response]
    
    style C fill:#ffcdd2
    style E fill:#ffcdd2
    style I fill:#ffcdd2
    style K fill:#c8e6c9
```

## Technology Stack

```mermaid
graph TB
    subgraph "Backend Stack"
        PHP[PHP 8.x<br/>Strict Types]
        PDO[PDO<br/>Prepared Statements]
        MySQL[MySQL 8.x<br/>InnoDB Engine]
    end
    
    subgraph "Frontend Stack"
        Tailwind[Tailwind CSS 3.x<br/>Utility Classes]
        FA[FontAwesome 6.5<br/>Icon Library]
        JS[Vanilla JavaScript<br/>ES6+]
        DT[DataTables<br/>jQuery Plugin]
    end
    
    subgraph "Architecture Patterns"
        Service[Service Layer<br/>Business Logic]
        Repo[Repository Pattern<br/>Data Access]
        MVC[MVC-like Structure<br/>Separation of Concerns]
    end
    
    PHP --> PDO
    PDO --> MySQL
    
    Tailwind --> JS
    FA --> JS
    JS --> DT
    
    Service --> Repo
    Repo --> MVC
    
    style PHP fill:#8892bf
    style MySQL fill:#00758f
    style Tailwind fill:#38bdf8
    style FA fill:#339af0
```

## Deployment Architecture

```mermaid
graph TB
    subgraph "Production Server"
        WebServer[Web Server<br/>Apache/Nginx]
        PHPEngine[PHP-FPM 8.x]
        DBServer[MySQL Server]
        FileSystem[File System<br/>uploads/]
    end
    
    subgraph "Development Environment"
        Laragon[Laragon Stack]
        XAMPP[XAMPP Stack]
        Local[Local Setup]
    end
    
    Internet[Internet] --> WebServer
    WebServer --> PHPEngine
    PHPEngine --> DBServer
    PHPEngine --> FileSystem
    
    Laragon -.Development.-> WebServer
    XAMPP -.Development.-> WebServer
    Local -.Development.-> WebServer
    
    style WebServer fill:#4caf50
    style PHPEngine fill:#8892bf
    style DBServer fill:#00758f
    style Internet fill:#2196f3
```
