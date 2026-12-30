-- Run once on the empty schema. Fictional owners have no usable login password.
USE agrolink;
START TRANSACTION;

INSERT INTO users (user_id, full_name, email, password_hash, role) VALUES
    (1, 'Nimal Perera', 'nimal@example.test', '!', 'farmer'),
    (2, 'Anusha Silva', 'anusha@example.test', '!', 'farmer'),
    (3, 'Suresh Kumar', 'suresh@example.test', '!', 'farmer'),
    (4, 'Kumari Fernando', 'kumari@example.test', '!', 'farmer');

INSERT INTO farmer_profiles (user_id, district) VALUES
    (1, 'Badulla'), (2, 'Kandy'), (3, 'Nuwara Eliya'), (4, 'Ratnapura');

INSERT INTO farms (farm_id, farmer_id, farm_name, location, district, land_area) VALUES
    (1, 1, 'Green Valley Farm', 'Welimada', 'Badulla', 2.5),
    (2, 2, 'Highland Crest Farm', 'Galaha', 'Kandy', 1.8),
    (3, 3, 'Uva Terrace Growers', 'Ragala', 'Nuwara Eliya', 3.0),
    (4, 4, 'Kelani Orchard', 'Kuruwita', 'Ratnapura', 4.5);

INSERT INTO categories (category_id, category_name) VALUES
    (1, 'Vegetables'), (2, 'Fruit');

INSERT INTO products
    (farmer_id, farm_id, category_id, product_name, description, unit, price,
     available_quantity, image_path, listing_status, approval_status)
VALUES
    (1, 1, 1, 'Tomatoes', 'Ripe red tomatoes from Welimada.', 'kg', 240, 80,
     'assets/tomatoes.jpg', 'active', 'approved'),
    (2, 2, 1, 'Carrots', 'Fresh carrots grown in Galaha.', 'kg', 195, 120,
     'assets/carrots.jpg', 'active', 'approved'),
    (3, 3, 1, 'Beans', 'Green beans from the hills of Ragala.', 'kg', 320, 65,
     'assets/beans.jpg', 'active', 'approved'),
    (4, 4, 2, 'Bananas', 'Yellow bananas from Kuruwita.', 'kg', 180, 150,
     'assets/bananas.jpg', 'active', 'approved');

COMMIT;
