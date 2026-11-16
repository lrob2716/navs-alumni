# Records management and government ICT compliance

NAVS is a public secondary school, so the portal's records are **public records** under the National Archives of the Philippines Act of 2007 (**RA 9470**) and its rules, and the system follows DepEd and DICT guidance for government ICT. Verify current issuances with the National Archives of the Philippines (NAP), the Schools Division Office and DICT; this document records how the system complies and what the school must do.

## 1. Records inventory and disposition schedule (RA 9470)

| Record series | Where | Value | Retention | Disposition |
|---|---|---|---|---|
| Published yearbooks (PDF) and their content | Private storage, `yearbooks` | Historical | **Permanent** | Keep; transfer a copy to the school's archive each year (§2) |
| Events albums and event photos | `yearbook_events`, storage | Historical | **Permanent** | Keep; yearly copy as §2 |
| Announcements | `announcements` | Administrative | 5 years after posting | Delete after review by the records officer |
| Alumni records (graduate list) | `alumni` | Historical/administrative | **Permanent** for name, strand, year, section; contact details while the alumnus is active | Delete contact details on request or after 5 years without activity |
| Portal accounts and profiles | `users`, `alumnus_profiles` | Administrative | While the account is active | Delete on request or when the record is removed |
| Support chat | `conversations`, `messages` | Transitory/administrative | 5 years | Automatic deletion (`privacy:prune`) |
| Activity Log | `audit_logs` | Fiscal/legal (accountability) | 5 years | Automatic deletion (`privacy:prune`) |
| Backups | `storage/app/backups`, Drive | Transitory | 30 days on server; 8 weekly off-site copies | Automatic / administrator |
| Application logs | `storage/logs` | Transitory | 14 days | Automatic |

The school's **records officer** compares this table with NAP's General Records Disposition Schedule for schools and the school's own Records Disposition Schedule, and requests NAP authority before destroying records that the schedule requires. Retention clean-ups of chat messages and log entries are written to the Activity Log, and backup and log-file rotation to the daily log (records disposal tracking).

## 2. Permanent preservation
- At the end of each school year, the administrator copies that year's yearbook PDF(s) and events album PDF to the school's archive (external drive kept by the records officer and the school's Google Drive), named `NAVS_Yearbook_<year>[_<strand>].pdf` and `NAVS_Events_Album_<year>.pdf`, with a printed copy in the library.
- PDF is the preservation format; files are kept with their original names and dates.

## 3. DepEd
| Guidance | How the system follows it |
|---|---|
| DepEd Child Protection Policy (DO 40, s. 2012) | [CHILD_PROTECTION.md](CHILD_PROTECTION.md) |
| DepEd data privacy issuances and the Data Privacy Act | [PRIVACY_COMPLIANCE.md](PRIVACY_COMPLIANCE.md); DPO designated by the school |
| Learner information (LRN, LIS) | The portal does **not** collect LRNs or connect to LIS; student ID is optional |
| Reporting formats | Not required: the portal is an archive and alumni service, not an enrolment or grading system |

## 4. DICT standards for government ICT
| Area | How the system follows it |
|---|---|
| Government website/web application security | HTTPS, security headers, OWASP ASVS Level 1 review ([SECURITY_ASVS.md](SECURITY_ASVS.md)), vulnerability and patch management |
| Accessibility for persons with disabilities | WCAG 2.1 AA and 2.2 AA checks on every page (axe), all passing, skip links, keyboard focus, contrast ([TESTING.md](TESTING.md)) |
| Cloud First Policy | Runs on cloud hosting; data in the Philippines or Singapore region ([DATA_GOVERNANCE.md §4](DATA_GOVERNANCE.md)) |
| Data privacy and security | Information security policy ([SECURITY_POLICY.md](SECURITY_POLICY.md)), breach procedure |
| Open, documented system | Source code, documentation and open formats (PDF, CSV/XLSX) handed over to the school |

## 5. Freedom of Information
Requests for school records go through the school's FOI procedure, not the portal. Personal information of alumni is an exception to disclosure under the Data Privacy Act.
