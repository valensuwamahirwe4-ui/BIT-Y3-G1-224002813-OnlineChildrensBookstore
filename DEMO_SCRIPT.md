# 3-minute Demo Script

1. **(0:00)** Problem and roles: parents browse and order; admin manages stock. Show the three-tier/MVC folder tree.
2. **(0:25)** Register a new parent (show password hash in `users` table), log in.
3. **(0:50)** Catalogue: type in the search box → open **Network tab**, show one debounced `api-books` JSON response (status 200).
4. **(1:15)** Add a book to the cart, place the order; refresh to show no duplicate (Post-Redirect-Get). Show the `orders`, `order_items` rows and reduced stock.
5. **(1:45)** Log in as admin: add / edit / delete a book; show validation failure with preserved input; try deleting a sold book (friendly FK message).
6. **(2:15)** Update the order status; show a customer cannot open `admin-books` (403).
7. **(2:30)** Explain one security control (CSRF token or prepared statements) and one bug found/fixed from the test plan.
8. **(2:50)** Close: limitations (no payments, no rate limit) and next improvements.
