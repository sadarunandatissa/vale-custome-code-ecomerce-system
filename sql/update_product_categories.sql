-- Run once on an existing VALE database to update the product category structure.
START TRANSACTION;

INSERT INTO sections(section_name)
VALUES ('Men'), ('Women')
ON DUPLICATE KEY UPDATE section_name=VALUES(section_name);

SET @women_section_id = (SELECT section_id FROM sections WHERE section_name='Women');

INSERT INTO categories(section_id,category_name)
VALUES (@women_section_id,'Casual Wear'), (@women_section_id,'Sneakers')
ON DUPLICATE KEY UPDATE category_name=VALUES(category_name);

SET @women_casual_id = (
    SELECT category_id FROM categories
    WHERE section_id=@women_section_id AND category_name='Casual Wear'
);
SET @women_sneakers_id = (
    SELECT category_id FROM categories
    WHERE section_id=@women_section_id AND category_name='Sneakers'
);

UPDATE products p
JOIN categories old_category ON old_category.category_id=p.category_id
SET p.category_id=@women_casual_id
WHERE old_category.section_id=@women_section_id
  AND old_category.category_name='Casual & Everyday';

UPDATE products p
JOIN categories old_category ON old_category.category_id=p.category_id
JOIN sections old_section ON old_section.section_id=old_category.section_id
SET p.category_id=@women_sneakers_id
WHERE old_section.section_name='Shoes'
  AND old_category.category_name='Sneakers';

DELETE old_category
FROM categories old_category
JOIN sections old_section ON old_section.section_id=old_category.section_id
WHERE old_section.section_name='Women'
  AND old_category.category_name='Casual & Everyday';

DELETE old_category
FROM categories old_category
JOIN sections old_section ON old_section.section_id=old_category.section_id
WHERE old_section.section_name='Shoes'
  AND old_category.category_name='Sneakers';

DELETE old_category
FROM categories old_category
JOIN sections old_section ON old_section.section_id=old_category.section_id
WHERE old_section.section_name='Shoes'
  AND old_category.category_name='Formal Shoes'
  AND NOT EXISTS (
      SELECT 1 FROM products p WHERE p.category_id=old_category.category_id
  );

DELETE old_section
FROM sections old_section
WHERE old_section.section_name='Shoes'
  AND NOT EXISTS (
      SELECT 1 FROM categories c WHERE c.section_id=old_section.section_id
  );

COMMIT;
