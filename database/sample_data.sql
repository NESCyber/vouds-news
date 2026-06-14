USE vouds_news;

-- Categories
INSERT INTO categories (name, slug)
SELECT 'Technology', 'technology' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'technology');
INSERT INTO categories (name, slug)
SELECT 'World', 'world' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'world');
INSERT INTO categories (name, slug)
SELECT 'Environment', 'environment' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'environment');
INSERT INTO categories (name, slug)
SELECT 'Business', 'business' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'business');
INSERT INTO categories (name, slug)
SELECT 'Culture', 'culture' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'culture');
INSERT INTO categories (name, slug)
SELECT 'Science', 'science' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'science');

-- Sample posts (published, with image URLs)
INSERT INTO posts (category_id, title, slug, excerpt, content, image_url, status, published_at)
VALUES
((SELECT id FROM categories WHERE slug='world' LIMIT 1),
 'Floods sweep coastal city after heavy rains',
 'floods-sweep-coastal-city',
 'Severe weather brings flooding and disruption to coastal districts, authorities report.',
 'Heavy downpours overnight caused major flooding across the coastal city, forcing evacuations and closing major roads. Emergency services remain on alert as waters continue to rise in low-lying areas. Local shelters have been opened for displaced residents.',
 'https://picsum.photos/id/1015/1600/900',
 'published', '2026-06-13 08:30:00'),

((SELECT id FROM categories WHERE slug='technology' LIMIT 1),
 'Breakthrough in battery tech promises longer range',
 'breakthrough-battery-tech',
 'Researchers unveil a new battery design that could significantly increase EV range.',
 'A team of researchers announced a novel battery architecture that boosts energy density while maintaining safety. Automakers are already in talks to pilot the system in next-generation electric vehicles.',
 'https://picsum.photos/id/1040/1600/900',
 'published', '2026-06-13 09:00:00'),

((SELECT id FROM categories WHERE slug='environment' LIMIT 1),
 'New urban rewilding projects take root',
 'urban-rewilding-projects',
 'Cities are embracing rewilding to restore biodiversity and improve air quality.',
 'Several cities have announced ambitious rewilding projects to convert unused lots into green corridors and pocket parks. The initiatives aim to support pollinators, reduce heat islands, and improve residents\' quality of life.',
 'https://picsum.photos/id/1025/1600/900',
 'published', '2026-06-12 14:20:00'),

((SELECT id FROM categories WHERE slug='business' LIMIT 1),
 'Markets steady after central bank announcement',
 'markets-steady-after-central-bank',
 'Equities stabilise following measured rate guidance from central bank officials.',
 'Global markets showed measured gains after central bank officials signalled a pause in rate hikes. Analysts said the move reduces near-term borrowing costs for businesses and may support investment.',
 'https://picsum.photos/id/1060/1600/900',
 'published', '2026-06-13 07:15:00'),

((SELECT id FROM categories WHERE slug='culture' LIMIT 1),
 'Festival season returns with live performances',
 'festival-season-returns',
 'Outdoor festivals announce full line-ups as restrictions lift and crowds return.',
 'Organisers of a major summer festival released the full schedule this week, promising international acts and local talent across multiple stages. Ticket sales have spiked as audiences eagerly return to live events.',
 'https://picsum.photos/id/1059/1600/900',
 'published', '2026-06-11 12:00:00'),

((SELECT id FROM categories WHERE slug='science' LIMIT 1),
 'Astronomers detect unusual radio burst from nearby galaxy',
 'unusual-radio-burst',
 'A fast radio burst with atypical characteristics has been observed, puzzling researchers.',
 'An international team reported a fast radio burst from a neighboring galaxy exhibiting a complex frequency structure that challenges current models. Follow-up observations are underway to pin down the source.',
 'https://picsum.photos/id/1003/1600/900',
 'published', '2026-06-13 06:50:00');

-- Additional recent posts
INSERT INTO posts (category_id, title, slug, excerpt, content, image_url, status, published_at)
VALUES
((SELECT id FROM categories WHERE slug='technology' LIMIT 1),
 'AI tool helps reduce code review time',
 'ai-reduces-code-review-time',
 'New developer tools boost productivity by automating routine checks.',
 'Developers report significant time savings using integrated AI code-review tools that catch common bugs and suggest improvements inline. Teams say it speeds up iterations and reduces repetitive tasks.',
 'https://picsum.photos/id/1011/1600/900',
 'published', '2026-06-12 10:00:00'),

((SELECT id FROM categories WHERE slug='world' LIMIT 1),
 'Regional leaders meet to discuss trade pact',
 'regional-leaders-trade-pact',
 'A summit convenes to finalise a new regional trade agreement affecting tariffs.',
 'Delegates from multiple countries met today to negotiate terms of a proposed trade pact meant to lower tariffs and harmonise regulatory standards. Negotiations are expected to continue through the week.',
 'https://picsum.photos/id/1039/1600/900',
 'published', '2026-06-10 15:30:00');

-- Ads
INSERT INTO ads (title, position, image_url, link_url, is_active)
SELECT 'Green Energy Expo', 'header', 'https://picsum.photos/id/1005/1200/300', 'https://example.com/green-expo', 1
WHERE NOT EXISTS (SELECT 1 FROM ads WHERE title = 'Green Energy Expo' AND position = 'header');

INSERT INTO ads (title, position, image_url, link_url, is_active)
SELECT 'Local Sponsor', 'sidebar', 'https://picsum.photos/id/1012/600/400', 'https://example.com/sponsor', 1
WHERE NOT EXISTS (SELECT 1 FROM ads WHERE title = 'Local Sponsor' AND position = 'sidebar');

INSERT INTO ads (title, position, image_url, link_url, is_active)
SELECT 'Popup Offer', 'popup', 'https://picsum.photos/id/1020/600/600', 'https://example.com/promo', 1
WHERE NOT EXISTS (SELECT 1 FROM ads WHERE title = 'Popup Offer' AND position = 'popup');

-- Ensure slugs are unique for inserted posts (optional):
-- You can run the following to regenerate slugs for any posts without them:
-- UPDATE posts SET slug = CONCAT(slug, '-', id) WHERE slug = '' OR slug IS NULL;

