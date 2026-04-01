# Case Study 05: NX Monorepo with Lambda@Edge Personalisation

## Overview

| | |
|---|---|
| **Domain** | Frontend Architecture / Edge Computing |
| **Stack** | TypeScript, React/Next.js, NX, AWS Lambda@Edge, CloudFront |
| **Regions** | Japan, Korea, China, Brazil, Global |
| **Role** | Frontend Architect & Lead |

---

## 1. The Problem

The platform had 5 separate frontend codebases — one per major locale — each maintained independently:

- Japanese site: React, separately deployed
- Korean site: Next.js
- Chinese site: Vue.js (different framework entirely)
- Brazilian site: React, cloned from global
- Global site: React

**Problems:**

- Bug fixes required 5 separate PRs, 5 test cycles, 5 deployments
- Shared UI components diverged over time — no single source of truth
- A/B testing infra was duplicated (and often broken) in each repo
- Exit-intent popup logic alone existed in 4 slightly different versions
- Onboarding new developers required understanding 5 codebases

---

## 2. Solution: NX Monorepo

### Monorepo Structure

```
apps/
  global/          # Main global app (React / Next.js)
  japan/           # JP-specific app (extends global)
  korea/           # KR-specific app (extends global)
  china/           # CN-specific app (WeChat deep-link adaptation)
  brazil/          # BR-specific app (EBANX, PT-BR i18n)

libs/
  ui/              # Shared design system (Storybook documented)
  hooks/           # Shared React hooks
  i18n/            # Translation management (i18next)
  analytics/       # Shared GA + Clevertap event emitters
  ab-testing/      # Shared A/B testing utilities
  api-client/      # Typed API SDK (generated from OpenAPI spec)
```

**Build Affected** — `nx affected:build` only rebuilds apps that depend on changed libs. A change to `libs/ui` triggers rebuilds for all 5 apps; a change to `apps/japan/` only rebuilds that app.

---

## 3. Lambda@Edge Personalisation

Rather than serving the same `index.html` to all users and relying on client-side locale detection, Lambda@Edge functions intercept requests at CloudFront edge nodes to:

1. **Route to the correct regional app bundle** based on geo-IP header
2. **Inject personalisation context** (user's experiment bucket, locale, partner brand) into the HTML before delivery
3. **A/B test variant selection** at the edge — no JS flicker, no layout shift

```javascript
// Lambda@Edge Viewer Request function
exports.handler = async (event) => {
  const { request } = event.Records[0].cf;
  const country = request.headers['cloudfront-viewer-country']?.[0]?.value ?? 'US';

  const regionMap = {
    JP: '/japan/',
    KR: '/korea/',
    CN: '/china/',
    BR: '/brazil/',
  };

  const prefix = regionMap[country] ?? '/global/';
  
  // Rewrite URI to correct regional bundle
  if (!request.uri.startsWith(prefix)) {
    request.uri = prefix + request.uri.replace(/^\//, '');
  }

  // Inject experiment context via cookie if not present
  if (!request.headers.cookie?.[0]?.value.includes('ab_bucket')) {
    const bucket = Math.random() < 0.5 ? 'control' : 'variant';
    request.headers.cookie = [{
      key: 'Cookie',
      value: `ab_bucket=${bucket}; ${request.headers.cookie?.[0]?.value ?? ''}`
    }];
  }

  return request;
};
```

---

## 4. Exit Intent & Campaign Overlays

The exit-intent popup (a conversion-critical feature) was previously maintained in 4 repositories with diverged logic. Re-unified in `libs/hooks/useExitIntent`:

```typescript
// libs/hooks/src/useExitIntent.ts
export function useExitIntent(config: ExitIntentConfig) {
  const [triggered, setTriggered] = useState(false);

  useEffect(() => {
    const handler = (e: MouseEvent) => {
      if (e.clientY <= config.threshold && !triggered) {
        setTriggered(true);
        config.onTrigger?.();
      }
    };
    document.addEventListener('mouseleave', handler);
    return () => document.removeEventListener('mouseleave', handler);
  }, [triggered, config]);

  return { triggered, dismiss: () => setTriggered(false) };
}
```

Region-specific overlays compose this hook and supply their own copy/offer config.

---

## 5. Impact

| Metric | Before | After |
|--------|--------|-------|
| Bug fix deployment time | 5 PRs × 2 hours = 10h | 1 PR × 2 hours = 2h |
| Shared component reuse | 0% (all forked) | ~75% from shared libs |
| A/B experiment setup time | 2–3 days per region | <1 day (all regions) |
| Exit intent implementation count | 4 (diverged) | 1 (shared hook) |
| Build time (no-change branches) | Full rebuild | nx affected: 60% faster |

---

## 6. Trade-Offs

- **China app kept separate stack config** — WeChat JSSDK and ICP compliance requirements made full sharing impractical; the app extends global but has a divergent payment and social login flow.
- **Lambda@Edge cold start** — for low-traffic edge nodes (e.g. some South American POPs at 3am), occasional 300–500ms cold starts. Mitigated by CloudFront origin shield but not fully eliminated.

---

*No proprietary frontend code, API keys, or user data is included. Patterns are reconstructed for demonstration.*
