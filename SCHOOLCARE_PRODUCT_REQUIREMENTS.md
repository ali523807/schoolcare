# SchoolCare SaaS - Product Requirements and System Specification

**Document status:** Draft for stakeholder validation  
**Version:** 1.0  
**Date:** 16 July 2026  
**Source:** `SchoolCare_SaaS_Product_Requirements.pdf`  
**Primary market:** Private, CBSE, ICSE, State Board, and international schools with 500-5,000 students

---

## 1. Purpose

This document translates the SchoolCare product brief into a build-ready product and system specification. It defines the initial product scope, users, workflows, business rules, data model, security model, architecture, acceptance criteria, and delivery phases.

Items labelled **Assumption** are reasonable product decisions not explicitly stated in the source brief. Items labelled **Open decision** require stakeholder approval before their affected feature is implemented.

## 2. Product vision

SchoolCare is a multi-tenant SaaS platform through which schools receive, assign, investigate, resolve, and report on grievances, service requests, incidents, suggestions, appreciations, and related communications involving parents, students, teachers, and school administrators.

The product must combine the usability of a helpdesk with the privacy, safeguarding, accountability, and escalation controls expected in a school environment.

## 3. Product goals

1. Give parents, students, and staff one trusted channel for raising and tracking concerns.
2. Ensure every actionable submission has an owner, status, priority, due date, and audit history.
3. Protect confidential and safeguarding-related information using least-privilege access.
4. Help schools meet response and resolution targets through configurable SLAs and escalations.
5. Give leadership reliable operational and safeguarding insights without exposing unnecessary personal data.
6. Support many independently branded schools on one secure, maintainable SaaS platform.

### 3.1 Success metrics

The MVP should measure:

- Ticket acknowledgement rate within SLA
- Resolution rate within SLA
- Median first-response and resolution time by category and priority
- Open-ticket backlog and ageing
- Reopen rate
- Parent/requester acknowledgement rate
- Ticket volume by category, department, class, channel, and period
- Escalation rate
- User adoption: active users and submissions per month
- Notification delivery and failure rate
- Subscription status and tenant usage

Targets must be agreed with pilot schools after baseline data is available.

### 3.2 Non-goals for the MVP

- Full student information system, learning management system, or fee collection replacement
- Emergency dispatch or real-time physical security response
- Native iOS/Android applications
- AI-generated safeguarding decisions or automated disciplinary outcomes
- Public social network or direct unmoderated student messaging
- Complex cross-school benchmarking

## 4. Product principles

- **Safety before convenience:** sensitive cases require explicit controls and traceability.
- **Tenant isolation:** one school must never access another school's data.
- **Least privilege:** access is granted by role, scope, category, and case sensitivity.
- **Accountability:** significant actions are timestamped and attributable.
- **Configurable, not bespoke:** schools configure categories, SLAs, workflows, and branding within supported boundaries.
- **Accessible and mobile-responsive:** core journeys must work on common phones and meet WCAG 2.1 AA where practical.
- **Privacy by design:** collect and expose only information needed for the case.

## 5. Terminology

| Term | Definition |
|---|---|
| Tenant | A school or school organization with logically isolated configuration and data. |
| School | An operational school unit within a tenant. MVP assumes one school per tenant. |
| Request | Any submitted grievance, helpdesk issue, incident, suggestion, appreciation, or lost-and-found entry. |
| Ticket | The trackable system record created from an actionable request. |
| Requester | User who submits a request, possibly on behalf of a student. |
| Subject | Person primarily affected by a grievance or incident. |
| Assignee | User currently responsible for progressing a ticket. |
| Watcher | Authorized user who receives updates without owning the ticket. |
| SLA | Configured first-response or resolution target. |
| Escalation | Automated or manual elevation triggered by time, priority, category, or safety concern. |
| Internal note | Staff-only case communication. |
| Public reply | Message visible to the requester. |
| Sensitive ticket | Ticket subject to additional access restrictions, redaction, or notification rules. |

## 6. Users and personas

### 6.1 Platform roles

**Platform Super Admin**

- Creates, suspends, and supports tenants.
- Manages plans, global feature flags, billing metadata, and platform health.
- Cannot read tenant ticket content by default.
- Time-bound, audited support access requires an explicit reason and tenant authorization except for security or legal emergencies.

### 6.2 Tenant roles

**School Owner / Tenant Admin**

- Configures branding, academic structure, users, roles, categories, SLAs, workflows, channels, and integrations.
- Views tenant-wide non-restricted reports.

**Principal / Senior Administrator**

- Oversees escalated, high-priority, and safeguarding cases.
- Approves or reviews resolutions when workflow requires it.

**Coordinator / Department Head**

- Manages tickets for assigned grades, departments, or categories.
- Reassigns and escalates within authorized scope.

**Counselor / Safeguarding Officer**

- Accesses designated safeguarding categories and investigation records.
- Records risk assessment and case actions.

**Teacher / Staff Agent**

- Receives and progresses tickets within assigned scope.
- Adds internal notes and requester-visible replies according to permission.

**Parent / Guardian**

- Submits requests for linked children, tracks permitted cases, replies, uploads evidence, and acknowledges resolution.

**Student**

- Submits permitted requests and tracks them subject to school age, consent, and confidentiality policies.

**Auditor / Read-only Reviewer**

- Reads authorized records and reports without editing them.

### 6.3 Identity relationships

- A user may hold multiple roles but permissions are additive only within explicitly granted scopes.
- A parent may be linked to multiple students; a student may have multiple guardians.
- Staff may belong to multiple departments and classes.
- Membership, student linkage, and staff assignments are effective-dated for academic-year changes.
- Deactivated users cannot sign in but their historical actions remain attributable.

## 7. Tenant and school setup

### 7.1 Tenant provisioning

The platform must support:

- Tenant name, unique slug, timezone, locale, default language, currency, and contact details
- School logo, colors, email identity, and login-page branding
- Platform subdomain such as `school.schoolcare.example`
- Verified custom domains on eligible plans
- Academic years and active academic year
- Classes, sections, grades, departments, campuses, and transport routes
- Business hours, holidays, and working days for SLA calculations
- Feature flags and plan-based usage limits
- Tenant lifecycle: trial, active, past due, suspended, cancelled, and archived

### 7.2 Tenant isolation

**Approved direction:** MVP uses shared-schema multi-tenancy in one MySQL/MariaDB database. Every tenant-owned row carries a mandatory `tenant_id`, and the application resolves an active tenant before tenant data can be queried or created.

Requirements:

- Tenant context must be resolved before tenant data is queried.
- Eloquent global scopes must fail closed when tenant context is absent and automatically assign `tenant_id` during creation.
- Tenant-owned unique constraints, relationships, validation, and indexes must include `tenant_id` where applicable.
- Composite foreign keys must prevent records from referencing users or resources belonging to another tenant.
- Queue jobs, cache keys, files, logs, and scheduled tasks must carry tenant context.
- Tenant-specific storage paths and signed file URLs are mandatory.
- Automated tests must attempt cross-tenant access for every sensitive resource type.
- Platform analytics should consume aggregated, de-identified events unless tenant consent permits more.

## 8. Authentication and account lifecycle

- Email/password authentication for administrators and staff
- Email or mobile-based login for parents, configurable by tenant
- Password reset and verified contact details
- Optional tenant-enforced MFA for staff; mandatory MFA for platform administrators
- Rate limiting, lockout, session revocation, and suspicious-login logging
- User invitation, bulk CSV import, and resend/cancel invitation
- Deactivation and academic-year rollover without deleting history
- **Phase 3:** SSO/SAML/OIDC and SIS synchronization

**Open decision:** Whether minor students authenticate directly, use school-issued credentials, or submit through a supervised/anonymous channel must be configurable after legal and safeguarding review.

## 9. Authorization model

Authorization combines:

1. **Role permission** - what actions the user may perform.
2. **Organizational scope** - which classes, departments, campuses, or routes the user covers.
3. **Category scope** - which request categories the user may access.
4. **Case restriction** - whether the user is explicitly assigned to a confidential case.
5. **Relationship scope** - which students a parent/guardian may act for.

### 9.1 Core permissions

- Create and manage users, roles, structures, categories, SLAs, and workflows
- Submit requests for self or linked student
- View own, assigned, team, scoped, or tenant-wide tickets
- Assign, accept, update, escalate, resolve, close, or reopen tickets
- Add public replies or internal notes
- View or upload attachments
- Mark and manage sensitive data
- Export data and view reports
- Access billing and integrations
- Impersonate/support users under controlled audit

### 9.2 Sensitive cases

- Confidential submission must not automatically be shown to the implicated staff member.
- Users named as the subject of an allegation must be excluded from assignment and access until an authorized reviewer decides otherwise.
- Sensitive categories may require explicit case membership rather than broad departmental access.
- Notifications must use neutral wording and must not include sensitive content by default.
- Ticket lists and reports must respect field-level redaction.

## 10. Request taxonomy

Every request has a type, category, optional subcategory, priority, sensitivity, and routing configuration.

### 10.1 Request types

| Type | Typical examples | Default handling |
|---|---|---|
| Grievance | Bullying, harassment, fees, transport, discrimination | Controlled access, investigation, escalation |
| Helpdesk | Maintenance, IT, housekeeping | Operational assignment and SLA |
| Incident | Injury, safety issue, behavioral incident | Immediate triage and incident record |
| Suggestion | Process or facility improvement | Review, accept/reject, optional conversion to task |
| Appreciation | Compliment for staff or service | Moderation and acknowledgement |
| Lost & Found | Lost or discovered item | Matching, claimant verification, handover |

Categories are tenant-configurable but system templates should be provided.

### 10.2 Common ticket fields

- Human-readable ticket number unique within tenant
- Request type, category, and subcategory
- Title and structured description
- Requester and submission channel
- Subject student/person, class, section, department, campus, or route where applicable
- Assigned team and assignee
- Status, priority, impact, urgency, and sensitivity
- Created, accepted, first-responded, due, resolved, closed, and last-activity timestamps
- SLA policy and pause history
- Public conversation, internal notes, and attachments
- Watchers, tags, linked tickets, and related knowledge articles
- Resolution code and resolution summary
- Requester acknowledgement, satisfaction rating, and feedback
- Custom-field values defined by category

## 11. Submission experience

### 11.1 Channels

- Authenticated web portal
- Staff/admin console
- Configurable email-to-ticket through inbound email processing
- **Phase 2:** QR or public intake form with identity verification options
- **Phase 3:** WhatsApp, SMS, native mobile apps, and external API

### 11.2 Submission rules

- Form fields change by request type and category.
- The requester sees privacy guidance, expected response time, and emergency instructions.
- The system validates required fields, file types, file sizes, and relationship to the selected student.
- A successful submission creates a ticket, audit event, applicable SLA timers, routing action, and safe acknowledgement.
- Duplicate detection may suggest existing open requests but must not reveal another user's ticket.
- Draft saving is desirable for long grievance or incident forms.

### 11.3 Anonymous and confidential reporting

Confidential means identity is recorded but restricted. Anonymous means identity is not collected or is irreversibly separated from the ticket.

**Open decision:** Anonymous reporting should not be enabled until the school defines abuse controls, two-way follow-up, emergency handling, and legal obligations. The MVP should support confidential authenticated reporting first.

## 12. Ticket lifecycle

The canonical lifecycle is:

`New -> Assigned -> Accepted -> In Progress -> Waiting for Response -> Resolved -> Closed`

Additional terminal or exceptional states:

- `Cancelled` - invalid, withdrawn, spam, or created in error, with mandatory reason
- `Merged` - duplicate consolidated into a canonical ticket

### 12.1 Transition rules

| From | To | Rule |
|---|---|---|
| New | Assigned | Automatic routing or authorized manual assignment |
| Assigned | Accepted | Assignee confirms ownership |
| Assigned | Assigned | Reassignment with reason and audit event |
| Accepted | In Progress | Work or investigation begins |
| In Progress | Waiting for Response | Waiting party and pause behavior must be recorded |
| Waiting for Response | In Progress | Requested response received or agent resumes work |
| In Progress | Resolved | Resolution code and summary required |
| Resolved | Closed | Requester acknowledges, authorized user closes, or auto-close period expires |
| Resolved | In Progress | Requester rejects resolution or authorized user reopens |
| Closed | In Progress | Authorized reopen within configured period, with reason |
| Any non-terminal | Cancelled | Permission and reason required; safeguarding records may not be cancellable |

- Every transition creates an immutable audit event.
- Status history is never overwritten.
- Tenants may configure approval gates but cannot remove required safeguarding controls.

## 13. Routing and assignment

Routing evaluates tenant-configured rules in deterministic priority order using:

- Request type/category/subcategory
- Class, section, department, campus, route, or academic year
- Priority, impact, urgency, or sensitivity
- Requester/subject attributes that are permitted for routing
- Business hours and agent availability

Actions may assign a team or user, add watchers, set priority, apply an SLA, require approval, or escalate immediately.

If no rule matches, the ticket enters an unassigned triage queue and alerts designated coordinators. Circular routing and assignment to inactive or conflicted users must be prevented.

## 14. SLA and escalation engine

### 14.1 SLA targets

- Time to assignment
- Time to acceptance
- Time to first human response
- Time to resolution
- Optional update cadence for long-running cases

Targets may vary by category and priority and are computed in the tenant's timezone using configured business hours and holidays.

### 14.2 Timer behavior

- The selected SLA policy is snapshotted on the ticket for historical accuracy.
- Timer state and all pauses/resumes are recorded.
- Waiting for requester may pause resolution SLA if policy permits.
- Internal dependency waits should not pause SLA by default.
- Priority changes recalculate targets according to explicit tenant policy and retain both original and revised dates.

### 14.3 Escalations

Escalation actions can occur at configured thresholds before or after breach:

- Notify assignee, team lead, coordinator, counselor, principal, or tenant admin
- Reassign or add a watcher
- Increase priority
- Require a review or approval
- Create an integration event

The scheduler must be idempotent so retries do not send duplicate escalations.

## 15. Bullying and safeguarding workflow

Baseline workflow from the source brief:

`Confidential complaint -> Ticket generated -> Class Teacher -> Investigation -> Coordinator/Counselor escalation if required -> Principal review -> Resolution -> Parent acknowledgement -> Closure`

### 15.1 Safety refinements

1. Submission is marked sensitive and acknowledged without exposing details.
2. A conflict check occurs before assignment. If a class teacher is implicated, route directly to safeguarding personnel.
3. Authorized triage records severity, immediacy, affected persons, and protective actions.
4. If there is immediate danger, the UI displays school emergency procedures and triggers the configured urgent escalation; SchoolCare is not an emergency service.
5. Investigation records allegations, interviews, evidence, findings, and actions as structured events and restricted notes.
6. Coordinator/counselor escalation follows severity and policy, not only staff discretion.
7. Principal or designated safeguarding lead reviews the proposed outcome when required.
8. The requester receives an appropriate outcome summary subject to privacy constraints.
9. Requester acknowledgement or configured auto-close completes the ticket.
10. Follow-up actions and welfare checks may remain as linked tasks after ticket resolution.

### 15.2 Safeguarding requirements

- Restricted case membership and attachment access
- Conflict-of-interest flags and access exclusion
- Complete access log, including views of sensitive records
- No silent deletion; corrections are appended with attribution
- Configurable retention and legal-hold support
- Safe notification templates
- Export package for authorized investigation/legal use
- Regional legal and safeguarding review before production deployment

## 16. Module requirements

### 16.1 Grievance management

- Category-specific confidential forms
- Investigation checklist and timeline
- Restricted internal notes and evidence
- Escalation, approval, acknowledgement, and reopen
- Resolution codes and trend reports

### 16.2 Helpdesk

- Operational queues by department
- Asset/location reference as optional custom fields
- Assignment, work notes, requester updates, SLA, and closure feedback
- Recurring-problem and linked-ticket support

### 16.3 Incident reporting - Phase 2

- People involved, witnesses, location, time, severity, immediate action, injury, and evidence
- Safeguarding/medical flags and urgent notifications
- Follow-up actions and linked grievance/helpdesk tickets
- Printable authorized incident report

### 16.4 Suggestions - Phase 2

- Submit, review, request detail, accept, reject, plan, and implement
- Optional anonymous display after moderation
- Convert accepted suggestion to an internal action ticket

### 16.5 Appreciation - Phase 2

- Named or team appreciation
- Moderation and acknowledgement
- Consent-controlled internal/public recognition

### 16.6 Lost & Found - Phase 2

- Lost/found item details, category, location, date, image, and identifying marks
- Privacy-safe matching suggestions
- Claim verification, handover record, expiry, donation/disposal status

### 16.7 Meeting scheduler - Phase 2

- Request meeting from a ticket or standalone context
- Proposed slots, timezone, participants, reminders, acceptance/decline, outcome notes
- Calendar invite file; external calendar integrations in Phase 3
- Meeting visibility inherits the linked ticket's restrictions

### 16.8 Knowledge base - Phase 2

- Draft, review, publish, archive, category, audience, and effective dates
- Tenant-specific articles and optional platform templates
- Search, related articles, view count, and usefulness feedback
- Article suggestions during ticket submission without blocking it

### 16.9 Notifications

- In-app and email in MVP
- WhatsApp and SMS after provider selection and consent design
- Event-based templates with tenant branding and locale
- User preferences for non-critical events
- Mandatory safety and security notices cannot be disabled where policy requires them
- Delivery status, retries, bounce/failure logging, and provider webhook handling
- Sensitive content excluded from email/SMS by default; link users to authenticated portal

### 16.10 Dashboards

Role-scoped dashboards should show:

- Assigned, unassigned, overdue, escalated, and ageing tickets
- Volume and trend by type/category/priority/status
- First-response and resolution SLA compliance
- Workload by team/assignee
- Reopen and satisfaction trends
- Restricted safeguarding widgets only for authorized roles

All counts must use the same authorization policy as ticket lists.

### 16.11 Reports and exports

- Filter by date, academic year, type, category, priority, status, department, class, and assignee
- CSV/XLSX for tabular operational reports; PDF for formal summaries in later phase
- Scheduled reports in Phase 2
- Export permission separate from view permission
- Exports are audited, time-limited, and redact unauthorized fields
- Large exports run asynchronously and notify the requester when ready

### 16.12 Billing and subscriptions

- Plans, trial dates, billing cycle, subscription status, limits, and feature entitlements
- Usage counters for active students, staff, storage, or other agreed dimensions
- Payment-provider customer/subscription identifiers stored centrally
- Signed, idempotent billing webhook processing
- Grace periods and read-only/suspension policy
- Tenant data is retained and recoverable for a contracted period after cancellation

**Open decision:** Billing provider, tax/GST invoice requirements, pricing metric, grace period, and cancellation retention.

## 17. Search, files, and audit

### 17.1 Search

- Search authorized tickets by number, title, description, person, category, and tags
- Respect tenant, role, scope, case restrictions, and redaction
- MySQL full-text search is acceptable for MVP; dedicated search service is deferred until justified

### 17.2 Attachments

- Private object storage with tenant-separated keys
- Signed short-lived download URLs
- Configurable size and type allowlist
- Malware scanning before staff access
- Attachment metadata and download audit for sensitive cases
- Image/PDF preview when safe; no public object URLs

### 17.3 Audit trail

Record actor, tenant, event, resource, timestamp, request/correlation ID, source IP where appropriate, user agent, and before/after values for significant changes.

Audited events include authentication, permission/configuration changes, ticket access where sensitive, assignments, transitions, edits, notes, exports, support access, billing changes, and retention actions.

Audit records are append-only and excluded from normal tenant deletion controls.

## 18. Reporting data and privacy

- Operational reports query tenant data and enforce the caller's access scope.
- Platform-level product analytics use pseudonymous tenant/user identifiers.
- Sensitive free text and attachment content must not enter general analytics pipelines.
- Small-cell suppression should be considered where reports could identify vulnerable students.
- Every tenant needs configurable privacy notices and consent text.
- Data-subject access, correction, restriction, export, and deletion workflows must respect legal retention and safeguarding exceptions.

**Open decision:** Governing jurisdictions and required compliance regimes. India deployments should obtain counsel on the Digital Personal Data Protection Act and rules applicable at launch, plus child-safety and education obligations.

## 19. Data model

### 19.1 Platform-wide tables in the shared database

- `tenants`
- `domains`
- `plans`
- `subscriptions`
- `tenant_entitlements`
- `platform_users`
- `support_access_grants`
- `billing_events`
- `platform_audit_events`

### 19.2 Tenant-owned tables in the shared database

Key entities:

All tables below contain `tenant_id` and are protected by automatic tenant scoping unless explicitly documented otherwise.

- `users`, `roles`, `permissions`, `user_roles`
- `academic_years`, `campuses`, `departments`, `grades`, `classes`, `sections`, `transport_routes`
- `students`, `guardians`, `student_guardians`, `staff_profiles`, `class_memberships`, `staff_scopes`
- `request_types`, `categories`, `custom_fields`, `category_fields`
- `tickets`, `ticket_participants`, `ticket_assignments`, `ticket_status_history`
- `ticket_messages`, `ticket_notes`, `attachments`, `tags`, `ticket_tags`, `ticket_links`
- `sla_policies`, `sla_targets`, `ticket_sla_instances`, `sla_events`
- `routing_rules`, `workflow_definitions`, `workflow_steps`, `approvals`
- `investigations`, `investigation_events`, `risk_assessments`, `follow_up_actions`
- `notification_templates`, `notifications`, `notification_deliveries`, `user_preferences`
- `meetings`, `meeting_participants`, `knowledge_articles`
- `lost_found_items`, `item_claims`
- `audit_events`, `exports`, `webhook_deliveries`

### 19.3 Data conventions

- Use UUIDv7/ULID-style non-sequential public identifiers and separate human-readable ticket numbers.
- Store timestamps in UTC; render in tenant/user timezone.
- Use soft deletion only where recovery is appropriate; audit and safeguarding history require retention-aware archival.
- Snapshot mutable policies such as SLA and workflow on tickets when necessary for historical interpretation.
- Encrypt high-risk structured fields at application level where database administrators should not see plaintext.
- Maintain database foreign keys and indexes for tenant-local relationships.
- Use composite constraints such as `UNIQUE (tenant_id, email)` and `UNIQUE (tenant_id, ticket_number)`.
- Never accept `tenant_id` from browser input; derive it from trusted request, job, or command context.

## 20. Application architecture

### 20.1 Recommended MVP architecture

A modular Laravel 12 monolith is recommended for delivery speed and transactional consistency.

Modules:

- Tenancy and subscriptions
- Identity and access
- School directory and academic structure
- Ticketing and conversations
- Workflow, SLA, and escalation
- Notifications and integrations
- Reporting and analytics
- Audit, privacy, and retention

Technology baseline:

- Laravel 12 / PHP supported production version
- Blade, Bootstrap 5, and Alpine.js
- MySQL
- Redis-backed queues, cache, rate limiting, and scheduler locks
- Laravel Breeze-derived authentication, hardened for production
- `stancl/tenancy`
- ApexCharts
- S3-compatible private object storage
- Supervisor/systemd or managed workers for queues

### 20.2 Architectural rules

- Domain logic lives in services/actions, not controllers or views.
- Long-running notification, export, scan, and integration work runs in queues.
- Jobs are tenant-aware, idempotent, retryable, and observable.
- External providers are wrapped behind interfaces.
- Business-critical state changes use database transactions.
- Emit domain events after successful commits.
- APIs and web UI use the same authorization policies and domain services.

## 21. API and integration specification

### 21.1 API conventions

- Versioned REST API under `/api/v1`
- JSON request/response, ISO 8601 timestamps, cursor pagination
- Stable machine-readable error codes plus safe human-readable messages
- Idempotency keys for ticket creation and external write operations
- Per-tenant and per-user rate limits
- Correlation ID returned with each request
- OpenAPI specification generated and validated in CI

### 21.2 Initial resource groups

- Authentication and current user
- School directory, academic structure, and relationships
- Categories, forms, and knowledge suggestions
- Tickets, messages, notes, attachments, transitions, assignments, and approvals
- Dashboards and reports
- Notifications and preferences
- Tenant settings, users, roles, SLAs, routing, and workflows
- Subscription and entitlement status

### 21.3 Webhooks

Outbound events may include ticket created, assigned, escalated, resolved, closed, or SLA breached. Webhooks require signed payloads, timestamp/replay protection, retry policy, delivery log, and secret rotation.

Inbound provider webhooks require signature verification, idempotency, payload validation, and tenant resolution independent of untrusted body fields.

## 22. Security requirements

- OWASP ASVS Level 2 used as the application-security baseline
- CSRF protection, secure cookies, CSP, output encoding, and server-side validation
- Strong password hashing and MFA support
- Deny-by-default authorization policies on every resource
- Encryption in transit and at rest
- Secrets stored outside source control and rotated
- Dependency, static-analysis, secret, and container scanning in CI
- Rate limits and bot/abuse controls on authentication and public intake
- Database backups encrypted and restoration tested
- Centralized security logs and alerts for privilege, export, tenant-context, and support-access anomalies
- Annual penetration test before broad rollout and after major architectural changes
- Documented vulnerability disclosure and incident-response process

## 23. Non-functional requirements

### 23.1 Availability and resilience

- MVP monthly availability target: 99.9%, excluding announced maintenance
- No single queue failure may lose an accepted ticket submission
- Graceful provider failure: ticketing continues when email/SMS/WhatsApp is unavailable
- Health checks for web, database, Redis, queues, scheduler, storage, and integrations

### 23.2 Performance

- p95 authenticated page response under 2 seconds for normal tenant workloads, excluding large reports
- p95 standard API read under 500 ms and write under 1 second at application boundary under agreed load profile
- Ticket submission acknowledgement within 2 seconds; ancillary notifications may be asynchronous
- Dashboard queries should return within 3 seconds for a school with five years of normal data
- Define and load-test the expected concurrent-user and ticket-volume profile before pilot launch

### 23.3 Recovery

Initial targets:

- Recovery point objective: 15 minutes
- Recovery time objective: 4 hours
- Daily full backup plus continuous/binlog strategy where supported
- Quarterly restore drill with recorded evidence

### 23.4 Accessibility and compatibility

- WCAG 2.1 AA target for core journeys
- Responsive layouts from 360 px width upward
- Current and previous major versions of Chrome, Edge, Firefox, and Safari
- Keyboard navigation, visible focus, labelled inputs, accessible errors, and sufficient contrast

### 23.5 Localization

- All UI strings externalized
- Tenant locale, timezone, date format, and notification language
- English at MVP launch; additional languages follow pilot needs
- User-generated content is not automatically translated in MVP

## 24. Observability and operations

- Structured logs with tenant ID, user ID, correlation ID, job ID, and safe event metadata
- Never log passwords, tokens, message bodies, sensitive descriptions, or attachment contents
- Metrics for request latency/errors, queue lag/failures, scheduler health, SLA job delay, notification delivery, storage, and database health
- Distributed tracing or equivalent correlation across web, queue, and provider calls
- Alert runbooks with severity, owner, diagnosis, mitigation, and escalation
- Tenant-facing status communication for material incidents
- Admin tools for failed-job retry, webhook replay, notification diagnosis, and support access, all audited

## 25. MVP functional acceptance criteria

The MVP is releasable when:

1. A platform administrator can provision and suspend a tenant without exposing another tenant's data.
2. A tenant administrator can configure branding, academic year, structure, users, roles, categories, business hours, routing, and SLAs.
3. A parent linked to a student can submit a grievance or helpdesk ticket and receive a safe acknowledgement.
4. A staff member sees only tickets permitted by role, organization scope, category scope, and case restrictions.
5. A matching routing rule assigns the ticket; unmatched tickets enter a visible triage queue.
6. An assignee can accept, progress, request information, resolve, and close a ticket using permitted transitions.
7. Public replies and internal notes are visibly distinct and cannot be accidentally exposed through APIs, notifications, exports, or reports.
8. SLA deadlines account for tenant business hours and holidays and generate one idempotent escalation per configured threshold.
9. A sensitive bullying complaint cannot be accessed or assigned to an implicated user and has an auditable investigation flow.
10. The requester can reply, view allowed history, acknowledge/reject resolution, and reopen within policy.
11. Dashboards and reports show only authorized records and use consistent metric definitions.
12. Email and in-app notifications are templated, logged, retryable, and exclude sensitive details by default.
13. Subscription entitlement prevents unavailable features without corrupting or deleting tenant data.
14. All significant actions appear in an immutable audit trail.
15. Cross-tenant, permission, workflow, SLA, notification, backup/restore, accessibility, and load tests pass agreed release thresholds.

## 26. Delivery roadmap

### Phase 0 - Discovery and foundation (2-4 weeks)

- Validate personas, terminology, safeguarding policy, legal jurisdictions, and pilot-school workflows
- Confirm tenant model, pricing model, billing provider, identity method, and channels
- Produce UX flows, design system, threat model, data classification, and architecture decision records
- Set up CI/CD, environments, observability, security checks, and test strategy

### Phase 1 - MVP (approximately 14-20 weeks after discovery)

- Tenant provisioning, branding, domains, plans, and billing foundation
- Authentication, user import, directory, relationships, roles, and scopes
- Grievance/helpdesk intake and ticket lifecycle
- Routing, assignment, conversations, attachments, audit, SLA, and escalation
- Bullying/safeguarding controlled workflow
- In-app/email notifications
- Operational dashboards, reports, and CSV export
- Pilot onboarding, migration tools, training, and support runbooks

Suggested increments:

1. Platform/tenant foundation
2. Identity, school structure, and authorization
3. Ticket intake, queues, assignment, and conversation
4. SLA, escalation, notifications, and sensitive workflow
5. Dashboards, billing enforcement, security hardening, and pilot readiness

### Phase 2

- Incident reporting
- Meeting scheduler
- Knowledge base
- Suggestions, appreciation, and lost & found
- Scheduled reports and broader intake channels

### Phase 3

- Native mobile applications
- Carefully governed AI assistance
- Advanced analytics
- SIS, calendar, SSO, WhatsApp/SMS, and third-party integrations

## 27. AI guardrails for Phase 3

Potential uses include category suggestion, summarization, duplicate detection, draft replies, and trend clustering.

AI must not autonomously dismiss, resolve, prioritize down, or determine guilt in safeguarding cases. Requirements include human review, tenant opt-in, clear indication of AI-generated content, prompt/output audit where lawful, redaction, provider data-use controls, evaluation for bias and unsafe omissions, and a non-AI fallback.

## 28. Testing strategy

- Unit tests for transitions, SLA calendars, routing, redaction, and entitlement rules
- Feature/API tests for every role and negative authorization case
- Automated cross-tenant isolation suite
- Integration tests for email, storage, billing, and webhooks using provider sandboxes
- Browser tests for critical parent, agent, administrator, and safeguarding journeys
- Accessibility automation plus manual keyboard/screen-reader review
- Load tests using realistic ticket, user, attachment, dashboard, and queue patterns
- Security testing: SAST, dependency/secret scanning, DAST, abuse cases, and penetration testing
- Backup restore and disaster-recovery exercises
- Pilot user-acceptance testing using anonymized scenarios

## 29. Rollout and migration

- Begin with 2-3 pilot schools representing different structures.
- Import users, students, guardian links, classes, and staff scopes through validated CSV templates.
- Run configuration workshops for categories, routing, SLAs, privacy, and safeguarding.
- Provide role-based training and an administrator launch checklist.
- Use staged feature flags and monitor adoption, SLA behavior, delivery failures, support demand, and security signals.
- Define rollback and data-export procedures before each production launch.

## 30. Risks and mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| Unauthorized access to sensitive student data | Critical | Layered scopes, restricted case membership, conflict checks, MFA, audit, tests |
| Cross-tenant data leakage | Critical | Database isolation, tenant-aware jobs/storage/cache, automated isolation suite |
| Schools configure unsafe workflows | High | Guardrails, required safeguarding steps, templates, validation, review checklist |
| Notification exposes sensitive content | High | Neutral templates, authenticated portal links, content classification, tests |
| SLA rules become inconsistent | Medium | Deterministic engine, policy snapshots, explicit pause events, simulation tool |
| Scope expands beyond MVP | High | Phase gates, non-goals, entitlement-based modules, change control |
| Poor directory/guardian data | High | Validation, dry-run imports, exception reports, reversible onboarding |
| Provider or network outages | Medium | Queues, retries, circuit breakers, delivery logs, graceful degradation |
| AI creates unsafe recommendations | High | Phase 3 only, human approval, opt-in, evaluation, prohibited decisions |
| Regulatory mismatch by region | Critical | Jurisdiction review, configurable retention/consent, legal sign-off |

## 31. Decisions required before development commitment

Recommended MVP defaults, consequences, owners, and the stakeholder sign-off record are maintained in `PHASE_0_DECISION_WORKSHOP.md`. Where that workshop remains marked **Proposed**, it informs reversible technical design but does not constitute production policy approval.

1. Is one tenant exactly one school, or can a tenant contain a school group and multiple campuses/schools?
2. Which country/jurisdiction launches first, and which privacy, child-safety, and education rules apply?
3. Will students log in during MVP, and what age/consent policies apply?
4. Is authenticated confidential reporting sufficient for MVP, or is anonymous reporting mandatory?
5. Who is the mandatory first recipient for each safeguarding category, especially when staff are implicated?
6. What information may a requester see during an active investigation and after resolution?
7. Which channels launch in MVP: email only, or SMS/WhatsApp as well?
8. What is the subscription metric: student count, active users, school, module, or combination?
9. Which billing provider and invoicing/tax process will be used?
10. What are attachment limits, retention periods, legal-hold rules, and deletion policies?
11. Are custom workflows fully user-configurable or selected from controlled templates?
12. What uptime, support hours, incident response, RPO, and RTO are contractually promised?
13. Which SIS, identity, calendar, and messaging integrations are highest priority?
14. What pilot schools and named stakeholders will approve safeguarding, UX, and acceptance criteria?

## 32. Definition of ready for engineering

Phase 1 engineering can be committed when:

- The decisions in Section 31 that affect MVP architecture and safety are approved.
- Pilot personas and top journeys have validated UX flows.
- Category, role, scope, workflow, and SLA matrices are signed off.
- Data classification, retention, and safeguarding policies are approved.
- Architecture decisions and threat model are reviewed.
- MVP backlog has testable acceptance criteria, dependencies, estimates, and release ownership.

## 33. Definition of done for a feature

A feature is done when implementation, authorization, validation, error handling, audit events, tenant isolation, automated tests, accessibility, telemetry, documentation, migration/rollback, and acceptance criteria are complete; security/privacy review is included when the feature handles sensitive data.

---

## Appendix A - Example priority matrix

| Priority | Example | First response | Resolution target |
|---|---|---:|---:|
| P1 Critical | Immediate safety threat or major service outage | 15 minutes, 24x7 if contracted | Continuous handling / policy-defined |
| P2 High | Serious bullying allegation or major operational impact | 1 business hour | 1 business day or policy-defined |
| P3 Normal | Standard grievance or helpdesk request | 4 business hours | 3 business days |
| P4 Low | Suggestion, appreciation, minor request | 1 business day | 5 business days |

These are illustrative and require tenant/policy approval. Safeguarding urgency must not be determined solely from a generic helpdesk priority.

## Appendix B - Example resolution codes

- Resolved - action completed
- Resolved - guidance provided
- Resolved - policy explained
- Resolved - referred to authorized external/internal process
- No issue found after review
- Duplicate/merged
- Withdrawn by requester
- Out of scope

Sensitive cases require an appropriate narrative and authorization; a resolution code alone is insufficient.

## Appendix C - Product brief traceability

| Source brief item | Specification coverage |
|---|---|
| Multi-tenant SaaS and school branding | Sections 7, 16.12, 20 |
| User management and roles | Sections 6, 8, 9 |
| Grievance/helpdesk/ticketing | Sections 10-13, 16 |
| Bullying workflow | Section 15 |
| Incident, suggestion, appreciation, lost & found | Section 16 |
| Meeting scheduler and knowledge base | Section 16 |
| Notifications, dashboards, reports | Sections 16, 18 |
| SLA and escalation | Section 14 |
| Billing, domains, SMTP, WhatsApp/SMS | Sections 7, 16, 21 |
| Suggested Laravel stack | Section 20 |
| Three-phase roadmap | Section 26 |

## Appendix D - UI/UX baseline from supplied samples

The supplied UI samples dated 16 July 2026 are the initial visual-direction reference for the web application. They clarify information architecture and visual language but are not pixel-perfect implementation specifications. Final screens must still satisfy authorization, safeguarding, responsive, localization, and accessibility requirements in this document.

### D.1 Visual direction

- Desktop application shell with a fixed dark navy-to-indigo sidebar, white content canvas, and compact top navigation.
- SchoolCare shield logo and the tagline `Care. Connect. Resolve.`
- Purple/indigo as the primary action and selected-navigation color.
- White cards with subtle gray borders, low-elevation shadows, rounded corners, and generous spacing.
- Semantic colors: blue for in-progress/informational, orange for open/warning, green for resolved/success, red for overdue/critical, and purple for selected/product actions.
- Typography is clean, modern, and compact, with strong heading/value hierarchy and subdued secondary text.
- Status, priority, and category values use text-labelled pills; color must remain supplemental rather than the only indicator.
- Icons use a consistent outlined family and should have accessible names or adjacent labels.
- Avatars may identify users but must always be accompanied by a name or role where identity matters.

**Implementation assumption:** Use a documented design-token layer over Bootstrap 5 rather than scattering custom values across templates. Tokens should cover primary/semantic colors, neutral scale, typography, spacing, radii, shadows, focus ring, sidebar dimensions, and content breakpoints.

### D.2 Global application shell

The samples establish:

- Collapsible left sidebar with role-authorized navigation
- Global search for tickets, users, categories, and knowledge content
- Notification and inbox indicators
- Current-user menu showing name, avatar, and role
- Tenant/school and academic-year switcher near the bottom of the sidebar
- Persistent `New Ticket` primary action on relevant pages
- Breadcrumbs on inner pages

Navigation items shown are Dashboard, Grievances, Helpdesk, Incident Reports, Suggestions, Appreciations, Lost & Found, Meetings, Knowledge Base, Users, Reports, and Settings. Items must be hidden when unavailable by plan, phase, or permission. Hiding navigation is not an authorization control; the server must enforce the same policy.

### D.3 Screen inventory and required behavior

| Screen | Sample content | Required product behavior |
|---|---|---|
| Administrator dashboard | KPI cards, ticket trend, category donut, quick actions, recent tickets/activity, SLA compliance | Scope every metric to the viewer; filters and chart legends must be interactive and keyboard accessible; metrics must link to the matching filtered queue. |
| Ticket details | Header/status, requester, tabs, ticket fields, description, comments, timeline, SLA card | Separate requester-visible comments from internal notes; show assignment, approvals, attachments, audit/history, safe transitions, and sensitivity/access indicators according to permission. |
| Create new ticket | Acting persona, ticket-type cards, category/subcategory, subject, description, priority, attachment, confidentiality | Derive acting identities from authenticated relationships; use category-driven fields; explain confidentiality; validate uploads; show emergency guidance; do not let ordinary requesters arbitrarily lower safeguarding urgency. |
| All tickets | Search, type/category/status/priority filters, table, assignee, updated time, pagination | Support saved filters, sorting, bulk actions only where safe, empty/loading/error states, accessible table semantics, server-side pagination, and export permission. |
| Knowledge base | Search, category counts, article list, popular articles, create-ticket prompt | Respect article audience and publication state; highlight useful answers during intake; preserve a clear path to submit a ticket. |
| Reports and analytics | Date range, export, KPIs, trend/category/status charts, department ranking | Display metric definitions, comparison period, timezone, data freshness, filters, drill-down, redaction, and asynchronous authorized exports. |
| User management | Search, role/status filters, role/department/status/last login, add user | Add invitations, bulk import, activation/deactivation, scope assignment, role management, MFA state, and auditable actions. Never expose unnecessary personal data. |
| Parent My Tickets | Status tabs, ticket summaries, updated time, feedback, details | Show only tickets the parent is authorized to view, including relationship and confidentiality rules; support replies, resolution acknowledgement/rejection, reopen policy, and accessible feedback. |

### D.4 Dashboard clarification

The headline cards in the sample are `Total Tickets`, `Open`, `In Progress`, `Resolved Today`, and `Overdue`. Their definitions must be fixed and documented:

- `Total Tickets` requires a selected reporting period; it must not silently mean all-time while showing a monthly comparison.
- `Open` should be defined as `New + Assigned + Accepted`, or relabelled if it represents only one status.
- `In Progress` must state whether `Waiting for Response` is included.
- `Resolved Today` counts tickets whose resolution timestamp falls within the tenant's current local day.
- `Overdue` counts active tickets with at least one breached active SLA target; dashboards should avoid double-counting a ticket with multiple breaches.

Comparisons such as `+12.5% from last month` must show whether an increase is favorable. Increased overdue/open backlog must not be styled as positive merely because the number increased.

### D.5 Ticket-detail clarification

The sample ticket-detail panel is a useful starting point but the production design needs:

- A prominent confidentiality/sensitivity banner when applicable
- Current assignee/team and permitted assignment action
- Public reply and internal note as separate composer modes with unmistakable visual treatment
- Attachment tab with scan state and access restrictions
- Full status and assignment history
- Investigation and approval panels for controlled workflows
- Conflict-of-interest warning and access-membership controls for safeguarding cases
- SLA target name, due time, remaining/breached state, business-hours explanation, and pause history
- Transition actions derived from workflow and permission, rather than generic edit controls
- Requester-visible outcome separated from restricted internal findings

The vertical timeline should use semantic labels and exact timestamps in addition to position and color.

### D.6 Intake-form clarification

The sample begins with `I am Parent / Student / Teacher / Staff`. Production behavior must not permit identity spoofing. The system should present only identities and relationships the current account may act as or on behalf of.

Recommended intake sequence:

1. Select request type.
2. Select affected person/student when relevant.
3. Select category and subcategory.
4. Display category-specific privacy and emergency guidance.
5. Collect structured fields, subject, description, date/location, and safe evidence.
6. Offer confidentiality where policy permits and explain who can see the submission.
7. Show expected acknowledgement/response target.
8. Review and submit, followed by a receipt with ticket number.

Priority should normally be system-derived from impact/urgency questions for parents and students. Staff with permission may override it with a mandatory reason.

### D.7 Responsive behavior

The supplied samples are desktop-first. The production UI must also define:

- Sidebar becomes an off-canvas drawer below the desktop breakpoint.
- Global search may collapse to an icon-triggered full-width search surface.
- KPI cards use a horizontally scrollable or stacked grid without truncating values.
- Charts stack vertically and preserve readable axes/legends.
- Ticket tables transform to labelled summary cards or provide an accessible controlled horizontal scroll.
- Primary ticket actions remain reachable without covering content.
- Ticket detail uses stacked sections; timeline and SLA move below core case content.
- Forms use single-column layout on small screens and retain visible labels.

Core parent submission, tracking, replying, and acknowledgement journeys must be usable at 360 px width.

### D.8 Accessibility requirements for this design

- Minimum WCAG AA contrast, including pale status pills and muted gray text
- Visible keyboard focus that is stronger than the samples' subtle borders
- Minimum 44 by 44 CSS-pixel touch targets for primary mobile controls
- Chart data available as an accessible table or textual summary
- Icons, notification badges, avatars, and unlabeled menus have accessible names
- Table headers and sortable state are announced correctly
- Status is conveyed through text/icon as well as color
- Motion respects `prefers-reduced-motion`
- Validation errors are summarized, linked to fields, and announced
- Sidebar collapsed state and active page are exposed to assistive technology

### D.9 Required states not represented in the samples

Every applicable screen requires designed states for:

- Loading and skeleton
- Empty data and first-use guidance
- No search/filter results
- Validation and recoverable errors
- Unauthorized and restricted case
- Offline/network interruption during form entry
- Expired session with safe draft recovery
- Upload scanning, failure, and rejected file
- Notification/provider failure
- SLA breached and escalation in progress
- Suspended/read-only tenant
- Destructive-action confirmation and successful completion feedback

### D.10 Prototype acceptance checklist

Before implementation, the high-fidelity prototype should include and validate:

1. Administrator dashboard and drill-down to a filtered ticket queue.
2. Parent confidential grievance submission on desktop and mobile.
3. Staff ticket acceptance, public reply, internal note, waiting state, resolution, and closure.
4. Safeguarding complaint where the class teacher is implicated and excluded.
5. Parent resolution acknowledgement/rejection and permitted reopen.
6. Tenant administrator setup for category, routing rule, SLA, user scope, and notification template.
7. Empty, error, restricted, overdue, and attachment-scan states.
8. Keyboard-only and screen-reader review of navigation, intake, ticket detail, and queue.

### D.11 Reference assets

- `ChatGPT Image Jul 16, 2026, 11_15_22 PM.png` - primary administrator dashboard visual
- `ChatGPT Image Jul 16, 2026, 11_15_28 PM.png` - composite covering eight core product screens

These external reference files should be copied into a version-controlled design-reference directory before development begins so the implementation baseline is stable.
