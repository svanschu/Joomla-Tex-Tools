-- Dev test data for the TeX Tools (ids 9000-9099). Apply with dev/fixture.sh, which runs cleanup.sql first.
-- Table prefix is jos_ (the dev sites are installed with it).
-- NO_BACKSLASH_ESCAPES: TeX can be written as is.
SET SESSION sql_mode = CONCAT(@@sql_mode, ',NO_BACKSLASH_ESCAPES');

-- Articles in Uncategorised: 9000 with formulas, 9001 without any (must not load the TeX libraries)
INSERT INTO jos_content
 (id, title, alias, introtext, `fulltext`, state, catid, created, created_by, created_by_alias, modified, publish_up,
  images, urls, attribs, metakey, metadesc, metadata, access, language, note)
VALUES
 (9000, 'TEX TEST formulas', 'tex-test-formulas',
  '<p>Block: {jatex}\int_0^1 x^2\,dx = \frac{1}{3}{/jatex}</p>
<p>Inline {jatex options:inline}E = mc^2{/jatex} in a sentence.</p>
<p>Special characters: {jatex}a &lt; b \quad x &gt; y \quad \begin{pmatrix} 1 &amp; 2 \\ 3 &amp; 4 \end{pmatrix}{/jatex}</p>
<p>Two in one line: {jatex options:inline}\alpha{/jatex} and {jatex options:inline}\beta{/jatex}.</p>
<p>Invalid: {jatex}\frac{1{/jatex}</p>
<p>Short form: $a^2 + b^2 = c^2$ and \(\sqrt{2}\)</p>
<p>Prices: from 5 $ to 10 $ per piece.</p>',
  '', 1, 2, NOW(), 0, '', NOW(), '2024-01-01 00:00:00', '{}', '{}', '{}', '', '', '{}', 1, '*', ''),
 (9001, 'TEX TEST no formula', 'tex-test-no-formula',
  '<p>Plain text without TeX.</p>',
  '', 1, 2, NOW(), 0, '', NOW(), '2024-01-01 00:00:00', '{}', '{}', '{}', '', '', '{}', 1, '*', '');
INSERT INTO jos_workflow_associations (item_id, stage_id, extension) VALUES
 (9000, 1, 'com_content.article'), (9001, 1, 'com_content.article');

-- Kunena: section 9000, category 9001, topic 9000 with two posts
INSERT INTO jos_kunena_categories
 (id, parentid, name, alias, icon, description, headerdesc, topictemplate, class_sfx, params, published, ordering,
  accesstype, access, numTopics, numPosts, last_topic_id, last_post_id, last_post_time)
VALUES
 (9000, 0,    'TEX TEST section', 'tex-test-section', '', '', '', '', '', '{}', 1, 1, 'joomla.level', 1, 0, 0, 0, 0, 0),
 (9001, 9000, 'TEX TEST forum',   'tex-test-forum',   '', '', '', '', '', '{}', 1, 1, 'joomla.level', 1, 1, 2, 9000, 9001, 1704067260);
INSERT INTO jos_kunena_aliases (alias, type, item, state) VALUES
 ('tex-test-section', 'catid', '9000', 1),
 ('tex-test-forum',   'catid', '9001', 1);

INSERT INTO jos_kunena_topics
 (id, category_id, subject, posts, first_post_id, first_post_time, first_post_guest_name, first_post_message,
  last_post_id, last_post_time, last_post_guest_name, last_post_message, params)
VALUES
 (9000, 9001, 'TEX TEST topic', 2, 9000, 1704067200, 'Tester', '', 9001, 1704067260, 'Tester', '', '');
INSERT INTO jos_kunena_messages (id, parent, thread, catid, name, userid, subject, time, ip) VALUES
 (9000, 0,    9000, 9001, 'Tester', 0, 'TEX TEST topic',     1704067200, '127.0.0.1'),
 (9001, 9000, 9000, 9001, 'Tester', 0, 'Re: TEX TEST topic', 1704067260, '127.0.0.1');
INSERT INTO jos_kunena_messages_text (mesid, message) VALUES
 (9000, 'Block: [tex]\int_0^1 x^2\,dx = \frac{1}{3}[/tex]
Special characters: [tex]a < b \quad \begin{pmatrix} 1 & 2 \\ 3 & 4 \end{pmatrix}[/tex]
Must not be parsed as BBCode or smiley: [tex]x_{[b]} :) [/tex]'),
 (9001, 'Must stay text: [tex]<img src=x onerror=alert(1)>[/tex]
Short form: $a^2 + b^2 = c^2$ - prices: from 5 $ to 10 $.');

-- Forum menu item: without one Kunena redirects every forum page to itself. view=home, because a layout in the
-- link (layout=list) would be used for the topic page too (404).
SET @r = (SELECT rgt FROM jos_menu WHERE id = 1);
UPDATE jos_menu SET rgt = rgt + 2 WHERE id = 1;
INSERT INTO jos_menu
 (id, menutype, title, alias, note, path, link, type, published, parent_id, level, component_id, access, img, template_style_id, params, lft, rgt, home, language, client_id)
SELECT 9000, 'mainmenu', 'TEX TEST forum', 'tex-test-forum-index', '', 'tex-test-forum-index',
 'index.php?option=com_kunena&view=home', 'component', 1, 1, 1, extension_id, 1, '', 0, '{}', @r, @r + 1, 0, '*', 0
FROM jos_extensions WHERE type = 'component' AND element = 'com_kunena';
