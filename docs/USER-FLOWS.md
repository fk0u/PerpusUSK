# User Flow Diagrams

## 1. Authentication Flow

### Login Flow
```mermaid
flowchart TD
    Start([User Opens App]) --> Landing[Landing Page]
    Landing --> ClickLogin[Click 'Masuk']
    ClickLogin --> LoginPage[Login Page]
    LoginPage --> EnterCreds[Enter Email & Password]
    EnterCreds --> Submit[Click Login]
    Submit --> Validate{Credentials Valid?}
    
    Validate -->|No| Error[Show Error Message]
    Error --> LoginPage
    
    Validate -->|Yes| CheckRole{Check User Role}
    CheckRole -->|Petugas| DashPetugas[Dashboard Petugas]
    CheckRole -->|Pengunjung| DashPengunjung[Dashboard Pengunjung]
    
    DashPetugas --> End([Logged In])
    DashPengunjung --> End
    
    style Start fill:#e3f2fd
    style Error fill:#ffebee
    style End fill:#e8f5e9
```

### Registration Flow
```mermaid
flowchart TD
    Start([User Opens App]) --> Landing[Landing Page]
    Landing --> ClickRegister[Click 'Daftar']
    ClickRegister --> RegisterPage[Register Page]
    RegisterPage --> FillForm[Fill Registration Form]
    FillForm --> ValidateForm{Form Valid?}
    
    ValidateForm -->|No| ShowError[Show Validation Errors]
    ShowError --> RegisterPage
    
    ValidateForm -->|Yes| CheckEmail{Email Already Exists?}
    CheckEmail -->|Yes| EmailError[Show Email Error]
    EmailError --> RegisterPage
    
    CheckEmail -->|No| CreateUser[Create User Account]
    CreateUser --> SetRole[Set Role: Pengunjung]
    SetRole --> Success[Show Success Message]
    Success --> RedirectLogin[Redirect to Login]
    RedirectLogin --> End([Registration Complete])
    
    style Start fill:#e3f2fd
    style ShowError fill:#ffebee
    style EmailError fill:#ffebee
    style End fill:#e8f5e9
```

## 2. Petugas (Staff) Flow

### Book Management Flow
```mermaid
flowchart TD
    Start([Petugas Dashboard]) --> NavBook[Navigate to Kelola Buku]
    NavBook --> BookPage[Book Management Page]
    BookPage --> Action{Choose Action}
    
    Action -->|Add Book| AddForm[Fill Add Book Form]
    AddForm --> UploadCover{Upload Cover?}
    UploadCover -->|Yes| SelectImage[Select Image File]
    SelectImage --> ValidateImage{Valid Image?}
    ValidateImage -->|No| ImageError[Show Error]
    ImageError --> AddForm
    ValidateImage -->|Yes| SaveBook
    UploadCover -->|No| SaveBook[Save Book to Database]
    
    Action -->|Edit Book| SelectBook[Select Book from Table]
    SelectBook --> EditForm[Edit Book Form]
    EditForm --> UpdateCover{Update Cover?}
    UpdateCover -->|Yes| SelectImage
    UpdateCover -->|No| UpdateBook[Update Book Data]
    
    Action -->|Delete Book| ConfirmDelete{Confirm Delete?}
    ConfirmDelete -->|No| BookPage
    ConfirmDelete -->|Yes| DeleteBook[Delete Book & Copies]
    
    Action -->|Toggle Available| ToggleStatus[Toggle is_available]
    
    SaveBook --> RefreshPage[Refresh Page]
    UpdateBook --> RefreshPage
    DeleteBook --> RefreshPage
    ToggleStatus --> RefreshPage
    RefreshPage --> End([Action Complete])
    
    style Start fill:#e3f2fd
    style ImageError fill:#ffebee
    style End fill:#e8f5e9
```

### Loan Management Flow
```mermaid
flowchart TD
    Start([Petugas Dashboard]) --> NavLoan[Navigate to Kelola Peminjaman]
    NavLoan --> LoanPage[Loan Management Page]
    LoanPage --> ViewRequests[View All Requests]
    ViewRequests --> FilterStatus{Apply Filter?}
    
    FilterStatus -->|Yes| ApplyFilter[Filter by Status]
    ApplyFilter --> ViewFiltered[View Filtered Data]
    FilterStatus -->|No| ViewFiltered
    
    ViewFiltered --> SelectRequest[Select Request]
    SelectRequest --> CheckStatus{Request Status?}
    
    CheckStatus -->|Requested| ActionPending{Choose Action}
    ActionPending -->|Approve| ApproveModal[Open Approve Modal]
    ApproveModal --> SetDueDate[Set Due Date<br/>Default: +7 days]
    SetDueDate --> ConfirmApprove{Confirm Approve?}
    ConfirmApprove -->|Yes| ProcessApprove[Update Status: Approved<br/>Set loan_date & due_date<br/>Update copy: borrowed]
    ConfirmApprove -->|No| LoanPage
    
    ActionPending -->|Reject| RejectModal[Open Reject Modal]
    RejectModal --> EnterNotes[Enter Rejection Notes]
    EnterNotes --> ConfirmReject{Confirm Reject?}
    ConfirmReject -->|Yes| ProcessReject[Update Status: Rejected<br/>Save notes]
    ConfirmReject -->|No| LoanPage
    
    CheckStatus -->|Approved| ActionActive{Choose Action}
    ActionActive -->|Return| ReturnModal[Open Return Modal]
    ReturnModal --> CalcOverdue[Calculate Overdue Days]
    CalcOverdue --> CalcFine[Calculate Fine<br/>Rp 1.000/day]
    CalcFine --> ConfirmReturn{Confirm Return?}
    ConfirmReturn -->|Yes| ProcessReturn[Update Status: Returned<br/>Set returned_date<br/>Save fine<br/>Update copy: available]
    ConfirmReturn -->|No| LoanPage
    
    ActionActive -->|View Detail| DetailModal[Show Detail Modal]
    ActionPending -->|View Detail| DetailModal
    CheckStatus -->|Returned/Rejected| DetailModal
    
    DetailModal --> CloseDetail[Close Modal]
    
    ProcessApprove --> RefreshPage[Refresh Page]
    ProcessReject --> RefreshPage
    ProcessReturn --> RefreshPage
    CloseDetail --> LoanPage
    
    RefreshPage --> End([Action Complete])
    
    style Start fill:#e3f2fd
    style End fill:#e8f5e9
    style ProcessApprove fill:#c8e6c9
    style ProcessReject fill:#ffcdd2
    style ProcessReturn fill:#bbdefb
```

### User Management Flow
```mermaid
flowchart TD
    Start([Petugas Dashboard]) --> NavUsers[Navigate to Kelola Pengguna]
    NavUsers --> UsersPage[User Management Page]
    UsersPage --> ViewUsers[View All Users]
    ViewUsers --> SelectUser[Select User]
    SelectUser --> Action{Choose Action}
    
    Action -->|Edit Role| EditModal[Open Edit Role Modal]
    EditModal --> SelectRole[Select New Role<br/>Petugas/Pengunjung]
    SelectRole --> ConfirmEdit{Confirm Change?}
    ConfirmEdit -->|Yes| UpdateRole[Update User Role]
    ConfirmEdit -->|No| UsersPage
    
    Action -->|Delete| CheckSelf{Is Current User?}
    CheckSelf -->|Yes| CannotDelete[Cannot Delete Self]
    CannotDelete --> UsersPage
    CheckSelf -->|No| DeleteModal[Open Delete Modal]
    DeleteModal --> ConfirmDelete{Confirm Delete?}
    ConfirmDelete -->|Yes| DeleteUser[Delete User Account]
    ConfirmDelete -->|No| UsersPage
    
    UpdateRole --> RefreshPage[Refresh Page]
    DeleteUser --> RefreshPage
    RefreshPage --> End([Action Complete])
    
    style Start fill:#e3f2fd
    style CannotDelete fill:#fff3e0
    style End fill:#e8f5e9
```

## 3. Pengunjung (Member) Flow

### Browse & Request Book Flow
```mermaid
flowchart TD
    Start([Pengunjung Dashboard]) --> NavCatalog[Navigate to Katalog]
    NavCatalog --> CatalogPage[Book Catalog Page]
    CatalogPage --> BrowseBooks[Browse Available Books]
    BrowseBooks --> UseSearch{Use Search/Filter?}
    
    UseSearch -->|Yes| ApplyFilter[Apply Search/Filter]
    ApplyFilter --> ViewFiltered[View Filtered Books]
    UseSearch -->|No| ViewFiltered
    
    ViewFiltered --> SelectBook[Select Book]
    SelectBook --> ViewDetail[View Book Details]
    ViewDetail --> CheckAvailable{Book Available?}
    
    CheckAvailable -->|No| ShowUnavailable[Show 'Tidak Tersedia']
    ShowUnavailable --> BrowseBooks
    
    CheckAvailable -->|Yes| ClickPinjam[Click 'Pinjam' Button]
    ClickPinjam --> ConfirmRequest{Confirm Request?}
    ConfirmRequest -->|No| ViewDetail
    ConfirmRequest -->|Yes| CreateRequest[Create Borrow Request<br/>Status: requested]
    CreateRequest --> ShowSuccess[Show Success Message]
    ShowSuccess --> RedirectHistory[Redirect to History]
    RedirectHistory --> End([Request Created])
    
    style Start fill:#e3f2fd
    style ShowUnavailable fill:#ffebee
    style End fill:#e8f5e9
```

### View History & Cancel Request Flow
```mermaid
flowchart TD
    Start([Pengunjung Dashboard]) --> NavHistory[Navigate to History]
    NavHistory --> HistoryPage[History Page]
    HistoryPage --> ViewHistory[View All Requests]
    ViewHistory --> SelectRequest[Select Request]
    SelectRequest --> ViewCard[View Request Card]
    ViewCard --> CheckStatus{Request Status?}
    
    CheckStatus -->|Requested/Pending| ShowCancel[Show Cancel Button]
    ShowCancel --> ClickCancel{Click Cancel?}
    ClickCancel -->|No| HistoryPage
    ClickCancel -->|Yes| ConfirmCancel{Confirm Cancel?}
    ConfirmCancel -->|No| HistoryPage
    ConfirmCancel -->|Yes| ProcessCancel[Update Status: Cancelled<br/>Set returned_date]
    ProcessCancel --> RefreshPage[Refresh Page]
    
    CheckStatus -->|Approved/Active| ShowTimer[Show Countdown Timer]
    ShowTimer --> CheckOverdue{Is Overdue?}
    CheckOverdue -->|Yes| ShowWarning[Show Overdue Warning<br/>Calculate Fine]
    CheckOverdue -->|No| ShowDueDate[Show Due Date]
    
    CheckStatus -->|Returned| ShowReturned[Show Returned Badge<br/>Show Fine if any]
    
    CheckStatus -->|Rejected| ShowRejected[Show Rejected Badge<br/>Show Notes]
    
    ViewCard --> ClickDetail{Click Detail?}
    ClickDetail -->|Yes| DetailModal[Show Detail Modal]
    DetailModal --> CloseModal[Close Modal]
    CloseModal --> HistoryPage
    ClickDetail -->|No| HistoryPage
    
    RefreshPage --> End([Action Complete])
    ShowWarning --> HistoryPage
    ShowDueDate --> HistoryPage
    ShowReturned --> HistoryPage
    ShowRejected --> HistoryPage
    
    style Start fill:#e3f2fd
    style ProcessCancel fill:#ffb74d
    style ShowWarning fill:#ffcdd2
    style End fill:#e8f5e9
```

## 4. Complete Loan Lifecycle Flow

```mermaid
stateDiagram-v2
    [*] --> Requested: Pengunjung requests book
    
    Requested --> Approved: Petugas approves
    Requested --> Rejected: Petugas rejects
    Requested --> Cancelled: Pengunjung cancels
    
    Approved --> Returned: Petugas processes return
    Approved --> Overdue: Due date passed
    
    Overdue --> Returned: Petugas processes return (with fine)
    
    Returned --> [*]
    Rejected --> [*]
    Cancelled --> [*]
    
    note right of Requested
        Book copy status: available
        User can cancel
    end note
    
    note right of Approved
        Book copy status: borrowed
        Due date set (+7 days)
        User cannot cancel
    end note
    
    note right of Overdue
        Auto-calculated fine
        Rp 1.000 per day
    end note
    
    note right of Returned
        Book copy status: available
        Fine recorded if any
    end note
```

## 5. Dashboard Navigation Flow

### Petugas Dashboard
```mermaid
flowchart LR
    Dashboard([Dashboard Petugas])
    
    Dashboard --> Stats[View 6 Statistics Cards]
    Dashboard --> Recent[View Recent Requests]
    Dashboard --> Books[View Recent Books]
    Dashboard --> Actions[Quick Actions]
    
    Stats --> Pending[Permintaan Pending]
    Stats --> Active[Peminjaman Aktif]
    Stats --> Overdue[Terlambat]
    Stats --> Fines[Total Denda]
    Stats --> TotalBooks[Total Buku]
    Stats --> Stock[Total Stok]
    
    Actions --> NavBook[Kelola Buku]
    Actions --> NavLoan[Kelola Peminjaman]
    Actions --> NavInventory[Kelola Inventory]
    Actions --> NavUsers[Kelola Pengguna]
    Actions --> NavCategory[Kelola Kategori]
    Actions --> NavRack[Kelola Rak]
    Actions --> NavReports[Laporan]
    Actions --> NavSettings[Pengaturan]
    
    style Dashboard fill:#e3f2fd
    style Stats fill:#fff9c4
    style Actions fill:#c8e6c9
```

### Pengunjung Dashboard
```mermaid
flowchart LR
    Dashboard([Dashboard Pengunjung])
    
    Dashboard --> Stats[View Statistics]
    Dashboard --> ActiveLoans[Active Loans Section]
    Dashboard --> Actions[Quick Actions]
    
    Stats --> TotalBorrowed[Total Dipinjam]
    Stats --> Active[Sedang Dipinjam]
    Stats --> Overdue[Terlambat]
    Stats --> Returned[Sudah Dikembalikan]
    
    ActiveLoans --> ViewActive[View Active Loan Cards]
    ViewActive --> Countdown[See Countdown Timer]
    ViewActive --> WarningOverdue[Overdue Warning]
    
    Actions --> NavCatalog[Katalog Buku]
    Actions --> NavHistory[Riwayat Peminjaman]
    Actions --> NavProfile[Profil Saya]
    Actions --> NavSettings[Pengaturan]
    
    style Dashboard fill:#e3f2fd
    style Stats fill:#fff9c4
    style Actions fill:#c8e6c9
```

## 6. Error Handling Flow

```mermaid
flowchart TD
    Start([User Action]) --> Validate{Input Valid?}
    
    Validate -->|No| ClientError[Client-Side Validation]
    ClientError --> ShowError[Show Error Message]
    ShowError --> RetryInput[User Corrects Input]
    RetryInput --> Start
    
    Validate -->|Yes| Submit[Submit to Server]
    Submit --> ServerValidate{Server Validation}
    
    ServerValidate -->|Fail| ServerError[Server-Side Error]
    ServerError --> LogError[Log Error]
    LogError --> ShowServerError[Show User-Friendly Error]
    ShowServerError --> RetryAction{Retry?}
    RetryAction -->|Yes| Start
    RetryAction -->|No| End([Action Cancelled])
    
    ServerValidate -->|Pass| ProcessAction[Process Action]
    ProcessAction --> CheckDB{Database Operation}
    
    CheckDB -->|Error| DBError[Database Error]
    DBError --> Rollback[Rollback Transaction]
    Rollback --> ShowDBError[Show Error Message]
    ShowDBError --> RetryAction
    
    CheckDB -->|Success| Commit[Commit Transaction]
    Commit --> ShowSuccess[Show Success Message]
    ShowSuccess --> EndSuccess([Action Complete])
    
    style ClientError fill:#ffebee
    style ServerError fill:#ffcdd2
    style DBError fill:#ef9a9a
    style ShowSuccess fill:#c8e6c9
    style EndSuccess fill:#e8f5e9
```
