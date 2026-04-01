# Case Study 04: Automated File Lifecycle for Manuscript Assets

## Overview

| | |
|---|---|
| **Domain** | Storage Automation / Event-Driven Systems |
| **Scale** | Large daily file volumes, multi-stage lifecycle |
| **Stack** | PHP Laravel, S3 / NFS, Scheduled Jobs, Event Bus |
| **Role** | Lead Developer and System Designer |

---

## 1. The Problem

Academic manuscripts are uploaded as `.docx`, `.pdf`, and `.tex` files. After service delivery, the platform retained all files indefinitely — originally for compliance reasons, later out of inertia.

**Consequences:**

- Storage costs grew ~40% year-over-year with no corresponding business value
- Operations team manually deleted old files when storage alarms triggered
- No clear policy existed for how long files should be retained
- Subpartner-specific files were never cleaned up after partner offboarding

---

## 2. Designing the File Lifecycle State Machine

Working with legal and compliance teams, we defined retention rules:

| Order State | File Stage | Retention Policy |
|------------|------------|-----------------|
| In Progress | `active` | Keep indefinitely |
| Delivered | `deliverable` | Keep 90 days post-delivery |
| Completed | `archived` | Move to cold storage (S3 Glacier) after 90 days |
| Cancelled | `orphaned` | Delete after 30 days |
| Partner offboarded | `orphaned` | Delete after 14 days |

### State Transitions

```
uploaded
   │
   ▼
in_review ──────── (order cancelled) ──────▶ orphaned ──▶ deleted
   │                                              ▲
   ▼                                              │
delivered ──▶ (90 days pass) ──▶ archived ───────┘
                                     │
                                     ▼
                              glacier_moved ──▶ deleted (after 90 more days)
```

---

## 3. Implementation Approach

### Scheduled Evaluation Command

A daily `artisan file:lifecycle:evaluate` command:

1. Queries files with `status != deleted` and `status != glacier_moved`
2. Evaluates each against its policy rule (linked to order state + age)
3. Dispatches the appropriate `FileTransitionJob` for state changes

```php
class FileLifecycleEvaluationCommand extends Command {
    protected $signature = 'file:lifecycle:evaluate {--dry-run}';

    public function handle(FileRepository $files, PolicyEngine $policy): void {
        $files->getPendingTransitions()->each(function (ManuscriptFile $file) use ($policy) {
            $transition = $policy->evaluate($file);
            if ($transition && !$this->option('dry-run')) {
                dispatch(new FileTransitionJob($file, $transition));
            }
            $this->line("[{$transition?->action}] {$file->id}");
        });
    }
}
```

### Policy Engine

```php
class PolicyEngine {
    private array $rules = [
        ['status' => 'delivered',  'max_age_days' => 90,  'action' => 'archive'],
        ['status' => 'archived',   'max_age_days' => 90,  'action' => 'glacier'],
        ['status' => 'orphaned',   'max_age_days' => 30,  'action' => 'delete'],
        ['status' => 'glacier',    'max_age_days' => 90,  'action' => 'delete'],
    ];

    public function evaluate(ManuscriptFile $file): ?Transition {
        foreach ($this->rules as $rule) {
            if ($file->status === $rule['status'] &&
                $file->updatedDaysAgo() >= $rule['max_age_days']) {
                return new Transition($rule['action']);
            }
        }
        return null;
    }
}
```

### Storage Adapters

```php
interface FileStorageAdapter {
    public function archive(ManuscriptFile $file): void;
    public function moveToGlacier(ManuscriptFile $file): void;
    public function delete(ManuscriptFile $file): void;
}

class S3StorageAdapter implements FileStorageAdapter {
    public function moveToGlacier(ManuscriptFile $file): void {
        // Copy to Glacier storage class, update metadata, soft-delete original
    }
}
```

---

## 4. Monitoring & Alerting

- Daily summary email to storage ops: files evaluated, transitioned, errors
- CloudWatch metrics: `FilesArchived`, `FilesDeleted`, `EvaluationDuration`
- Alert if evaluation command fails to complete within SLA window
- `--dry-run` flag used in staging to validate policy changes before production

---

## 5. Impact

| Metric | Before | After |
|--------|--------|-------|
| Storage cost growth | +40%/yr | Stabilised, trending down |
| Manual ops interventions | ~3–4/month | 0 |
| Policy compliance coverage | 0% | 100% of new uploads under policy |
| Files transitioned to cold storage | N/A | ~35% of archive-eligible files |
| Estimated annual savings | Baseline | ~60% of pre-policy storage cost |

---

## 6. Trade-Offs

- **Soft-delete preferred over hard-delete** — files marked as `deleted` in DB but physically removed via separate nightly purge. This gives a 24-hour recovery window from accidental policy mis-classification.
- **Synchronous policy evaluation** vs. **event-triggered** — the daily batch approach was chosen over real-time event-triggered transitions because it allowed dry-run testing and audit logging without complex event sourcing infrastructure.

---

*This case study is based on abstracted system design. No real file paths, S3 bucket names, or user data are included.*
