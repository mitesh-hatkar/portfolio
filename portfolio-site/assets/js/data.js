// =============================================
// PORTFOLIO DATA
// =============================================

const PROJECTS = [
  {
    icon: '📚',
    iconBg: 'rgba(79,122,255,.15)',
    title: 'Scholarly Services Platform',
    desc: 'A multi-tenant SaaS platform for academic manuscript services — order management, dynamic pricing, add-on upsell engine, and multi-region delivery.',
    badges: [['PHP Laravel', ''], ['MySQL', 'green'], ['Redis', 'orange'], ['Vue.js', '']],
    features: [
      'Rule-based add-on pricing engine with partner-specific configuration',
      'Order lifecycle management with async queue processing',
      'KYC document verification workflow with sentiment analysis',
      'WeChat & mobile API adapters for China/APAC markets',
      'Partner sub-account management with prospect pipeline',
    ],
    links: [
      { label: 'View Code', href: '../projects/scholarly-platform/' },
      { label: 'Case Study', href: '../docs/case-studies/01-scholarly-platform.md' },
    ],
  },
  {
    icon: '💳',
    iconBg: 'rgba(52,211,153,.15)',
    title: 'Multi-Gateway Payment Engine',
    desc: 'A payment abstraction layer supporting 4+ gateways (Stripe, Worldpay, Durianpay, Ebanx) with pre-authorization flows, coupon orchestration, and tax handling.',
    badges: [['PHP', ''], ['Strategy Pattern', 'green'], ['Stripe SDK', 'orange'], ['Multi-Currency', 'pink']],
    features: [
      'Gateway Strategy pattern — swap providers with zero application code change',
      'Pre-authorization hold & capture flow for trust-funded accounts',
      'Cart coupon engine with campaign, voucher & referral stacking rules',
      'Multi-currency pricing with exchange rate service integration',
      'VAT invoice generation with jurisdiction-aware tax rules',
    ],
    links: [
      { label: 'View Code', href: '../projects/payment-gateway-engine/' },
      { label: 'Case Study', href: '../docs/case-studies/02-payment-engine.md' },
    ],
  },
  {
    icon: '🔐',
    iconBg: 'rgba(167,139,250,.15)',
    title: 'White-Label SSO Provider',
    desc: 'An OAuth2-based Single Sign-On system supporting enterprise white-label partners with custom domain allowlisting, JWT session management, and SAML federation.',
    badges: [['PHP Laravel', ''], ['OAuth2', 'pink'], ['JWT', 'green'], ['SAML Concept', 'orange']],
    features: [
      'White-label partner isolation with per-tenant SSO configuration',
      'Phone-number verification with OTP fallback for mobile clients',
      'Domain allowlist management with dynamic rule enforcement',
      'Session federation between subdomain apps using JWT relay',
      'Audit logging of all authentication events per tenant',
    ],
    links: [
      { label: 'View Code', href: '../projects/sso-provider/' },
      { label: 'Case Study', href: '../docs/case-studies/03-sso-identity.md' },
    ],
  },
  {
    icon: '🧠',
    iconBg: 'rgba(251,146,60,.15)',
    title: 'Document Intelligence API',
    desc: 'A Python FastAPI service that analyzes academic manuscripts — word count, structural quality checks, language detection, and readability scoring.',
    badges: [['Python', ''], ['FastAPI', 'green'], ['spaCy / NLTK', 'orange'], ['Docker', 'pink']],
    features: [
      'Manuscript word/sentence/section counter with format normalization',
      'Language detection and readability scoring (Flesch–Kincaid)',
      'Structural quality checks (abstract, references, keywords present)',
      'AI-readiness scoring to flag manuscripts likely needing editing',
      'REST + async batch API with configurable processing pipeline',
    ],
    links: [
      { label: 'View Code', href: '../projects/document-intelligence/' },
      { label: 'Case Study', href: '../docs/case-studies/05-frontend-monorepo.md' },
    ],
  },
];

const CASE_STUDIES = [
  {
    num: '01',
    title: 'Scaling an Academic Submission Platform to Multi-Region',
    summary: 'From a monolithic PHP app to a service-layered SaaS platform handling 15+ currencies, 5 regions, and deep partner integrations — without a full rewrite.',
    tags: ['Architecture', 'Scale', 'SaaS'],
    impact: '3× throughput',
    href: '../docs/case-studies/01-scholarly-platform.md',
  },
  {
    num: '02',
    title: 'Building a Payment Gateway Abstraction for 4+ Providers',
    summary: 'Designing a Strategy-pattern payment engine that lets business teams switch gateways per country — and add new ones — without touching order logic.',
    tags: ['Payments', 'Design Patterns', 'FinTech'],
    impact: '4 gateways unified',
    href: '../docs/case-studies/02-payment-engine.md',
  },
  {
    num: '03',
    title: 'White-Label SSO with Per-Tenant Domain Isolation',
    summary: 'Building an identity provider that powers multiple enterprise partners at once — each with their own domain, branding, and user pool, managed from one admin plane.',
    tags: ['Identity', 'OAuth2', 'Multi-Tenant'],
    impact: '5+ enterprise tenants',
    href: '../docs/case-studies/03-sso-identity.md',
  },
  {
    num: '04',
    title: 'Automated File Lifecycle for Large Manuscript Assets',
    summary: 'Designing an event-driven system that automatically moves, archives, and deletes manuscript files based on order state — eliminating manual ops overhead.',
    tags: ['Storage', 'Automation', 'Event-Driven'],
    impact: '60% ops cost reduced',
    href: '../docs/case-studies/04-file-lifecycle.md',
  },
  {
    num: '05',
    title: 'NX Monorepo with Lambda@Edge Personalisation',
    summary: 'Migrating 5 region-specific frontend apps into a single NX monorepo with Lambda@Edge routing — enabling shared component libraries and per-locale A/B testing.',
    tags: ['Frontend', 'Monorepo', 'Edge Computing'],
    impact: '5 apps → 1 codebase',
    href: '../docs/case-studies/05-frontend-monorepo.md',
  },
];

const SKILLS = [
  {
    group: 'Backend & APIs',
    items: [
      { name: 'PHP 8 / Laravel', level: 95 },
      { name: 'Python / FastAPI', level: 85 },
      { name: 'Node.js / Express', level: 80 },
      { name: 'REST API Design', level: 95 },
      { name: 'GraphQL', level: 65 },
    ],
  },
  {
    group: 'Frontend',
    items: [
      { name: 'Vue.js / Nuxt', level: 85 },
      { name: 'React / Next.js', level: 80 },
      { name: 'TypeScript', level: 85 },
      { name: 'NX Monorepo', level: 75 },
    ],
  },
  {
    group: 'Infrastructure & DevOps',
    items: [
      { name: 'AWS (EC2, S3, Lambda)', level: 85 },
      { name: 'Docker / Compose', level: 80 },
      { name: 'AWS CodeBuild / CI-CD', level: 85 },
      { name: 'Lambda@Edge / CloudFront', level: 75 },
    ],
  },
  {
    group: 'Data & Messaging',
    items: [
      { name: 'MySQL / PostgreSQL', level: 90 },
      { name: 'Redis / Elasticache', level: 80 },
      { name: 'Kafka / Laravel Queues', level: 80 },
      { name: 'Elasticsearch', level: 65 },
    ],
  },
  {
    group: 'Architecture Patterns',
    items: [
      { name: 'Service Layer Architecture', level: 95 },
      { name: 'Event-Driven Design', level: 85 },
      { name: 'Multi-Tenant SaaS', level: 90 },
      { name: 'Strategy / CQRS Patterns', level: 80 },
    ],
  },
  {
    group: 'AI & Automation',
    items: [
      { name: 'NLP / Document Processing', level: 75 },
      { name: 'AI API Integration (OpenAI)', level: 80 },
      { name: 'ML Pipeline Design', level: 65 },
      { name: 'Automated Testing / CI', level: 85 },
    ],
  },
];

const TAGS = [
  'PHP Laravel', 'Python', 'TypeScript', 'Vue.js', 'React', 'Node.js',
  'MySQL', 'Redis', 'Kafka', 'AWS', 'Docker', 'OAuth2', 'JWT',
  'Stripe', 'Worldpay', 'Microservices', 'REST APIs', 'NX Monorepo',
  'Lambda@Edge', 'SaaS Multi-Tenant', 'Event-Driven', 'Queue Systems',
  'NLP', 'AI Integration', 'CI/CD', 'CodeBuild', 'S3', 'WeChat API',
  'SAML', 'KYC Workflows', 'Payment Gateways', 'A/B Testing',
];

const ROLES = [
  {
    icon: '🏗️',
    title: 'Solution Architect',
    desc: 'I translate complex business requirements into elegant technical systems — identifying bounded contexts, defining service contracts, and specifying infrastructure constraints before the first line is written.',
    bullets: [
      'HLD + LLD for multi-service SaaS platforms',
      'API design with versioning, pagination, and consistency guarantees',
      'Database schema design for multi-tenant, multi-region systems',
      'Payment, identity, and content processing integrations',
      'AWS architecture with cost-efficiency in mind',
    ],
  },
  {
    icon: '👥',
    title: 'Engineering Manager',
    desc: 'I\'ve led feature delivery across backend, frontend, and infrastructure — coordinating parallel workstreams, mentoring engineers, and owning cross-team technical decisions.',
    bullets: [
      'Own and communicate technical roadmaps to product & leadership',
      'Break complex epics into independently deliverable tasks',
      'Conduct code reviews with a focus on design, not just correctness',
      'Drive production stability through incident process and post-mortems',
      'Build engineering culture through documentation and standards',
    ],
  },
  {
    icon: '🤖',
    title: 'AI / Automation Lead',
    desc: 'I\'ve integrated AI services (language checking, translation, plagiarism detection, sentiment analysis) into production SaaS workflows — and built the queuing/retry infrastructure to make them reliable.',
    bullets: [
      'AI service orchestration with graceful degradation',
      'Async queue-based NLP pipelines with retry and dead-letter handling',
      'Prompt engineering for document quality assessment',
      'Edge personalization with ML-driven routing (Lambda@Edge)',
      'Automated testing frameworks for AI-augmented user flows',
    ],
  },
];
