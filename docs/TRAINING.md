# Training programme

Materials for training the people who will run and use the portal. The sessions themselves are scheduled with the school before go-live ([HANDOVER.md §5](HANDOVER.md)).

## Session 1 — Administrators (2 hours)
**Who:** principal's designee, ICT coordinator, DPO. **Before:** an admin account on the staging copy (masked data).

| Time | Topic | Hands-on exercise |
|---|---|---|
| 0:00 | Tour: dashboard, sidebar, phone layout | Find the pending badge on a phone |
| 0:15 | Approving accounts; minors and guardian consent | Approve one, reject one, spot an "Under 18" registration |
| 0:30 | Alumni records | Import the sample spreadsheet, fix a red row, export to Excel, print the directory |
| 0:50 | Accounts | Reset a password; deactivate and reactivate an account |
| 1:00 | Staff & Roles | Add an editor without "Can publish"; turn it on |
| 1:10 | Publishing control | Unpublish and republish a yearbook |
| 1:20 | Settings | School contact, DPO, AI switch, schedule a maintenance notice |
| 1:30 | Activity Log and security | Filter by "Accounts"; read the security policy §3–5 |
| 1:40 | Backups | Run `backup:run` and `backup:verify` with the developer; walk through the restore procedure |
| 1:55 | Questions; sign attendance | |

### Security awareness (15 minutes, in sessions 1 and 2)
- Never share your password or two-step codes; the school will never ask for them by message or email.
- The portal does not send emails. A message "from NAVS Alumni" asking you to sign in through a link is phishing: report it.
- Turn on two-step sign-in now (exercise); store the recovery codes in a safe place.
- Lock your screen when you leave; sign out on shared computers.
- Verify identity before any password reset (Admin guide §6).
- Report anything odd (unknown staff account, unexpected publish, bell alert about sign-ins) to the system administrator the same day.

## Session 2 — Yearbook editors (2–3 hours)
**Who:** yearbook adviser and staff.

| Topic | Hands-on exercise |
|---|---|
| Opening a batch; page list and status dots | Open Batch 2019 |
| Photos: replace, crop, rotate, filters, drag to swap, full-size view | Replace and crop the cover photo |
| Text and fonts: quick looks, sizes, Apply/Undo | Try "Elegant", undo |
| Graduates by section; sections | Assign a section to two graduates |
| See This Page / Preview Book | Preview the whole book on a phone and a computer |
| Printing double-sided | Print four pages back-to-back as a test |
| Events: drafts, photos, captions, publishing | Add an event with two captioned photos |
| Announcements | Write a draft |
| Child protection rules | Read [CHILD_PROTECTION.md](CHILD_PROTECTION.md) "What staff must do" |

## Session 3 — Alumni orientation (30 minutes)
**Who:** alumni officers or volunteers who will help others.
Register (adult and under-18 flow), wait for approval, open and download the yearbook, use the chat, edit the profile and photo setting, change the password, read the privacy notice. Hand-out: [USER_MANUAL.md](USER_MANUAL.md).

## Materials
- This plan, the user manual and the admin guide (printed for each participant).
- A staging copy with masked data (`data:mask`) and the sample import file (Alumni → Import → *Download the template*).
- A short recorded walkthrough for later reference.

## Attendance and evaluation
| Session | Date | Participants (name, role, signature) | Trainer |
|---|---|---|---|
| | | | |

Participants rate each session (useful / clear / pace) and list what they still find hard; the trainer updates the guides accordingly.
