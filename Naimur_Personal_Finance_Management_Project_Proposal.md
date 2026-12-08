

**![][image1]**

Department of Computer Science and Engineering

**Software Engineering \- ITM-428**

Assignment Report

**Personal Finance**  
**Management Platform** 

| Student name | Naimur Rahman |
| :---- | :---- |
| Student ID | 093241510002 |
| Section | Friday |
| Course | Software Engineering \- ITM-428 |
| Course teacher | **Afridi Rahman Bondhon**  |
| Capture date | 23 November 2026 |
| Submission date | 23 November 2026 |

*Submitted files: this report (.pdf)*

STARTUP PRODUCT PROPOSAL

# **Personal Finance** **Management Platform**

## *A simple, secure and customizable companion for smarter everyday money decisions*

Prepared from six completed product-discovery interviews

Proposed first market: Bangladesh  \|  Initial currency: BDT  \|  Delivery: responsive web application

| PROJECT PROFILE | CONFIRMED DIRECTION |
| :---- | :---- |
| **Purpose** | Commercial startup with a practical, user-friendly personal finance product |
| **Primary users** | Individuals; future expansion to families, students, freelancers and small businesses |
| **Business model** | Freemium |
| **Development team** | Solo founder/developer; 10–20 hours per week |
| **Pilot audience** | 15–30 invited users |
| **Proposal status** | Discovery completed; subject to validation and phased implementation |

Proposal date: 23 November 2026

Note: Financial, technical and commercial estimates in this document are planning assumptions, not guaranteed outcomes.

# **1\. Executive Summary**

This proposal presents the development of a personal finance management platform that enables individuals to record expenses and income, organize transactions by customizable categories, track money across multiple wallets, manage advanced budgets, and use clear dashboards to make informed financial decisions. The application will emphasize low-friction daily usage, trustworthy financial calculations and user-controlled data.

The first release will be a responsive, web-first application for Bangladesh using BDT. It will support local guest usage and registered cloud accounts, with financial institution connections deferred. Product adoption will initially be validated with 15–30 invited users. A modular monolith built with Next.js, Django REST Framework and PostgreSQL is recommended to fit the founder’s existing skills and minimize operational complexity.

## **Proposed outcome**

A reliable MVP that makes recording and understanding personal finances easier, establishes evidence of repeated user use, and provides a maintainable foundation for mobile, savings, debt, shared finances and AI-assisted insights in later releases.

# **2\. Problem Statement and Opportunity**

Many individuals struggle to remember daily spending, control discretionary expenses, maintain budgets, or understand how money is distributed among cash, banks and mobile financial service accounts. Manual notebooks and spreadsheets may be too cumbersome for everyday tracking. Complex software, meanwhile, can discourage consistent use.

The opportunity is to combine quick transaction recording with accurate wallet balances, understandable budget status and meaningful reports—without asking users to learn accounting terminology. The product will prioritize clarity and financial confidence rather than feature volume.

# **3\. Project Objectives**

* Reduce friction in daily expense and income recording with quick and detailed entry modes.  
* Provide dependable wallet balances, transfers and transaction histories based on recorded data.  
* Allow user-defined categories and advanced weekly/monthly budgeting controls.  
* Offer readable dashboards and period comparisons that support practical decisions.  
* Preserve privacy through access controls, encryption, backups, data export and deletion.  
* Validate usability, engagement and commercial potential with an invited pilot cohort.

# **4\. Target Audience and Market**

The initial audience comprises individuals in Bangladesh who manage their own cash, bank and mobile financial service balances. The first release will use BDT only; registered accounts will synchronize through the cloud, while guest records remain local to their browser until upgraded. The product should be accessible on mobile and desktop browsers.

Secondary audiences—students, households, freelancers and small businesses—are future expansion opportunities, not MVP requirements. This prevents conflicting accounting workflows from overwhelming the initial experience.

# **5\. Proposed MVP Scope**

| MODULE | PROPOSED FIRST-RELEASE DELIVERABLE |
| :---- | :---- |
| **Accounts** | Email/password, Google sign-in, local guest mode and guest-to-account migration |
| **Wallets** | Cash, bank and mobile wallets; opening balance, adjustments, balance view and transfers |
| **Transactions** | Expense/income recording, quick and detailed forms, history, search, filtering and edits |
| **Categories** | Default and user-defined income/expense categories, colors/icons and archival |
| **Budgets** | Overall/category budgets, weekly/monthly periods, rollover rules and in-app threshold warnings |
| **Recurring** | Recurring income and expense schedules with duplicate-safe generation |
| **Dashboard** | Wallet overview, category spending, budget utilization, trends and period comparison |
| **Export and privacy** | CSV export, secure account controls, deletion procedure and appropriate backups |
| **Presentation** | Responsive, accessible, balanced visual design with light/dark themes |

## **Explicit exclusions from the initial release**

Direct bank/bKash/Nagad synchronization, investment and full net-worth accounting, shared family wallets, debt/savings modules, AI recommendations, voice entry, native mobile apps and registered-user offline synchronization are outside the first release unless pilot evidence justifies a change.

# **6\. Core User Experience**

The interface will use an overview-first dashboard, guided navigation, and a prominent “Add Transaction” action. Users may choose rapid amount/category/wallet entry or a detailed form with date and notes. Onboarding will be minimal: a user can create the first wallet, enter an opening balance and immediately record a transaction.

## **Representative user journey**

Open application → sign up or continue as guest → create wallet → set opening balance → record income or expense → review updated balance and budget → inspect dashboard or export history.

Design principles: prioritize speed, provide progressive disclosure of advanced features, show where every balance comes from, avoid excessive notifications, preserve accessible contrast and navigation, and prevent accidental duplicate saves.

# **7\. Financial Rules and Data Integrity**

Financial accuracy is the highest-priority technical requirement. Opening balances and wallet-to-wallet transfers must not inflate reported income or expenses. Account adjustments should be explicitly recorded, and retries must not create duplicate transactions. Values will use exact decimal arithmetic or integer minor units, with BDT designated as the launch currency.

## **Illustrative calculation**

Tracked wallet balance \= opening balance \+ income − expenses \+ incoming transfers − outgoing transfers \+ signed adjustments.

For example, moving BDT 3,000 from a bank wallet to cash and then spending BDT 500 changes aggregate owned funds by BDT 500, not BDT 3,500. Reports should clearly label balances as user-recorded amounts rather than bank-verified values.

## **Core logical entities**

User, Settings, Wallet, Category, Transaction, Transfer, BalanceAdjustment, Budget, BudgetRule, RecurrenceRule, Notification, AuditEvent, GuestImportBatch and ExportJob. Physical schema and migration design will be established in the subsequent detailed technical specification.

# **8\. Recommended System Architecture**

| LAYER | RECOMMENDED APPROACH | RATIONALE |
| :---- | :---- | :---- |
| **Frontend** | Laravel | Leverages React experience; supports scalable web UX |
| **Backend** | Laravel | Strong relational data and API patterns; matches existing expertise |
| **Database** | MySQL | ACID transactions, constraints, relationships and reliable queries |
| **Architecture** | Modular monolith with domain services | Keeps solo development and deployment manageable |
| **Guest data** | IndexedDB with controlled migration | Local-first guest use; explicit cloud account upgrade |
| **Hosting** | Managed frontend, backend and database | Reduces infrastructure maintenance |
| **Quality** | Pytest, browser E2E tests, CI and monitoring | Focuses on financial invariants and end-to-end reliability |

The authoritative balance calculations for registered users will reside on the backend. The browser will provide presentation and interaction, while the database enforces integrity constraints. Guest data will be local until deliberately imported into a registered account. Registered offline transaction queueing is deferred.

# **9\. Security, Privacy and Reliability**

* Use secure password hashing, Google OAuth integration and robust account recovery.  
* Enforce object-level authorization for every private wallet, transaction and report.  
* Require HTTPS and encryption at rest; limit sensitive data in logs and analytics.  
* Provide backups and restoration testing, controlled migrations and incident procedures.  
* Support data export and account deletion with clear policies and retention controls.  
* Use server-side idempotency, transaction boundaries and auditable changes for financial operations.  
* Complete a jurisdiction-specific legal/privacy review before the public release.

The product will initially track money but will not execute financial transfers through banks or provide regulated investment services. This boundary must be retained unless separately assessed.

# **10\. Delivery Approach and Indicative Schedule**

The founder can contribute approximately 10–20 hours weekly. Delivery will use short iterations, acceptance criteria and quality gates rather than a fixed launch promise.

| PHASE | KEY OUTPUT | EFFORT |
| :---- | :---- | :---- |
| **0\. Specification** | Requirements, user flows, financial rules and wireframes | 20–35 h |
| **1\. Foundation** | Repository, identity, database, CI and staging | 30–50 h |
| **2\. Financial core** | Wallets, categories, transactions, transfers, ledger tests | 70–110 h |
| **3\. Budgets / recurring** | Period rules, rollover, alerts and schedules | 60–95 h |
| **4\. UX / reporting** | Responsive screens, dashboards, reports and filters | 65–100 h |
| **5\. Guest / privacy** | Migration, export, settings and polish | 55–90 h |
| **6\. Release hardening** | Security, performance, recovery and E2E verification | 45–75 h |
| **7\. Pilot iteration** | Invited testing, fixes and onboarding support | 35–65 h |

Total indicative active effort: 380–615 hours. At 10–20 hours per week, this spans approximately 19–62 weeks before major external delays or contingency. This is a planning range, not a delivery commitment. A smaller demonstration prototype can be delivered earlier.

# **11\. Pilot Validation and Success Metrics**

An invited cohort of 15–30 users will test onboarding, daily expense entry, wallet comprehension, budget management and monthly review. Observational feedback and usage evidence should guide subsequent scope decisions.

| INDICATOR | HOW IT WILL BE ASSESSED |
| :---- | :---- |
| **Activation** | User creates a wallet and records a first transaction |
| **Usability** | Task completion and median time to add an expense |
| **Engagement** | Weekly active users and distinct days of recording |
| **Retention** | Seven-day and 30-day return behavior |
| **Trust** | Reported balance discrepancies and severity of financial defects |
| **Feedback** | Interview insights, friction reports and satisfaction |
| **Commercial demand** | Interest in and willingness to pay for advanced features |

Suggested pilot quality targets include ≥90% first-expense task completion, median quick entry ≤15 seconds in defined test conditions, and zero unresolved financial-integrity defects before public release. Small-cohort retention and conversion figures should be interpreted descriptively, not as statistically definitive proof of product-market fit.

# **12\. Commercial Strategy**

The proposed business model is freemium. Core money tracking, reliable balances, essential reports and access to one’s own data should remain available without a premium subscription. Future paid value may arise from advanced analytics, personalized coaching, richer customization and shared-finance tools.

Pricing should be established through customer interviews and willingness-to-pay tests, not assumed from the proposal. The first distribution channel will be the founder’s existing network of people who actively manage money. Broader marketing follows evidence of repeated use and product reliability.

# **13\. Operating Budget and Resources**

| COST CATEGORY | EARLY PILOT ALLOWANCE (USD/MONTH) |
| :---- | :---- |
| **Web hosting** | \$0–20 |
| **Backend hosting** | \$7–25 |
| **Managed PostgreSQL** | \$0–25 |
| **Email / notifications** | \$0–10 |
| **Monitoring and backups** | \$0–15 |
| **Domain (monthly equivalent)** | \$1–3 |
| **Indicative total** | \$8–98 |

These are high-level allowances, not live supplier quotations. Actual cost depends on region, usage, plans and service choices. Development time, taxes, legal review, external audit and future AI usage are excluded.

# **14\. Principal Risks and Mitigations**

| RISK | LEVEL | MITIGATION |
| :---- | :---- | :---- |
| **Incorrect balances or duplicated records** | Critical | Financial invariants, atomic operations and automated tests |
| **Cross-user information exposure** | Critical | Server-side authorization, security testing and least privilege |
| **Over-scoping for solo development** | High | Strict release boundaries and phased backlog |
| **Guest records lost or duplicated** | High | Clear warnings, export and idempotent migration |
| **Advanced budget edge cases** | High | Formal rules, period tests and reconciliation |
| **Low user retention / payment demand** | High | Observed pilot usage and pricing discovery |
| **Cloud costs or availability** | Medium | Monitoring, budgets, backups and recovery drills |

# **15\. Future Expansion**

After first-release validation, the platform may add savings goals, debt tracking, improved customization, native apps, offline synchronization, voice input, explainable AI-based insights, shared family finances, multi-currency support and fuller net-worth analysis. These initiatives are opportunities rather than commitments and will be reprioritized using evidence from users.

# **16\. Approval Criteria and Next Deliverables**

Proceed to implementation when the financial rules, MVP requirements and acceptance tests are approved; the database/API contract and key UX flows are documented; and a secure staging pipeline is functional. An invite-only launch requires verified transaction correctness, access isolation, migration and export tests, recovery checks, and a reviewed privacy approach.

## **Immediate deliverables**

* Software Requirements Specification (SRS) with user stories and acceptance criteria.  
* Financial Domain Model, database ERD, ledger invariants and OpenAPI contract.  
* UI/UX wireframes and component design system for responsive web.  
* Prioritized development backlog and milestone-based testing plan.

# **17\. Conclusion**

The proposed startup is feasible as a carefully staged, solo-developed product. Its strongest differentiators should be ease of daily use, accuracy, transparency and helpful financial context. The recommended approach is to validate a trustworthy web-first MVP with 15–30 users, then invest in advanced functionality only where real engagement and willingness-to-pay evidence justify it.

Project decision: proceed to detailed requirements, design and financial-domain specification. No unresolved discovery issue blocks that work; noncritical choices can be recorded as assumptions and revised through testing.

[image1]: <data:image/png;base64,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>