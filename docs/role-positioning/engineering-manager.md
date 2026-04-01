# Role Positioning: Engineering Manager

## Profile Statement

> Engineering Manager with 10+ years of hands-on architecture and team leadership experience.
> Led cross-functional teams delivering multi-region SaaS platforms with deep payment, identity,
> and AI integrations. I combine strong technical depth with process discipline — I own the
> architecture but empower the team to deliver it.

---

## Core Competencies for EM Role

### 1. Technical Leadership
- Owned technical roadmap for a platform with 46,000+ commits across 6 repos
- Made architecture decisions that balanced technical excellence with delivery timeline
- Led Strangler Fig decomposition of a monolith — no rewrites, continuous delivery
- Established coding standards, review processes, and service contracts

### 2. Team Coordination & Delivery
- Coordinated parallel workstreams: backend service extraction, frontend monorepo migration, payment integration — all live simultaneously
- Broke complex epics (e.g. "Add Indonesia payment support") into independently shippable tasks
- Ran deployment cadence from bi-weekly to daily through improved CI/CD + feature flags
- Managed incident response and post-mortem process

### 3. Cross-Functional Communication
- Partnered with product to define KYC workflow requirements, then translated to technical state machine design
- Worked with legal/compliance to design file retention policies before coding
- Communicated architecture trade-offs to non-technical stakeholders using diagrams and decision logs

### 4. Developer Experience & Culture
- Established `--dry-run` pattern for all batch operations (file lifecycle, data migrations)
- Built CodeBuild pipelines for linting, unit tests, static analysis, and SonarQube
- Introduced architecture decision records (ADRs) for documenting why, not just what

---

## Leadership Examples

### Epic: Multi-Gateway Payment Integration

**Challenge:** Add Durianpay (Indonesia) and Ebanx (Brazil) gateways without disrupting existing Stripe + Worldpay flows.

**Approach:**
1. Defined the `PaymentGatewayContract` interface with the team before implementation
2. Split work: one pair built Durianpay adapter, another built Ebanx adapter, I built the Factory + integration tests
3. Feature-flagged each gateway, tested in staging per-region
4. Rolled out progressively: Indonesia first, then Brazil, monitoring error rates at each step

**Outcome:** Zero downtime, zero payment disruptions, deployed in 2 sprints.

---

### Epic: SSO for Enterprise Partner

**Challenge:** Onboard a global publisher's SSO integration with strict security requirements (IP allowlisting, phone number removal, separate session namespace).

**Approach:**
1. Ran a design session with the partner's security team to align on threat model
2. Created per-phase work packages: Phase 1 (allowlisting + basic SSO), Phase 2 (phone/OTP), Phase 3 (audit logging)
3. Assigned each phase to different team members with clear interface contracts
4. Conducted security-focused code reviews + threat model validation before each phase launch

**Outcome:** Partner onboarded in 5 weeks (original estimate: 10 weeks).

---

### Epic: Frontend Monorepo Migration

**Challenge:** 5 separate frontend repos → 1 NX monorepo without breaking existing deployments.

**Approach:**
1. Created migration plan with shared library extraction first, app migration second
2. Set up parallel CI/CD: old repos still deploying while monorepo built up
3. Migrated one app at a time (Global → Japan → Korea → Brazil → China)
4. Deprecated old repos only after 2-week bake period with zero regressions

**Outcome:** 5 apps → 1 codebase, bug fix deployment time 5× faster.

---

## Process Contributions

| Area | Contribution |
|------|-------------|
| CI/CD | CodeBuild pipelines for lint, PHPCS, PHPUnit, CPD, SonarQube |
| Code Quality | PHP CodeSniffer + Parallel Lint + Copy/Paste Detector integration |
| Architecture | Decision records (ADRs) for all major design choices |
| On-call | Incident severity classification + post-mortem template |
| Onboarding | New developer setup scripts + annotated architecture walkthrough |

---

## Interview Talking Points

### "Tell me about a time you managed a complex delivery."
→ The multi-gateway payment integration: 4 gateways across 3 regions, 2 sprint delivery, zero payment disruptions. Key was defining the contract interface up front so parallel dev could proceed safely.

### "How do you balance technical debt with feature delivery?"
→ Strangler Fig approach: we continually shipped features on the monolith while extracting services beside it. Each extraction was itself a feature — "faster partner onboarding" = extract partner module. Debt reduction was a feature.

### "How do you handle disagreements on technical approach?"
→ I write up the decision as an ADR (Architecture Decision Record) with options, trade-offs, and my recommendation. The team discusses, we converge, and the ADR is committed to the repo. Disagreement is preserved respectfully.

---

*This positioning document frames engineering leadership experience for EM/Tech Lead roles.*
