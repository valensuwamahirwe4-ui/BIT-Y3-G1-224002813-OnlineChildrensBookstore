-- Run once on an existing bookstore database; preserves books and order references.
USE bookstore;

ALTER TABLE books
  MODIFY age_group ENUM('0-2','3-5','6-8','9-12','12+','10-14','15-19','20-24','25+') NOT NULL;

UPDATE books SET age_group = '10-14' WHERE age_group IN ('0-2','3-5','6-8','9-12');
UPDATE books SET age_group = '15-19' WHERE age_group = '12+';

ALTER TABLE books
  MODIFY age_group ENUM('10-14','15-19','20-24','25+') NOT NULL;

INSERT INTO books (title, author, age_group, price, stock)
SELECT additions.title, additions.author, additions.age_group, additions.price, additions.stock
FROM (
  SELECT 'Counting, Shapes and Colors' AS title, 'Little Readers Learning Team' AS author, '10-14' AS age_group, 6200.00 AS price, 15 AS stock
  UNION ALL SELECT 'My First Science Experiments', 'Little Readers Learning Team', '10-14', 8500.00, 13
  UNION ALL SELECT 'Math Puzzles and Brain Teasers', 'Little Readers Learning Team', '10-14', 9000.00, 17
  UNION ALL SELECT 'Algebra Made Clear: A Student Workbook', 'Little Readers Learning Team', '15-19', 11000.00, 16
  UNION ALL SELECT 'Biology for Curious Minds', 'Little Readers Learning Team', '15-19', 12500.00, 12
  UNION ALL SELECT 'Physics in Everyday Life', 'Little Readers Learning Team', '15-19', 13500.00, 10
  UNION ALL SELECT 'Practical English: Grammar and Writing', 'Little Readers Learning Team', '15-19', 10000.00, 18
  UNION ALL SELECT 'Introduction to Coding with Python', 'Little Readers Learning Team', '15-19', 14500.00, 9
  UNION ALL SELECT 'World History: People and Ideas', 'Little Readers Learning Team', '15-19', 13000.00, 11
  UNION ALL SELECT 'Calculus: Core Concepts and Practice', 'Little Readers Learning Team', '20-24', 16500.00, 8
  UNION ALL SELECT 'Data Science and Statistics Essentials', 'Little Readers Learning Team', '20-24', 18000.00, 7
  UNION ALL SELECT 'Academic Writing and Research Skills', 'Little Readers Learning Team', '20-24', 15000.00, 12
  UNION ALL SELECT 'Personal Finance and Everyday Economics', 'Little Readers Learning Team', '25+', 17000.00, 10
  UNION ALL SELECT 'Digital Skills for Work and Life', 'Little Readers Learning Team', '25+', 15500.00, 14
) AS additions
WHERE NOT EXISTS (
  SELECT 1
  FROM books
  WHERE books.title = additions.title AND books.author = additions.author
);
