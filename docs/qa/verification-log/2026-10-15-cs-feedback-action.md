# Verification — Collection-satisfaction query merge + CreateFeedbackTicket (2026-10-15)

- Plan: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)

## Done
1. `CollectionSatisfactionReportService`: summary rated stats → 1 aggregate; surveyStatusCounts → 1 aggregate; `knownListTotal` ลด twin COUNT ของ paginate
2. `StoreFeedbackRequest` + `FeedbackAttachmentRules`
3. Action `CreateFeedbackTicket` — lock / duplicate / create / attachments / queue notify
4. `FeedbackController::store` บางลงเหลือ validate + เรียก Action + response

## Tests
```
php vendor/phpunit/phpunit/phpunit --filter "/(CollectionSatisfactionReportServiceTest|StoreFeedbackRequestTest)/"
→ OK (6 tests, 8 assertions)

php vendor/phpunit/phpunit/phpunit --filter FeedbackStoreTest
→ skipped (4) — ต้องการ MySQL integration ตาม setUp ของเทสเดิม

./vendor/bin/pint … → fixed/passed
```
