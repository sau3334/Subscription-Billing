# AI-Assisted Development Prompt

**Tool:** ChatGPT (Codex)
**Project:** Subscription Billing & Usage-Metering System
**Type:** Reconstructed development prompt

## Development Prompt

```text
Act as a Senior Laravel Developer and build a scalable,
production-oriented subscription billing and usage-metering
application using Laravel 12, PHP 8.2 and MySQL.

Implement the following requirements:

1. Database Architecture
   - Design a normalized multi-tenant database schema.
   - Create migrations for merchants, plans, customers,
     subscriptions, usage events, daily usage and invoices.
   - Implement foreign keys, composite indexes and unique
     constraints.
   - Consider scalability for 5 million or more usage events.

2. Usage Tracking API
   - Implement POST /usage.
   - Validate incoming requests.
   - Implement merchant-based authentication.
   - Prevent duplicate usage events through idempotency keys.
   - Apply rate limiting of 120 requests per minute.

3. Subscription Billing
   - Implement monthly subscription billing.
   - Calculate base charges and overage charges.
   - Support mid-cycle subscription activation.
   - Implement prorated billing and usage allowances.
   - Support mid-cycle plan upgrades and downgrades.
   - Use integer-based monetary calculations to avoid
     floating-point precision issues.

4. Background Processing
   - Implement Laravel queued jobs.
   - Process customers in chunks.
   - Aggregate daily usage using database-level queries.
   - Generate invoices at the end of each billing cycle.
   - Ensure repeated job execution does not create
     duplicate invoices.
   - Configure Laravel Task Scheduling.

5. Caching
   - Cache subscription plan and pricing information.
   - Implement a suitable cache expiration strategy.
   - Document cache invalidation and pricing changes.

6. Merchant Dashboard
   - Implement GET /merchants/{id}/dashboard.
   - Display the top five customers by monthly usage.
   - Calculate projected overage revenue.
   - Identify customers whose usage dropped by more
     than 50 percent month-over-month.
   - Display daily usage trends for the last 30 days.
   - Create a responsive Blade dashboard based on
     the supplied wireframe.

7. Testing
   - Write PHPUnit unit and feature tests.
   - Test billing calculations and proration.
   - Test overage boundaries and zero usage.
   - Test duplicate usage prevention.
   - Test merchant data isolation.
   - Test queue processing and rate limiting.

8. Documentation
   - Provide a comprehensive README.md.
   - Include installation and configuration instructions.
   - Document database indexing and scalability decisions.
   - Explain billing assumptions and edge cases.
   - Include API examples and sample credentials.
   - Provide database seeders for demonstration.

Follow Laravel best practices, separation of concerns,
clean coding principles and maintainable architecture.

Ensure compatibility with PHP 8.2.12, Composer 2.8.8,
MySQL and the Windows XAMPP development environment.

Execute automated tests, resolve implementation issues
and verify the application functionality.
```

## Disclosure

This prompt was reconstructed from the completed development
activities and subsequent configuration requirements.
It is provided as a reference for reproducing the implementation.