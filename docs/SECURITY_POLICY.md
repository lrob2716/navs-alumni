# Information security policy

**Scope:** the Digital Archive & NAVS Alumni Communication System, its servers, backups and the accounts of everyone who uses it. **Applies to:** administrators, yearbook editors, developers and anyone given access. **Approved by:** the principal. **Owner:** the system administrator together with the Data Protection Officer (DPO). **Review:** every year, after an incident, or when the system changes significantly.

## 1. Principles
1. Give people only the access their work needs (least privilege).
2. Protect personal data as the Data Privacy Act requires; collect only what is needed.
3. Keep a record of sensitive actions and look at it.
4. Plan for things going wrong: backups, tested restores, an incident procedure.

## 2. Roles and responsibilities
| Role | Responsibilities |
|---|---|
| Principal | Approves this policy, roles and major changes |
| System administrator (ICT coordinator) | Accounts, backups, updates, monitoring, first response to incidents |
| Data Protection Officer | Privacy compliance, breach notification, data subject requests, yearly review |
| Yearbook editors | Use the system for yearbook work only; follow the child protection rules |
| Developers | Secure coding (see [CONTRIBUTING.md](../CONTRIBUTING.md)), fix vulnerabilities within the deadlines in §8 |

## 3. Acceptable use
Staff and alumni may use the portal only for school purposes and their own alumni services. It is **not allowed** to:
- share accounts or passwords, or sign in as someone else;
- download, copy or post alumni data or photos outside the school's purpose (especially photos of minors);
- try to reach pages, files or data not meant for your account, or test the system's security without written permission;
- upload unlawful, offensive or malicious content;
- paste personal data into outside AI tools or chats.
Breaking these rules leads to deactivation of the account and, for staff, action under school rules. Alumni accept the same rules in the [Terms of Use](../resources/views/legal/terms.blade.php).

## 4. Access control
- Roles: **Administrator**, **Yearbook Editor** (publishing only with *Can publish*), **Alumnus** ([TECHNICAL.md §3](TECHNICAL.md)).
- New alumni accounts not on the school's records are approved by an administrator.
- Staff accounts are created only by an administrator on the Staff page, for named people (no shared accounts), and **deactivated on the day someone leaves**.
- At least one and at most three active administrators.
- **Access review every school year (June):** the administrator and DPO go through the Staff page and remove or downgrade accounts no longer needed; the result is noted in the Activity Log review.

## 5. Passwords and sign-in
- At least 12 characters, any characters, passphrases encouraged; in production, passwords found in known breaches are refused.
- Five wrong passwords lock sign-in for a minute; sessions end after 120 minutes of inactivity.
- Temporary passwords from a reset are given privately and changed at first sign-in.
- Secrets (`APP_KEY`, database password, API keys, `BACKUP_PASSWORD`) live only in the server's `.env` and the school's password manager, never in chat, email or the code.

## 6. Data classification and handling
Follow the levels in [DATA_GOVERNANCE.md §2](DATA_GOVERNANCE.md). Confidential and restricted data never go into test copies (use `data:mask`), screenshots in bug reports, or outside services other than those listed there.

## 7. Logging and monitoring
Sensitive actions are recorded in the Activity Log; errors and slow requests in the daily log. The administrator reviews the Activity Log monthly and investigates anything unexpected ([OPERATIONS.md §3](OPERATIONS.md)).

## 8. Vulnerability and patch management
- `composer audit` monthly and before every release; GitHub/Composer advisories watched.
- Fix deadlines: **critical/high within 7 days**, medium within 30 days, low in the next release.
- Hosting OS and PHP kept on supported versions with security updates.

## 9. Backups and continuity
Daily verified backups, weekly off-site copy, restore test every three months ([OPERATIONS.md §2](OPERATIONS.md)). Target: back online within 1 day, at most 1 day of data lost.

## 10. Incident response
Contain → assess → notify (NPC and affected people within 72 hours when required) → recover → learn, as in [OPERATIONS.md §5](OPERATIONS.md) and [PRIVACY_COMPLIANCE.md §6](PRIVACY_COMPLIANCE.md). Anyone who notices a problem tells the system administrator at once.

## 11. Suppliers and outside services
Only the services listed in [DATA_GOVERNANCE.md §4](DATA_GOVERNANCE.md) receive data. Accounts for hosting, domain, Google and GitHub belong to the school; developer access is removed after handover.

## 12. Hosting security requirements
See [DEPLOYMENT.md §4](DEPLOYMENT.md): reputable provider in the Philippines or Singapore, HTTPS only, database on a private network, encryption at rest, firewall, separate staging.
