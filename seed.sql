-- Seed data. Demo passwords: admin@gmail.com / Admin@1234 ; parent1@gmail.com and parent2@gmail.com / Parent@1234
USE bookstore;

INSERT INTO users (username, email, password_hash, role) VALUES
('admin',   'admin@gmail.com', '$2b$12$SgcFlDrsKvS6WfrmGOrfgO1M23VWe9mvOejoZfKVzgTTHJORLucg.', 'admin'),
('parent1', 'parent1@gmail.com',    '$2b$12$Zf6mEwdPGHG0bzNDxRphseDKK8bOqU3CZgjOQF8FVNERuIsnWnbBG', 'customer'),
('parent2', 'parent2@gmail.com',    '$2b$12$4Lt00is1rP4Qk0xNidNpYut4tbgp9ta9aOAQ7SGReeF7zH5gQfMsS', 'customer');

INSERT INTO books (title, author, age_group, price, stock) VALUES
('Goodnight Moon','Margaret Wise Brown','10-14',6500.00,25),
('Brown Bear, Brown Bear, What Do You See?','Bill Martin Jr.','10-14',5000.00,15),
('The Very Hungry Caterpillar','Eric Carle','10-14',7500.00,20),
('Where the Wild Things Are','Maurice Sendak','10-14',8000.00,15),
('The Gruffalo','Julia Donaldson','10-14',7000.00,18),
('Green Eggs and Ham','Dr. Seuss','10-14',6000.00,22),
('Charlotte''s Web','E. B. White','10-14',8500.00,16),
('Charlie and the Chocolate Factory','Roald Dahl','10-14',9500.00,9),
('Matilda','Roald Dahl','10-14',10500.00,10),
('The Tale of Peter Rabbit','Beatrix Potter','10-14',5000.00,0),
('Diary of a Wimpy Kid','Jeff Kinney','10-14',11000.00,8),
('Harry Potter and the Sorcerer''s Stone','J. K. Rowling','10-14',15000.00,9),
('Wonder','R. J. Palacio','10-14',13000.00,11),
('Counting, Shapes and Colors','Little Readers Learning Team','10-14',6200.00,15),
('My First Science Experiments','Little Readers Learning Team','10-14',8500.00,13),
('Math Puzzles and Brain Teasers','Little Readers Learning Team','10-14',9000.00,17),
('Algebra Made Clear: A Student Workbook','Little Readers Learning Team','15-19',11000.00,16),
('Biology for Curious Minds','Little Readers Learning Team','15-19',12500.00,12),
('Physics in Everyday Life','Little Readers Learning Team','15-19',13500.00,10),
('Practical English: Grammar and Writing','Little Readers Learning Team','15-19',10000.00,18),
('Introduction to Coding with Python','Little Readers Learning Team','15-19',14500.00,9),
('World History: People and Ideas','Little Readers Learning Team','15-19',13000.00,11),
('Calculus: Core Concepts and Practice','Little Readers Learning Team','20-24',16500.00,8),
('Data Science and Statistics Essentials','Little Readers Learning Team','20-24',18000.00,7),
('Academic Writing and Research Skills','Little Readers Learning Team','20-24',15000.00,12),
('Personal Finance and Everyday Economics','Little Readers Learning Team','25+',17000.00,10),
('Digital Skills for Work and Life','Little Readers Learning Team','25+',15500.00,14);

-- One sample order (parent1 buys books 3 and 7): 2 x 7500 + 1 x 9500 = 24500
INSERT INTO orders (customer_id, order_date, total, status) VALUES (2, NOW(), 24500.00, 'pending');
INSERT INTO order_items (order_id, book_id, quantity, unit_price) VALUES
(1, 3, 2, 7500.00),
(1, 7, 1, 9500.00);

-- Keep stock consistent with the completed seed order.
UPDATE books SET stock = stock - 2 WHERE book_id = 3;
UPDATE books SET stock = stock - 1 WHERE book_id = 7;
