-- ============================================================
-- PRODUCTION DATABASE AUDIT QUERIES
-- Run these on production to validate data consistency
-- ============================================================

-- QUERY 1: Check for old 'subscription' type (should not exist)
-- ============================================================
SELECT 'QUERY 1: Check for old subscription type' as query_name;
SELECT 
    id, 
    type, 
    status, 
    parent_invoice_id,
    company_id,
    created_at
FROM invoices 
WHERE type IN ('subscription', 'Subscription')
LIMIT 20;


-- QUERY 2: All Assinatura masters (no parent)
-- ============================================================
SELECT 'QUERY 2: All Assinatura masters (parent_invoice_id IS NULL)' as query_name;
SELECT 
    id, 
    type,
    company_id, 
    status, 
    parent_invoice_id,
    is_recurring,
    infinite_recurrence,
    recurrence_period,
    total_cycles,
    created_at
FROM invoices 
WHERE type = 'Assinatura' 
  AND parent_invoice_id IS NULL
ORDER BY company_id, created_at DESC;


-- QUERY 3: All Assinatura children (with parent)
-- ============================================================
SELECT 'QUERY 3: All Assinatura children (parent_invoice_id IS NOT NULL)' as query_name;
SELECT 
    id, 
    type,
    company_id, 
    status, 
    parent_invoice_id,
    is_recurring,
    cycle_number,
    created_at,
    (SELECT status FROM invoices WHERE id = parent_invoice_id) as parent_status
FROM invoices 
WHERE type = 'Assinatura' 
  AND parent_invoice_id IS NOT NULL
ORDER BY parent_invoice_id, cycle_number;


-- QUERY 4: Masters with canceled children (should exclude from Ativo count)
-- ============================================================
SELECT 'QUERY 4: Masters with canceled children' as query_name;
SELECT 
    i.id as master_id, 
    i.company_id,
    i.status as master_status,
    COUNT(c.id) as canceled_child_count,
    GROUP_CONCAT(c.id) as canceled_child_ids,
    i.created_at
FROM invoices i
LEFT JOIN invoices c ON c.parent_invoice_id = i.id AND c.status = 'canceled'
WHERE i.type = 'Assinatura' 
  AND i.parent_invoice_id IS NULL
  AND c.id IS NOT NULL
GROUP BY i.id
ORDER BY i.company_id, i.created_at DESC;


-- QUERY 5: Active masters (for each company)
-- ============================================================
SELECT 'QUERY 5: Active masters by company (no canceled children)' as query_name;
SELECT 
    i.company_id,
    COUNT(DISTINCT i.id) as active_masters,
    SUM(CASE WHEN i.status = 'paid' THEN i.total ELSE 0 END) as valor_pago,
    COUNT(DISTINCT CASE WHEN i.status = 'paid' THEN i.id ELSE NULL END) as count_paid
FROM invoices i
WHERE i.type = 'Assinatura' 
  AND i.parent_invoice_id IS NULL
  AND i.status != 'canceled'
  AND NOT EXISTS (
    SELECT 1 FROM invoices c 
    WHERE c.parent_invoice_id = i.id 
    AND c.status = 'canceled'
  )
GROUP BY i.company_id
ORDER BY i.company_id;


-- QUERY 6: Subscription status breakdown
-- ============================================================
SELECT 'QUERY 6: Assinatura status breakdown (all invoices, both master and child)' as query_name;
SELECT 
    status,
    CASE 
        WHEN parent_invoice_id IS NULL THEN 'MASTER'
        ELSE 'CHILD'
    END as invoice_type,
    COUNT(*) as count,
    SUM(total) as total_value
FROM invoices 
WHERE type = 'Assinatura'
GROUP BY status, invoice_type
ORDER BY invoice_type, status;


-- QUERY 7: Recurring configuration analysis
-- ============================================================
SELECT 'QUERY 7: Recurring configuration patterns' as query_name;
SELECT 
    is_recurring,
    infinite_recurrence,
    recurrence_period,
    total_cycles,
    COUNT(*) as count
FROM invoices 
WHERE type = 'Assinatura' 
  AND parent_invoice_id IS NULL
GROUP BY is_recurring, infinite_recurrence, recurrence_period, total_cycles
ORDER BY is_recurring DESC, infinite_recurrence DESC;


-- QUERY 8: Check data integrity - children without parents
-- ============================================================
SELECT 'QUERY 8: INTEGRITY CHECK: Children without valid parents' as query_name;
SELECT 
    c.id as child_id, 
    c.company_id,
    c.parent_invoice_id,
    c.status,
    c.created_at
FROM invoices c
WHERE c.type = 'Assinatura' 
  AND c.parent_invoice_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM invoices p 
    WHERE p.id = c.parent_invoice_id
    AND p.type = 'Assinatura'
  )
LIMIT 20;


-- QUERY 9: Check data integrity - masters marked as children of deleted invoices
-- ============================================================
SELECT 'QUERY 9: INTEGRITY CHECK: Orphaned invoices' as query_name;
SELECT 
    i.id, 
    i.type,
    i.company_id,
    i.status,
    i.parent_invoice_id
FROM invoices i
WHERE i.type = 'Assinatura'
  AND i.parent_invoice_id IS NOT NULL
  AND i.parent_invoice_id NOT IN (SELECT id FROM invoices WHERE type = 'Assinatura')
LIMIT 20;


-- QUERY 10: Complete company subscription metrics
-- ============================================================
SELECT 'QUERY 10: Complete metrics per company (for validation)' as query_name;
SELECT 
    c.id as company_id,
    c.name as company_name,
    COALESCE((
        SELECT COUNT(DISTINCT i.id)
        FROM invoices i
        WHERE i.company_id = c.id
        AND i.type = 'Assinatura'
        AND i.parent_invoice_id IS NULL
        AND i.status != 'canceled'
        AND NOT EXISTS (
            SELECT 1 FROM invoices ch
            WHERE ch.parent_invoice_id = i.id
            AND ch.status = 'canceled'
        )
    ), 0) as total_ativo,
    
    COALESCE((
        SELECT SUM(i.total)
        FROM invoices i
        WHERE i.company_id = c.id
        AND i.type = 'Assinatura'
        AND i.status = 'paid'
    ), 0) as valor_total_pago,
    
    COALESCE((
        SELECT COUNT(*)
        FROM invoices i
        WHERE i.company_id = c.id
        AND i.type = 'Assinatura'
        AND i.status = 'canceled'
    ), 0) as total_cancelados
FROM companies c
ORDER BY c.id;


-- ============================================================
-- EXECUTION SUMMARY
-- ============================================================
-- These queries should be run in order:
-- 1. Check for type mismatches (Query 1)
-- 2. Understand master structure (Query 2)
-- 3. Understand children structure (Query 3)
-- 4. Identify problematic masters (Query 4)
-- 5. Calculate active metrics (Query 5)
-- 6. See overall status breakdown (Query 6)
-- 7. Review recurrence patterns (Query 7)
-- 8-9. Integrity checks (Query 8-9)
-- 10. Generate final metrics for validation (Query 10)
--
-- Expected Results:
-- • Query 1: Should be EMPTY (no old 'subscription' type)
-- • Query 2: Should show multiple Assinatura masters
-- • Query 3: Should show children with parent_invoice_id > 0
-- • Query 4: Shows masters that need exclusion
-- • Query 5: Calculated active metrics per company
-- • Query 6: Status breakdown showing masters vs children
-- • Query 7: Recurring configuration patterns
-- • Query 8-9: Should be minimal/empty (data integrity check)
-- • Query 10: Final validation metrics
-- ============================================================
