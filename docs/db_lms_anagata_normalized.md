// ============================================================
// DATABASE LMS ANAGATA - NORMALIZED VERSION
// ============================================================
// Improvement highlights:
// 1. Merged biodata into user_profiles (separated personal/professional)
// 2. Normalized repeated columns in lessons → lesson_media table
// 3. Course mentors → many-to-many relationship
// 4. User documents as normalized table
// 5. Bank accounts as separate table
// 6. Payment methods as reference table
// 7. Removed derived/computed fields
// 8. Consistent academic context via student_semesters
// 9. Clean separation of concerns
// ============================================================

// ============================================================
// ENUMS
// ============================================================

// Core enums (using consistent naming: lowercase, descriptive)
Enum "attendance_status" {
  "hadir"
  "tidak_hadir"
  "izin"
  "sakit"
}

Enum "certificate_status" {
  "diterbitkan"
  "belum_diterbitkan"
}

Enum "payment_status" {
  "pending"
  "completed"
  "failed"
  "refunded"
}

Enum "enrollment_status" {
  "aktif"
  "tidak_aktif"
  "lulus"
  "drop_out"
}

Enum "course_level" {
  "beginner"
  "intermediate"
  "advanced"
}

Enum "course_status" {
  "aktif"
  "nonaktif"
}

Enum "activity_status" {
  "aktif"
  "nonaktif"
}

Enum "activity_user_status" {
  "aktif"
  "nonaktif"
  "selesai"
}

Enum "student_semester_status" {
  "aktif"
  "tinggal_kelas"
  "lulus"
  "pindah"
}

Enum "user_status" {
  "aktif"
  "tidak_aktif"
  "cuti"
}

Enum "gender" {
  "laki_laki"
  "perempuan"
}

Enum "eraport_status" {
  "draft"
  "published"
  "revised"
  "void"
}

Enum "eraport_batch_status" {
  "draft"
  "validating"
  "ready"
  "published"
  "reopened"
}

Enum "eraport_template_layout_type" {
  "html"
  "background_overlay"
}

Enum "faq_feedback_type" {
  "helpful"
  "not_helpful"
}

Enum "helpdesk_ticket_status" {
  "open"
  "waiting"
  "closed"
}

Enum "helpdesk_sender_type" {
  "user"
  "admin"
  "guest"
  "system"
}

Enum "document_type" {
  "ktp"
  "foto_profil"
  "foto_3x4"
  "ttd"
  "ijazah"
  "sertifikat"
  "surat_tugas"
  "transkrip"
  "lainnya"
}

Enum "media_type" {
  "video"
  "file_materi"
  "attachment"
  "gambar"
}

Enum "log_action" {
  "create"
  "update"
  "delete"
  "restore"
  "login"
  "logout"
  "publish"
  "approve"
  "reject"
  "other"
}

// ============================================================
// REFERENCE / LOOKUP TABLES
// ============================================================

// Master data for jenjang pendidikan (educational levels)
Table "jenjang" {
  "id" bigint [pk, increment]
  "nama_jenjang" varchar(50) [not null]
  "kode" varchar(20) [unique]
  "description" text
  "urutan" int [not null, default: 0]
  "is_active" boolean [not null, default: true]
  "created_at" timestamp
  "updated_at" timestamp
  "deleted_at" timestamp
}

// Master data for kelas (classes/grade levels within a jenjang)
Table "kelas" {
  "id" bigint [pk, increment]
  "jenjang_id" bigint [not null]
  "nama" varchar(255) [not null]
  "alias" varchar(50)
  "description" text
  "is_active" boolean [not null, default: true]
  "created_at" timestamp
  "updated_at" timestamp
  "deleted_at" timestamp
}

// Master data for sekolah (schools/institutions)
Table "sekolah" {
  "id" bigint [pk, increment]
  "jenjang_id" bigint [not null]
  "nama_sekolah" varchar(255) [not null]
  "npsn" varchar(20) [unique]
  "alamat" text [not null]
  "kelurahan" varchar(100)
  "kecamatan" varchar(100)
  "kota" varchar(100)
  "provinsi" varchar(100)
  "kode_pos" varchar(10)
  "no_telepon" varchar(20)
  "email" varchar(255)
  "website" varchar(255)
  "is_active" boolean [not null, default: true]
  "created_at" timestamp
  "updated_at" timestamp
  "deleted_at" timestamp
}

// Master data for semesters / academic periods
Table "semesters" {
  "id" int [pk, increment]
  "name" varchar(50) [not null]
  "year" varchar(10) [not null]
  "start_date" date
  "end_date" date
  "is_active" boolean [not null, default: false]
  "created_at" timestamp
  "updated_at" timestamp
}

// Master data for programs
Table "programs" {
  "id" bigint [pk, increment]
  "nama_program" varchar(255) [not null]
  "deskripsi" text
  "is_active" boolean [not null, default: true]
  "created_at" timestamp
  "updated_at" timestamp
  "deleted_at" timestamp
}

// Master data for course categories
Table "kategoris" {
  "id" bigint [pk, increment]
  "nama_kategori" varchar(255) [not null]
  "description" text
  "is_active" boolean [not null, default: true]
  "created_at" timestamp
  "updated_at" timestamp
  "deleted_at" timestamp
}

// Payment methods reference
Table "payment_methods" {
  "id" int [pk, increment]
  "name" varchar(50) [not null, unique]
  "description" text
  "is_active" boolean [not null, default: true]
  "created_at" timestamp
  "updated_at" timestamp
}

// Insert initial data: Credit Card, Bank Transfer, Digital Wallet

// Kelas promotion mapping (for grade advancement)
Table "kelas_promotion_map" {
  "from_kelas_id" bigint [pk]
  "to_kelas_id" bigint
  "created_at" timestamp
  "updated_at" timestamp
}

// ============================================================
// AUTHENTICATION & USER MANAGEMENT
// ============================================================

// Core user identities (authentication only - minimal fields)
Table "users" {
  "id" bigint [pk, increment]
  "name" varchar(255) [not null]
  "email" varchar(255) [not null, unique]
  "email_is_placeholder" boolean [not null, default: false]
  "email_verified_at" timestamp
  "password" varchar(255) [not null]
  "remember_token" varchar(100)
  "is_active" boolean [not null, default: true]
  "last_login_at" timestamp
  "created_at" timestamp
  "updated_at" timestamp
  "deleted_at" timestamp
}

// User roles
Table "roles" {
  "id" bigint [pk, increment]
  "name" varchar(50) [not null, unique]
  "description" text
  "is_active" boolean [not null, default: true]
  "created_at" timestamp
  "updated_at" timestamp
}

// Many-to-many: users ↔ roles (a user can have multiple roles)
Table "user_roles" {
  "user_id" bigint [not null]
  "role_id" bigint [not null]
  "assigned_by" bigint
  "assigned_at" timestamp [not null, default: `now()`]
  "created_at" timestamp

  Indexes {
    (user_id, role_id) [unique]
  }
}

// Extended user profile (personal & professional info)
Table "user_profiles" {
  "id" bigint [pk, increment]
  "user_id" bigint [not null, unique]
  "nip" varchar(20) [unique]
  "nik" varchar(20) [unique]
  "nama_lengkap" varchar(255)
  "tempat_lahir" varchar(100)
  "tanggal_lahir" date
  "jenis_kelamin" gender
  "no_telepon" varchar(20)
  "alamat" text
  "pendidikan_terakhir" varchar(100)
  "pekerjaan" varchar(100)
  "instansi" varchar(255)
  "jabatan" varchar(255)
  "divisi" varchar(255)
  "bidang_pengajaran" text
  "media_sosial" varchar(255)
  "tanggal_bergabung" date
  "status" user_status [not null, default: 'aktif']
  "verified_by_admin_at" timestamp
  "verified_by_admin_id" bigint
  "created_at" timestamp
  "updated_at" timestamp
}

// User documents (normalized - one table for all document uploads)
Table "user_documents" {
  "id" bigint [pk, increment]
  "user_id" bigint [not null]
  "document_type" document_type [not null]
  "file_path" varchar(255) [not null]
  "file_name" varchar(255)
  "mime_type" varchar(100)
  "file_size" int
  "description" text
  "is_verified" boolean [not null, default: false]
  "verified_at" timestamp
  "verified_by" bigint
  "created_at" timestamp
  "updated_at" timestamp

  Indexes {
    (user_id, document_type)
  }
}

// User bank accounts (supports multiple accounts)
Table "user_bank_accounts" {
  "id" bigint [pk, increment]
  "user_id" bigint [not null]
  "nama_bank" varchar(255) [not null]
  "nama_pemilik" varchar(255) [not null]
  "no_rekening" varchar(255) [not null]
  "cabang" varchar(255)
  "is_primary" boolean [not null, default: false]
  "is_active" boolean [not null, default: true]
  "created_at" timestamp
  "updated_at" timestamp

  Indexes {
    (user_id, is_primary)
  }
}

// User academic context tracking over time
Table "student_semesters" {
  "id" bigint [pk, increment]
  "user_id" bigint [not null]
  "semester_id" int [not null]
  "kelas_id" bigint
  "sekolah_id" bigint
  "jenjang_id" bigint
  "status" student_semester_status [not null, default: 'aktif']
  "note" text
  "created_at" timestamp
  "updated_at" timestamp

  Indexes {
    (user_id, semester_id) [unique]
  }
}

// Password reset tokens
Table "password_reset_tokens" {
  "email" varchar(255) [not null]
  "token" varchar(255) [not null]
  "created_at" timestamp
  Indexes {
    (email) [unique]
  }
}

// User sessions
Table "sessions" {
  "id" varchar(255) [pk]
  "user_id" bigint
  "ip_address" varchar(45)
  "user_agent" text
  "payload" longtext [not null]
  "last_activity" int [not null]
}

// Email verification & admin verification used from users table directly

// ============================================================
// COURSE MANAGEMENT
// ============================================================

// Core courses/classes table
Table "courses" {
  "id" bigint [pk, increment]
  "nama_kelas" varchar(255) [not null]
  "kode_unik" varchar(255) [unique]
  "deskripsi" text
  "kategori_id" bigint [not null]
  "program_id" bigint
  "jenjang_id" bigint [not null]
  "kelas_id" bigint
  "sekolah_id" bigint
  "semester_id" int
  "level" course_level [not null]
  "status" course_status [not null, default: 'aktif']
  "waktu_mulai" date [not null]
  "waktu_akhir" date [not null]
  "harga" decimal(10,2)
  "jumlah_peserta_max" int [not null, default: 0]
  "rpp_drive_link" varchar(255)
  "silabus_pdf" varchar(255)
  "created_at" timestamp
  "updated_at" timestamp
  "deleted_at" timestamp
}

// Course mentors (many-to-many, replacing mentor_id/mentor_id_2/mentor_id_3)
Table "course_mentors" {
  "id" bigint [pk, increment]
  "course_id" bigint [not null]
  "user_id" bigint [not null]
  "role" varchar(50) [not null, default: 'mentor'] // 'mentor', 'co_mentor', 'assistant'
  "is_primary" boolean [not null, default: false]
  "assigned_at" timestamp [not null, default: `now()`]
  "created_at" timestamp

  Indexes {
    (course_id, user_id) [unique]
  }
}

// Course summaries per semester
Table "course_summaries" {
  "id" bigint [pk, increment]
  "semester_id" bigint [not null]
  "course_id" bigint [not null]
  "summary_text" longtext
  "approved_by" bigint
  "approved_at" datetime
  "created_at" timestamp
  "updated_at" timestamp

  Indexes {
    (semester_id, course_id) [unique]
  }
}

// ============================================================
// ENROLLMENTS
// ============================================================

Table "enrollments" {
  "id" bigint [pk, increment]
  "course_id" bigint [not null]
  "user_id" bigint [not null]
  "mentor_id" bigint
  "tanggal_daftar" timestamp [not null, default: `now()`]
  "tanggal_mulai" date
  "tanggal_selesai" date
  "status" enrollment_status [not null, default: 'aktif']
  "notes" text
  "created_at" timestamp
  "updated_at" timestamp

  Indexes {
    (course_id, user_id) [unique]
  }
}

// ============================================================
// MEETINGS & SESSIONS
// ============================================================

Table "meetings" {
  "id" bigint [pk, increment]
  "course_id" bigint [not null]
  "judul" varchar(255) [not null]
  "description" text
  "pertemuan_ke" int [not null]
  "tanggal_pelaksanaan" date [not null]
  "jam_mulai" time
  "jam_selesai" time
  "schedule_history" json
  "created_at" timestamp
  "updated_at" timestamp

  Indexes {
    (course_id, pertemuan_ke) [unique]
  }
}

// ============================================================
// LESSONS / COURSE MATERIALS
// ============================================================

Table "lessons" {
  "id" bigint [pk, increment]
  "course_id" bigint [not null]
  "pertemuan_id" bigint
  "judul" varchar(255)
  "konten" text
  "pertemuan_ke" int
  "created_at" timestamp
  "updated_at" timestamp
}

// Lesson media (normalized - replaces video_url1-3, file_materi1-5, attachment_url1-3)
Table "lesson_media" {
  "id" bigint [pk, increment]
  "lesson_id" bigint [not null]
  "media_type" media_type [not null]
  "url" varchar(255) [not null]
  "file_name" varchar(255)
  "mime_type" varchar(100)
  "file_size" int
  "description" varchar(255)
  "urutan" int [not null, default: 0]
  "created_at" timestamp

  Indexes {
    (lesson_id, media_type, urutan)
  }
}

// ============================================================
// ASSIGNMENTS & SUBMISSIONS
// ============================================================

Table "assignments" {
  "id" bigint [pk, increment]
  "meeting_id" bigint [not null]
  "judul" varchar(255) [not null]
  "deskripsi" text
  "file_attachment" varchar(255)
  "deadline" timestamp
  "max_nilai" int [not null, default: 100]
  "created_at" timestamp
  "updated_at" timestamp
}

Table "assignment_submissions" {
  "id" bigint [pk, increment]
  "assignment_id" bigint [not null]
  "user_id" bigint [not null]
  "file_submission" varchar(255)
  "catatan" text
  "nilai" int
  "feedback" text
  "submitted_at" timestamp [not null, default: `now()`]
  "created_at" timestamp
  "updated_at" timestamp

  Indexes {
    (assignment_id, user_id) [unique]
  }
}

// ============================================================
// SCORES & ASSESSMENTS
// ============================================================

Table "scores" {
  "id" bigint [pk, increment]
  "meeting_id" bigint [not null]
  "user_id" bigint [not null]
  "mentor_id" bigint [not null]
  "creativity_score" decimal(5,2)
  "program_score" decimal(5,2)
  "design_score" decimal(5,2)
  "total_score" decimal(5,2)
  "feedback" text
  "created_at" timestamp
  "updated_at" timestamp
  "deleted_at" timestamp

  Indexes {
    (meeting_id, user_id) [unique]
  }
}

// ============================================================
// PROJECTS
// ============================================================

Table "projects" {
  "id" bigint [pk, increment]
  "user_id" bigint [not null]
  "course_id" bigint
  "title" varchar(255) [not null]
  "html_code" longtext
  "css_code" longtext
  "js_code" longtext
  "file_path" varchar(255)
  "url_deploy" varchar(255)
  "created_at" timestamp
  "updated_at" timestamp
  "deleted_at" timestamp
}

// ============================================================
// ATTENDANCE
// ============================================================

// Attendance records - cleanly structured with single context
Table "attendances" {
  "id" bigint [pk, increment]
  "user_id" bigint [not null]
  "enrollment_id" bigint
  "meeting_id" bigint
  "activity_id" bigint
  "recorded_by_user_id" bigint
  "tanggal" date [not null]
  "waktu_absen" timestamp
  "status" attendance_status [not null]
  "longitude" decimal(10,7)
  "latitude" decimal(10,7)
  "file_attache" varchar(255)
  "ttd_digital" varchar(255)
  "notes" text
  "created_at" timestamp
  "updated_at" timestamp
  "deleted_at" timestamp

  Indexes {
    (user_id, meeting_id) [unique]
    (user_id, activity_id) [unique]
    (user_id, tanggal)
  }
}

// ============================================================
// MENTOR NOTES
// ============================================================

Table "mentor_notes" {
  "id" bigint [pk, increment]
  "meeting_id" bigint [not null]
  "materi" text
  "project" text
  "sikap_siswa" text
  "hambatan" text
  "solusi" text
  "masukan" text
  "lain_lain" text
  "created_at" timestamp
  "updated_at" timestamp
}

// ============================================================
// CERTIFICATES
// ============================================================

Table "certificates" {
  "id" bigint [pk, increment]
  "user_id" bigint [not null]
  "course_id" bigint
  "activity_id" bigint
  "kode_sertifikat" varchar(255) [not null, unique]
  "file_sertifikat" varchar(255) [not null]
  "tanggal_terbit" date [not null]
  "status" certificate_status [not null, default: 'belum_diterbitkan']
  "published_by" bigint
  "created_at" timestamp
  "updated_at" timestamp
}

// ============================================================
// ACTIVITIES (non-course events)
// ============================================================

Table "activities" {
  "id" bigint [pk, increment]
  "jenjang_id" bigint [not null]
  "nama_kegiatan" varchar(255) [not null]
  "deskripsi" text
  "waktu_mulai" datetime [not null]
  "waktu_akhir" datetime [not null]
  "status" activity_status [not null, default: 'aktif']
  "lokasi" varchar(255)
  "jumlah_peserta_max" int [not null, default: 0]
  "created_at" timestamp
  "updated_at" timestamp
  "deleted_at" timestamp
}

Table "activity_user" {
  "id" bigint [pk, increment]
  "user_id" bigint [not null]
  "activity_id" bigint [not null]
  "tanggal_mulai" date
  "tanggal_daftar" date
  "tanggal_selesai" date
  "status" activity_user_status [not null, default: 'aktif']
  "created_at" timestamp
  "updated_at" timestamp

  Indexes {
    (user_id, activity_id) [unique]
  }
}

// ============================================================
// PAYMENTS
// ============================================================

Table "payments" {
  "id" bigint [pk, increment]
  "user_id" bigint [not null]
  "course_id" bigint [not null]
  "amount" decimal(10,2) [not null]
  "payment_method_id" int
  "status" payment_status [not null, default: 'pending']
  "transaction_id" varchar(255) [unique]
  "payment_proof" varchar(255)
  "payment_date" timestamp [not null, default: `now()`]
  "notes" text
  "created_at" timestamp
  "updated_at" timestamp
}

// Payment history / audit trail
Table "payment_logs" {
  "id" bigint [pk, increment]
  "payment_id" bigint [not null]
  "from_status" payment_status
  "to_status" payment_status [not null]
  "changed_by" bigint
  "notes" text
  "created_at" timestamp [not null, default: `now()`]
}

// ============================================================
// E-RAPORT SYSTEM
// ============================================================

Table "eraport_templates" {
  "id" bigint [pk, increment]
  "name" varchar(150) [not null]
  "code" varchar(50) [unique]
  "layout_type" eraport_template_layout_type [not null, default: 'background_overlay']
  "view_path" varchar(255)
  "html" longtext
  "css" longtext
  "background_path" varchar(255)
  "field_map" json
  "jenjang_id" bigint
  "config" json
  "is_active" boolean [not null, default: true]
  "created_at" timestamp
  "updated_at" timestamp
}

Table "eraport_batches" {
  "id" bigint [pk, increment]
  "course_id" bigint [not null]
  "semester_id" bigint
  "template_id" bigint [not null]
  "semester_label" varchar(60) [not null]
  "status" eraport_batch_status [not null, default: 'draft']
  "created_by" bigint
  "published_by" bigint
  "reopened_by" bigint
  "published_at" timestamp
  "reopened_at" timestamp
  "reopen_reason" text
  "notes_admin" text
  "created_at" timestamp
  "updated_at" timestamp
}

Table "eraports" {
  "id" bigint [pk, increment]
  "batch_id" bigint [not null]
  "user_id" bigint [not null]
  "published_by" bigint
  "report_number" varchar(80) [not null, unique]
  "verify_token" varchar(64) [not null, unique]
  "version" int [not null, default: 1]
  "status" eraport_status [not null, default: 'draft']
  "snapshot_json" json
  "pdf_path" varchar(255)
  "published_at" timestamp
  "created_at" timestamp
  "updated_at" timestamp
}

// E-Raport entries - student scores per batch (removed computed attendance counts)
Table "eraport_entries" {
  "id" bigint [pk, increment]
  "batch_id" bigint [not null]
  "user_id" bigint [not null]
  "mentor_id" bigint
  "locked_by" bigint
  "platform" varchar(80)
  "category" varchar(120)
  "avg_project_score" decimal(5,2)
  "logic_score" decimal(5,2)
  "logic_predicate" varchar(30)
  "creativity_score" decimal(5,2)
  "creativity_predicate" varchar(30)
  "mentor_note" text
  "locked_at" timestamp
  "created_at" timestamp
  "updated_at" timestamp

  Indexes {
    (batch_id, user_id) [unique]
  }
}

// E-Raport revisions history
Table "eraport_revisions" {
  "id" bigint [pk, increment]
  "eraport_id" bigint [not null]
  "version" int [not null]
  "changed_by" bigint
  "reason" text
  "diff_json" json
  "created_at" timestamp
}

// ============================================================
// FAQ & HELPDESK
// ============================================================

Table "faqs" {
  "id" bigint [pk, increment]
  "question" varchar(255) [not null]
  "answer" text [not null]
  "category" varchar(100)
  "is_active" boolean [not null, default: true]
  "created_by" bigint
  "updated_by" bigint
  "deleted_by" bigint
  "created_at" timestamp
  "updated_at" timestamp
  "deleted_at" timestamp
}

Table "faq_feedback" {
  "id" bigint [pk, increment]
  "faq_id" bigint [not null]
  "user_id" bigint
  "guest_email" varchar(100)
  "feedback" faq_feedback_type [not null]
  "created_at" timestamp
}

Table "helpdesk_tickets" {
  "id" bigint [pk, increment]
  "user_id" bigint
  "guest_name" varchar(100)
  "guest_email" varchar(100)
  "guest_phone" varchar(255)
  "subject" varchar(255) [not null]
  "status" helpdesk_ticket_status [not null, default: 'open']
  "priority" varchar(20) [not null, default: 'normal']
  "closed_at" timestamp
  "created_at" timestamp
  "updated_at" timestamp
}

Table "helpdesk_messages" {
  "id" bigint [pk, increment]
  "ticket_id" bigint [not null]
  "user_id" bigint
  "guest_name" varchar(100)
  "sender_type" helpdesk_sender_type [not null]
  "message" text [not null]
  "file_attachment" varchar(255)
  "created_at" timestamp
  "updated_at" timestamp
}

// ============================================================
// CHAT & COMMUNICATION
// ============================================================

Table "chat_logs" {
  "id" bigint [pk, increment]
  "user_id" bigint
  "guest_name" varchar(100)
  "guest_email" varchar(100)
  "question" text [not null]
  "matched_answer" text
  "is_satisfied" boolean
  "created_at" timestamp
}

// ============================================================
// SCHOOL DOCUMENTS
// ============================================================

Table "school_documents" {
  "id" bigint [pk, increment]
  "sekolah_id" bigint [not null]
  "uploaded_by_user_id" bigint
  "document_type" varchar(50) [not null]
  "file_path" varchar(255) [not null]
  "file_name" varchar(255) [not null]
  "mime_type" varchar(100) [not null]
  "file_size" int [not null]
  "description" text
  "created_at" timestamp
  "updated_at" timestamp
}

// ============================================================
// AUDIT & LOGGING
// ============================================================

Table "logs" {
  "id" bigint [pk, increment]
  "user_id" bigint
  "action" log_action [not null]
  "entity_type" varchar(255) [not null]
  "entity_id" bigint
  "data_before" json
  "data_after" json
  "ip_address" varchar(45)
  "user_agent" text
  "created_at" timestamp [not null, default: `now()`]

  Indexes {
    (entity_type, entity_id)
    (user_id)
    (created_at)
  }
}

// ============================================================
// SYSTEM TABLES (unchanged from Laravel defaults)
// ============================================================

Table "cache" {
  "key" varchar(255) [pk]
  "value" mediumtext [not null]
  "expiration" int [not null]
}

Table "cache_locks" {
  "key" varchar(255) [pk]
  "owner" varchar(255) [not null]
  "expiration" int [not null]
}

Table "jobs" {
  "id" bigint [pk, increment]
  "queue" varchar(255) [not null]
  "payload" longtext [not null]
  "attempts" tinyint [not null]
  "reserved_at" int
  "available_at" int [not null]
  "created_at" int [not null]
}

Table "job_batches" {
  "id" varchar(255) [pk]
  "name" varchar(255) [not null]
  "total_jobs" int [not null]
  "pending_jobs" int [not null]
  "failed_jobs" int [not null]
  "failed_job_ids" longtext [not null]
  "options" mediumtext
  "cancelled_at" int
  "created_at" int [not null]
  "finished_at" int
}

Table "failed_jobs" {
  "id" bigint [pk, increment]
  "uuid" varchar(255) [not null, unique]
  "connection" text [not null]
  "queue" text [not null]
  "payload" longtext [not null]
  "exception" longtext [not null]
  "failed_at" timestamp [not null, default: `now()`]
}

Table "migrations" {
  "id" int [pk, increment]
  "migration" varchar(255) [not null]
  "batch" int [not null]
}

// ============================================================
// RELATIONSHIPS (Foreign Keys)
// ============================================================

// --- Jenjang / Kelas ---
Ref "kelas_jenjang_id_foreign" {
  "jenjang"."id" < "kelas"."jenjang_id" [delete: cascade]
}

// --- Sekolah ---
Ref "sekolah_jenjang_id_foreign" {
  "jenjang"."id" < "sekolah"."jenjang_id"
}

// --- Kelas Promotion ---
Ref "kpm_from_kelas_id_foreign" {
  "kelas"."id" < "kelas_promotion_map"."from_kelas_id" [update: cascade, delete: cascade]
}

Ref "kpm_to_kelas_id_foreign" {
  "kelas"."id" < "kelas_promotion_map"."to_kelas_id" [update: cascade, delete: set null]
}

// --- User Roles ---
Ref "user_roles_user_id_foreign" {
  "users"."id" < "user_roles"."user_id" [delete: cascade]
}

Ref "user_roles_role_id_foreign" {
  "roles"."id" < "user_roles"."role_id" [delete: cascade]
}

Ref "user_roles_assigned_by_foreign" {
  "users"."id" < "user_roles"."assigned_by" [delete: set null]
}

// --- User Profiles ---
Ref "user_profiles_user_id_foreign" {
  "users"."id" < "user_profiles"."user_id" [delete: cascade]
}

Ref "user_profiles_verified_by_foreign" {
  "users"."id" < "user_profiles"."verified_by_admin_id" [delete: set null]
}

// --- User Documents ---
Ref "user_documents_user_id_foreign" {
  "users"."id" < "user_documents"."user_id" [delete: cascade]
}

Ref "user_documents_verified_by_foreign" {
  "users"."id" < "user_documents"."verified_by" [delete: set null]
}

// --- User Bank Accounts ---
Ref "user_bank_accounts_user_id_foreign" {
  "users"."id" < "user_bank_accounts"."user_id" [delete: cascade]
}

// --- Student Semesters ---
Ref "ss_user_id_foreign" {
  "users"."id" < "student_semesters"."user_id" [update: cascade, delete: cascade]
}

Ref "ss_semester_id_foreign" {
  "semesters"."id" < "student_semesters"."semester_id" [update: cascade, delete: cascade]
}

Ref "ss_kelas_id_foreign" {
  "kelas"."id" < "student_semesters"."kelas_id" [update: cascade, delete: set null]
}

Ref "ss_sekolah_id_foreign" {
  "sekolah"."id" < "student_semesters"."sekolah_id" [update: cascade, delete: set null]
}

Ref "ss_jenjang_id_foreign" {
  "jenjang"."id" < "student_semesters"."jenjang_id" [update: cascade, delete: set null]
}

// --- Courses ---
Ref "courses_kategori_id_foreign" {
  "kategoris"."id" < "courses"."kategori_id"
}

Ref "courses_program_id_foreign" {
  "programs"."id" < "courses"."program_id" [delete: set null]
}

Ref "courses_jenjang_id_foreign" {
  "jenjang"."id" < "courses"."jenjang_id"
}

Ref "courses_kelas_id_foreign" {
  "kelas"."id" < "courses"."kelas_id" [delete: set null]
}

Ref "courses_sekolah_id_foreign" {
  "sekolah"."id" < "courses"."sekolah_id" [delete: set null]
}

Ref "courses_semester_id_foreign" {
  "semesters"."id" < "courses"."semester_id" [update: cascade, delete: set null]
}

// --- Course Mentors ---
Ref "course_mentors_course_id_foreign" {
  "courses"."id" < "course_mentors"."course_id" [delete: cascade]
}

Ref "course_mentors_user_id_foreign" {
  "users"."id" < "course_mentors"."user_id" [delete: cascade]
}

// --- Course Summaries ---
Ref "course_summaries_course_id_foreign" {
  "courses"."id" < "course_summaries"."course_id" [delete: cascade]
}

Ref "course_summaries_semester_id_foreign" {
  "semesters"."id" < "course_summaries"."semester_id"
}

Ref "course_summaries_approved_by_foreign" {
  "users"."id" < "course_summaries"."approved_by" [delete: set null]
}

// --- Enrollments ---
Ref "enrollments_course_id_foreign" {
  "courses"."id" < "enrollments"."course_id" [delete: cascade]
}

Ref "enrollments_user_id_foreign" {
  "users"."id" < "enrollments"."user_id" [delete: cascade]
}

Ref "enrollments_mentor_id_foreign" {
  "users"."id" < "enrollments"."mentor_id" [delete: set null]
}

// --- Meetings ---
Ref "meetings_course_id_foreign" {
  "courses"."id" < "meetings"."course_id" [delete: cascade]
}

// --- Lessons ---
Ref "lessons_course_id_foreign" {
  "courses"."id" < "lessons"."course_id" [delete: cascade]
}

Ref "lessons_pertemuan_id_foreign" {
  "meetings"."id" < "lessons"."pertemuan_id" [delete: set null]
}

// --- Lesson Media ---
Ref "lesson_media_lesson_id_foreign" {
  "lessons"."id" < "lesson_media"."lesson_id" [delete: cascade]
}

// --- Assignments ---
Ref "assignments_meeting_id_foreign" {
  "meetings"."id" < "assignments"."meeting_id" [delete: cascade]
}

// --- Assignment Submissions ---
Ref "assignment_submissions_assignment_id_foreign" {
  "assignments"."id" < "assignment_submissions"."assignment_id" [delete: cascade]
}

Ref "assignment_submissions_user_id_foreign" {
  "users"."id" < "assignment_submissions"."user_id" [delete: cascade]
}

// --- Scores ---
Ref "scores_meeting_id_foreign" {
  "meetings"."id" < "scores"."meeting_id" [delete: cascade]
}

Ref "scores_user_id_foreign" {
  "users"."id" < "scores"."user_id" [delete: cascade]
}

Ref "scores_mentor_id_foreign" {
  "users"."id" < "scores"."mentor_id" [delete: cascade]
}

// --- Projects ---
Ref "projects_user_id_foreign" {
  "users"."id" < "projects"."user_id" [delete: cascade]
}

Ref "projects_course_id_foreign" {
  "courses"."id" < "projects"."course_id" [delete: set null]
}

// --- Attendances ---
Ref "attendances_user_id_foreign" {
  "users"."id" < "attendances"."user_id" [delete: cascade]
}

Ref "attendances_enrollment_id_foreign" {
  "enrollments"."id" < "attendances"."enrollment_id" [delete: set null]
}

Ref "attendances_meeting_id_foreign" {
  "meetings"."id" < "attendances"."meeting_id" [delete: set null]
}

Ref "attendances_activity_id_foreign" {
  "activities"."id" < "attendances"."activity_id" [delete: set null]
}

Ref "attendances_recorded_by_user_id_foreign" {
  "users"."id" < "attendances"."recorded_by_user_id" [delete: set null]
}

// --- Mentor Notes ---
Ref "mentor_notes_meeting_id_foreign" {
  "meetings"."id" < "mentor_notes"."meeting_id" [delete: cascade]
}

// --- Certificates ---
Ref "certificates_user_id_foreign" {
  "users"."id" < "certificates"."user_id" [delete: cascade]
}

Ref "certificates_course_id_foreign" {
  "courses"."id" < "certificates"."course_id" [delete: set null]
}

Ref "certificates_activity_id_foreign" {
  "activities"."id" < "certificates"."activity_id" [delete: set null]
}

Ref "certificates_published_by_foreign" {
  "users"."id" < "certificates"."published_by" [delete: set null]
}

// --- Activities ---
Ref "activities_jenjang_id_foreign" {
  "jenjang"."id" < "activities"."jenjang_id"
}

// --- Activity User ---
Ref "activity_user_user_id_foreign" {
  "users"."id" < "activity_user"."user_id" [delete: cascade]
}

Ref "activity_user_activity_id_foreign" {
  "activities"."id" < "activity_user"."activity_id" [delete: cascade]
}

// --- Payments ---
Ref "payments_user_id_foreign" {
  "users"."id" < "payments"."user_id"
}

Ref "payments_course_id_foreign" {
  "courses"."id" < "payments"."course_id"
}

Ref "payments_payment_method_id_foreign" {
  "payment_methods"."id" < "payments"."payment_method_id" [delete: set null]
}

// --- Payment Logs ---
Ref "payment_logs_payment_id_foreign" {
  "payments"."id" < "payment_logs"."payment_id" [delete: cascade]
}

Ref "payment_logs_changed_by_foreign" {
  "users"."id" < "payment_logs"."changed_by" [delete: set null]
}

// --- E-Raport ---
Ref "fk_eraport_templates_jenjang" {
  "jenjang"."id" < "eraport_templates"."jenjang_id" [delete: set null]
}

Ref "fk_eraport_batches_course" {
  "courses"."id" < "eraport_batches"."course_id" [update: cascade, delete: cascade]
}

Ref "fk_eraport_batches_semester" {
  "semesters"."id" < "eraport_batches"."semester_id" [delete: set null]
}

Ref "fk_eraport_batches_template" {
  "eraport_templates"."id" < "eraport_batches"."template_id" [update: cascade]
}

Ref "fk_eraport_batches_created_by" {
  "users"."id" < "eraport_batches"."created_by" [update: cascade, delete: set null]
}

Ref "fk_eraport_batches_published_by" {
  "users"."id" < "eraport_batches"."published_by" [update: cascade, delete: set null]
}

Ref "fk_eraport_batches_reopened_by" {
  "users"."id" < "eraport_batches"."reopened_by" [update: cascade, delete: set null]
}

Ref "fk_eraports_batch" {
  "eraport_batches"."id" < "eraports"."batch_id" [update: cascade, delete: cascade]
}

Ref "fk_eraports_user" {
  "users"."id" < "eraports"."user_id" [update: cascade, delete: cascade]
}

Ref "fk_eraports_published_by" {
  "users"."id" < "eraports"."published_by" [update: cascade, delete: set null]
}

Ref "fk_eraport_entries_batch" {
  "eraport_batches"."id" < "eraport_entries"."batch_id" [update: cascade, delete: cascade]
}

Ref "fk_eraport_entries_user" {
  "users"."id" < "eraport_entries"."user_id" [update: cascade, delete: cascade]
}

Ref "fk_eraport_entries_mentor" {
  "users"."id" < "eraport_entries"."mentor_id" [update: cascade, delete: set null]
}

Ref "fk_eraport_entries_locked_by" {
  "users"."id" < "eraport_entries"."locked_by" [update: cascade, delete: set null]
}

Ref "fk_eraport_revisions_eraport" {
  "eraports"."id" < "eraport_revisions"."eraport_id" [update: cascade, delete: cascade]
}

Ref "fk_eraport_revisions_changed_by" {
  "users"."id" < "eraport_revisions"."changed_by" [update: cascade, delete: set null]
}

// --- School Documents ---
Ref "school_documents_sekolah_id_foreign" {
  "sekolah"."id" < "school_documents"."sekolah_id" [delete: cascade]
}

Ref "school_documents_uploaded_by_user_id_foreign" {
  "users"."id" < "school_documents"."uploaded_by_user_id" [delete: set null]
}

// --- FAQ ---
Ref "faqs_created_by_foreign" {
  "users"."id" < "faqs"."created_by" [delete: set null]
}

Ref "faqs_updated_by_foreign" {
  "users"."id" < "faqs"."updated_by" [delete: set null]
}

Ref "faqs_deleted_by_foreign" {
  "users"."id" < "faqs"."deleted_by" [delete: set null]
}

// --- FAQ Feedback ---
Ref "faq_feedback_faq_id_foreign" {
  "faqs"."id" < "faq_feedback"."faq_id" [delete: cascade]
}

Ref "faq_feedback_user_id_foreign" {
  "users"."id" < "faq_feedback"."user_id" [delete: set null]
}

// --- Helpdesk ---
Ref "helpdesk_tickets_user_id_foreign" {
  "users"."id" < "helpdesk_tickets"."user_id" [delete: set null]
}

Ref "helpdesk_messages_ticket_id_foreign" {
  "helpdesk_tickets"."id" < "helpdesk_messages"."ticket_id" [delete: cascade]
}

Ref "helpdesk_messages_user_id_foreign" {
  "users"."id" < "helpdesk_messages"."user_id" [delete: set null]
}

// --- Chat Logs ---
Ref "chat_logs_user_id_foreign" {
  "users"."id" < "chat_logs"."user_id" [delete: set null]
}

// --- Logs ---
Ref "logs_user_id_foreign" {
  "users"."id" < "logs"."user_id" [delete: set null]
}

// --- Sessions ---
Ref "sessions_user_id_foreign" {
  "users"."id" < "sessions"."user_id" [delete: cascade]
}