
PRAGMA foreign_keys = ON;

BEGIN IMMEDIATE;

-- 1. Добавление пяти пользователей из исходного файла.

INSERT INTO users (name, email, gender, register_date, occupation)
SELECT 'Мунтян Ярослав', 'yarik123@gmail.com', 'male', DATE('now'), 'student'
WHERE NOT EXISTS (
    SELECT 1 FROM users WHERE email = 'yarik123@gmail.com'
);

INSERT INTO users (name, email, gender, register_date, occupation)
SELECT 'Романов Владислав', 'vladik345@gmail.com', 'male', DATE('now'), 'student'
WHERE NOT EXISTS (
    SELECT 1 FROM users WHERE email = 'vladik345@gmail.com'
);

INSERT INTO users (name, email, gender, register_date, occupation)
SELECT 'Салагаев Роман', 'rombik456@gmail.com', 'male', DATE('now'), 'student'
WHERE NOT EXISTS (
    SELECT 1 FROM users WHERE email = 'rombik456@gmail.com'
);

INSERT INTO users (name, email, gender, register_date, occupation)
SELECT 'Серов Станислав', 'stasick@gmail.com', 'male', DATE('now'), 'student'
WHERE NOT EXISTS (
    SELECT 1 FROM users WHERE email = 'stasick@gmail.com'
);

INSERT INTO users (name, email, gender, register_date, occupation)
SELECT 'Смирнов Александр', 'sanya@gmail.com', 'male', DATE('now'), 'student'
WHERE NOT EXISTS (
    SELECT 1 FROM users WHERE email = 'sanya@gmail.com'
);


-- 2. Добавление 25 исходных оценок из твоего первоначального файла.

WITH rating_data (email, movie_title, movie_year, rating, ts) AS (
    VALUES
        ('yarik123@gmail.com', 'Toy Story', 1995, 4.5, 1730000101),
        ('yarik123@gmail.com', 'Star Wars: Episode IV - A New Hope', 1977, 5.0, 1730000102),
        ('yarik123@gmail.com', 'Forrest Gump', 1994, 4.0, 1730000103),
        ('yarik123@gmail.com', 'Silence of the Lambs, The', 1991, 4.5, 1730000104),
        ('yarik123@gmail.com', 'Matrix, The', 1999, 5.0, 1730000105),

        ('vladik345@gmail.com', 'Jumanji', 1995, 3.5, 1730000201),
        ('vladik345@gmail.com', 'Braveheart', 1995, 4.5, 1730000202),
        ('vladik345@gmail.com', 'Pulp Fiction', 1994, 5.0, 1730000203),
        ('vladik345@gmail.com', 'Jurassic Park', 1993, 3.5, 1730000204),
        ('vladik345@gmail.com', 'Fight Club', 1999, 4.5, 1730000205),

        ('rombik456@gmail.com', 'Usual Suspects, The', 1995, 5.0, 1730000301),
        ('rombik456@gmail.com', 'Shawshank Redemption, The', 1994, 5.0, 1730000302),
        ('rombik456@gmail.com', 'Schindler''s List', 1993, 4.5, 1730000303),
        ('rombik456@gmail.com', 'Star Wars: Episode V - The Empire Strikes Back', 1980, 4.5, 1730000304),
        ('rombik456@gmail.com', 'Lord of the Rings: The Fellowship of the Ring, The', 2001, 4.0, 1730000305),

        ('stasick@gmail.com', 'Twelve Monkeys (a.k.a. 12 Monkeys)', 1995, 4.0, 1730000401),
        ('stasick@gmail.com', 'Apollo 13', 1995, 3.5, 1730000402),
        ('stasick@gmail.com', 'Terminator 2: Judgment Day', 1991, 4.5, 1730000403),
        ('stasick@gmail.com', 'Star Wars: Episode VI - Return of the Jedi', 1983, 4.0, 1730000404),
        ('stasick@gmail.com', 'Lord of the Rings: The Return of the King, The', 2003, 5.0, 1730000405),

        ('sanya@gmail.com', 'Sense and Sensibility', 1995, 3.5, 1730000501),
        ('sanya@gmail.com', 'Léon: The Professional (a.k.a. The Professional) (Léon)', 1994, 4.5, 1730000502),
        ('sanya@gmail.com', 'Fargo', 1996, 4.0, 1730000503),
        ('sanya@gmail.com', 'Back to the Future', 1985, 5.0, 1730000504),
        ('sanya@gmail.com', 'Dark Knight, The', 2008, 4.5, 1730000505)
)
INSERT INTO ratings (user_id, movie_id, rating, timestamp)
SELECT u.id, m.id, rd.rating, rd.ts
FROM rating_data AS rd
JOIN users AS u
    ON u.email = rd.email
JOIN movies AS m
    ON m.title = rd.movie_title
   AND m.year = rd.movie_year
WHERE NOT EXISTS (
    SELECT 1
    FROM ratings AS existing
    WHERE existing.user_id = u.id
      AND existing.movie_id = m.id
);


-- 3. Добавление трех новых фильмов разных жанров.

WITH new_movies (title, year) AS (
    VALUES
        ('The Godfather', 1972),
        ('Spirited Away', 2001),
        ('Parasite', 2019)
)
INSERT INTO movies (title, year)
SELECT nm.title, nm.year
FROM new_movies AS nm
WHERE NOT EXISTS (
    SELECT 1
    FROM movies AS existing
    WHERE existing.title = nm.title COLLATE NOCASE
      AND existing.year = nm.year
);


WITH movie_genre_data (movie_title, movie_year, genre_name) AS (
    VALUES
        ('The Godfather', 1972, 'Crime'),
        ('The Godfather', 1972, 'Drama'),

        ('Spirited Away', 2001, 'Adventure'),
        ('Spirited Away', 2001, 'Animation'),
        ('Spirited Away', 2001, 'Children'),
        ('Spirited Away', 2001, 'Fantasy'),

        ('Parasite', 2019, 'Comedy'),
        ('Parasite', 2019, 'Drama'),
        ('Parasite', 2019, 'Thriller')
)
INSERT INTO movie_genres (movie_id, genre_id)
SELECT m.id, g.id
FROM movie_genre_data AS mg
JOIN movies AS m
    ON m.title = mg.movie_title COLLATE NOCASE
   AND m.year = mg.movie_year
JOIN genres AS g
    ON g.name = mg.genre_name COLLATE NOCASE
WHERE NOT EXISTS (
    SELECT 1
    FROM movie_genres AS existing
    WHERE existing.movie_id = m.id
      AND existing.genre_id = g.id
);

-- 4. Три оценки новых фильмов 

WITH own_reviews (movie_title, movie_year, rating) AS (
    VALUES
        ('The Godfather', 1972, 5.0),
        ('Spirited Away', 2001, 5.0),
        ('Parasite', 2019, 4.5)
)
INSERT INTO ratings (user_id, movie_id, rating)
SELECT u.id, m.id, r.rating
FROM own_reviews AS r
JOIN users AS u
    ON u.email = 'rombik456@gmail.com'
JOIN movies AS m
    ON m.title = r.movie_title COLLATE NOCASE
   AND m.year = r.movie_year
WHERE NOT EXISTS (
    SELECT 1
    FROM ratings AS existing
    WHERE existing.user_id = u.id
      AND existing.movie_id = m.id
);

COMMIT;
