# ☕ Coffee Shop Management System

The implementation of the entire Coffee Shop Management System is now **100% complete**. 
The application was built as a highly responsive Single Page Application (SPA) utilizing vanilla JavaScript on the frontend, and a modular PHP/MySQL architecture on the backend.

> [!NOTE]
> The entire architecture uses a single-page approach. Pages load via AJAX dynamically, which prevents browser reloads and gives the application a highly snappy, modern feel, perfect for fast-paced café operations.

---

## 🛠️ Technology Stack & Architecture

- **Frontend Core**: HTML5 + Vanilla JS (`assets/js/app.js`, `assets/js/api.js`). 
- **Styling**: Pure CSS with CSS Variables (`assets/css/main.css`). Features a premium dark coffee theme with gold accents, micro-animations, and responsive layouts.
- **Backend**: PHP 8+ using PDO for secure database interactions. Endpoints return strictly formatted JSON responses.
- **Database**: MySQL 8+ with 13 fully normalized tables supporting referential integrity.

---

## 📋 Features Completed

All 11 modules requested in the README have been fully built, tested, and integrated:

### 1. 📊 Dashboard
- Live updating KPIs (Today's Income, Profit, Expenses, Open Orders).
- Beautiful `Chart.js` graphs for Daily Sales (7 days) and Monthly Sales (6 months).
- Top Products ranking with visual progress bars.
- Live Low Stock alerts and "Today's Events/Staff" summary.

### 2. 🪑 Tables Management
- Visual layout of tables sorted by location (Main, Terrace, VIP, Private).
- Color-coded statuses (🟢 Empty, 🔴 Occupied, 🟡 Reserved).
- **Inline POS functionality**: Click any table to open its detail modal, instantly search products, and add/remove items without leaving the tables view.
- Support for closing and paying directly from the table modal.

### 3. 🛒 Quick POS (Point of Sale)
- Dedicated, standalone split-screen POS interface for takeaway orders or fast input.
- Quick-filter categories and search.
- Live-updating order cart with quantity adjustments and discount inputs.

### 4. 🍽️ Products & Categories
- Full CRUD management of products.
- Independent quantities for Garage stock vs Fridge stock.
- Dynamic category management (Add/Delete categories with icons).

### 5. 📦 Stock Management
- Three-tier movement tracking:
  - **Purchases**: Add new stock directly to the Garage.
  - **Move to Fridge**: Transfer items from Garage to Fridge for active selling.
  - **Adjustments**: Manually fix discrepancies with reason logging.
- Complete movement history table.

### 6. 🎉 Events
- Manage bookings and parties.
- Track deposits and auto-calculate remaining balances.
- Status toggles (Upcoming, Completed, Cancelled).

### 7. 👥 Staff & Payroll
- Staff directory with assigned roles and daily salaries.
- **Daily Attendance Tracker**: Mark staff as Present, 1/2 Day, or Absent.
- **Payroll Calculator**: Auto-calculates monthly earnings based on attendance, tracks previous payments, and calculates remaining unpaid balances.

### 8. 💸 Expenses
- Track outgoing cash flow (Stock Purchases, Salaries, Electricity, etc.).
- Date-range filtering and dynamic summary cards.

### 9. 💰 Income History
- Complete, searchable history of every closed order.
- Quick period selectors (Today, Week, Month, Year).
- Detailed breakdowns (Income by Table, Daily Income chart).

### 10. 📈 Advanced Statistics
- Deep business intelligence.
- 12-month Trend chart (Income vs Expenses).
- Expense breakdown doughnut chart.
- Most profitable tables and least sold product analysis.

### 11. 🔐 Daily Session
- Protects accounting data by requiring a session to be opened at the start of the day.
- Tracks "Opening Cash".
- Upon closing, generates a full **End-of-Day Report**, highlighting cash discrepancies, net profit, and any products that hit low stock during the day.

---

## 🚀 How to Run and Test

1. **Database Setup**:
   Import the generated `database/schema.sql` file into your MySQL server. It includes the database creation, table schemas, and comprehensive seed data (categories, products, tables, and staff) so the app looks populated immediately.

2. **Database Config**:
   Verify the credentials in `config/database.php` match your local MySQL setup (Default: `root` with no password, DB `coffee_shop`).

3. **Serve**:
   Serve the project directory via Apache/Nginx (e.g., XAMPP, Laragon, or `php -S localhost:8000`).

4. **Access**:
   Open `http://localhost:8000/index.php`. 

> [!TIP]
> Start by navigating to the **Daily Session** tab to open the workday. Once open, the Dashboard and POS systems will fully activate.
