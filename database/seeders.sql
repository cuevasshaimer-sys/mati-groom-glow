INSERT INTO categories (id, name, slug) VALUES
    (1, 'Barbershop', 'barbershop'),
    (2, 'Salon', 'salon')
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    slug = VALUES(slug);
