# Handover to Northern Antique Vocational School

## 1. Deliverables
- Source code (GitHub repository `lord2703/navs-alumni`) and this documentation.
- Working installation on the school's hosting (after go-live).
- Automated tests and the UAT script ([TESTING.md](TESTING.md)).
- User manual, admin guide, operations and deployment guides.

## 2. Ownership and licensing
- The application code is the work of the capstone team and is licensed to **Northern Antique Vocational School** for unlimited use, modification and hosting for school purposes. The team keeps the right to show it in their portfolio without personal data.
- School content (yearbooks, photos, records) belongs to the school and the people in it.
- Third-party components keep their own licences ([THIRD_PARTY_LICENSES.md](THIRD_PARTY_LICENSES.md)); none limit the school's use.
- The domain, hosting, Google (Gemini) and GitHub accounts must be **registered under a school account** (e.g. the school's official Gmail), not a student's personal account.

## 3. Credential handover
Hand over in person or through a password manager, never by chat or plain email:
- [ ] Hosting account (owner transferred to the school)
- [ ] Domain registrar account
- [ ] Database password (production)
- [ ] `APP_KEY` and the full production `.env` (sealed copy kept by the principal/ICT coordinator)
- [ ] `BACKUP_PASSWORD`
- [ ] Gemini API key (create a new one under the school's Google account and revoke the developer's)
- [ ] GitHub repository ownership or admin rights
- [ ] First administrator account; developer accounts deactivated afterwards (Staff & Roles)

## 4. Ongoing costs
See [PROJECT_PLAN.md §10](PROJECT_PLAN.md): about ₱4,000–7,500 per year (domain and hosting); Gemini and SSL free at expected use. Hosting bills should go to the school's account; set a usage alert on the host.

## 5. Training
| Session | Who | Content | Length |
|---|---|---|---|
| Administrators | Principal's designee, ICT coordinator | [ADMIN_GUIDE.md](ADMIN_GUIDE.md) §1, 6–9; approvals; backups and restore; Activity Log | 2 hours |
| Yearbook editors | Yearbook adviser and staff | Building a yearbook, preview, printing double-sided, events, announcements | 2–3 hours |
| Alumni orientation | Alumni officers / volunteers | [USER_MANUAL.md](USER_MANUAL.md); registration and approval; privacy | 30 minutes |

Attendance sheet and a recorded walkthrough video are kept with this document.

## 6. Final acceptance
The school accepts the system when the UAT script passes on a phone and a computer and the checklist in §3 is complete.

| | Name | Signature | Date |
|---|---|---|---|
| School principal | | | |
| ICT coordinator / administrator | | | |
| Capstone adviser | | | |
| Development team | | | |

## 7. Warranty
For **3 months after acceptance**, the team fixes bugs in delivered features at no cost: P1 (portal unusable) within 2 school days, P2 within 1 week, P3 in the next update. New features are change requests ([PROJECT_PLAN.md §13](PROJECT_PLAN.md)).

## 8. Support process
1. Alumni report problems in the portal chat; staff report them to the ICT coordinator.
2. The ICT coordinator files a GitHub issue with the **Bug report** template.
3. During the warranty the team responds as in §7; after it, the school's ICT staff or a contracted developer maintain the system using [OPERATIONS.md](OPERATIONS.md).

A longer maintenance agreement (monthly updates, security patches, backups check) can be arranged separately.
