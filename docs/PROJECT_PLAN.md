# Project plan

## 1. Problem statement
NAVS yearbooks, graduation photos and school event pictures are kept as scattered printed copies, USB drives and social-media posts. Old batches are hard to find, photos get lost, each yearbook is laid out by hand every year, and graduates have no official way to get their yearbook or contact the school afterwards. The school needs **one place** to build and print yearbooks, keep each year's event records, and share them safely with verified alumni.

## 2. Stakeholders
| Group | Role in the project |
|---|---|
| School principal / administration | Owner, approves scope and go-live |
| Yearbook adviser and staff (editors) | Build yearbooks and event records |
| ICT coordinator / system administrator | Runs the system, approves accounts, backups |
| Data Protection Officer (DPO) | Privacy compliance (RA 10173) |
| Alumni (graduates) | End users of the portal |
| Capstone adviser and panel | Review and sign-off |
| Developers | Build, test, document, hand over |

## 3. Review of existing records and workflow
- Past yearbooks: printed copies and a few PDFs per batch; layouts made yearly in a desktop publishing tool; class lists kept as Excel sheets per section.
- Event photos: on teachers' phones and the school Facebook page; no yearly compilation.
- Alumni requests for yearbooks: handled informally by message.
- Consequences for the design: Excel import of graduate lists, a fixed yearbook structure (cover, vision/mission, messages, programme, honors, graduates by section, memories), a yearly events album, and a request flow in the portal chat.

## 4. Functional requirements (summary)
Yearbook management by school year and sections; photo upload, select, drag-and-drop, crop, replace; text and font editing; draft saving separate from publishing; print-ready duplex PDF; annual event archive with captions and a yearly document; alumni accounts, approval and communication; announcements; search and filtering; role-based access; audit log. Full list: *Digital_Archive_NAVS_Alumni_Communication_System_Requirements.pdf*.

## 5. Non-functional requirements
| Area | Requirement | How it is met |
|---|---|---|
| Performance | Pages load in < 3 s on ordinary connections; most actions < 1 s | Measured: median 0.77 s, slowest 2.36 s ([TESTING.md](TESTING.md)); pagination, caching, after-response jobs |
| Availability | Usable during school hours; planned maintenance announced | Maintenance page, health check `/up`, uptime monitor |
| Security | Role-based access, protected files, logged sensitive actions | See [TECHNICAL.md §8](TECHNICAL.md) |
| Privacy | RA 10173 compliance | [PRIVACY_COMPLIANCE.md](PRIVACY_COMPLIANCE.md) |
| Usability | Works for non-technical users on phones and computers | Bottom navigation, plain language, UAT |
| Accessibility | WCAG 2.1 AA for text contrast, keyboard use, labels | axe scans: 0 serious issues |
| Recoverability | Lose at most one day of data | Daily verified backups, off-site weekly copy, restore tests |
| Maintainability | Documented, tested, conventional Laravel | This documentation; 37 automated tests |

## 6. User stories (main)
- As an **alumnus**, I want to open my batch yearbook on my phone so I can see my classmates again.
- As an **alumnus**, I want to ask the school for my yearbook and be told when it is ready.
- As an **editor**, I want to replace and crop photos by clicking them so I can fix a page quickly.
- As an **editor**, I want to preview the whole book before anyone sees it.
- As an **administrator**, I want to approve only real graduates so classmates' photos stay private.
- As an **administrator**, I want to import the graduate list from Excel instead of typing it.
- As an **administrator**, I want to unpublish a yearbook without deleting it if a mistake is found.
- As the **DPO**, I want a record of who published or deleted what.

## 7. Scope
**In scope (delivered):** everything in §4, Staff & Roles with publishing permission, Activity Log, alumni import/export and directory report, privacy notice and consent, backups and retention, phone layouts, AI assistant (Gemini).

**Out of scope (not in this release):** native mobile apps; online payments or yearbook sales; SMS or e-mail notifications (the portal chat is used instead); public social features (alumni-to-alumni chat, forums); booklet imposition for saddle-stitch printing; multiple languages for the interface (the AI understands Filipino, Bisaya, Hiligaynon and Kinaray-a); integration with LIS/DepEd systems. New requests go through §10.

## 8. Feature priority
| Must have | Should have | Nice to have |
|---|---|---|
| Accounts and roles, yearbook editor, PDF/print, publishing, event archive, alumni access, approvals, backups | Import/export, Activity Log, chat with AI, announcements, unpublish | Dark mode, AI writing help, events archive search, directory report |

## 9. Timeline and milestones
| Phase | Period (2026) | Deliverable | Status |
|---|---|---|---|
| 1 Foundation | Mar–Apr | Accounts, roles, alumni records, strands | Done |
| 2 Digital archive | Apr–May | Yearbook library, requests, chat | Done |
| 3 Yearbook content | Jun–Aug | Sections, programme, honors, staff, verses | Done |
| 4 Interactive editor | Aug–Oct | 3-pane editor, photo tools, fonts, preview | Done |
| 5 Review & publishing | Oct–Nov | Draft vs publish, unpublish, approvals, audit log | Done |
| 6 Export & printing | Oct–Nov | Duplex PDF, events album, reports | Done |
| 7 Alumni communication | Nov | Chat labels, AI, announcements, phone navigation | Done |
| 8 Testing & deployment | Nov–Dec | Test suites, UAT, hosting, handover | Tests done; UAT, hosting and handover pending |

## 10. Budget and costs
| Item | One-time | Yearly |
|---|---|---|
| Development (capstone team) | — (academic project) | — |
| Domain | — | ₱700–1,500 (free if DepEd sub-domain) |
| Hosting (Railway Hobby / shared hosting) | — | ₱3,000–6,000 (≈ US$5/month plus usage) |
| SSL certificate | — | Free (Let's Encrypt) |
| Gemini API | — | Free tier; ₱0 at expected use |
| Off-site backup (Google Drive of the school) | — | Free |
| Printing of yearbooks | Per batch, school's existing printing budget | — |
| **Estimated total** | **₱0** | **≈ ₱4,000–7,500** |

## 11. Expected users and growth
About 250–400 graduates per year; with past batches imported, roughly 3,000–5,000 alumni records in 10 years, a few hundred active users per month, and peaks right after a yearbook is published. Storage grows about 300–800 MB per batch (photos + PDF). The current design (pagination, private file serving, single server) handles this comfortably; a larger host or object storage is only needed past ~20 GB of files.

## 12. Sign-off per phase
At the end of each phase the adviser (and for phase 8 the principal) signs:

| Phase | Deliverables reviewed | Accepted by | Date | Notes |
|---|---|---|---|---|
| | | | | |

## 13. Change requests
1. Write the request (what, why, who needs it) as a GitHub issue with the label `change-request`.
2. The developer estimates effort and impact on schedule.
3. The adviser/principal approves, defers or rejects it.
4. Approved changes are added to the plan and released normally ([DEPLOYMENT.md §6](DEPLOYMENT.md)).
