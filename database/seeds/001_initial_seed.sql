CREATE EXTENSION IF NOT EXISTS pgcrypto;

INSERT INTO roles (slug, name, description, is_system) VALUES
    ('admin', 'Administrator', 'Full administrative access to all content, users, roles, and settings.', TRUE),
    ('editor', 'Editor', 'Manage all posts, categories, tags, and comment moderation.', TRUE),
    ('author', 'Author', 'Create, edit, publish, and delete own blog posts.', TRUE),
    ('reader', 'Reader', 'Public reader account with commenting privileges.', TRUE)
ON CONFLICT (slug) DO NOTHING;

INSERT INTO permissions (slug, description) VALUES
    ('admin.access', 'Access the administration panel'),
    ('posts.create', 'Create new blog posts'),
    ('posts.edit_own', 'Edit own blog posts'),
    ('posts.edit_any', 'Edit any blog post'),
    ('posts.publish', 'Publish or archive blog posts'),
    ('posts.delete_own', 'Delete own blog posts'),
    ('posts.delete_any', 'Delete any blog post'),
    ('categories.manage', 'Create, edit, and delete categories'),
    ('tags.manage', 'Create, edit, and delete tags'),
    ('comments.moderate', 'Approve, reject, and delete comments'),
    ('users.manage', 'Create, edit, and deactivate users'),
    ('roles.manage', 'Create, edit, and delete roles and permissions'),
    ('settings.manage', 'Manage site configuration settings')
ON CONFLICT (slug) DO NOTHING;

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.slug = 'admin'
ON CONFLICT DO NOTHING;

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.slug IN (
    'admin.access',
    'posts.create',
    'posts.edit_own',
    'posts.edit_any',
    'posts.publish',
    'posts.delete_own',
    'posts.delete_any',
    'categories.manage',
    'tags.manage',
    'comments.moderate'
)
WHERE r.slug = 'editor'
ON CONFLICT DO NOTHING;

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.slug IN (
    'admin.access',
    'posts.create',
    'posts.edit_own',
    'posts.publish',
    'posts.delete_own'
)
WHERE r.slug = 'author'
ON CONFLICT DO NOTHING;

INSERT INTO users (role_id, name, email, password_hash, avatar_path, bio, is_active)
SELECT r.id, v.name, v.email, crypt(v.plain_password, gen_salt('bf', 10)), v.avatar_path, v.bio, TRUE
FROM (
    VALUES
        ('admin', 'Kiala Domingos', 'admin@nossoblog.test', 'Admin@2026!', '/assets/img/avatars/avatar-01.svg', 'Lead Editor and Design Systems Director at Nosso Blog.'),
        ('editor', 'Nádia Tchissingui', 'editor@nossoblog.test', 'Editor@2026!', '/assets/img/avatars/avatar-02.svg', 'Managing Editor overseeing product strategy and editorial quality.'),
        ('author', 'Kiluanji Mbemba', 'kiluanji@nossoblog.test', 'Author@2026!', '/assets/img/avatars/avatar-03.svg', 'Principal Backend Engineer focusing on APIs, PHP, and PostgreSQL.'),
        ('author', 'Weza Sebastião', 'weza@nossoblog.test', 'Author@2026!', '/assets/img/avatars/avatar-04.svg', 'Engineering Manager writing about leadership and team culture.'),
        ('author', 'Delfim Cassule', 'delfim@nossoblog.test', 'Author@2026!', '/assets/img/avatars/avatar-05.svg', 'Senior Product Manager exploring mental models and discovery.'),
        ('reader', 'Mankenda Neto', 'reader@nossoblog.test', 'Reader@2026!', '/assets/img/avatars/avatar-01.svg', 'Community reader and design enthusiast.')
) AS v(role_slug, name, email, plain_password, avatar_path, bio)
JOIN roles r ON r.slug = v.role_slug
ON CONFLICT (email) DO NOTHING;

INSERT INTO categories (slug, name, description) VALUES
    ('design', 'Design', 'User experience, interface craft, and design systems.'),
    ('product', 'Product', 'Product discovery, roadmaps, and operational mental models.'),
    ('software-engineering', 'Software Engineering', 'Backend architecture, APIs, databases, and web engineering.'),
    ('management', 'Management', 'Engineering leadership, coaching, and organizational clarity.'),
    ('customer-success', 'Customer Success', 'Customer experience, onboarding, and community building.')
ON CONFLICT (slug) DO NOTHING;

INSERT INTO tags (slug, name) VALUES
    ('ui-ux', 'UI/UX'),
    ('architecture', 'Architecture'),
    ('leadership', 'Leadership'),
    ('postgresql', 'PostgreSQL'),
    ('php', 'PHP'),
    ('product-strategy', 'Product Strategy'),
    ('remote-work', 'Remote Work'),
    ('cx', 'Customer Experience')
ON CONFLICT (slug) DO NOTHING;

INSERT INTO posts (author_id, category_id, slug, title, excerpt, content, cover_image_path, locale, status, is_featured, published_at)
SELECT u.id, c.id, p.slug, p.title, p.excerpt, p.content, p.cover_image_path, p.locale, p.status, p.is_featured, p.published_at
FROM (
    VALUES
        (
            'admin@nossoblog.test',
            'design',
            'ux-review-presentations',
            'UX review presentations',
            'How do you create compelling presentations that wow your colleagues and impress your managers?',
            '<p>Great UX review presentations tell a clear story from user problem to validated outcome. Instead of walking stakeholders through every screen in isolation, structure your narrative around the decision you need from the room.</p><h2>Set the context early</h2><p>Start with the customer insight, baseline metrics, and the exact constraint your team worked within. When everyone shares the same framing, feedback shifts from subjective taste to measurable clarity.</p><ul><li>Lead with the user goal and current friction.</li><li>Show two concrete alternatives and why one won.</li><li>End with next steps and owners.</li></ul><blockquote>Design reviews succeed when stakeholders critique the problem fit before polishing pixels.</blockquote>',
            '/assets/img/covers/cover-01.svg',
            'en',
            'published',
            TRUE,
            '2026-01-20 09:00:00+00'::TIMESTAMPTZ
        ),
        (
            'editor@nossoblog.test',
            'product',
            'migrating-to-linear-101',
            'Migrating to Linear 101',
            'Linear helps streamline software projects, sprints, tasks, and bug tracking. Here''s how to get started.',
            '<p>Adopting a faster issue-tracking workflow works best when teams simplify states before importing old tickets. Carry forward active priorities and archive stale backlog items cleanly.</p><h2>Define a lean lifecycle</h2><p>Keep workflow statuses minimal so engineers and product managers spend time shipping rather than updating fields. Standardize triage windows and clear ownership per cycle.</p><ul><li>Audit and close outdated issues prior to migration.</li><li>Map team labels to clear product areas.</li><li>Establish a weekly triage cadence.</li></ul>',
            '/assets/img/covers/cover-02.svg',
            'en',
            'published',
            TRUE,
            '2026-01-19 09:00:00+00'::TIMESTAMPTZ
        ),
        (
            'kiluanji@nossoblog.test',
            'software-engineering',
            'building-your-api-stack',
            'Building your API Stack',
            'The rise of RESTful APIs has been met by a rise in tools for creating, testing, and managing them.',
            '<p>A dependable API stack balances clear domain contracts, predictable validation, and observability from day one. Choose boring, well-understood protocols and enforce strict schema boundaries.</p><h2>Design for resilience</h2><p>Separate transport parsing from domain services so business rules stay testable and framework-independent. Use consistent error envelopes and explicit pagination across endpoints.</p><ul><li>Version contracts deliberately and document breaking changes.</li><li>Validate inputs at the boundary with strict types.</li><li>Monitor latency percentiles alongside error rates.</li></ul>',
            '/assets/img/covers/cover-03.svg',
            'en',
            'published',
            TRUE,
            '2026-01-18 09:00:00+00'::TIMESTAMPTZ
        ),
        (
            'weza@nossoblog.test',
            'management',
            'bill-walsh-leadership-lessons',
            'Bill Walsh leadership lessons',
            'Like to know the secrets of transforming a 2-14 team into a 3x Super Bowl winning Dynasty?',
            '<p>High-performing organizations rarely obsess over the scoreboard alone; they obsess over the standard of daily execution. When teams raise the quality of small habits, results compound naturally.</p><h2>Teach the standard of performance</h2><p>Clarity on expectations removes guesswork. Leaders create calm under pressure by rehearsing edge cases and delegating decisions to the people closest to the work.</p><blockquote>Concentrate on what will produce results rather than on the results themselves.</blockquote>',
            '/assets/img/covers/cover-04.svg',
            'en',
            'published',
            FALSE,
            '2026-01-17 09:00:00+00'::TIMESTAMPTZ
        ),
        (
            'delfim@nossoblog.test',
            'product',
            'pm-mental-models',
            'PM mental models',
            'Mental models are simple expressions of complex processes or relationships.',
            '<p>Product managers make dozens of trade-offs every week under incomplete information. Reliable mental models compress hard lessons into reusable decision frameworks.</p><h2>Second-order thinking</h2><p>Before shipping a feature, ask what behavior it incentivizes six months from now. Strong product strategy weighs maintenance cost and user cognitive load equally against short-term adoption.</p><ul><li>Distinguish reversible two-way doors from irreversible bets.</li><li>Measure retention cohorts instead of vanity signups.</li></ul>',
            '/assets/img/covers/cover-05.svg',
            'en',
            'published',
            FALSE,
            '2026-01-16 09:00:00+00'::TIMESTAMPTZ
        ),
        (
            'admin@nossoblog.test',
            'design',
            'what-is-wireframing',
            'What is Wireframing?',
            'Introduction to Wireframing and its Principles. Learn from the best in the industry.',
            '<p>Wireframing strips away color and visual ornament so teams can test information hierarchy and user flows rapidly. Low-fidelity sketches invite honest critique early when changes are inexpensive.</p><h2>Focus on structure first</h2><p>Arrange primary actions, navigation paths, and content density before choosing typography or shadows. Good structure makes every downstream visual refinement effortless.</p>',
            '/assets/img/covers/cover-06.svg',
            'en',
            'published',
            FALSE,
            '2026-01-15 09:00:00+00'::TIMESTAMPTZ
        ),
        (
            'editor@nossoblog.test',
            'design',
            'how-collaboration-makes-us-better-designers',
            'How collaboration makes us better designers',
            'Collaboration can make our teams stronger, and our individual designs better.',
            '<p>Design thrives when researchers, writers, engineers, and product leads co-own the user experience. Early pairing uncovers technical constraints and edge states long before handoff.</p><h2>Build shared rituals</h2><p>Weekly critiques and open component libraries turn isolated craft into collective momentum across the entire product organization.</p>',
            '/assets/img/covers/cover-07.svg',
            'en',
            'published',
            FALSE,
            '2026-01-14 09:00:00+00'::TIMESTAMPTZ
        ),
        (
            'kiluanji@nossoblog.test',
            'software-engineering',
            'our-top-10-javascript-frameworks-to-use',
            'Our top 10 Javascript frameworks to use',
            'JavaScript frameworks make development easy with extensive features and functionalities.',
            '<p>Choosing a frontend architecture starts with matching complexity to actual product needs. Sometimes progressive enhancement with standard DOM APIs beats heavy client-side bundles.</p><h2>Evaluate longevity and weight</h2><p>Compare bundle size, accessibility primitives, and team familiarity before committing. Fast page loads and clean semantic HTML remain timeless advantages.</p>',
            '/assets/img/covers/cover-08.svg',
            'en',
            'published',
            FALSE,
            '2026-01-13 09:00:00+00'::TIMESTAMPTZ
        ),
        (
            'admin@nossoblog.test',
            'customer-success',
            'podcast-creating-a-better-cx-community',
            'Podcast: Creating a better CX Community',
            'Starting a community doesn''t need to be complicated, but how do you get started?',
            '<p>Healthy customer communities grow around shared problem-solving rather than promotional broadcasts. Give members clear spaces to swap playbooks and highlight real customer wins.</p><h2>Listen before scaling</h2><p>Seed conversations with thoughtful prompts, recognize helpful contributors, and feed recurring questions directly back into product documentation.</p>',
            '/assets/img/covers/cover-09.svg',
            'en',
            'published',
            FALSE,
            '2026-01-12 09:00:00+00'::TIMESTAMPTZ
        ),
        (
            'delfim@nossoblog.test',
            'design',
            'design-systems-at-scale',
            'Design systems at scale',
            'How shared tokens, accessible components, and governance keep multi-team products consistent.',
            '<p>A design system succeeds when it reduces friction for shipping teams while preserving visual coherence. Start with foundational color, spacing, and typography tokens before building complex widgets.</p><h2>Document intent, not just specs</h2><p>Explain when to choose each component variant and verify keyboard navigation and contrast ratios out of the box.</p>',
            '/assets/img/covers/cover-10.svg',
            'en',
            'published',
            FALSE,
            '2026-01-11 09:00:00+00'::TIMESTAMPTZ
        ),
        (
            'kiluanji@nossoblog.test',
            'software-engineering',
            'clean-architecture-in-pure-php',
            'Clean architecture in pure PHP',
            'Structuring dependency-inverted repositories, services, and HTTP controllers without framework bloat.',
            '<p>Modern PHP 8.6 offers backed enums, readonly classes, and strict typing that make clean object-oriented design concise and expressive without external packages.</p><h2>Keep boundaries explicit</h2><p>Controllers parse HTTP requests and delegate to services; services coordinate domain entities and repository contracts; PDO implementations stay isolated at the infrastructure edge.</p>',
            '/assets/img/covers/cover-11.svg',
            'en',
            'published',
            FALSE,
            '2026-01-10 09:00:00+00'::TIMESTAMPTZ
        ),
        (
            'weza@nossoblog.test',
            'customer-success',
            'measuring-customer-retention-metrics',
            'Measuring customer retention metrics',
            'Practical ways to track onboarding completion, cohort retention, and net revenue expansion.',
            '<p>Retention begins in the first fifteen minutes after signup. Tracking time-to-first-value reveals where new teams stall long before renewal conversations begin.</p><h2>Pair quantitative and qualitative signals</h2><p>Combine cohort curves with regular customer interviews so numbers point to actionable improvements.</p>',
            '/assets/img/covers/cover-12.svg',
            'en',
            'published',
            FALSE,
            '2026-01-09 09:00:00+00'::TIMESTAMPTZ
        ),
        (
            'kiluanji@nossoblog.test',
            'software-engineering',
            'postgresql-indexing-deep-dive',
            'PostgreSQL indexing deep dive',
            'Draft guide to composite B-tree indexes, query plans, and avoiding sequential scans.',
            '<p>Effective indexing matches query predicates and sort order. Always inspect EXPLAIN ANALYZE before adding extra indexes to write-heavy tables.</p>',
            '/assets/img/covers/cover-03.svg',
            'en',
            'draft',
            FALSE,
            NULL
        ),
        (
            'editor@nossoblog.test',
            'management',
            'editorial-workflow-guidelines',
            'Editorial workflow guidelines',
            'Internal editorial checklist covering tone, multilingual review, and publication readiness.',
            '<p>Every published article goes through technical accuracy review, accessibility checks for headings and alt text, and localization verification across EN, PT-AO, and FR.</p>',
            '/assets/img/covers/cover-04.svg',
            'en',
            'draft',
            FALSE,
            NULL
        )
) AS p(author_email, category_slug, slug, title, excerpt, content, cover_image_path, locale, status, is_featured, published_at)
JOIN users u ON u.email = p.author_email
JOIN categories c ON c.slug = p.category_slug
ON CONFLICT (slug) DO NOTHING;

INSERT INTO post_tags (post_id, tag_id)
SELECT p.id, t.id
FROM (
    VALUES
        ('ux-review-presentations', 'ui-ux'),
        ('ux-review-presentations', 'product-strategy'),
        ('migrating-to-linear-101', 'product-strategy'),
        ('migrating-to-linear-101', 'remote-work'),
        ('building-your-api-stack', 'architecture'),
        ('building-your-api-stack', 'php'),
        ('bill-walsh-leadership-lessons', 'leadership'),
        ('pm-mental-models', 'product-strategy'),
        ('pm-mental-models', 'leadership'),
        ('what-is-wireframing', 'ui-ux'),
        ('how-collaboration-makes-us-better-designers', 'ui-ux'),
        ('how-collaboration-makes-us-better-designers', 'remote-work'),
        ('our-top-10-javascript-frameworks-to-use', 'architecture'),
        ('podcast-creating-a-better-cx-community', 'cx'),
        ('design-systems-at-scale', 'ui-ux'),
        ('design-systems-at-scale', 'architecture'),
        ('clean-architecture-in-pure-php', 'php'),
        ('clean-architecture-in-pure-php', 'postgresql'),
        ('clean-architecture-in-pure-php', 'architecture'),
        ('measuring-customer-retention-metrics', 'cx'),
        ('postgresql-indexing-deep-dive', 'postgresql'),
        ('editorial-workflow-guidelines', 'leadership')
) AS m(post_slug, tag_slug)
JOIN posts p ON p.slug = m.post_slug
JOIN tags t ON t.slug = m.tag_slug
ON CONFLICT DO NOTHING;

INSERT INTO comments (post_id, user_id, author_name, author_email, body, status)
SELECT p.id, u.id, v.author_name, v.author_email, v.body, v.status
FROM (
    VALUES
        ('ux-review-presentations', 'reader@nossoblog.test', 'Mankenda Neto', 'reader@nossoblog.test', 'Structuring the review around the decision needed made our last sprint critique twice as productive.', 'approved'),
        ('ux-review-presentations', NULL, 'Sónia Kiala', 'sonia@example.test', 'Great reminder to frame constraints before diving into Figma frames.', 'approved'),
        ('building-your-api-stack', 'reader@nossoblog.test', 'Mankenda Neto', 'reader@nossoblog.test', 'Separating transport validation from domain logic has saved us so much refactoring time.', 'approved'),
        ('clean-architecture-in-pure-php', NULL, 'Bento Kangamba', 'bento@example.test', 'Pure PHP 8.6 with readonly entities and PDO repositories is refreshing and easy to reason about.', 'approved'),
        ('migrating-to-linear-101', NULL, 'Lúcia Ngola', 'lucia@example.test', 'Looking forward to a follow-up post on automating triage rules.', 'pending')
) AS v(post_slug, user_email, author_name, author_email, body, status)
JOIN posts p ON p.slug = v.post_slug
LEFT JOIN users u ON u.email = v.user_email
WHERE NOT EXISTS (
    SELECT 1
    FROM comments c
    WHERE c.post_id = p.id
      AND c.author_email = v.author_email
      AND c.body = v.body
);

INSERT INTO settings (key, value, type) VALUES
    ('site_name', 'Nosso Blog', 'string'),
    ('hero_badge', '', 'string'),
    ('hero_title', '', 'string'),
    ('hero_subtitle', '', 'string'),
    ('footer_text', '© 2026 Nosso Blog. All rights reserved.', 'string'),
    ('default_locale', 'en', 'string'),
    ('posts_per_page', '9', 'integer'),
    ('show_ribbons', '1', 'boolean'),
    ('comments_enabled', '1', 'boolean'),
    ('comments_auto_approve', '0', 'boolean'),
    ('registration_enabled', '1', 'boolean'),
    ('seo_description', 'The latest industry news, interviews, technologies, and resources.', 'text'),
    ('seo_og_image', '/assets/img/covers/cover-01.svg', 'string')
ON CONFLICT (key) DO NOTHING;
