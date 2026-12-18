# EIMS Travel Management --- Implementation Roadmap v1.3

**Status:** Proposed implementation plan\
**Date:** 20 November 2026\
**Aligned document:** PRD v1.3 Draft

------------------------------------------------------------------------

## 1. Roadmap Summary

  -----------------------------------------------------------------------
  Phase             Scope             Main output       Status
  ----------------- ----------------- ----------------- -----------------
  5.5.1             Vendor access &   Verified          Verification
  verification      Credit Limit      role/permission   required
                                      behavior          

  5.5.2             Finance Dashboard Finance           Not started
                    & Travel Expense  dashboard, KPIs,  
                    Monitoring        Cost Center       
                                      expense reports   

  5.5.3             RFP Monitoring    Date Paid column  Not started
                    Date Paid         sourced from      
                                      `paid_at`         

  5.5.4             Vendor Payment    PAID RFP report   Not started
                    Report            with duplicate    
                                      prevention        

  5.5.5             Vendor            UNPAID RFP        Not started
                    Outstanding       report, automatic 
                    Report & Email    vendor email,     
                                      delivery          
                                      audit/retry       

  Future            Travel Budget     Budget/plafond    Deferred
                    Allocation        per Cost          
                                      Center/project    
  -----------------------------------------------------------------------

The phase numbers are a proposed breakdown of the agreed Phase 5.5
scope. Confirm against the current project roadmap before renumbering
existing records.

## 2. Phase 5.5.1 --- Verify Vendor & Credit Limit Access

### Objective

Verify the latest agreed access model before proceeding.

### Required behavior

-   System Administrator: view and manage Travel Vendor and Credit
    Limit.
-   HRD HO, GA HO, Finance: view Vendor and Credit Limit, read-only.
-   No non-admin role can edit vendor profile, bank details, contacts,
    active state, or Credit Limit.

### Work

1.  Inspect current routes, middleware, policies, permissions, seeders,
    controllers, and Blade views.
2.  Verify sidebar visibility for all four roles.
3.  Verify read-only detail and Credit Limit display for HRD HO, GA HO,
    Finance.
4.  Verify backend blocks unauthorized update attempts.
5.  Run targeted tests and report any mismatch.

### Exit criteria

All role combinations behave as specified and tests cover both UI and
backend authorization.

## 3. Phase 5.5.2 --- Finance Dashboard & Travel Expense Monitoring

### Objective

Create a Travel-specific Finance Dashboard and cost-center expense
monitoring.

### Work

1.  Audit existing RFP, RFP detail, Travel Order, ticket/document, tax
    snapshot, payment, and Cost Center schemas.
2.  Identify the source of truth for Ticket Issued.
3.  Define KPI queries and verify counts against source records.
4.  Build KPI cards:
    -   Total Ticket Issued
    -   RFP Submitted
    -   RFP Paid
    -   RFP Unpaid
5.  Build financial summaries:
    -   Total DPP
    -   Total VAT
    -   Total Expenses
    -   Paid Expenses
    -   Outstanding Expenses
6.  Build expense monitoring by existing Travel Order Cost Center.
7.  Add monthly, weekly, and custom date-range filters; daily filter may
    be included.
8.  Correctly allocate each RFP's detail DPP to its Travel Order Cost
    Center.
9.  Inspect tax snapshot logic and define/implement VAT allocation only
    when supported by existing logic or an approved business rule.
10. Add reconciliation tests for mixed-Cost-Center RFPs and date
    boundaries.

### Exit criteria

Dashboard KPIs and financial totals reconcile with verified source
records; mixed-Cost-Center expenses are not attributed wholly to one
Cost Center; no Budget Allocation feature is introduced.

### Gate / open decision

Confirm expense monitoring date basis before finalizing the date-filter
semantics.

## 4. Phase 5.5.3 --- RFP Monitoring Date Paid

### Objective

Make payment date visible in the existing Finance RFP & Invoice
Monitoring page.

### Work

1.  Inspect existing `paid_at` population and display conventions.
2.  Add Date Paid column to the current table.
3.  Display `—` for UNPAID records.
4.  Preserve existing filters, pagination, and monitoring behavior.
5.  Add view/feature tests.

### Exit criteria

Date Paid accurately reflects `travel_rfps.paid_at` and no duplicate
monitoring page is created.

## 5. Phase 5.5.4 --- Vendor Payment Report

### Objective

Create an internal report of RFPs already marked PAID and prevent repeat
reporting.

### Proposed workflow

1.  Finance opens Vendor Payment Report.
2.  System lists PAID RFPs not yet included in a report.
3.  Finance selects one or more eligible RFPs.
4.  System creates a report and report items transactionally.
5.  Previously reported RFPs are excluded from future selection.

### Work

1.  Confirm whether one report can include multiple vendors
    (recommended: yes for internal recap).
2.  Inspect existing reporting/export conventions.
3.  Design report header and item persistence only after schema audit.
4.  Add concurrency-safe duplicate prevention.
5.  Add report detail and export/print if required by existing EIMS
    patterns.
6.  Add tests for PAID eligibility, duplicate inclusion, concurrent
    submission, and audit fields.

### Exit criteria

Only PAID RFPs can be selected; each RFP can be reported only once under
the agreed rule; payment status is not modified.

## 6. Phase 5.5.5 --- Vendor Outstanding Report & Automatic Email

### Objective

Create an auditable report of UNPAID RFPs and automatically notify the
relevant Vendor Travel.

### Proposed workflow

1.  Finance opens Outstanding Report.
2.  System lists eligible UNPAID RFPs.
3.  Finance selects RFPs belonging to one vendor.
4.  Finance creates/saves the report.
5.  System persists the report and its item snapshot transactionally.
6.  System queues an email to the vendor's registered email contact.
7.  Finance can inspect email delivery status and retry a failed
    delivery.
8.  The historical report remains auditable even if an RFP is later
    paid.

### Work

1.  Confirm one vendor per report (recommended: yes).
2.  Identify the vendor email field and primary-contact rule.
3.  Audit Microsoft Graph mail service, queue configuration, retry
    behavior, and existing mail logging.
4.  Define report number/reference and report snapshot fields.
5.  Define email template and sender identity.
6.  Persist report and items transactionally.
7.  Dispatch email only after the report transaction commits.
8.  Record recipient, queue/send/fail timestamps, attempts, provider
    response/message ID where available.
9.  Implement idempotent dispatch and controlled resend.
10. Handle missing vendor email and delivery failures without losing the
    report.
11. Add tests for eligibility, vendor isolation, duplicate report
    prevention, queued email, failure, retry, and post-report payment
    changes.

### Exit criteria

Creating an Outstanding Report triggers an email workflow to the correct
vendor address; email state is auditable; failed delivery can be retried
without creating a duplicate report; payment state remains sourced from
the RFP.

### Important operational distinction

A queue acceptance/dispatch is not proof that the vendor received or
read the email. The UI must label the state accurately (e.g. queued,
sent/accepted by provider, failed), based on actual Graph service
results.

## 7. Cross-Phase Engineering Controls

For every phase: - Inspect actual repository code and database schema
first. - Preserve existing behavior and local uncommitted changes. -
Reuse existing models/services/policies/mail/queue infrastructure. -
Avoid duplicate sources of truth. - Add automated tests for business
rules and authorization. - Run targeted tests, then the relevant broader
test suite when practical. - Report files changed, migrations created,
test commands/results, and unresolved risks. - Do not run production
migrations or deploy without explicit user approval.

## 8. Recommended Execution Order

1.  Verify Phase 5.5.1 access changes.
2.  Audit and implement Phase 5.5.2.
3.  Implement Phase 5.5.3 (small, independent change).
4.  Finalize report business rules and implement Phase 5.5.4.
5.  Finalize vendor/email rules and implement Phase 5.5.5.
6.  Defer Budget Allocation until a separate business requirement is
    approved.

## 9. Immediate Next Step

Start with a read-only repository investigation for Phase 5.5.1 and
Phase 5.5.2. The investigation should report: - Current branch and
working-tree status (do not discard or overwrite local changes). -
Relevant routes, controllers, models, services, policies, migrations,
seeders, and views. - Existing Finance Dashboard or dashboard routing,
if any. - Existing ticket/document source and the actual definition of
Ticket Issued. - RFP DPP/VAT/Total fields and tax snapshot/calculation
logic. - Travel Order Cost Center field and relationships. - Existing
`paid_at` behavior. - Current Microsoft Graph mail service, queue, and
mail logging (for later Phase 5.5.5 planning). - Test coverage relevant
to these features.

Do not modify code, create migrations, run production operations, or
deploy during this investigation. After the report is reviewed,
implementation can begin phase by phase.
