# Scratch Credentials Feature Implementation Guide

## Overview
Complete implementation of Scratch credentials management feature for student users, including:
- Database table for storing Scratch credentials
- CSV import functionality with sekolah_id support
- Dashboard display of Scratch credentials with password toggle
- Admin-only management capabilities

---

## Files Created/Modified

### 1. Database Migration
**File:** `database/migrations/2026_08_04_create_student_scratch_credentials_table.php`

Creates table `student_scratch_credentials` with:
- `id` (primary key)
- `user_id` (foreign key to users table)
- `scratch_username` (unique, nullable)
- `scratch_password` (nullable)
- `credentials_created_at` (timestamp)
- `credentials_updated_at` (timestamp)
- `timestamps` (created_at, updated_at)

```sql
CREATE TABLE student_scratch_credentials (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    scratch_username VARCHAR(255) UNIQUE NULLABLE,
    scratch_password VARCHAR(255) NULLABLE,
    credentials_created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    credentials_updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

**Migration Run Command:**
```bash
php artisan migrate --step
```

---

### 2. Model
**File:** `app/Models/StudentScratchCredentials.php`

```php
namespace App\Models;

class StudentScratchCredentials extends Model
{
    protected $table = 'student_scratch_credentials';
    protected $fillable = [
        'user_id',
        'scratch_username',
        'scratch_password',
        'credentials_created_at',
        'credentials_updated_at',
    ];
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
```

---

### 3. User Model Relationship
**File:** `app/Models/User.php`

Added relationship:
```php
public function scratchCredentials()
{
    return $this->hasOne(StudentScratchCredentials::class);
}
```

---

### 4. UserController Updates
**File:** `app/Http/Controllers/UserController.php`

#### Imports Added:
```php
use App\Models\Sekolah;
use App\Models\StudentScratchCredentials;
```

#### `showImportForm()` Method:
- Now retrieves `sekolahs` data
- Passes `$sekolahs` to the view for reference table display

#### `import()` Method:
- **New Column Detection:**
  - `sekolah_id` (optional) - for associating students with schools
  - `scratch_username` (optional) - Scratch account username
  - `scratch_password` (optional) - Scratch account password

- **Data Extraction:**
  - Extracts Scratch credentials if present in CSV
  - Extracts sekolah_id if present

- **Batch Processing:**
  - Inserts Scratch credentials in chunks of 500 records
  - Uses StudentScratchCredentials::insert() for efficiency

- **Success Message:**
  - Updated to show count of Scratch credentials imported

---

### 5. Import View
**File:** `resources/views/users/import.blade.php`

#### Updated CSV Format Documentation:
```
Required columns:
- nama (required)
- email (required)
- password (required)
- jenjang_id (required for peserta)
- kelas_id (required for peserta)

Optional columns:
- sekolah_id (optional)
- scratch_username (optional)
- scratch_password (optional)
```

#### Example CSV Format:
```csv
nama,email,password,jenjang_id,kelas_id,sekolah_id,scratch_username,scratch_password
Budi,budi@student.ruanganata.id,123456,1,1,1,budi_scratch,pass123
Siti,siti@student.ruanganata.id,123456,3,8,2,siti_scratch,pass456
```

#### New Reference Table:
- **Sekolah Reference Table** - displays available schools for sekolah_id mapping
  - Shows: id_sekolah, nama_sekolah
  - Helps admins identify correct sekolah_id values

---

### 6. PesertaController Updates
**File:** `app/Http/Controllers/PesertaController.php`

Added:
```php
use App\Models\StudentScratchCredentials;

public function index(Request $request, DashboardMetricsService $metrics)
{
    $data = $metrics->peserta($request->user()->id);
    
    // Load Scratch credentials for current user
    $scratchCredentials = StudentScratchCredentials::where('user_id', $request->user()->id)->first();
    $data['scratchCredentials'] = $scratchCredentials;
    
    return view('layouts.peserta.dashboard', $data);
}
```

---

### 7. Peserta Dashboard View
**File:** `resources/views/layouts/peserta/dashboard.blade.php`

#### New Scratch Credentials Card Section:
- **Display When:** Scratch credentials exist for the user
- **Features:**
  - Shows Scratch username
  - Shows password masked by default (••••••••)
  - Toggle button to show/hide password
  - Show button text: "Tampilkan" (Show)
  - Hide button text: "Sembunyikan" (Hide)
  - Information message about security

#### Card Design:
- Primary border (border-2)
- Light background color (#f8f9fa)
- Header with Scratch cat emoji (🐱) and title
- Two-column layout on md+ screens
- Warning message about not sharing credentials

#### JavaScript Toggle Function:
```javascript
function togglePassword() {
    const passwordDisplay = document.getElementById('passwordDisplay');
    const passwordMasked = document.getElementById('passwordMasked');
    const toggleText = document.getElementById('toggleText');
    
    if (passwordDisplay.style.display === 'none') {
        passwordDisplay.style.display = 'inline';
        passwordMasked.style.display = 'none';
        toggleText.textContent = 'Sembunyikan';
    } else {
        passwordDisplay.style.display = 'none';
        passwordMasked.style.display = 'inline';
        toggleText.textContent = 'Tampilkan';
    }
}
```

---

## Setup Instructions

### Step 1: Run Migration
```bash
php artisan migrate --step
```

This will create the `student_scratch_credentials` table.

### Step 2: Verify Model Relationships
Ensure the User model has the scratchCredentials relationship (already added).

### Step 3: Test Import Functionality
1. Navigate to admin panel
2. Go to Users > Import
3. You should see:
   - Schools reference table
   - Updated CSV format instructions with Scratch columns
   - Example CSV showing Scratch credentials

### Step 4: Create Test CSV
Example file `test_scratch_import.csv`:
```csv
nama,email,password,jenjang_id,kelas_id,sekolah_id,scratch_username,scratch_password
Test Student,test@example.com,password123,1,1,1,test_scratch_user,scratch_password123
```

### Step 5: Import Test Data
1. Upload CSV file
2. Select role "Peserta"
3. System will:
   - Create user records
   - Create student_scratch_credentials records
   - Show success message with counts

### Step 6: Verify Dashboard
1. Login as imported student
2. Navigate to /peserta/dashboard
3. See Scratch credentials card with:
   - Username display
   - Masked password with toggle button
   - Security information message

---

## CSV Import Workflow

### Column Requirements:

| Column | Required | For | Type | Description |
|--------|----------|-----|------|-------------|
| nama | Yes | All | String | Student name |
| email | Yes | All | Email | Student email |
| password | Yes | All | String | Account password |
| jenjang_id | Yes | Peserta | Integer | Grade/Level ID |
| kelas_id | Yes | Peserta | Integer | Class ID |
| sekolah_id | No | All | Integer | School ID |
| scratch_username | No | All | String | Scratch platform username |
| scratch_password | No | All | String | Scratch platform password |

### Validation Rules:
- `nama`: Cannot be empty
- `email`: Must be valid email format
- `email`: Must be unique (not already in system)
- `password`: Cannot be empty
- `jenjang_id`: Must exist for Peserta role
- `kelas_id`: Must exist and match jenjang_id for Peserta role
- `sekolah_id`: Must exist if provided
- `scratch_username`: Must be unique if provided

### Error Handling:
- Stops import on first validation error
- Shows error message with row number and reason
- Shows existing email errors (prevents duplicates)
- Validates Scratch credentials format

### Success Actions:
- Creates user records with auto-verified email
- Creates biodata for new users
- Creates student_scratch_credentials if credentials provided
- Returns success message with counts:
  - Total users imported
  - Total biodata created
  - Total Scratch credentials created

---

## Dashboard Features

### Scratch Credentials Card (Peserta View)

**Condition:** Displayed only if user has Scratch credentials

**Layout:**
```
┌─────────────────────────────────────────┐
│ 🐱 Akun Scratch Anda                   │  ← Header (Primary blue background)
├─────────────────────────────────────────┤
│                                         │
│ Username:                               │
│ [budi_scratch]                         │
│                                         │
│ Password:                               │
│ [••••••••]  [Tampilkan]                │
│                                         │
│ ℹ️ Gunakan kredensial ini untuk login   │
│    ke platform Scratch. Jangan bagikan  │
│    informasi ini kepada orang lain.     │
│                                         │
└─────────────────────────────────────────┘
```

**Features:**
- Username displayed in light alert box
- Password masked by default
- Toggle button to show/hide password
- Security warning message
- Responsive design (2 columns on MD+, 1 column on SM-)

---

## Database Relationships

```
users (1) ──→ (1) student_scratch_credentials
  ↓
  id ←─────── user_id (FK)
```

## Future Enhancements

1. **Password Encryption:** Encrypt scratch_password before storing
2. **Password Reset:** Allow students to reset Scratch credentials
3. **Audit Log:** Track when credentials are viewed
4. **Bulk Update:** Allow admins to update Scratch credentials
5. **Integration:** Auto-sync with Scratch API
6. **Expiry:** Set credential expiry dates
7. **Multiple Accounts:** Support multiple Scratch accounts per user

---

## Testing Checklist

- [ ] Migration runs successfully
- [ ] StudentScratchCredentials model loads correctly
- [ ] User model scratchCredentials relationship works
- [ ] Import form shows schools reference table
- [ ] Import form shows updated CSV instructions
- [ ] CSV import with Scratch credentials works
- [ ] Scratch credentials saved to database
- [ ] Dashboard displays credentials for user with credentials
- [ ] Dashboard doesn't show card for user without credentials
- [ ] Password toggle works correctly
- [ ] Password is masked on page load
- [ ] Password shows when toggle is clicked
- [ ] Password hides when toggle is clicked again
- [ ] Security message displays
- [ ] Multiple imports don't create duplicates
- [ ] sekolah_id is correctly saved during import

---

## Troubleshooting

### Migration Fails
**Issue:** "Table already exists"
**Solution:** 
```bash
php artisan migrate:rollback --step=1
php artisan migrate --step
```

### Import Fails - Duplicate Email
**Issue:** "Email sudah terdaftar"
**Solution:** Ensure all emails in CSV are unique and not in database

### Credentials Not Showing on Dashboard
**Issue:** Dashboard doesn't show Scratch card
**Solution:** 
1. Check if user has credentials in database
2. Verify PesertaController has been updated
3. Check if view file has been updated

### Password Toggle Not Working
**Issue:** Password toggle button doesn't function
**Solution:** Ensure JavaScript function `togglePassword()` is present in view

---

## Support

For issues or questions:
1. Check this implementation guide
2. Review the code comments in modified files
3. Verify all files are in place
4. Run database migrations
5. Clear Laravel caches: `php artisan cache:clear`