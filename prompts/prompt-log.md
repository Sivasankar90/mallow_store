
## Prompt 1
- **Tool:** Antigravity (Google DeepMind)
- **Timestamp:** 2026-12-29T12:36:34+05:30
# Project: Laravel Store Billing & Inventory Management System

I have an existing Laravel Store Billing & Inventory Management project. I have attached the Mallow Technologies Laravel Developer Mini Task PDF.

I want you to carefully analyze the complete PDF and understand all the requirements before making any changes to my existing project.

My goal is to complete this assignment with clean code, good performance, proper database design, and a user-friendly interface.

## 1. First Analyze the Existing Project

- Check the complete Laravel project structure.
- Understand the existing migrations, models, controllers, routes, and views.
- Review the current database structure and relationships.
- Identify existing working features and incomplete functionality.
- Analyze the PDF requirements and compare them with the existing implementation.
- Identify errors, missing features, and possible performance issues.

Important: Do not create a new Laravel project. Continue working with my existing project and modify only the required files.

## 2. Dynamic AJAX Billing System

I want a fully dynamic billing interface using Laravel, jQuery, AJAX, and MySQL.

Implement the following features:

- Add multiple product rows dynamically without refreshing the page.
- Add and remove product rows.
- Load product details from the database through API endpoints.
- Display product name, price, tax percentage, and available stock.
- Allow users to select products and enter quantities.
- Automatically calculate line total, subtotal, tax, and grand total.
- Update calculations immediately when product or quantity changes.
- Load customer details automatically when an existing customer email is entered.
- Display low-stock products dynamically.
- Generate bills through AJAX without a full-page reload.
- Display proper success and validation error messages.
- Prevent duplicate order submissions.

All product, customer, price, tax, and stock information must come from the database. Do not hardcode application data.

## 3. Responsive User Interface

The billing interface must work properly on:

- Desktop / Web
- Tablet
- Mobile

Requirements:

- Clean and professional billing layout.
- Responsive product table.
- Easy-to-use product selection.
- Proper spacing and readable text.
- Mobile-friendly buttons and input fields.
- Responsive payment summary.
- Clear low-stock alert section.
- Smooth AJAX interactions.

Use the existing frontend technology and project structure wherever possible.

## 4. Database Design and Optimization

Review the existing database schema and improve it where necessary.

Check the following:

- Products table.
- Customers table.
- Orders table.
- Order Items table.
- Primary keys and foreign keys.
- Database relationships.
- Unique constraints.
- Required database indexes.

Consider appropriate indexes for:

- products.code
- customers.email
- orders.customer_id
- orders.created_at
- order_items.order_id
- order_items.product_id

Analyze frequently executed queries using EXPLAIN.

Avoid unnecessary or duplicate indexes because they can affect INSERT and UPDATE performance.

Focus on both read performance and database write performance.

## 5. Fast INSERT and UPDATE Operations

Optimize order creation and stock management.

- Use DB transactions for order creation.
- Use lockForUpdate() to prevent concurrent stock deduction issues.
- Use atomic stock updates where appropriate.
- Use bulk INSERT operations for multiple order items.
- Avoid unnecessary database queries inside loops.
- Avoid N+1 query problems.
- Prevent duplicate order submissions.
- Ensure proper rollback if any operation fails.
- Maintain data consistency when multiple billing counters place orders simultaneously.

## 6. Laravel Backend Architecture

Follow Laravel best practices and maintain clean architecture.

Use:

- Laravel MVC architecture.
- Models and Eloquent relationships.
- Form Request validation.
- Service classes for business logic.
- Controllers for handling HTTP requests.
- API endpoints for AJAX operations.
- Eager loading where required.
- Pagination for large datasets.
- Queued jobs for order confirmation.
- Proper exception handling.
- Consistent JSON API responses.

Keep business logic separate from controllers wherever appropriate.

## 7. Required API Endpoints

Implement all APIs required by the PDF.

1. Create Order API.
2. Fetch Customer Order History API using email.
3. Fetch Low Stock Products API with configurable threshold.
4. Fetch Products dynamically for billing.
5. Fetch Customer Details using email.

Make sure all API endpoints have proper validation and error handling.

## 8. Queue Job Implementation

When an order is successfully created:

- Dispatch an order confirmation job.
- Simulate email sending using Laravel logging or a fake mailer.
- Do not require real SMTP configuration.
- Make sure the job is dispatched only after a successful order transaction.

## 9. Database Seeders and Factories

Create sample data using Laravel factories and seeders.

Include:

- Sample products.
- Sample customers.
- Different product prices.
- Different tax percentages.
- Different stock quantities.

Do not insert hardcoded sample data directly into application logic.

## 10. PHPUnit Feature Testing

Write feature tests covering:

- Product listing API.
- Customer lookup API.
- Successful order creation.
- Multiple product order creation.
- Correct subtotal and tax calculation.
- Correct stock deduction.
- Insufficient stock validation.
- Stock remaining unchanged after failed orders.
- Customer order history.
- Low-stock products.
- Database transaction rollback.
- Concurrent stock protection.
- Queue job dispatch.

Run all available tests and fix the failures.

## 11. Performance Review

After implementation:

- Check database query performance.
- Review SQL queries using EXPLAIN.
- Identify unnecessary database queries.
- Check INSERT and UPDATE performance considerations.
- Verify transaction handling.
- Check concurrent order scenarios.
- Avoid unnecessary database indexes.
- Ensure the application can handle multiple billing counters.

Do not make performance changes without understanding their impact.

## 12. Final Verification and Deliverables

After completing the implementation:

1. Verify all requirements from the attached PDF.
2. Check the existing application functionality.
3. Run all migrations.
4. Run seeders.
5. Execute PHPUnit tests.
6. Fix all errors.
7. Test all APIs.
8. Test the AJAX billing interface.
9. Verify mobile, tablet, and desktop layouts.
10. Provide a summary of all modified and newly created files.

For every change, provide the exact file path and explain its purpose.

Do not simply generate code without analyzing the existing implementation.

Work step by step. Complete one module, verify it, and then move to the next module.

**Final Expected Result:**

A complete, responsive, AJAX-based Laravel Store Billing & Inventory Management System that satisfies all requirements in the Mallow Technologies assignment PDF, with clean Laravel architecture, optimized database operations, accurate billing calculations, reliable stock management, and proper automated testing.

I also want to understand the implementation clearly so I can explain the technical decisions during my Laravel Developer interview.