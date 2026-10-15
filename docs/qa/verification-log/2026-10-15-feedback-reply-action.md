# Verification — Feedback reply Action + Form Requests (2026-10-15)

- Plan: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)

## Done
1. `FeedbackAttachmentStore` — แชร์การ persist ไฟล์ระหว่าง Create/Reply
2. Action `ReplyFeedbackTicket` + `StoreFeedbackReplyRequest` (JSON 422 ใน `failedValidation`)
3. Wire `FeedbackController::reply` / `adminUpdate`; ตัด `persistUploadedFiles` / `scheduleReplyNotifications` ออกจาก controller
4. Form Request `MergeFeedbackTicketsRequest` / `BulkDeleteFeedbackTicketsRequest`
5. Refactor `CreateFeedbackTicket` ให้ใช้ `FeedbackAttachmentStore`

## Tests
```
php vendor/phpunit/phpunit/phpunit --filter "/(StoreFeedbackReplyRequestTest|ReplyFeedbackTicketActionTest|StoreFeedbackRequestTest)/"
→ OK (6 tests, 9 assertions)

./vendor/bin/pint … → passed
```

## Note
- `FeedbackReplyTest` / `FeedbackStoreTest` ยัง skip บน sqlite ตาม setUp เดิม (ต้อง MySQL integration)
