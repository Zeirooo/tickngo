## Testing Instructions

### 1. Initial Setup

# Clone/extract the project
cd tickngo

# Copy environment file
cp .env.example .env

# Start Docker containers
docker-compose up -d

# Wait 30-60 seconds for MySQL initialization
# Check if containers are running
docker-compose ps

# Access the application
# Website: http://localhost:8080
# phpMyAdmin: http://localhost:8081 (user: root, password: rootpassword)
```

### 2. Database Seeding (Optional)

The schema includes a default admin account. To add sample events:

```sql
-- Via phpMyAdmin or MySQL CLI
INSERT INTO events (title, event_date, venue, region, description, status, creator_id) 
VALUES 
('Jakarta Music Festival', '2025-06-15 18:00:00', 'Gelora Bung Karno', 'Jakarta', 'Annual music festival', 'approved', 1),
('Jogja Art Week', '2025-07-20 10:00:00', 'Taman Budaya', 'Jogja', 'Art and culture exhibition', 'approved', 1);
```

### 3. Testing User Flow

**Registration & Login:**
1. Go to http://localhost:8080
2. Click \"Register\" and create a new user account
3. Login with your credentials
4. You should land on the User Dashboard

**Adding Payment Method:**
1. From User Dashboard, click \"Payment Methods\" in the sidebar
2. Click \"Add Payment Method\"
3. Fill in card details:
   - Cardholder Name: Your Name
   - Card Number: 4111111111111111 (test Visa)
   - Expiry Date: 12/26
4. Save and verify it appears in the list

**Browsing & Filtering Events:**
1. Go to homepage (click \"Tick'n Go\" logo)
2. Browse all approved events
3. Use the Region dropdown to filter by Jakarta, Jogja, Bandung, etc.
4. Verify filtering works correctly

**Purchasing Tickets:**
1. Click on any event card
2. Select a ticket type and quantity
3. Click \"Buy Tickets\"
4. Verify payment method is shown
5. Confirm purchase
6. Note: Payment confirmation is simulated in this version
7. Check \"My Orders\" - order should appear with status \"PAID\"

**Dashboard Statistics:**
1. Go to User Dashboard
2. Verify counters show:
   - Total Orders: count of all orders
   - Paid Orders: count of PAID orders
   - Pending Orders: count of PENDING orders
3. Make a new purchase and refresh - counts should update

**Logout Confirmation:**
1. Click \"Logout\" button
2. Verify a confirmation dialog appears
3. Confirm logout

### 4. Testing Event Organizer (EO) Flow

**EO Registration:**
1. Logout if logged in
2. Go to Register page
3. Toggle \"Register as Event Organizer\"
4. Fill in all required fields
5. Submit and login
6. You should land on EO Dashboard

**Creating Events (Full CRUD):**

**Create:**
1. From EO Dashboard, click \"Create New Event\"
2. Fill in event details:
   - Title: \"Test Event\"
   - Date & Time
   - Venue: \"Test Venue\"
   - Region: Select from dropdown (Jakarta, Jogja, Bandung, Bali, Surabaya, Other)
   - Description
   - Banner Image URL
3. Submit and verify event appears with status \"Pending Approval\"

**Read:**
1. View list of your events on EO Dashboard
2. Click \"View Details\" on any event
3. Verify all event information displays correctly

**Update:**
1. Click \"Edit\" on your event
2. Modify title, description, or region
3. Save changes
4. Verify updates appear immediately

**Delete:**
1. Click \"Delete\" on your event
2. Confirm deletion dialog
3. Verify event is removed from the list

**Managing Ticket Types:**
1. From event details, click \"Add Ticket Type\"
2. Fill in:
   - Name: \"VIP\", \"Regular\", etc.
   - Price: e.g., 150000
   - Total Quota: e.g., 100
3. Save and verify it appears
4. Edit ticket type - change price or quota
5. Delete ticket type - verify removal

**Viewing Orders:**
1. Go to \"Orders\" tab in EO Dashboard
2. View all orders for your events
3. Check order details, status, and ticket information

### 5. Testing Admin Flow

**Login as Admin:**
- Email: admin@tickngo.com
- Password: admin123

**Admin Dashboard Structure:**
1. Verify dashboard shows organized layout with:
   - Total Events, Users, Orders, Revenue stats
   - Recent orders table
   - Pending events for approval

**Event Management:**
1. Go to \"Events\" tab
2. Verify table shows:
   - Event Title
   - Event Date
   - Region (NEW)
   - Creator/Owner info (EO name)
   - Status
   - Actions
3. Find a \"Pending\" event created by EO
4. Click \"Approve\" - verify status changes to \"Approved\"
5. Rejected events should show status \"Rejected\"

**User Management:**
1. Go to \"Users\" tab
2. Verify table shows:
   - Name
   - Email
   - Created Date
   - Total Orders
3. Verify \"Role\" column has been removed (previous versions had this)

**Order Management:**
1. Go to \"Orders\" tab
2. View all orders from all users
3. Check order details and status

### 6. Stock Logic Testing (Critical Fix)

**Test Case: Normal Purchase**
1. Create event with ticket type: quota = 10
2. As user, purchase 3 tickets
3. Verify purchase succeeds (no \"Insufficient stock\" error)
4. Check available_stock: should be 7

**Test Case: Concurrent Purchases**
1. Event ticket: quota = 5
2. User A: Add 3 tickets to cart (stock locked)
3. User B: Try to purchase 3 tickets
4. Expected: User B should see \"Insufficient stock\" OR succeed based on available stock
5. If User A cancels: stock should be released

**Test Case: Order Expiration**
1. Create order (PENDING status)
2. Wait 10+ minutes (or manually update expired_at in DB)
3. Run expiry check (this should be automated via cron or background task)
4. Verify locked_stock is released back to available_stock

### 7. Payment Method Testing

**Test Case: Purchase Without Payment Method**
1. Login as new user (no payment method saved)
2. Try to purchase tickets
3. Expected: Redirected to add payment method first

**Test Case: Multiple Payment Methods**
1. Add first payment method (Visa)
2. Add second payment method
3. Verify both appear in list
4. Delete one method
5. Verify deletion works

**Test Case: Payment Method in Checkout**
1. Add payment method
2. Go to checkout
3. Verify saved card appears (last 4 digits masked)
4. Complete purchase

### 8. Region Filter Testing

**Test Case: Filter Events**
1. Create multiple events with different regions
2. Go to homepage
3. Select \"Jakarta\" from region dropdown
4. Verify only Jakarta events show
5. Select \"All Regions\"
6. Verify all events appear again

**Test Case: Region in Admin View**
1. Login as admin
2. Go to Events management
3. Verify Region column displays correctly for all events

## Troubleshooting

### Can't login with demo accounts?
The password hash is auto-fixed on first login attempt. Just try again.

### EO registration not working?
Run this SQL if needed:
```sql
ALTER TABLE users MODIFY COLUMN role ENUM('user','eo','admin') NOT NULL DEFAULT 'user';
```

### Events not showing?
Make sure events have `status='approved'`. Check in phpMyAdmin:
```sql
SELECT id, title, status FROM events;
-- Update if needed:
UPDATE events SET status='approved' WHERE id=X;
```

### Payment method not saving?
Check if PAYMENT_METHODS table exists:
```sql
SHOW TABLES LIKE 'payment_methods';
-- If missing, run the schema.sql again
```

### Stock not updating?
Check ticket_types table:
```sql
SELECT name, total_quota, available_stock, locked_stock FROM ticket_types WHERE event_id=X;
-- Manually reset if needed:
UPDATE ticket_types SET available_stock=total_quota, locked_stock=0 WHERE id=X;
```

### Container issues?
```bash
# Stop containers
docker-compose down

# Remove volumes and restart fresh
docker-compose down -v
docker-compose up -d

# Check logs
docker-compose logs -f web
docker-compose logs -f db