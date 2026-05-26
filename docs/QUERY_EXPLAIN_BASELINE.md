# Query EXPLAIN Baseline

**สร้างเมื่อ:** 2026-05-26 14:16:04
**Connection:** mysql / tesgroup

## transaction_index_recent

```sql
SELECT t.id, t.doc_date, t.hospital_id FROM tb_transaction t
                WHERE t.inactive = 0 AND t.doc_date BETWEEN '2026-04-26' AND '2026-05-26'
                ORDER BY t.doc_date DESC LIMIT 15
```

| id | select_type | table | type | possible_keys | key | rows | Extra |
|----|-------------|-------|------|---------------|-----|------|-------|
| 1 | SIMPLE | t | range | idx_transaction_inactive_timeout_docdate,idx_transaction_inactive_updated_at,idx_transaction_docdate_inactive_created_at | idx_transaction_docdate_inactive_created_at | 34 | Using where |

## transaction_dtl_by_tx

```sql
SELECT d.id, d.qr_id FROM tb_transaction_dtl d
                WHERE d.transaction_id = 1 AND d.inactive = 0 AND d.delete_at IS NULL
```

| id | select_type | table | type | possible_keys | key | rows | Extra |
|----|-------------|-------|------|---------------|-----|------|-------|
| 1 | SIMPLE | d | ref | idx_transaction_dtl_transaction_inactive | idx_transaction_dtl_transaction_inactive | 1 | Using where |

## transaction_worker_by_tx

```sql
SELECT w.user_id FROM tb_transaction_worker w
                WHERE w.transaction_id = 1 AND w.inactive = 0
```

| id | select_type | table | type | possible_keys | key | rows | Extra |
|----|-------------|-------|------|---------------|-----|------|-------|
| 1 | SIMPLE | w | ref | uq_tx_worker_role_seq,idx_tx_worker_transaction | uq_tx_worker_role_seq | 1 | Using where |

## hospital_primary_email

```sql
SELECT h.id FROM tb_hospital h
                WHERE EXISTS (
                    SELECT 1 FROM tb_hospital_email e
                    WHERE e.hospital_id = h.id AND e.inactive = 0 AND e.label = 'primary'
                ) LIMIT 10
```

| id | select_type | table | type | possible_keys | key | rows | Extra |
|----|-------------|-------|------|---------------|-----|------|-------|
| 1 | PRIMARY | e | ALL | uq_hospital_email_label,idx_hospital_email_hospital |  | 3156 | Using where |
| 1 | PRIMARY | h | eq_ref | PRIMARY | PRIMARY | 1 |  |

## hospital_contract_workers

```sql
SELECT w.user_id FROM tb_hospital_contract_worker w
                WHERE w.contract_id = 1 AND w.inactive = 0
```

| id | select_type | table | type | possible_keys | key | rows | Extra |
|----|-------------|-------|------|---------------|-----|------|-------|
| 1 | SIMPLE | w | ref | uq_hc_worker_role_seq,idx_hc_worker_contract | uq_hc_worker_role_seq | 1 | Using where |
