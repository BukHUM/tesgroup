# ERD

Prefix ตาราง: `{{TABLE_PREFIX}}` — อัปเดตไฟล์นี้ทุกครั้งที่มี migration

```mermaid
erDiagram
    crm_customers ||--o{ crm_orders : places
    crm_orders ||--|{ crm_order_items : contains
    crm_products ||--o{ crm_order_items : "sold as"
    users ||--o{ crm_user_preferences : has

    crm_customers {
        bigint id PK
        char public_id UK "ULID"
        varchar name
        varchar email UK
        datetime created_at
    }
    crm_orders {
        bigint id PK
        char public_id UK
        bigint customer_id FK
        varchar status "enum OrderStatus"
        decimal total_amount "15,2"
        datetime created_at
    }
    crm_user_preferences {
        bigint id PK
        bigint user_id FK "users, cascade"
        varchar key "unique(user_id,key)"
        json value
    }
```
