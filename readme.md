# Coffee Shop Management System

I want you to act as a senior Full Stack Developer, Software Architect, Database Designer, and UI/UX Designer to build a complete Coffee Shop Management System for my personal coffee shop.

## Important

* This project is for my own coffee shop.
* It will NOT be sold or distributed.
* There is ONLY ONE USER ROLE: ADMIN.
* There is NO login system.
* There are NO multiple user accounts.
* The administrator has complete access to every feature.
* The system should be simple, practical, and optimized for daily coffee shop operations.

# Technology Stack

Frontend:

* HTML5
* CSS3
* Vanilla JavaScript

Backend:

* PHP 8+

Database:

* MySQL

Use a clean and organized architecture with reusable components.

---

# Main Features

The system consists of the following modules:

## 1. Dashboard

Display:

* Today's income
* Weekly income
* Monthly income
* Today's expenses
* Today's profit
* Number of occupied tables
* Number of free tables
* Number of clients served
* Number of completed orders
* Low stock alerts
* Today's events
* Staff working today

Also display beautiful charts for:

* Daily sales
* Weekly sales
* Monthly sales
* Most sold products

---

## 2. Tables Management

Manage coffee shop tables.

Each table can be:

* Empty
* Occupied
* Reserved

Display tables visually.

Green:
Available.

Red:
Occupied.

Yellow:
Reserved.

Clicking a table opens its details.

Features:

* Open table
* Add products
* Remove products
* Change quantities
* View current order
* Calculate total
* Close table after payment

When payment is completed:

* Save order
* Add to income
* Update stock
* Free the table

---

## 3. POS (Orders)

The order system should be fast.

Example:

Table 10

* Espresso

* Water

* Juice

Automatically:

* Update bill
* Update stock
* Update statistics

Allow adding products multiple times.

Allow editing quantities.

---

## 4. Products

Manage products.

Each product has:

* Name
* Category
* Purchase price
* Selling price
* Garage quantity
* Fridge quantity
* Minimum quantity alert

Allow adding, editing and deleting products.

Categories should be customizable.

Examples:

Coffee

Tea

Water

Soft Drinks

Juices

Desserts

Snacks

Hookah

Others

---

## 5. Stock Management

Stock exists in two places:

Garage.

Fridge.

Example:

Water 0.5L

Garage:
100

Fridge:
20

When adding stock to fridge:

Garage decreases.

Fridge increases.

When selling a fridge product:

Fridge decreases automatically.

Generate low stock alerts.

Maintain stock movement history.

---

## 6. Events

Manage coffee shop events.

Each event contains:

* Name
* Date
* Time
* Description
* Number of participants
* Customer phone
* Reserved tables
* Deposit
* Remaining payment
* Status

Allow editing and deleting events.

---

## 7. Staff

Manage employees.

Store:

* Name
* Phone
* Position
* Daily salary

Attendance:

Present.

Absent.

Automatically calculate:

* Days worked
* Total salary
* Paid amount
* Remaining salary

Allow recording payments.

Keep payment history.

---

## 8. Expenses

Manage expenses.

Categories:

Stock purchases.

Staff salaries.

Electricity.

Water.

Internet.

Cleaning.

Maintenance.

Miscellaneous.

Store:

Amount.

Date.

Category.

Description.

Generate expense reports.

---

## 9. Income

Automatically calculate:

Income per table.

Daily income.

Weekly income.

Monthly income.

Yearly income.

Keep complete sales history.

---

## 10. Statistics

Generate reports for:

Income.

Expenses.

Profit.

Most sold products.

Least sold products.

Most profitable tables.

Most consumed stock items.

Staff attendance.

Event statistics.

Number of clients.

Number of orders.

Average customer spending.

---

## 11. Daily Session

Opening:

Start the workday.

Record starting cash.

Closing:

Generate end-of-day report.

Show:

Total income.

Total expenses.

Profit.

Expected cash.

Stock alerts.

Employee payments.

---

# Database

Create a normalized MySQL database.

Design appropriate tables and relationships.

Generate SQL scripts.

---

# User Interface

The interface should be modern and premium.

Style:

Elegant coffee shop theme.

Colors:

Dark brown.

Black.

White.

Gold accents.

Dashboard should have:

Modern cards.

Sidebar navigation.

Responsive layout.

Search functionality.

Filters.

Modals.

Notifications.

Smooth animations.

Large buttons for quick ordering.

Visual table management.

Easy navigation.

---

# Development Process

Build the project module by module.

For each module:

1. Explain functionality.

2. Create database tables.

3. Create PHP backend.

4. Create HTML.

5. Create CSS.

6. Create JavaScript.

7. Explain folder structure.

8. Test functionality.

9. Integrate with existing modules.

Maintain clean code, security best practices, and modular architecture throughout the project.

The system should prioritize speed, simplicity, reliability, and ease of use during busy coffee shop operations.
