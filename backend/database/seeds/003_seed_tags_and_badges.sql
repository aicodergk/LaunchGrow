-- 003_seed_tags_and_badges.sql
-- Default product tags and launch ranking badges

INSERT INTO tags (name, slug) VALUES
('B2B SaaS', 'b2b-saas'),
('Open Source', 'open-source'),
('AI Agents', 'ai-agents'),
('Self-Hosted', 'self-hosted'),
('No-Code', 'no-code'),
('API First', 'api-first'),
('Analytics', 'analytics'),
('Bootstrapped', 'bootstrapped'),
('Collaboration', 'collaboration'),
('Automation', 'automation')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO launch_badges (code, label, description, period_type, min_rank, max_rank, color_token) VALUES
('daily_1', '#1 Product of the Day', 'Finished 1st in daily launch rankings.', 'daily', 1, 1, 'amber'),
('daily_top3', 'Top 3 of the Day', 'Finished in the top 3 daily launches.', 'daily', 2, 3, 'indigo'),
('weekly_1', '#1 Product of the Week', 'Finished 1st in weekly launch rankings.', 'weekly', 1, 1, 'violet'),
('monthly_1', '#1 Product of the Month', 'Finished 1st in monthly launch rankings.', 'monthly', 1, 1, 'blue'),
('yearly_1', '#1 Product of the Year', 'Finished 1st in yearly launch rankings.', 'yearly', 1, 1, 'emerald'),
('fast_track', 'Fast Track', 'Launched via the Fast Track option.', 'special', NULL, NULL, 'indigo'),
('relaunch', 'Relaunch', 'Major version or relaunch milestone.', 'special', NULL, NULL, 'slate')
ON DUPLICATE KEY UPDATE label = VALUES(label), description = VALUES(description);
