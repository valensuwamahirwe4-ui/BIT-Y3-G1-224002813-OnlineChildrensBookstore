# Test Plan: Readers Bookstore

Tester: Uwamahirwe Valens (224002813). Fill **Result** (Pass/Fail) and **Evidence** (screenshot name, HTTP status, SQL output) when you run each case.
Pre-condition for all: database imported from `schema.sql` + `seed.sql`, app running.

| ID | Type | Level | Pre-condition | Action / Input | Expected result | Result | Evidence |
|---|---|---|---|---|---|---|---|
| TC-01 | Happy | System | none | Register: username `valens1`, email `valens1@gmail.com`, password `Secret123`, same confirm | Redirect to login with success flash; 1 new `users` row with role `customer`; `password_hash` starts with `$2y$` (not plain text) | | |
| TC-02 | Failure | Unit/System | none | Register with password `abc` and mismatching confirm | No row created; field errors shown; username/email kept in the form | | |
| TC-03 | Failure | Integration | `parent1` exists | Register again with email `parent1@gmail.com` | Friendly "already registered" error; no second row | | |
| TC-04 | Failure | Security | none | Login as `parent1@gmail.com` with wrong password; then with unknown email | Both show the same "Invalid email or password." (HTTP 401); no session created | | |
| TC-05 | Happy | System | logged in as `parent1` | Open book "The Gruffalo" → quantity 2 → Add to cart → Place order | Order created with status `pending`; `orders.total` = 14,000; 1 `order_items` row; stock of the book reduced by 2; success flash; refresh does not create a second order | | |
| TC-06 | Failure | Integration/UI | logged in as `parent1` with a book in the cart | Change quantity and check the live subtotal/total preview; update cart; submit blank/invalid or over-stock quantity | Preview updates immediately; valid update persists; invalid update shows an error and does not change cart quantities | | |
| TC-07 | Happy | System | logged in as `admin` | Manage books → Add book (valid data) → Edit its price → Delete it | Row inserted, updated and deleted; flash after each; list refreshed | | |
| TC-08 | Failure | Unit | logged in as `admin` | Add book with empty title, price `-5`, no age group | No row; three field errors; typed values preserved | | |
| TC-09 | Failure | Integration | `admin` | Delete a book that appears in an order (e.g. "The Very Hungry Caterpillar" from the seed order) | Friendly message "cannot be deleted... appears in existing orders"; no crash; book still present | | |
| TC-10 | Security | Security | logged in as `parent1` | Open `index.php?route=admin-books` and `index.php?route=order&id=<id of another user's order>` | First: 403 "no permission"; second: 404 (order not revealed) | | |
| TC-11 | Security | Security | logged in as `admin` | Submit a book-delete form with a missing/changed token; also try a blank token in a fresh session before opening any form; or open the delete route with GET | Invalid/missing CSRF tokens: HTTP 403; GET: 405; book not deleted | | |
| TC-12 | Happy/Failure | System (API) | none | (a) Type `gruffalo` and choose a color in the search box; (b) open `index.php?route=api-books&age_group=99` | (a) one debounced request, JSON `{data, meta}` status 200, only matching books shown, no page reload; (b) JSON with 400 and message | | |
| TC-13 | Security (XSS) | Security | `admin` | Add book titled `<script>alert(1)</script>` and view the catalogue, live search and manage pages | Text shown literally; no alert | | |
| TC-14 | Failure | UI | none | Disable JavaScript → use the search form on the catalogue | Server-rendered results still work | | |
| TC-15 | Security | Integration | none | Search `' OR '1'='1` in the search box | Treated as plain text; "No books match" (no SQL error, no extra rows) | | |
| TC-16 | Happy | System/UI | logged in as `parent1` | Add a book, view it in the cart, update its quantity, then remove it | Cart displays the item; quantity and totals update; remove clears the cart; no order is created and stock is unchanged | | |
| TC-17 | Happy/Regression | Integration | logged in as `admin`; test orders in pending and shipped states | Delete one pending order and one shipped order, checking book stock before and after each deletion | Pending deletion restores reserved stock once; shipped deletion does not add stock back | | |
| TC-18 | Happy/Failure | System | logged in as the owner of a pending order | Edit quantities (including setting one item to 0); then try an over-stock quantity, removing every item, and editing a non-pending/other customer's order | Valid edits save and recalculate total while reserving/releasing stock; invalid edits change nothing; non-pending edits are blocked and other orders remain hidden | | |
| TC-19 | Happy | System/UI | database imported from the updated schema and seed | Open the catalogue and verify all books show; select the Ages 15–19/Blue tile, then clear the filter | All books show by default; the color/age choice narrows results to that band, and Clear filters restores the full stock | | |
| TC-20 | Happy | System | logged in as customer with a pending order; admin account available | Open My Orders, verify all four status filters, cancel the pending order, then have admin mark another order Paid and Shipped | Customer cancellation changes only their pending order to Cancelled and restores stock; admin can set Paid and Shipped; each status filter shows the matching orders | | |

(TC-01 to TC-12 are the original mandatory cases; TC-13 to TC-20 add security, UI, cart/order CRUD, inventory, age/color browsing, and order-status coverage.)

## Bug log (fill in while testing)

| Bug | How reproduced (test case) | Fix | Re-test |
|---|---|---|---|
| | | | |
