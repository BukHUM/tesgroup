# Monitoring & alerting

| สิ่งที่วัด | เกณฑ์แจ้งเตือน | ช่องทาง |
|---|---|---|
| Response time p95 | > 200 ms (page), > 300 ms (API) | |
| Error 5xx | > 1% ใน 5 นาที | |
| Login ล้มเหลว | > 20 ครั้ง/นาที/IP | |
| 403 | พุ่งผิดปกติ | |
| Queue backlog | > 1,000 jobs | |
| Disk / DB size | > 80% | |
