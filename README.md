# Mitesh Hatkar — Senior Software Architect Portfolio

> **10+ years** building scalable SaaS platforms for academic publishing, e-commerce, and identity management.

---

## 🧑‍💻 Profile

**Mitesh Hatkar** | Senior Software Architect / Engineering Lead  
📍 India · Open to Remote  
🛠 PHP (Laravel) · Python · TypeScript · Node.js · AWS · Microservices  
📦 431+ commits across 6+ production repositories · 46,000+ total codebase commits

---

## 🗂 Portfolio Projects

| Project | Domain | Stack | Status |
|---------|--------|-------|--------|
| [Scholarly Platform](./projects/scholarly-platform/) | Academic SaaS | PHP Laravel, Vue.js, MySQL, Redis | ✅ Demo Ready |
| [Payment Gateway Engine](./projects/payment-gateway-engine/) | FinTech / Payments | PHP, Strategy Pattern, Stripe/Worldpay/Durianpay abstractions | ✅ Demo Ready |
| [SSO Identity Provider](./projects/sso-provider/) | AuthN/AuthZ | PHP Laravel, OAuth2, JWT, SAML-concept | ✅ Demo Ready |
| [Document Intelligence CLI](./projects/document-intelligence/) | AI/NLP Tools | Python, FastAPI, NLP | ✅ Demo Ready |

---

## 📐 Architecture Highlights

- [Platform High-Level Design](./docs/architecture/platform-hld.md)  
- [Payment Engine Design](./docs/architecture/payment-engine-design.md)  
- [SSO Architecture](./docs/architecture/sso-design.md)

---

## 📖 Case Studies

- [Academic Services Platform — Scale & Complexity](./docs/case-studies/01-scholarly-platform.md)  
- [Multi-Gateway Payment Orchestration](./docs/case-studies/02-payment-engine.md)  
- [White-Label SSO for Enterprise Partners](./docs/case-studies/03-sso-identity.md)  
- [File Lifecycle Automation at Scale](./docs/case-studies/04-file-lifecycle.md)  
- [Frontend Monorepo with Edge-Personalization](./docs/case-studies/05-frontend-monorepo.md)

---

## 🎭 Role Positioning

- [→ Solution Architect](./docs/role-positioning/solution-architect.md)  
- [→ Engineering Manager](./docs/role-positioning/engineering-manager.md)  
- [→ AI / Automation Lead](./docs/role-positioning/ai-automation.md)

---

## 🚀 Running Locally

```bash
# Clone the portfolio
git clone https://github.com/mitesh-hatkar/portfolio.git
cd mitesh-portfolio

# Run the portfolio site (needs Node.js)
cd portfolio-site
npx serve . -p 3000
# Open http://localhost:3000

# Run individual projects (see each project's README)
cd projects/scholarly-platform && php artisan serve
cd projects/payment-gateway-engine && php -S localhost:8001 -t public/
cd projects/sso-provider && php artisan serve --port=8002
cd projects/document-intelligence && uvicorn src.main:app --reload --port=8003
```

---

## 📊 Skills Extract from Production Systems

| Skill | Evidence |
|-------|----------|
| **Multi-gateway payment integration** | Stripe, Worldpay, Durianpay, Ebanx controllers + pre-auth flows |
| **Sub-partner/reseller SaaS architecture** | Sub-partner dashboard, migration, prospect pipeline |
| **Coupon & promotion engine** | Rule-based cart coupons, campaign coupons, vouchers |
| **File lifecycle management** | Automated storage/retrieval/deletion for large assets |
| **KYC verification workflows** | Sentiment analysis + document review pipeline |
| **Add-on & upsell engine** | Partner-specific add-on pricing, GA tracking |
| **SSO & identity federation** | White-label OAuth2 SSO for enterprise partners |
| **Monorepo & edge computing** | NX monorepo, Lambda@Edge personalization |
| **Mobile API design** | Dedicated mobile order + notification controllers |
| **AI tool integration** | Language checker, AI translation, plagiarism check |
| **Multi-region / i18n** | Japan, Korea, China (WeChat), Brazil, Germany support |
| **Queue & async processing** | Kafka, Laravel queues for order processing |

---

## 📬 Contact

- GitHub: [github.com/mitesh-hatkar](https://github.com/mitesh-hatkar)
- LinkedIn: [linkedin.com/in/mitesh-hatkar](https://linkedin.com/in/mitesh-hatkar)

---

*This portfolio uses clean-room reimplementations for demonstration purposes. No proprietary code or data is exposed.*
