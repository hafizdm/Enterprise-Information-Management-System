# EIMS Travel Management --- Product Requirements Document (PRD) v1.3

**Status:** Draft for review\
**Date:** 20 November 2026\
**Project:** EIMS --- Rapid Infrastruktur Indonesia\
**Supersedes:** PRD v1.2 after approval\
**Purpose:** This version records the latest agreed requirements for
Travel Management Finance Dashboard and Reporting. It is an update layer
to be merged with the complete PRD v1.2; it does not silently replace
requirements from v1.2 that are not addressed here.

------------------------------------------------------------------------

## 1. Document Control

  -----------------------------------------------------------------------
  Version                 Status                  Description
  ----------------------- ----------------------- -----------------------
  v1.2                    Existing baseline       Previously accepted
                                                  baseline, subject to
                                                  the original document
                                                  in the project
                                                  repository

  v1.3                    Draft                   Adds Finance Dashboard,
                                                  Travel Expense
                                                  Monitoring, RFP Date
                                                  Paid, Vendor Payment
                                                  Report, Outstanding
                                                  Report, and vendor
                                                  email notification
                                                  requirements
  -----------------------------------------------------------------------

## 2. Product Context

EIMS Travel Management supports the travel-order process and its finance
lifecycle. The existing workflow includes Travel Orders, RFP and invoice
handling, Finance monitoring, payment status, and vendor credit-limit
controls.

The next development scope is Finance Dashboard & Reporting. The system
must reuse existing Travel Order, RFP, invoice, vendor, cost-center, tax
snapshot, payment, Microsoft Graph email, and queue capabilities
wherever the repository confirms they exist. Do not create duplicate
workflows or data sources without a documented reason.

## 3. Goals

1.  Give Finance a consolidated view of Travel Management financial
    activity.
2.  Monitor travel expenses by Cost Center/project and reporting period.
3.  Make payment dates visible in existing RFP monitoring.
4.  Produce internal Vendor Payment Reports from RFPs already marked
    PAID.
5.  Produce Vendor Outstanding Reports from RFPs still UNPAID.
6.  Automatically email the relevant Vendor Travel when Finance creates
    an Outstanding Report.
7.  Prevent duplicate inclusion of an RFP in the same report type where
    the business rules require it.
8.  Preserve auditability for report creation and email delivery.

## 4. Out of Scope

-   Travel Budget Allocation, budget plafonds, and budget hard-blocking.
    These are deferred to a future phase.
-   Replacing the existing RFP and invoice workflow.
-   Replacing the existing Mark as Paid workflow with a separate payment
    transaction module.
-   Changing the original `travel_orders.amount` or overwriting the
    original operational `travel_orders.status`.
-   Creating a new Cost Center or Project master solely for this
    reporting scope.
-   Automatic payment execution or bank integration.

## 5. Roles and Access

### 5.1 Vendor Travel and Credit Limit

  ---------------------------------------------------------------------------
  Role               View Vendor    View Credit  Manage Vendor  Manage Credit
                                          Limit                         Limit
  --------------- -------------- -------------- -------------- --------------
  System                     Yes            Yes            Yes            Yes
  Administrator                                                

  HRD HO                     Yes            Yes             No             No

  GA HO                      Yes            Yes             No             No

  Finance                    Yes            Yes             No             No
  ---------------------------------------------------------------------------

System Administrator is the only role allowed to create, edit,
activate/deactivate, or delete Travel Vendor records and manage Credit
Limits. Other listed roles have read-only access.

Permission identifiers agreed in discussion: - `travel.vendor-manage`:
System Administrator only. - `travel.vendor-credit-limit-view`: System
Administrator, HRD HO, GA HO, Finance. -
`travel.vendor-credit-limit-manage`: System Administrator only.

These permissions must be enforced in routes/controllers/policies and
UI, not only by hiding buttons.

### 5.2 Finance Reporting

Finance is the role that creates and manages Vendor Payment Reports and
Vendor Outstanding Reports. Other role access to these reports must
follow the existing EIMS authorization conventions and be confirmed
during repository inspection before implementation.

## 6. Vendor Credit Limit Business Rules

-   Used Credit = sum of `travel_rfps.total_dpp` for the same vendor
    where RFP status is `unpaid`.
-   Available Credit = Credit Limit minus Used Credit.
-   Requested Credit = sum of actual DPP for the selected Travel Orders,
    using the relevant RFP detail values (not the original Travel Order
    Order Price).
-   VAT and Total Expenses are excluded from the credit-limit
    calculation.
-   A newly created UNPAID RFP consumes credit.
-   A PAID RFP no longer consumes credit.
-   A vendor without a configured Credit Limit cannot be used for RFP
    creation.
-   If Requested Credit exceeds Available Credit, reject RFP creation
    (hard block; no override).
-   Backend validation must be performed transactionally. Lock the
    vendor row (`lockForUpdate()`) before recalculating Used Credit to
    reduce concurrent over-allocation risk.
-   Do not invent cancellation/release behavior; cancellation policy
    remains out of scope until separately decided.

## 7. Finance Dashboard Requirements

A dedicated Finance Dashboard is provided within Travel Management. It
is distinct from the EIMS-wide General Dashboard.

### 7.1 Required KPI Cards

1.  Total Ticket Issued
2.  RFP Submitted
3.  RFP Paid
4.  RFP Unpaid

The exact source of truth for Ticket Issued must be identified from the
existing repository and ticket/document workflow before implementation.
Do not infer it from RFP status.

### 7.2 Additional Financial Summary

The dashboard should provide: - Total DPP - Total VAT - Total Expenses -
Paid Expenses - Outstanding Expenses

Definitions and aggregation must use the existing RFP/tax/payment data
model. Avoid counting the same RFP or Travel Order more than once.

## 8. Travel Expense Monitoring

Travel Expense Monitoring is a section within the Travel Management
Finance Dashboard, not a separate standalone menu in the current scope.

Requirements: - Group or filter expenses by the Cost Center already
recorded on Travel Orders. - Support monthly, weekly, and custom
date-range reporting. Daily filtering may be included if consistent with
the existing UI and data. - Display DPP, VAT, and Total Expenses
separately. - Provide expense totals per Cost Center/project, such as
Head Office, EPC AMNT, and MK Bagendang, where those values exist in the
data. - Do not introduce Budget Allocation or budget plafonds in this
phase.

### 8.1 Multi-Cost-Center Allocation

One RFP can contain multiple Travel Orders, potentially belonging to
different Cost Centers. Therefore: - DPP must be attributed using each
relevant `travel_rfp_orders.dpp_amount` and its associated Travel Order
Cost Center. - VAT allocation must follow the actual tax
calculation/snapshot model in the repository. - Do not assign the full
RFP amount to one Cost Center merely because the RFP has one vendor or
invoice. - If the current tax model cannot support a defensible Cost
Center VAT allocation, report the limitation and propose a business rule
before coding it.

### 8.2 Reporting Date

The date basis for expense monitoring has not yet been formally
approved. A proposed distinction is: - Expense activity reporting: RFP
creation date. - Payment reporting: `paid_at`.

Confirm this date basis with the product owner before finalizing report
semantics.

## 9. RFP & Invoice Monitoring Improvement

Retain the existing Finance RFP & Invoice Monitoring page and add a
`Date Paid` column.

-   Source: existing `travel_rfps.paid_at`.
-   PAID RFP: show the paid date/time using the project's existing date
    format.
-   UNPAID RFP: show `—`.
-   No manual date entry.
-   Do not create a duplicate paid/unpaid monitoring page.

## 10. Vendor Payment Report

Purpose: provide an internal report/recap of RFPs that have already been
paid.

Proposed workflow: 1. Finance opens Vendor Payment Report. 2. System
lists RFPs with status `paid` that have not yet been included in a
Vendor Payment Report. 3. Finance selects eligible RFPs and creates a
report. 4. Once included in a saved report, an RFP is excluded from
subsequent selection to prevent duplicate reporting. 5. The report
records its creator and creation timestamp and retains its selected RFP
details.

Important distinction: - RFP Payment Status (`PAID`/`UNPAID`) is the
actual payment state. - Payment Report inclusion is a reporting state
and must not alter payment status.

Open business decision: whether one Vendor Payment Report may include
multiple vendors. Recommended default is yes for an internal Finance
recap, unless the report's recipient or accounting process requires one
vendor per report.

## 11. Vendor Outstanding Report

Purpose: create an auditable report of RFPs that remain unpaid and
communicate the outstanding invoice information to the relevant vendor.

### 11.1 Selection Rules

-   Finance selects RFPs with status `unpaid`.
-   Only eligible RFPs may be included.
-   The report must be associated with the relevant Vendor Travel.
-   Recommended rule: one Outstanding Report contains RFPs for one
    vendor only, so vendor data is not mixed and the report can be
    emailed to the correct recipient.
-   The report must preserve a snapshot of the selected RFP/invoice
    details and amounts at report creation time, while current payment
    status remains sourced from the actual RFP record.

### 11.2 Email Notification

When Finance creates/saves an Outstanding Report, the system
automatically queues an email to the email address registered for the
relevant Vendor Travel.

Email content should include: - Vendor name and recipient address. -
Outstanding Report number/reference and report date. - RFP number. -
Invoice number. - Outstanding amount, with DPP/VAT/Total breakdown if
supported by the verified data model. - Total outstanding amount for the
report. - A concise request for the vendor to review/confirm the
outstanding invoices. - Company/Finance sender identity using the
existing EIMS email configuration.

Email delivery requirements: - Reuse the existing Microsoft Graph mail
integration and database queue where technically suitable. - Do not send
to a manually typed arbitrary address as the default recipient; use the
vendor's registered email contact. - Record recipient,
queued/sent/failed state, timestamps, and available provider
response/message identifier. - A report may remain saved even if email
delivery fails. - Provide a controlled resend/retry action that resends
the existing report email rather than creating a duplicate report. - Do
not mark an email as sent merely because the report was saved or
queued. - Handle missing/invalid vendor email clearly and surface the
issue to Finance. - Avoid duplicate email dispatch caused by repeated
requests or queue retries; use an idempotent delivery strategy where
feasible.

### 11.3 Payment Changes After Reporting

If an RFP becomes PAID after being included in an Outstanding Report: -
The actual RFP payment status must remain authoritative. - The
historical Outstanding Report must remain available for audit. - Do not
overwrite or falsify the historical report snapshot. - The UI may
indicate that an included RFP is now PAID, based on its current source
record. - Whether a vendor should receive a separate follow-up/closure
email is not yet decided and is out of scope until confirmed.

## 12. Data Integrity and Audit Requirements

-   Preserve existing RFP and Travel Order records.
-   Prevent duplicate RFP inclusion in the same report type where
    required.
-   Use database transactions for report creation and item association.
-   Use unique constraints or equivalent concurrency-safe enforcement
    for duplicate prevention, after inspecting the existing schema.
-   Record who created each report and when.
-   Record email recipient, status, timestamps, retry attempts, and
    available Microsoft Graph response metadata.
-   Do not silently delete or rewrite historical reports.
-   Any correction/cancellation workflow must be auditable and requires
    a separately approved business rule.

## 13. Reporting Filters and UX

-   Finance Dashboard should provide consistent period filters.
-   Expense monitoring supports monthly, weekly, and custom date ranges;
    daily may be supported.
-   Existing RFP monitoring remains the authoritative list for all RFP
    payment states.
-   Vendor Payment Report and Vendor Outstanding Report must clearly
    distinguish report status from RFP payment status.
-   Show useful empty states, validation messages, and email failure
    states.

## 14. Technical Constraints

The known project baseline is: - Laravel 13.33.0 - PHP 8.5.10 - MySQL
8.0.46 - Blade SSR - Bootstrap 5.3.3 - Spatie Laravel Permission -
Microsoft Graph email integration - Database queue

These are project-context baselines and must be verified against the
current repository before implementation.

Implementation principles: 1. Inspect the actual repository and current
database schema before coding. 2. Reuse existing models, services,
policies, mail services, and queue infrastructure. 3. Do not duplicate
RFP/payment workflows. 4. Do not modify `travel_orders.amount` or
overwrite operational `travel_orders.status`. 5. Preserve local
uncommitted changes; do not use destructive Git commands. 6. Do not run
migrations against production or deploy without explicit approval. 7.
Report exact changed files, migrations, tests, and remaining risks for
each phase.

## 15. Acceptance Criteria

### Finance Dashboard

-   Finance can open a Travel Management Finance Dashboard.
-   Four required KPI cards are displayed using verified source data.
-   Additional financial totals reconcile with the underlying RFP
    records.
-   Ticket Issued uses a verified ticket/document source.

### Expense Monitoring

-   Finance can filter expenses by supported period.
-   Cost Center totals reconcile to the relevant Travel Order/RFP detail
    records.
-   Multi-Cost-Center RFPs are apportioned correctly.
-   DPP, VAT, and Total Expenses are separately visible.
-   No budget allocation hard-block is introduced.

### RFP Monitoring

-   Date Paid appears on the existing Finance RFP monitoring table.
-   Date Paid uses `paid_at`; unpaid rows show `—`.

### Vendor Payment Report

-   Only PAID RFPs are selectable.
-   An RFP already included in a saved report cannot be selected again.
-   Creating a report does not change the RFP payment status.
-   Report creator and timestamp are retained.

### Vendor Outstanding Report

-   Only UNPAID RFPs are selectable.
-   Report is associated with the correct vendor.
-   Recommended one-vendor-per-report rule is confirmed before
    implementation.
-   Creating a report queues an email to the registered vendor email.
-   Email outcome is recorded and visible to Finance.
-   Failed email can be retried without creating a duplicate report.
-   RFP payment status remains authoritative and historical report data
    remains auditable.

## 16. Open Decisions Before Final Approval

1.  Confirm one Outstanding Report is restricted to one Vendor Travel
    (recommended: yes).
2.  Confirm expense monitoring date basis (recommended proposal: RFP
    creation date; paid reporting uses `paid_at`).
3.  Confirm whether Vendor Payment Report may combine multiple vendors
    (recommended for internal recap: yes).
4.  Confirm the final email recipient rule if a vendor has multiple
    contact emails (e.g. primary/finance email).
5.  Confirm whether a vendor should receive a separate notification when
    a previously outstanding RFP is later marked PAID (not included by
    default).

------------------------------------------------------------------------

**Approval note:** PRD v1.3 remains a draft until merged with the full
PRD v1.2 and the open decisions above are resolved or explicitly
accepted as deferred.
