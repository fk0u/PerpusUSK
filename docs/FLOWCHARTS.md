# System Flowcharts

## 1. Application Bootstrap Flow

```mermaid
flowchart TD
    Start([HTTP Request]) --> LoadInit[Load init.php]
    LoadInit --> LoadEnv[Load Environment Config]
    LoadEnv --> LoadHelpers[Load Helpers]
    LoadHelpers --> StartSession[Start Session]
    StartSession --> InitDB[Initialize Database Connection]
    InitDB --> LoadAuth[Load Authentication]
    LoadAuth --> CheckAuth{Authentication Required?}
    
    CheckAuth -->|No| RenderPublic[Render Public Page]
    RenderPublic --> End([Response Sent])
    
    CheckAuth -->|Yes| ValidateSession{Session Valid?}
    ValidateSession -->|No| RedirectLogin[Redirect to Login]
    RedirectLogin --> End
    
    ValidateSession -->|Yes| CheckRole{Check User Role}
    CheckRole -->|Invalid| Forbidden[403 Forbidden]
    Forbidden --> End
    
    CheckRole -->|Valid| LoadServices[Load Required Services]
    LoadServices --> ProcessRequest[Process Request]
    ProcessRequest --> RenderPage[Render Page]
    RenderPage --> End
    
    style Start fill:#e3f2fd
    style End fill:#e8f5e9
    style Forbidden fill:#ffebee
    style RedirectLogin fill:#fff3e0
```

## 2. Authentication System Flow

```mermaid
flowchart TD
    Start([Login Attempt]) --> GetCredentials[Get Email & Password]
    GetCredentials --> ValidateInput{Input Valid?}
    
    ValidateInput -->|No| Error1[Return: Invalid Input]
    Error1 --> End([Login Failed])
    
    ValidateInput -->|Yes| QueryUser[Query User by Email]
    QueryUser --> UserExists{User Found?}
    
    UserExists -->|No| Error2[Return: Invalid Credentials]
    Error2 --> End
    
    UserExists -->|Yes| VerifyPassword[Verify Password Hash]
    VerifyPassword --> PasswordMatch{Password Correct?}
    
    PasswordMatch -->|No| Error3[Return: Invalid Credentials]
    Error3 --> End
    
    PasswordMatch -->|Yes| RegenerateSession[Regenerate Session ID]
    RegenerateSession --> SetSessionData[Set User Data in Session]
    SetSessionData --> UpdateLastLogin[Update last_login timestamp]
    UpdateLastLogin --> Success[Return: Login Success]
    Success --> Redirect{Redirect Based on Role}
    
    Redirect -->|Petugas| DashPetugas[Dashboard Petugas]
    Redirect -->|Pengunjung| DashPengunjung[Dashboard Pengunjung]
    
    DashPetugas --> EndSuccess([Logged In])
    DashPengunjung --> EndSuccess
    
    style Start fill:#e3f2fd
    style End fill:#ffebee
    style EndSuccess fill:#e8f5e9
    style Error1 fill:#ffcdd2
    style Error2 fill:#ffcdd2
    style Error3 fill:#ffcdd2
```

## 3. CSRF Protection Flow

```mermaid
flowchart TD
    Start([Form Submission]) --> CheckToken{CSRF Token Present?}
    
    CheckToken -->|No| Reject1[Reject: Missing Token]
    Reject1 --> End([Request Denied])
    
    CheckToken -->|Yes| GetSessionToken[Get Token from Session]
    GetSessionToken --> CompareTokens{Tokens Match?}
    
    CompareTokens -->|No| Reject2[Reject: Invalid Token]
    Reject2 --> End
    
    CompareTokens -->|Yes| RegenerateToken[Regenerate New Token]
    RegenerateToken --> ProcessRequest[Continue Processing Request]
    ProcessRequest --> Success([Request Accepted])
    
    style Start fill:#e3f2fd
    style End fill:#ffebee
    style Success fill:#e8f5e9
    style Reject1 fill:#ffcdd2
    style Reject2 fill:#ffcdd2
```

## 4. Book Loan Request Flow

```mermaid
flowchart TD
    Start([User Clicks 'Pinjam']) --> CheckAuth{User Authenticated?}
    
    CheckAuth -->|No| RedirectLogin[Redirect to Login]
    RedirectLogin --> End([Action Cancelled])
    
    CheckAuth -->|Yes| CheckRole{Role = Pengunjung?}
    CheckRole -->|No| Error1[Error: Only Members Can Borrow]
    Error1 --> End
    
    CheckRole -->|Yes| CheckAvailable{Book Available?}
    CheckAvailable -->|No| Error2[Error: Book Not Available]
    Error2 --> End
    
    CheckAvailable -->|Yes| CheckActive{Has Active Loan?}
    CheckActive -->|Yes| Error3[Error: Already Borrowed This Book]
    Error3 --> End
    
    CheckActive -->|No| CheckPending{Has Pending Request?}
    CheckPending -->|Yes| Error4[Error: Request Already Exists]
    Error4 --> End
    
    CheckPending -->|No| SelectCopy[Select Available Copy]
    SelectCopy --> CreateRequest[Create Borrow Request]
    CreateRequest --> SetStatus[Set Status: requested]
    SetStatus --> SetDate[Set request_date: NOW]
    SetDate --> SaveRequest[Save to Database]
    SaveRequest --> Success[Show Success Message]
    Success --> NotifyStaff[Notify Staff<br/>via Dashboard]
    NotifyStaff --> EndSuccess([Request Created])
    
    style Start fill:#e3f2fd
    style End fill:#ffebee
    style EndSuccess fill:#e8f5e9
    style Error1 fill:#ffcdd2
    style Error2 fill:#ffcdd2
    style Error3 fill:#ffcdd2
    style Error4 fill:#ffcdd2
```

## 5. Approve Request Flow

```mermaid
flowchart TD
    Start([Petugas Clicks 'Setujui']) --> CheckAuth{User = Petugas?}
    
    CheckAuth -->|No| Error1[Error: Unauthorized]
    Error1 --> End([Action Denied])
    
    CheckAuth -->|Yes| ValidateCSRF{CSRF Valid?}
    ValidateCSRF -->|No| Error2[Error: Invalid Token]
    Error2 --> End
    
    ValidateCSRF -->|Yes| GetRequest[Get Request Data]
    GetRequest --> CheckStatus{Status = requested?}
    
    CheckStatus -->|No| Error3[Error: Cannot Approve]
    Error3 --> End
    
    CheckStatus -->|Yes| BeginTransaction[BEGIN TRANSACTION]
    BeginTransaction --> UpdateRequest[Update Request:<br/>status = approved<br/>loan_date = NOW<br/>due_date = NOW + 7 days]
    UpdateRequest --> UpdateCopy[Update Book Copy:<br/>status = borrowed]
    UpdateCopy --> CheckSuccess{Updates OK?}
    
    CheckSuccess -->|No| Rollback[ROLLBACK]
    Rollback --> Error4[Error: Database Error]
    Error4 --> End
    
    CheckSuccess -->|Yes| Commit[COMMIT]
    Commit --> LogAction[Log Action]
    LogAction --> Success[Show Success Message]
    Success --> RefreshPage[Refresh Page]
    RefreshPage --> EndSuccess([Request Approved])
    
    style Start fill:#e3f2fd
    style End fill:#ffebee
    style EndSuccess fill:#e8f5e9
    style Error1 fill:#ffcdd2
    style Error2 fill:#ffcdd2
    style Error3 fill:#ffcdd2
    style Error4 fill:#ffcdd2
```

## 6. Return Book Flow

```mermaid
flowchart TD
    Start([Petugas Clicks 'Kembalikan']) --> CheckAuth{User = Petugas?}
    
    CheckAuth -->|No| Error1[Error: Unauthorized]
    Error1 --> End([Action Denied])
    
    CheckAuth -->|Yes| ValidateCSRF{CSRF Valid?}
    ValidateCSRF -->|No| Error2[Error: Invalid Token]
    Error2 --> End
    
    ValidateCSRF -->|Yes| GetRequest[Get Request Data]
    GetRequest --> CheckStatus{Status = approved?}
    
    CheckStatus -->|No| Error3[Error: Not Active Loan]
    Error3 --> End
    
    CheckStatus -->|Yes| CalcOverdue[Calculate Overdue Days:<br/>DATEDIFF(NOW, due_date)]
    CalcOverdue --> CalcFine[Calculate Fine:<br/>overdue_days × Rp 1.000]
    CalcFine --> BeginTransaction[BEGIN TRANSACTION]
    
    BeginTransaction --> UpdateRequest[Update Request:<br/>status = returned<br/>returned_date = NOW<br/>fine_amount = calculated_fine]
    UpdateRequest --> UpdateCopy[Update Book Copy:<br/>status = available]
    UpdateCopy --> CheckSuccess{Updates OK?}
    
    CheckSuccess -->|No| Rollback[ROLLBACK]
    Rollback --> Error4[Error: Database Error]
    Error4 --> End
    
    CheckSuccess -->|Yes| Commit[COMMIT]
    Commit --> LogAction[Log Action]
    LogAction --> CheckFine{Fine Amount > 0?}
    
    CheckFine -->|Yes| NotifyFine[Notify User About Fine]
    CheckFine -->|No| Success
    NotifyFine --> Success[Show Success Message]
    Success --> RefreshPage[Refresh Page]
    RefreshPage --> EndSuccess([Book Returned])
    
    style Start fill:#e3f2fd
    style End fill:#ffebee
    style EndSuccess fill:#e8f5e9
    style Error1 fill:#ffcdd2
    style Error2 fill:#ffcdd2
    style Error3 fill:#ffcdd2
    style Error4 fill:#ffcdd2
    style NotifyFine fill:#fff3e0
```

## 7. Cancel Request Flow (Pengunjung)

```mermaid
flowchart TD
    Start([User Clicks 'Batalkan']) --> CheckAuth{User Authenticated?}
    
    CheckAuth -->|No| Error1[Error: Not Logged In]
    Error1 --> End([Action Denied])
    
    CheckAuth -->|Yes| GetRequest[Get Request Data]
    GetRequest --> CheckOwner{Request Owner?}
    
    CheckOwner -->|No| Error2[Error: Not Your Request]
    Error2 --> End
    
    CheckOwner -->|Yes| CheckStatus{Status = requested?}
    CheckStatus -->|No| Error3[Error: Cannot Cancel<br/>Only pending requests]
    Error3 --> End
    
    CheckStatus -->|Yes| ConfirmCancel{User Confirms?}
    ConfirmCancel -->|No| Cancelled[User Cancelled]
    Cancelled --> End
    
    ConfirmCancel -->|Yes| UpdateRequest[Update Request:<br/>status = cancelled<br/>returned_date = NOW<br/>notes = 'Cancelled by user']
    UpdateRequest --> CheckSuccess{Update OK?}
    
    CheckSuccess -->|No| Error4[Error: Database Error]
    Error4 --> End
    
    CheckSuccess -->|Yes| Success[Show Success Message]
    Success --> RefreshPage[Refresh History Page]
    RefreshPage --> EndSuccess([Request Cancelled])
    
    style Start fill:#e3f2fd
    style End fill:#ffebee
    style EndSuccess fill:#e8f5e9
    style Error1 fill:#ffcdd2
    style Error2 fill:#ffcdd2
    style Error3 fill:#ffcdd2
    style Error4 fill:#ffcdd2
```

## 8. File Upload Flow (Book Cover)

```mermaid
flowchart TD
    Start([User Selects Image]) --> CheckFile{File Selected?}
    
    CheckFile -->|No| UseDefault[Use Default Cover]
    UseDefault --> SaveBook[Save Book Data]
    
    CheckFile -->|Yes| ValidateExt{Valid Extension?<br/>jpg, jpeg, png}
    ValidateExt -->|No| Error1[Error: Invalid File Type]
    Error1 --> End([Upload Failed])
    
    ValidateExt -->|Yes| ValidateSize{Size < 2MB?}
    ValidateSize -->|No| Error2[Error: File Too Large]
    Error2 --> End
    
    ValidateSize -->|Yes| GenerateName[Generate Unique Filename:<br/>timestamp_random.ext]
    GenerateName --> CheckDir{uploads/ exists?}
    
    CheckDir -->|No| CreateDir[Create uploads/ Directory]
    CreateDir --> MoveFile
    CheckDir -->|Yes| MoveFile[Move File to uploads/]
    
    MoveFile --> CheckMove{Move Success?}
    CheckMove -->|No| Error3[Error: Upload Failed]
    Error3 --> End
    
    CheckMove -->|Yes| SavePath[Save Path to Database]
    SavePath --> SaveBook
    SaveBook --> Success[Show Success]
    Success --> EndSuccess([Upload Complete])
    
    style Start fill:#e3f2fd
    style End fill:#ffebee
    style EndSuccess fill:#e8f5e9
    style Error1 fill:#ffcdd2
    style Error2 fill:#ffcdd2
    style Error3 fill:#ffcdd2
```

## 9. Database Query Flow (Service Layer)

```mermaid
flowchart TD
    Start([Call Service Method]) --> ValidateInput{Input Valid?}
    
    ValidateInput -->|No| Error1[Return: Validation Error]
    Error1 --> End([Service Returns Error])
    
    ValidateInput -->|Yes| CallRepo[Call Repository Method]
    CallRepo --> PrepareStatement[Prepare SQL Statement]
    PrepareStatement --> BindParams[Bind Parameters]
    BindParams --> ExecuteQuery[Execute Query]
    ExecuteQuery --> CheckError{Query Error?}
    
    CheckError -->|Yes| LogError[Log Error Details]
    LogError --> Error2[Return: Database Error]
    Error2 --> End
    
    CheckError -->|No| FetchResults[Fetch Results]
    FetchResults --> ProcessData[Process/Transform Data]
    ProcessData --> ReturnData[Return Data Array]
    ReturnData --> EndSuccess([Service Returns Data])
    
    style Start fill:#e3f2fd
    style End fill:#ffebee
    style EndSuccess fill:#e8f5e9
    style Error1 fill:#ffcdd2
    style Error2 fill:#ffcdd2
```

## 10. Session Management Flow

```mermaid
flowchart TD
    Start([Page Load]) --> SessionExists{Session Started?}
    
    SessionExists -->|No| StartSession[session_start]
    StartSession --> CheckCookie
    
    SessionExists -->|Yes| CheckCookie{Session Cookie Valid?}
    
    CheckCookie -->|No| CreateNew[Create New Session]
    CreateNew --> GenerateID[Generate Session ID]
    GenerateID --> SetCookie[Set Cookie]
    SetCookie --> InitData[Initialize Session Data]
    InitData --> End([Session Ready])
    
    CheckCookie -->|Yes| LoadData[Load Session Data]
    LoadData --> CheckExpiry{Session Expired?}
    
    CheckExpiry -->|Yes| DestroySession[Destroy Session]
    DestroySession --> CreateNew
    
    CheckExpiry -->|No| CheckActivity{Check Last Activity}
    CheckActivity --> UpdateActivity[Update Last Activity]
    UpdateActivity --> CheckLogin{User Logged In?}
    
    CheckLogin -->|Yes| ValidateUser[Validate User Data]
    ValidateUser --> CheckRole[Verify Role Permissions]
    CheckRole --> End
    
    CheckLogin -->|No| End
    
    style Start fill:#e3f2fd
    style End fill:#e8f5e9
```

## 11. Real-time Dashboard Statistics Flow

```mermaid
flowchart TD
    Start([Load Dashboard]) --> CallService[Call get_library_summary]
    CallService --> QueryPending[Query: Pending Requests<br/>COUNT WHERE status = requested]
    QueryPending --> QueryActive[Query: Active Loans<br/>COUNT WHERE status = approved<br/>AND returned_date IS NULL]
    QueryActive --> QueryOverdue[Query: Overdue<br/>COUNT WHERE due_date < NOW<br/>AND status = approved]
    QueryOverdue --> QueryFines[Query: Total Fines<br/>SUM(fine_amount)]
    QueryFines --> QueryBooks[Query: Total Books<br/>COUNT FROM books]
    QueryBooks --> QueryStock[Query: Total Stock<br/>COUNT FROM book_copies]
    QueryStock --> ProcessData[Process Query Results]
    ProcessData --> BuildArray[Build Statistics Array]
    BuildArray --> ReturnData[Return to View]
    ReturnData --> RenderCards[Render 6 Gradient Cards]
    RenderCards --> End([Dashboard Displayed])
    
    style Start fill:#e3f2fd
    style End fill:#e8f5e9
```

## 12. DataTable Integration Flow

```mermaid
flowchart TD
    Start([Page Load with Table]) --> LoadHTML[Render HTML Table]
    LoadHTML --> LoadData[Populate Table with PHP Data]
    LoadData --> DOMReady[Wait for DOMContentLoaded]
    DOMReady --> InitDT[Initialize DataTable]
    InitDT --> SetOptions[Set DataTable Options:<br/>pagination, search, sort]
    SetOptions --> ApplyStyle[Apply Custom Styling]
    ApplyStyle --> BindEvents[Bind Event Listeners]
    BindEvents --> Ready[DataTable Ready]
    Ready --> UserAction{User Interacts?}
    
    UserAction -->|Search| FilterData[Filter Table Data]
    UserAction -->|Sort| SortData[Sort Column]
    UserAction -->|Paginate| ChangePage[Change Page]
    
    FilterData --> UpdateView[Update Table View]
    SortData --> UpdateView
    ChangePage --> UpdateView
    UpdateView --> Ready
    
    UserAction -->|No| End([Table Ready])
    
    style Start fill:#e3f2fd
    style End fill:#e8f5e9
```
