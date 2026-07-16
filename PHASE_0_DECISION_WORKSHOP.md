# SchoolCare Phase 0 Decision Workshop

**Status:** Proposed decisions for stakeholder approval  
**Version:** 1.0  
**Date:** 16 July 2026  
**Related specification:** `SCHOOLCARE_PRODUCT_REQUIREMENTS.md`

## 1. Purpose

This workshop resolves the product choices that materially affect SchoolCare's database design, authorization model, safeguarding workflow, commercial model, and MVP delivery plan.

Each decision contains a recommended MVP default. Until stakeholders approve or change it, engineering may use the recommendation for reversible design work but must not treat it as policy approval for production launch.

### Decision status

- **Proposed:** Recommendation prepared; stakeholder approval pending.
- **Approved:** Decision accepted and may be implemented.
- **Changed:** An alternative has been approved and recorded.
- **Deferred:** Not required for the current release; an explicit temporary behavior is recorded.

## 2. Executive recommendation

Build the MVP for one independently operated school per tenant, launching first in India, with authenticated parents and staff. Support confidential reporting but defer anonymous and direct student reporting until safeguarding and consent policies are approved. Route sensitive complaints to a safeguarding triage group before any class teacher. Launch with email and in-app notifications, controlled workflow templates, per-student subscription tiers, and a modular Laravel monolith using shared-schema multi-tenancy with mandatory tenant isolation.

This is the safest scope that still delivers the source brief's primary value.

## 3. Decision summary

| ID | Decision | Recommended MVP default | Status | Owner |
|---|---|---|---|---|
| D01 | Tenant boundary | One independently operated school per tenant; campuses belong to that tenant | Proposed | Product + Architecture |
| D02 | Launch jurisdiction | India-first, English-first; legal review before pilot production | Proposed | Founder + Legal |
| D03 | MVP user groups | Parents/guardians and staff; no direct student login initially | Proposed | Product + Safeguarding |
| D04 | Reporting identity | Authenticated confidential reporting; anonymous reporting deferred | Proposed | Safeguarding + Legal |
| D05 | Safeguarding intake owner | Safeguarding triage group, never automatic direct-to-teacher routing | Proposed | Safeguarding Lead |
| D06 | Requester visibility | Status, public correspondence, safe outcome summary; internal investigation restricted | Proposed | Safeguarding + Product |
| D07 | MVP channels | Web, in-app, outbound email; inbound email-to-ticket optional late MVP | Proposed | Product + Engineering |
| D08 | Subscription metric | Tier by active student count, with plan-based features and storage allowance | Proposed | Commercial + Finance |
| D09 | Billing implementation | Provider abstraction; choose India-capable provider after commercial review | Proposed | Finance + Engineering |
| D10 | File and record retention | Private scanned attachments; policy-based retention; no silent deletion | Proposed | Legal + Security |
| D11 | Workflow configuration | Versioned controlled templates with safe configuration points | Proposed | Product + Safeguarding |
| D12 | Service objectives | 99.9% platform target; India business-hours support for MVP | Proposed | Operations |
| D13 | Integrations | CSV import first; defer SIS, SSO, WhatsApp, SMS, and calendars | Proposed | Product |
| D14 | Pilot governance | Two or three pilot schools with named product and safeguarding approvers | Proposed | Founder/Product |
| D15 | Priority ownership | System-derived for parents; authorized staff override with reason | Proposed | Product + Safeguarding |
| D16 | Ticket numbering | Tenant-local, human-readable, non-sensitive sequence | Proposed | Product + Engineering |
| D17 | Academic-year behavior | Tickets remain continuous across rollover; reporting can filter by year | Proposed | Product |
| D18 | Support access | Tenant-approved, time-bound, audited support grants | Proposed | Security + Operations |

## 4. Detailed decisions

### D01 - Tenant boundary

**Question:** Does a tenant represent one school or a school group?

**Recommendation:** One independently operated school per tenant in the MVP. A tenant may contain multiple campuses, departments, and academic structures, but it has one subscription, data boundary, policy set, and primary brand.

**Rationale:** This keeps billing, authorization, branding, custom domains, retention, and data isolation understandable. It avoids prematurely designing cross-school governance.

**Consequence:** A school group operates multiple tenants initially. Platform administrators may view subscription metadata across them, but tenant users cannot perform cross-tenant reporting.

**Future compatibility:** Use globally unique tenant identifiers and avoid assuming one legal entity equals one tenant. A group-management layer can later aggregate selected tenant data without weakening tenant ownership boundaries.

**Approval choices:**

- Approve one school per tenant.
- Change to one organization with multiple schools; this requires a school-level data partition inside each tenant and expands MVP scope.

### D02 - Launch jurisdiction and localization

**Question:** Which legal and regional assumptions control the first release?

**Recommendation:** India-first deployment, English-first UI, Indian Standard Time as the default but not hard-coded, INR billing, and legal review of privacy, child safety, record retention, consent, and school obligations before production pilot.

**Rationale:** The source context and likely initial market indicate India, while tenant-configurable timezone and locale keep the architecture portable.

**Consequence:** Legal counsel must validate the privacy notice, processor/controller roles, guardian consent, student data handling, breach response, retention, and deletion exceptions. Product copy must not claim compliance before validation.

**Approval required from:** Founder and qualified legal/privacy adviser.

### D03 - MVP user groups and student access

**Question:** Can students sign in and submit tickets in the MVP?

**Recommendation:** Launch authenticated portals for parents/guardians and staff. Defer direct student accounts until age bands, consent, identity provisioning, safety escalation, and school supervision policies are defined.

**Rationale:** Student access can be valuable, but it materially increases safeguarding and consent complexity. Parent and staff workflows still validate the core product.

**Consequence:** Staff may record a concern raised by a student, explicitly identifying the source and preserving appropriate confidentiality. The data model should still support student users later.

**Revisit trigger:** A pilot school requires student self-reporting and supplies an approved policy with named safeguarding owners.

### D04 - Confidential and anonymous reporting

**Question:** What reporting privacy modes are offered?

**Recommendation:** Support authenticated standard and authenticated confidential submissions. Defer anonymous reporting.

**Definitions:**

- Standard: identity is visible to authorized staff under normal category scope.
- Confidential: identity is stored but visible only to explicitly authorized case members.
- Anonymous: identity is not collected or is irreversibly separated; not included in MVP.

**Rationale:** Confidential reporting enables follow-up and abuse control while protecting identity. Anonymous two-way communication and emergency response need additional design.

**Required UI:** Explain who can see identity and content before submission. Never promise absolute confidentiality because lawful or safety-driven disclosure may be required.

### D05 - Safeguarding intake ownership

**Question:** Who receives bullying, harassment, abuse, discrimination, and serious student-welfare reports first?

**Recommendation:** Route them into a restricted Safeguarding Triage queue owned by at least two designated roles, such as Safeguarding Officer/Counselor plus Principal-designated backup. Do not automatically assign them to a class teacher.

**Rationale:** The source workflow's class-teacher step is unsafe when the teacher is implicated, conflicted, unavailable, or not trained for the allegation.

**Rules:**

- Run conflict checks against named/implicated people before granting access.
- Urgent-risk answers trigger immediate configured alerts.
- Triage may assign a class teacher as an investigator or participant only after review.
- At least one backup owner is required before enabling the category.
- Access to sensitive cases is explicitly logged, including reads and downloads.

### D06 - Requester visibility

**Question:** What can a parent/requester see during and after an investigation?

**Recommendation:** The requester sees the ticket number, safe status label, their own submission and attachments, public replies, requests for information, planned next step where appropriate, and a privacy-safe outcome summary. They do not see internal notes, interviews, risk assessments, implicated-person data, staff deliberation, or restricted evidence.

**Safe status vocabulary:** Received, Under Review, Information Needed, Action in Progress, Outcome Shared, and Closed. These may map to richer internal statuses.

**Rationale:** This provides transparency without compromising student/staff privacy or investigative integrity.

**Requirement:** Every message/note must have an explicit visibility classification enforced by backend policy, API serialization, search, notifications, and exports.

### D07 - MVP communication channels

**Question:** Which channels must work at launch?

**Recommendation:** Responsive web portal, in-app notifications, and outbound transactional email. Treat inbound email-to-ticket as a late-MVP option only after sender-to-tenant and sender-to-user resolution is proven safe. Defer SMS and WhatsApp.

**Rationale:** Email and in-app delivery cover acknowledgement and updates without introducing consent, template approval, cost, provider, and conversational identity complexity.

**Rules:** Sensitive email contains a neutral subject and secure portal link, not allegation details. Delivery failures appear in an operational queue.

### D08 - Subscription and packaging model

**Question:** What drives plan limits and price?

**Recommendation:** Annual or monthly tiers based primarily on active student count, with module/feature entitlements and included storage. Staff and guardian accounts are not individually billed in the MVP.

**Suggested commercial bands for validation, not final prices:**

- Starter: up to 750 active students
- Growth: 751-2,000
- Professional: 2,001-5,000
- Enterprise: negotiated above 5,000 or for groups/custom requirements

**Rationale:** Student count is predictable for schools, aligns with the target market, and avoids discouraging guardian/staff adoption.

**Open commercial items:** Prices, taxes, trial length, annual discount, storage limits, overage treatment, module packaging, and procurement/invoice workflow.

### D09 - Billing provider and behavior

**Question:** Which billing provider and failure behavior should be implemented?

**Recommendation:** Define a billing-provider interface first. Select an India-capable provider only after validating recurring payments, invoices, GST/tax needs, school procurement, refunds, webhooks, and settlement reporting. Avoid binding ticketing domain logic directly to provider objects.

**Subscription states:** Trial, Active, Past Due, Grace Period, Read Only, Suspended, Cancelled, and Archived.

**Recommended failure behavior:** During grace period, all functions continue with banners and administrator notices. After grace, block new non-critical submissions/configuration only if contractually permitted, but retain read/export access. Safeguarding access must not be abruptly disabled without an approved operational policy.

### D10 - Attachments, retention, and deletion

**Question:** What file and record controls apply?

**Recommendation:** Store attachments in private S3-compatible object storage using tenant-separated keys and short-lived signed URLs. Malware-scan all files before availability. Initial limits: 10 files per ticket/message, 10 MB each, with a conservative allowlist for images, PDF, and common office documents.

**Provisional retention:**

- Ordinary helpdesk tickets: 3 years after closure
- Grievance/incident/safeguarding tickets: policy/legal duration, provisionally 7 years after closure or after the subject reaches the defined age threshold, whichever is later
- Audit records: at least 7 years where policy requires
- Cancelled-tenant data: recoverable for 90 days before controlled deletion, except legal hold

These periods are placeholders pending legal and school-policy approval.

**Rules:** No user-facing hard deletion of case history. Support correction, redaction where lawful, retention holds, disposition approval, and deletion evidence.

### D11 - Workflow configurability

**Question:** Can tenants design arbitrary workflows?

**Recommendation:** Provide versioned workflow templates for Helpdesk, General Grievance, Safeguarding Grievance, and Incident. Allow tenants to configure assignment roles, SLA targets, notifications, approval participants, and selected optional steps. Do not allow removal of mandatory safeguarding gates.

**Rationale:** A completely free-form engine adds complexity and allows unsafe configurations. Templates provide useful flexibility with predictable behavior.

**Versioning rule:** Open tickets retain the workflow version assigned at creation unless an authorized migration is explicitly performed and audited.

### D12 - Availability, support, and recovery objectives

**Question:** What service level is offered?

**Recommendation:** Engineer toward 99.9% monthly availability, 15-minute RPO, and 4-hour RTO. Offer business-hours customer support during the MVP pilot, with 24x7 automated infrastructure/security alerting. Do not advertise a contractual SLA until operations prove it.

**Provisional support severity:**

- Severity 1: platform unavailable or suspected data breach - immediate on-call alert
- Severity 2: major feature unavailable for multiple tenants - response within 1 business hour
- Severity 3: degraded/non-critical defect - response within 1 business day
- Severity 4: question/enhancement - response within 2 business days

School ticket SLAs are tenant-configured and distinct from SchoolCare platform-support targets.

### D13 - Integration priority

**Question:** Which integrations are required for MVP?

**Recommendation:** Start with validated CSV imports for students, guardians, staff, classes, and relationships; SMTP/email delivery; private object storage; and billing webhooks. Defer SIS sync, SSO, Google/Microsoft calendar, WhatsApp, SMS, and public API integrations.

**Rationale:** Directory correctness and relationship imports are the critical dependency. Specific vendor integrations should be prioritized using pilot-school evidence.

**Architecture requirement:** Keep identity, messaging, calendar, billing, and directory connectors behind interfaces so later providers do not alter ticket domain logic.

### D14 - Pilot governance and acceptance

**Question:** Who validates product behavior and approves release?

**Recommendation:** Recruit two or three pilot schools across different boards/sizes. Each names:

- Executive sponsor/principal
- Safeguarding or counseling approver
- School administrator/configuration owner
- Two staff agents
- Parent representative group
- IT/data import contact

**Required approvals:** Safeguarding workflow, privacy copy, role/visibility matrix, category/SLA matrix, import results, user acceptance tests, training readiness, and go-live checklist.

No pilot should go live solely on founder or engineering approval.

### D15 - Priority ownership and calculation

**Question:** Who selects ticket priority?

**Recommendation:** Parents answer plain-language impact and urgency questions. The system derives an initial priority using category-specific rules. Authorized staff can adjust it with a mandatory reason. Safeguarding severity remains a separate restricted assessment.

**Baseline matrix:**

| Impact | Urgency | Initial priority |
|---|---|---|
| High | Immediate | P1 Critical |
| High | Soon | P2 High |
| Medium | Immediate | P2 High |
| Medium | Soon | P3 Normal |
| Low | Any | P4 Low unless category rule elevates |

Potential immediate danger always triggers emergency guidance and urgent triage regardless of generic priority.

### D16 - Ticket numbering

**Question:** What public ticket identifier should users see?

**Recommendation:** Use a tenant-local format such as `SC-2026-000123`, reset annually only if uniqueness includes the year. Use a ULID/UUID as the actual database/API identifier.

**Rules:** Ticket numbers must not encode category, student, campus, sensitivity, or sequential platform-wide volume. Never use the human number alone for authorization.

### D17 - Academic-year rollover

**Question:** What happens to open tickets when the academic year changes?

**Recommendation:** Tickets are continuous records and do not move, clone, or close automatically. Record the academic year at submission for reporting, retain effective-dated class/guardian relationships, and evaluate current authorization carefully when relationships change.

**Rule:** A parent who is no longer linked to a student must not automatically lose access to a historical ticket they legitimately submitted; access follows case participation and policy, with explicit revocation available for safety/legal reasons.

### D18 - Platform support access

**Question:** Can SchoolCare staff read tenant data for support?

**Recommendation:** No standing access. Tenant administrators create a purpose-limited support grant with reason, scope, named support user, and expiry of no more than 24 hours. Every access and action is audited and visible to the tenant.

**Emergency exception:** A documented break-glass path may be used only for credible security, availability, or legal emergencies, requires MFA and reason, produces immediate alerts, and undergoes post-event review.

## 5. Role-permission workshop inputs

The next design artifact should use the following baseline roles:

- Platform Super Admin
- Tenant Admin
- Principal
- Safeguarding Officer/Counselor
- Coordinator/Department Head
- Teacher/Staff Agent
- Parent/Guardian
- Auditor

For each role, approve scope and permission for:

- View standard, confidential, and safeguarding tickets
- View requester identity
- Submit on behalf of another person
- Assign/reassign and add case members
- Add public replies and internal notes
- View/download evidence
- Change priority and sensitivity
- Start/complete investigation
- Propose/approve resolution
- Close/reopen/cancel/merge
- View dashboards and export reports
- Configure categories, workflows, SLAs, notifications, users, and integrations
- Grant support access

## 6. Safeguarding workshop scenario

Use this scenario to validate the decisions:

> A parent submits a confidential bullying complaint involving several students and alleges that the class teacher ignored earlier reports. One student may be at immediate risk.

The approved workflow must answer:

1. Who receives the first alert during and outside school hours?
2. Is the class teacher excluded automatically, and who can reverse that exclusion?
3. What immediate guidance does the parent receive?
4. Who records and reviews the risk assessment?
5. Which evidence and identities can each role see?
6. What update does the parent receive while the investigation is active?
7. Who approves the outcome?
8. What is retained, for how long, and who may export it?
9. What happens if the parent rejects the resolution?
10. What actions occur outside SchoolCare, and how are they referenced safely?

## 7. Sign-off record

Complete one row per decision after the workshop.

| ID | Final choice or approved default | Approver | Role | Date | Notes/policy reference |
|---|---|---|---|---|---|
| D01 |  |  |  |  |  |
| D02 |  |  |  |  |  |
| D03 |  |  |  |  |  |
| D04 |  |  |  |  |  |
| D05 |  |  |  |  |  |
| D06 |  |  |  |  |  |
| D07 |  |  |  |  |  |
| D08 |  |  |  |  |  |
| D09 |  |  |  |  |  |
| D10 |  |  |  |  |  |
| D11 |  |  |  |  |  |
| D12 |  |  |  |  |  |
| D13 |  |  |  |  |  |
| D14 |  |  |  |  |  |
| D15 |  |  |  |  |  |
| D16 |  |  |  |  |  |
| D17 |  |  |  |  |  |
| D18 |  |  |  |  |  |

## 8. Technical design gate

The ERD, permission matrix, API contract, and sprint backlog may proceed using proposed defaults D01, D03-D07, D11, and D15-D18. Production pilot approval remains blocked until D02, D04-D06, D10, D12, and D14 have named accountable approvers.

Billing implementation beyond provider abstraction remains blocked until D08 and D09 are commercially approved. External integrations beyond CSV/email remain deferred under D13.

## 9. Workshop agenda

Recommended 90-minute session:

1. Product boundary and pilot goal - 10 minutes
2. Tenant, users, and channels - 15 minutes
3. Safeguarding scenario and requester visibility - 30 minutes
4. Retention, access, and support controls - 15 minutes
5. Commercial and integration choices - 10 minutes
6. Owners, sign-off dates, and unresolved risks - 10 minutes

Decisions should be recorded during the meeting, not reconstructed afterward.
