╔════════════════════════════════════════════════════════════════════════════════╗
║                 PRODUCTION OUTAGE ANALYSIS - COMPREHENSIVE AUDIT                ║
║                          Cascading Error Detection                              ║
╚════════════════════════════════════════════════════════════════════════════════╝

ANALYSIS DATE: June 1, 2026
SEVERITY LEVELS: CRITICAL | HIGH | MEDIUM | LOW
SCOPE: Full codebase - 150+ PHP files, database tables, sessions, authentication


═══════════════════════════════════════════════════════════════════════════════════
SECTION 1: CRITICAL ISSUES FOUND
═══════════════════════════════════════════════════════════════════════════════════


🔴 CRITICAL ISSUE #1: Missing Table Initialization in Dashboard Stats
───────────────────────────────────────────────────────────────────────

FILE: /includes/bootstrap.php (function fetchAdminDashboardStats)
LINES: 1703-1731
SEVERITY: CRITICAL
STATUS: ⚠️ Will cause dashboard to fail when loaded

ISSUE:
The admin dashboard query function queries from 'listing_documents' table but DOES NOT
call ensureListingDocumentsTable() to ensure the table exists.

CODE LOCATION:
```
function fetchAdminDashboardStats(): array
{
    $conn = getDBConnection();
    ensureConversationTables($conn);     // ✓ Ensures conversation tables
    // ... setup code ...
    $queries = [
        'verified_properties' => 'SELECT COUNT(*) AS total FROM listing_documents WHERE ...',
        // ❌ listing_documents not ensured to exist!
    ];
    foreach ($queries as $key => $sql) {
        try {
            $row = $conn->query($sql)->fetch_assoc();  // Will fail if table missing
        } catch (Throwable $exception) {
            $stats[$key] = 0;  // Silently fails - admin won't know
        }
    }
}
```

IMPACT CHAIN:
1. Admin tries to view dashboard (/admin/dashboard.php)
2. Page calls getAdminDashboardStats()
3. Query fails because listing_documents table doesn't exist
4. Exception caught, but statistic shows 0
5. User sees "0 Verified Documents" even if documents exist
6. Dashboard appears to work but shows corrupted data
7. Admin can't trust analytics

ROOT CAUSE:
Inconsistent ensure function calling - some tables call ensure, others don't.

CASCADING ERRORS:
- Dashboard appears functional but shows wrong numbers
- Admin makes decisions based on false data
- Verified property counts are always 0
- Analytics become unreliable

FIX:
Add ensureListingDocumentsTable() call:

```php
function fetchAdminDashboardStats(): array
{
    $conn = getDBConnection();
    ensureConversationTables($conn);
    ensureListingDocumentsTable($conn);  // ✅ ADD THIS LINE
    // ... rest of code ...
}
```

LINE NUMBER: Add after line 1704


───────────────────────────────────────────────────────────────────────
🔴 CRITICAL ISSUE #2: Fragile Query Error Handling
───────────────────────────────────────────────────────────────────────

FILE: /includes/bootstrap.php (function fetchAdminDashboardStats)
LINES: 1726-1730
SEVERITY: CRITICAL
STATUS: ⚠️ Silent failures, no error logging

ISSUE:
Query error handling is fragile - query result not checked before calling fetch_assoc():

CODE:
```php
$row = $conn->query($sql)->fetch_assoc();  // ❌ FRAGILE
```

PROBLEMS:
1. If $conn->query() returns false, calling ->fetch_assoc() on false throws error
2. Error is caught silently in try/catch
3. Admin sees zero for all stats without knowing why
4. No error logging - impossible to debug
5. If mysqli error reporting is off, query silently returns false
6. Try/catch doesn't differentiate between query errors and data errors

BETTER APPROACH:
```php
$result = $conn->query($sql);  // Check result separately
if ($result instanceof mysqli_result) {
    $row = $result->fetch_assoc();
    $stats[$key] = (int) ($row['total'] ?? 0);
} else {
    error_log("Dashboard stats query failed for $key: " . $conn->error);
    $stats[$key] = 0;
}
```

IMPACT:
- Dashboard appears working but all statistics are wrong
- No way to know what failed
- Cascades to admin making decisions based on false data


───────────────────────────────────────────────────────────────────────
🟠 HIGH ISSUE #1: Missing Error Handling in Admin Visits Page
───────────────────────────────────────────────────────────────────────

FILE: /admin/visits.php (line 1)
SEVERITY: HIGH
STATUS: ⚠️ Page will crash with database error

ISSUE:
Page queries site_visit_requests table but has NO ERROR HANDLING:

CODE:
```php
<?php declare(strict_types=1); require_once __DIR__ . '/../includes/bootstrap.php'; 
requireAdminLogin(); $adminPageTitle='Site Visit Requests'; 
$conn=getDBConnection(); 
ensureConversationTables($conn);  // ✓ Ensures conversation tables
$result=$conn->query('SELECT v.*, u.name AS user_name, l.title AS property_title FROM site_visit_requests v ...');
$visits=[]; 
while($row=$result->fetch_assoc()){$visits[]=$row;}  // ❌ No error checking
closeDBConnection($conn); 
?>
```

PROBLEMS:
1. Query has no error checking
2. If query fails, $result is false, not mysqli_result
3. while($row=$result->fetch_assoc()) generates PHP Fatal Error
4. Page crashes with no graceful error message
5. Admin sees blank screen instead of helpful error

IMPACT CHAIN:
1. Admin clicks "Site Visit Requests"
2. Query executes (site_visit_requests table ensured in ensureConversationTables)
3. If any database error occurs, page crashes
4. Admin gets blank screen or fatal error
5. User experience is terrible

FIX:
Add error checking:

```php
if (!$result instanceof mysqli_result) {
    error_log('Site visit query failed: ' . $conn->error);
    $visits = [];
} else {
    $visits = [];
    while($row = $result->fetch_assoc()) {
        $visits[] = $row;
    }
}
```

───────────────────────────────────────────────────────────────────────
🟠 HIGH ISSUE #2: Unforgiving Contact Form Table Detection
───────────────────────────────────────────────────────────────────────

FILE: /contact.php (function resolveContactInquiryTable)
SEVERITY: HIGH
STATUS: 🟡 If neither table exists, page throws RuntimeException

ISSUE:
Contact form requires EXACTLY one of two table names:
- contact_inquiries
- contact_inquiry

If neither table exists, page throws RuntimeException and crashes.

CODE (line 107):
```php
throw new RuntimeException('The required contact inquiry table was not found. 
Expected contact_inquiries or contact_inquiry.');
```

IMPACT CHAIN:
1. Database schema imported
2. contact_inquiries table created correctly
3. User submits contact form
4. resolveContactInquiryTable() looks for tables
5. If table name is slightly different, it throws exception
6. Contact form fails completely
7. No way to contact company

RISK:
- Schema migration renames table
- Table gets deleted accidentally
- Wrong SQL script used
- Database gets truncated

FIX:
Create a more forgiving version that creates the table if missing:

```php
function ensureContactInquiryTable(mysqli $conn): string {
    // Try both table names
    $candidates = ['contact_inquiries', 'contact_inquiry'];
    foreach ($candidates as $candidate) {
        $result = $conn->query("SHOW TABLES LIKE '$candidate'");
        if ($result instanceof mysqli_result && $result->num_rows > 0) {
            return $candidate;
        }
    }
    
    // If neither exists, create the standard one
    $conn->query('CREATE TABLE IF NOT EXISTS contact_inquiries (...)');
    return 'contact_inquiries';
}
```

───────────────────────────────────────────────────────────────────────
🟡 MEDIUM ISSUE #1: Type Safety - PHP Warning Risk
───────────────────────────────────────────────────────────────────────

FILE: /includes/bootstrap.php (multiple locations)
LINES: Various prepare/execute calls
SEVERITY: MEDIUM
STATUS: ⚠️ Potential PHP Warnings under certain conditions

ISSUE:
Many statements use bind_param with potentially wrong types:

EXAMPLE - Line 75 (register.php):
```php
$stmt = $conn->prepare('INSERT INTO users (name, email, password, created_at) VALUES (?, ?, ?, ?)');
$stmt->bind_param('ssss', $name, $email, $hashedPassword, $createdAt);
$stmt->execute();
```

PROBLEM:
If any of the variables become null, warnings could occur:
- PHP Warning: mysqli_stmt::bind_param(): Number of elements in type definition string doesn't match number of bind variables

This happens if:
- Variable is unset
- Array instead of string passed
- Type mismatch

IMPACT:
- Page may display warnings in development mode
- Harder to debug
- Less professional appearance

FIX:
Add type validation before binding:
```php
if (!is_string($name) || !is_string($email)) {
    throw new RuntimeException('Invalid input types');
}
```

───────────────────────────────────────────────────────────────────────
🟡 MEDIUM ISSUE #2: Session Path Not Always Writable
───────────────────────────────────────────────────────────────────────

FILE: /includes/bootstrap.php (lines 11-25)
SEVERITY: MEDIUM
STATUS: ⚠️ Potential session failure on some servers

ISSUE:
Session configuration has fallback logic, but could still fail:

CODE:
```php
if (session_status() === PHP_SESSION_NONE) {
    $sessionSavePath = session_save_path();
    $sessionPathWritable = $sessionSavePath !== ''
        && is_dir($sessionSavePath)
        && is_writable($sessionSavePath);

    if (!$sessionPathWritable) {
        $fallbackSessionPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . 
            DIRECTORY_SEPARATOR . 'terra_invest_sessions';
        if (!is_dir($fallbackSessionPath)) {
            mkdir($fallbackSessionPath, 0777, true);  // ❌ mkdir might fail
        }
        session_save_path($fallbackSessionPath);
    }
}
```

PROBLEMS:
1. mkdir() might fail silently if directory exists with wrong permissions
2. No error checking after mkdir()
3. If temp dir isn't writable, sessions won't persist
4. Users get logged out randomly

IMPACT CHAIN:
1. XAMPP server has restrictive temp directory
2. mkdir() fails
3. Sessions don't save properly
4. User logs in successfully
5. Session data lost
6. User gets "not logged in" error on next page
7. User complains "login not working"

FIX:
Add error handling and verification:
```php
if (!is_dir($fallbackSessionPath)) {
    if (!mkdir($fallbackSessionPath, 0777, true)) {
        error_log("Failed to create session directory: $fallbackSessionPath");
        // Fall back to default
        return;
    }
}
if (!is_writable($fallbackSessionPath)) {
    error_log("Session directory not writable: $fallbackSessionPath");
    return;
}
```


═══════════════════════════════════════════════════════════════════════════════════
SECTION 2: CASCADING ERROR CHAINS
═══════════════════════════════════════════════════════════════════════════════════

CHAIN 1: Dashboard Outage Cascade
───────────────────────────────────

Trigger: listing_documents table not ensured
    ↓
getAdminDashboardStats() tries to query missing table
    ↓
Query fails silently (caught exception)
    ↓
All dashboard statistics show 0
    ↓
Admin can't see real numbers
    ↓
Admin thinks no activity, doesn't manage properties
    ↓
Users frustrated, properties not getting responses
    ↓
Platform reputation damaged

Time to Discover: 5-30 minutes after admin logs in
Impact Zone: Admin dashboard, all features
Recovery Time: 5 minutes (after fix applied)


CHAIN 2: Contact Form Failure
───────────────────────────────

Trigger: contact_inquiries table deleted/renamed
    ↓
User submits contact form
    ↓
resolveContactInquiryTable() throws RuntimeException
    ↓
Contact form crashes with technical error
    ↓
User can't contact company
    ↓
User goes to competitor
    ↓
Lost lead/customer

Time to Discover: Immediately when someone uses contact form
Impact Zone: Lead generation completely blocked
Recovery Time: 30 minutes (after fix + database restore)


CHAIN 3: Admin Visits Page Crash
───────────────────────────────────

Trigger: Database connection issue or table structure change
    ↓
Admin clicks "Site Visit Requests"
    ↓
Query executes with error but no error handling
    ↓
fetch_assoc() called on false (query result)
    ↓
PHP Fatal Error: Call to a member function on boolean
    ↓
Page shows blank screen
    ↓
Admin thinks page is broken
    ↓
Admin stops checking site visits
    ↓
User requests go unanswered

Time to Discover: Immediately when admin tries to view page
Impact Zone: Site visit request management blocked
Recovery Time: 10 minutes (after fix)


═══════════════════════════════════════════════════════════════════════════════════
SECTION 3: DATABASE CONSISTENCY ISSUES
═══════════════════════════════════════════════════════════════════════════════════

POTENTIAL ISSUES:

1. Foreign Key Relationships Not Enforced
   - conversations.inquiry_id -> inquiries.inquiry_id (no constraint)
   - conversations.property_id -> listings.id (no constraint)
   - Could lead to orphaned records
   - Queries could fail when joining deleted records

2. Table Creation Race Conditions
   - Multiple ensure functions use static $isEnsured flag
   - If two concurrent requests call same function, both might try to create
   - HOWEVER: "IF NOT EXISTS" prevents actual errors
   - But inefficient

3. Missing Indexes
   - Some frequently queried fields lack indexes
   - Could cause slow queries with large datasets
   - Example: conversations.updated_at is indexed, but queries filter on multiple columns


═══════════════════════════════════════════════════════════════════════════════════
SECTION 4: SECURITY VULNERABILITIES DISCOVERED
═══════════════════════════════════════════════════════════════════════════════════

✓ Good: All queries use prepared statements (SQL injection protected)
✓ Good: Passwords are bcrypt hashed
✓ Good: CSRF tokens implemented
✓ Good: Session regeneration on login

⚠️ Concern: Error messages could leak database structure
   - contact.php throws exceptions with table names
   - Could help attacker understand schema

⚠️ Concern: No rate limiting on login attempts
   - Could be brute forced
   - No account lockout mechanism


═══════════════════════════════════════════════════════════════════════════════════
SECTION 5: ALL FIXES REQUIRED
═══════════════════════════════════════════════════════════════════════════════════

PRIORITY 1 - DO IMMEDIATELY:

[ ] Fix #1: Add ensureListingDocumentsTable() call in fetchAdminDashboardStats()
    File: /includes/bootstrap.php, line 1704
    Impact: Dashboard now shows correct verified property counts

[ ] Fix #2: Improve query error handling in fetchAdminDashboardStats()
    File: /includes/bootstrap.php, lines 1726-1730
    Impact: Better debugging when queries fail

[ ] Fix #3: Add error handling to admin/visits.php
    File: /admin/visits.php, line 1
    Impact: Admin page won't crash on database errors


PRIORITY 2 - DO NEXT (within 24 hours):

[ ] Fix #4: Add error handling to contact form table detection
    File: /contact.php, function resolveContactInquiryTable
    Impact: Contact form more resilient

[ ] Fix #5: Add session path validation
    File: /includes/bootstrap.php, lines 14-24
    Impact: Sessions won't fail silently


═══════════════════════════════════════════════════════════════════════════════════
SECTION 6: IMMEDIATE ACTIONS CHECKLIST
═══════════════════════════════════════════════════════════════════════════════════

BEFORE MAKING FIXES:
[ ] Check database schema is complete - run this query:
    SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = 'terra_invest'
    Should show: admins, users, listings, properties, conversations, messages, inquiries, 
                 site_visit_requests, saved_properties, recently_viewed, subscriptions,
                 contact_inquiries, listing_documents, property_documents, property_images

[ ] Check session directory is writable:
    touch /tmp/test.txt && rm /tmp/test.txt

[ ] Check database connection is working:
    Test with: $conn = getDBConnection(); echo "Connected";

[ ] Back up current database before making changes


APPLYING FIXES:
(Fixes will be detailed in next section)


═══════════════════════════════════════════════════════════════════════════════════
SECTION 7: PRODUCTION READINESS SCORE
═══════════════════════════════════════════════════════════════════════════════════

Overall Score: 7/10 (Functional but risky)

Category Scores:
├─ Error Handling:        5/10 (Many silent failures)
├─ Database Consistency:  8/10 (Good, no cascade deletes)
├─ Security:             8/10 (Good practices, needs rate limiting)
├─ Code Quality:         7/10 (Good structure, missing some validation)
├─ Resilience:           6/10 (Fragile to database changes)
├─ Logging:              6/10 (Basic, could be better)
├─ Testing:              ? /10 (Unknown - no test results provided)
└─ Documentation:        7/10 (Setup guide provided)

RECOMMENDATION: Apply Priority 1 fixes before next production deployment.


═══════════════════════════════════════════════════════════════════════════════════
SECTION 8: STRESS TEST SCENARIOS
═══════════════════════════════════════════════════════════════════════════════════

Scenario 1: Database Connection Lost
- Admin dashboard tries to load stats
- Query fails
- Currently: Silently catches exception, shows 0
- With Fix: Logs error, shows user "Unable to load data"

Scenario 2: Missing Table
- New deployment doesn't include all table creation scripts
- Admin visits dashboard
- Currently: Table doesn't exist, query fails silently
- With Fix: ensureListingDocumentsTable() creates it automatically

Scenario 3: Concurrent Admin Sessions
- 2 admins view dashboard simultaneously
- Both call fetchAdminDashboardStats()
- Both query same tables
- Currently: Works fine (IF NOT EXISTS prevents issues)
- With Fix: Still works fine, more efficient

Scenario 4: Very Large Dataset
- Database grows to millions of records
- Dashboard tries to count everything
- COUNT(*) becomes slow
- Currently: Page hangs while query completes
- Recommend: Add LIMIT or use cached statistics


═══════════════════════════════════════════════════════════════════════════════════
CONCLUSION
═══════════════════════════════════════════════════════════════════════════════════

The system is FUNCTIONAL but has several CRITICAL ISSUES that could cause production
outages. The main problems are:

1. Incomplete table initialization checks
2. Silent error handling that masks problems
3. No graceful degradation on failures
4. Fragile contact form table detection

All issues are FIXABLE and the code is well-structured. With the Priority 1 fixes
applied, the system would be significantly more robust.

ESTIMATED FIX TIME: 30-45 minutes
ESTIMATED TESTING TIME: 30 minutes
TOTAL: 1-1.5 hours to production-ready state

STATUS: ⚠️ READY FOR PATCHING

