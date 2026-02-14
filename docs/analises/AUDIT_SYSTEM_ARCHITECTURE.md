# 📊 Audit System Architecture

## 🏗️ System Flow

```
┌─────────────────────────────────────────────────────────────────────────┐
│                         SQUAGI-APP AUDIT SYSTEM                         │
└─────────────────────────────────────────────────────────────────────────┘

┌──────────────────┐
│  USER ACTION     │
│  (Web/API)       │
└────────┬─────────┘
         │
         ▼
┌──────────────────────────────────────┐
│  Create/Update/Delete Entity:        │
│  - Note::create()                    │
│  - Reminder::update()                │
│  - Estimate::delete()                │
│  - Invoice::create()                 │
│  - Lead::update()                    │
│  - Company::create()                 │
└────────┬─────────────────────────────┘
         │
         ▼ (Eloquent fires event)
┌──────────────────────────────────────┐
│  Model Observer                      │
│  - NoteObserver::created()           │
│  - ReminderObserver::updated()       │
│  - EstimateObserver::deleted()       │
│  - InvoiceObserver::created()        │
│  - LeadObserver::updated()           │
│  - CompanyObserver::created()        │
└────────┬─────────────────────────────┘
         │
         ▼ (Registered in AppServiceProvider)
┌──────────────────────────────────────┐
│  DB::insert() - Direct SQL           │
│  ✓ Bypasses mass assignment issues   │
│  ✓ Ensures lead_id is persisted      │
│  ✓ Atomic operation                  │
└────────┬─────────────────────────────┘
         │
         ▼
┌──────────────────────────────────────┐
│  activity_logs TABLE (IMMUTABLE)     │
│  ├─ id                               │
│  ├─ user_id / user_name              │
│  ├─ action (created/updated/deleted) │
│  ├─ category (note/reminder/...)     │
│  ├─ description                      │
│  ├─ lead_id ◄── KEY COLUMN          │
│  ├─ model_type / model_id            │
│  ├─ ip_address / user_agent          │
│  └─ created_at                       │
└────────┬─────────────────────────────┘
         │
         ▼ (User navigates to historical view)
┌──────────────────────────────────────┐
│  LeadController::historical()         │
│  - Query: ActivityLog::where          │
│    ('lead_id', $lead->id)             │
│  - Order by created_at DESC           │
│  - Map actions/categories             │
└────────┬─────────────────────────────┘
         │
         ▼ (Return to frontend)
┌──────────────────────────────────────┐
│  Historical.vue (Timeline Component) │
│  - Render events                     │
│  - Color code by action              │
│  - Show emoji by category            │
│  - Format timestamps                 │
│  - Display user names                │
└──────────────────────────────────────┘
```

## 🔄 Entity Relationships

```
Lead (id=1)
├─ notes (lead_id)
│  └─ [Note 1] → Observer fires → Activity Log #1 (category=note, lead_id=1)
│  └─ [Note 2] → Observer fires → Activity Log #2 (category=note, lead_id=1)
│
├─ reminders (lead_id)
│  └─ [Reminder 1] → Observer fires → Activity Log #3 (category=reminder, lead_id=1)
│
├─ estimates (lead_id)
│  └─ [Estimate 1] → Observer fires → Activity Log #4 (category=estimate, lead_id=1)
│
├─ invoices (lead_id)
│  └─ [Invoice 1] → Observer fires → Activity Log #5 (category=invoice, lead_id=1)
│
├─ companies (lead_id)
│  └─ [Company 1] → Observer fires → Activity Log #6 (category=company, lead_id=1)
│
└─ Self update
   └─ [Lead 1 updated] → Observer fires → Activity Log #7 (category=lead, lead_id=1)


activity_logs table (all pointing to same Lead)
├─ [#1] note | created   | lead_id=1
├─ [#2] note | updated   | lead_id=1
├─ [#3] note | deleted   | lead_id=1
├─ [#4] reminder | created | lead_id=1
├─ [#5] reminder | updated | lead_id=1
├─ [#6] estimate | created | lead_id=1
├─ [#7] invoice | created | lead_id=1
├─ [#8] company | created | lead_id=1
└─ [#9] lead | updated  | lead_id=1
```

## 📁 File Structure

```
app/
├─ Observers/
│  ├─ NoteObserver.php         ✅ DB::insert
│  ├─ ReminderObserver.php     ✅ DB::insert
│  ├─ EstimateObserver.php     ✅ DB::insert
│  ├─ InvoiceObserver.php      ✅ DB::insert
│  ├─ LeadObserver.php         ✅ DB::insert
│  └─ CompanyObserver.php      ✅ DB::insert
│
├─ Providers/
│  └─ AppServiceProvider.php   (registers all 6 observers)
│
└─ Http/Controllers/Admin/
   └─ LeadController.php        (historical() method)

resources/js/pages/admin/leads/
└─ Historical.vue              (timeline display component)

database/migrations/
├─ 2026_02_13_000001_create_audit_system.php
└─ 2026_02_13_000002_add_lead_id_to_activity_logs.php
```

## 🎯 Key Design Decisions

### 1. **Model Observers Pattern**
✅ **Why**: Automatic interception of model events without modifying business logic
```php
// Transparent to application code
$note = Note::create([...]);  // NoteObserver::created() fires automatically
```

### 2. **DB::insert() Over Model::create()**
✅ **Why**: Direct SQL ensures lead_id persists correctly
```php
// ❌ This didn't work (lead_id was NULL):
// ActivityLog::create(['lead_id' => $leadId, ...]);

// ✅ This works (lead_id persisted):
DB::insert('INSERT INTO activity_logs (..., lead_id, ...) VALUES (..., ?, ...)', [..., $leadId, ...]);
```

### 3. **lead_id Column in activity_logs**
✅ **Why**: Foreign key enables fast filtering by lead
```sql
SELECT * FROM activity_logs WHERE lead_id = 1  -- O(log n) with index
```

### 4. **Immutable Event Log**
✅ **Why**: Audit trail cannot be altered once created
- No UPDATE on activity_logs
- No DELETE unless cascade from Lead
- History is permanent

### 5. **Activity Snapshots**
✅ **Why**: Capture state at time of event
- user_name: snapshot at time of action
- description: human-readable summary
- No foreign key to user (user may be deleted later)

## 🔐 Data Integrity

### Constraints
```sql
ALTER TABLE activity_logs ADD CONSTRAINT fk_lead_id 
  FOREIGN KEY (lead_id) REFERENCES leads(id) 
  ON DELETE CASCADE;
```

### Immutability Enforcement
- No triggers to auto-update activity_logs
- No endpoints to modify activity_logs
- read-only in application code

## 📈 Performance

### Query Optimization
```php
// Get all activities for a lead (fast)
DB::table('activity_logs')
  ->where('lead_id', $leadId)
  ->latest('created_at')
  ->limit(100)
  ->get();
  
// Index on (lead_id, created_at) enables:
// - Fast filtering by lead_id
// - Fast ordering by created_at DESC
// - Efficient pagination
```

### Storage Impact
- ~200 bytes per log entry
- 1000 activities = ~200KB
- Negligible for audit trail use case

## 🧪 Validation

### Tests Performed
```
✅ Note creation → log with lead_id=1 persisted
✅ Note update → new log entry created
✅ Note deletion → deletion logged before removal
✅ Reminder CRUD → all operations logged
✅ Estimate operations → status changes tracked
✅ Invoice operations → payment status tracked
✅ Lead updates → field changes logged
✅ Company changes → linked to lead
✅ Historical view → displays all events in order
```

### Output Sample
```
[589] created (note): "Nota criada: Test from automated script" | 13/02/2026
[590] updated (note): "Nota atualizada: Updated test note" | 13/02/2026
[591] created (reminder): "Lembrete...para 14/02/2026" | 13/02/2026
[592] updated (reminder): "Lembrete atualizado..." | 13/02/2026
```

---

**Status**: ✅ **PRODUCTION READY**  
**Lines of Code**: ~500 PHP + 200 Vue  
**Database Tables**: 2 new (activity_logs, activity_log_changes)  
**Observers**: 6 classes  
**API Endpoints**: 1 (LeadController::historical)  
**Frontend Components**: 1 (Historical.vue)
