# Privacy and compliance (Data Privacy Act of 2012, RA 10173)

Prepared for the school's Data Protection Officer. Items marked **School action** cannot be done in software; they need a decision or signature from the school.

## 1. Checklist

| Requirement | Status |
|---|---|
| Privacy notice published and linked from every sign-in page | Done: `/privacy` |
| Consent recorded at registration | Done: required checkbox, time stored in `users.privacy_consent_at` |
| Minors (under 18) | Done: parent/guardian name and consent required and recorded; photo hidden from the batch list by default; Privacy Notice §6; [CHILD_PROTECTION.md](CHILD_PROTECTION.md) |
| Cross-border transfer | Done: listed in the notice; AI replies can be switched off; data residency in [DATA_GOVERNANCE.md §4](DATA_GOVERNANCE.md) |
| Test data | Done: `data:mask` for test/staging copies |
| Terms of use | Done: `/terms` |
| Data Protection Officer designated | **School action:** designate the DPO and enter the name and email under Settings → School Contact (shown in the notice) |
| NPC registration | **School action:** see §5 |
| Access limited by role, unpublished content hidden | Done |
| Security of files (yearbook PDFs, chat attachments) | Done: private storage, permission checks |
| Log of sensitive actions | Done: Activity Log |
| Retention policy applied | Done: §3, automatic clean-up |
| Backups encrypted and kept off-site | Encryption ready (`BACKUP_PASSWORD`); **School action:** set the password and keep the weekly off-site copy |
| Breach response procedure | Done: §6 |
| Privacy Impact Assessment | Template and first assessment: §7; **School action:** DPO review and signature |
| Staff told their duties | Terms §4; **School action:** brief staff at training |

## 2. Personal data inventory (data minimisation)

| Data | Required? | Why | Who sees it |
|---|---|---|---|
| Name, email, password (hash) | Required | Account | The person, administrators |
| Strand, year graduated | Required | Decide which yearbook opens | Administrators; batchmates see name and photo |
| Photo | Optional | Yearbook, graduates list | Batchmates, staff |
| Section, student ID | Optional | Yearbook layout, verification | Staff |
| Birth date, gender, address, mobile, parent/guardian | **Optional** | Alumni office records | Administrators only |
| Employment status, company, position | Optional | Alumni tracking | Administrators only |
| Chat messages and attachments | When used | Support | The person, administrators (not editors) |
| IP address of staff actions | Automatic | Security log | Administrators |

Review result (Nov 2026): no field beyond name, email, strand and year is required; editors cannot open alumni records, contact details or chats; the AI provider receives only first name, strand, batch and the message text.

## 3. Retention policy

| Data | Kept | Then |
|---|---|---|
| Published yearbooks, event archive | Permanently (school history) | — |
| Alumni accounts and profiles | While the account exists | Deleted when the alumnus asks or the record is removed |
| Pending/rejected registrations | Reviewed within 30 days | Rejected ones may be deleted by an administrator |
| Support chat messages and attachments | 5 years | Deleted automatically (`privacy:prune`, weekly) |
| Activity Log entries | 5 years | Deleted automatically |
| Backups | 30 days on the server; 8 weekly copies off-site | Deleted automatically / by the admin |
| Application logs | 14 days | Deleted automatically |

## 4. Data subject requests
Alumni ask through the portal chat or the DPO's email. The administrator verifies identity (signed-in account or matching school record) and responds within 15 working days:
- **Access / portability:** export their record (Alumni → filter by email → Export) and profile.
- **Correction:** edit the record (strand, year, email) or let them edit their profile.
- **Erasure:** Alumni → Delete (removes the record, account and photos); their name may remain in published yearbooks as part of the school's archive, which the notice explains.
Log each request (date, person, action) in the DPO's register.

## 5. NPC registration assessment
Registration with the National Privacy Commission is required for organisations with 250+ employees, or that process sensitive personal information of 1,000+ people, or whose processing is likely to pose a risk to data subjects. NAVS as a public school may already be covered by DepEd's registration. The portal processes ordinary personal information (no health, religion, government ID numbers are required). **School action:** the DPO confirms with the Division Office whether the school's DPS (data processing system) must be registered and records the decision here: ____________________.

## 6. Breach response procedure
1. **Within 1 hour of discovery:** the system administrator contains it (deactivate accounts, take the portal down if needed, change passwords and API keys) and tells the DPO.
2. **Within 24 hours:** assess what data and how many people; keep evidence (logs, Activity Log export).
3. **Within 72 hours:** if sensitive personal information or information that could enable identity fraud was involved and there is a real risk of harm, the DPO notifies the **National Privacy Commission** and the **affected alumni** (portal chat and/or email): what happened, what data, what the school is doing, what they can do, whom to contact.
4. Fix the cause, restore from backup if needed, and write a report for the principal.
5. Record every breach, even small ones, in the DPO's incident register.

## 7. Privacy Impact Assessment (summary)

| Risk | Likelihood | Impact | Controls | Residual |
|---|---|---|---|---|
| Non-graduate registers and sees classmates' photos | Medium | Medium | Admin approval for unknown emails; batch/strand restriction | Low |
| Yearbook PDF link shared outside the school | Medium | Low–Medium | Files private; links require sign-in; terms forbid sharing | Low |
| Staff misuse of alumni data | Low | High | Roles (editors can't see records), Activity Log, deactivation | Low |
| Account takeover (weak password) | Medium | Medium | Min. 12 characters, breached passwords refused (production), login lock, admin resets | Low |
| Data sent to AI provider | High (by design) | Low | Only first name, strand, batch and message; an admin can switch it off in Settings | Low |
| Minor's data or photo misused | Low | High | Guardian consent, photo hidden by default, batch-only access, child protection procedure | Low |
| Real data in test copies | Medium | Medium | `data:mask`, protected database names | Low |
| Server or data loss | Low | High | Daily verified backups, off-site copy, restore tests | Low |
| Breach of the hosting provider | Low | High | Reputable host, HTTPS, encrypted backups, breach procedure | Low |

Assessed by: __________________ (DPO)   Date: __________   Next review: one year later or when the system changes significantly.
