-- Removes the dev test data of dev/fixture.sql (ids 9000-9099) and replies written in its forum.

DELETE t FROM jos_kunena_messages_text t JOIN jos_kunena_messages m ON m.id = t.mesid WHERE m.catid BETWEEN 9000 AND 9099;
DELETE FROM jos_kunena_messages        WHERE catid BETWEEN 9000 AND 9099;
DELETE FROM jos_kunena_topics          WHERE category_id BETWEEN 9000 AND 9099;
DELETE FROM jos_kunena_user_topics     WHERE category_id BETWEEN 9000 AND 9099;
DELETE FROM jos_kunena_user_categories WHERE category_id BETWEEN 9000 AND 9099;
DELETE FROM jos_kunena_aliases         WHERE type = 'catid' AND item BETWEEN '9000' AND '9099';
DELETE FROM jos_kunena_categories      WHERE id BETWEEN 9000 AND 9099;

DELETE FROM jos_workflow_associations WHERE extension = 'com_content.article' AND item_id BETWEEN 9000 AND 9099;
DELETE FROM jos_content               WHERE id BETWEEN 9000 AND 9099;

SET @r = (SELECT rgt FROM jos_menu WHERE id = 9000);
DELETE FROM jos_menu WHERE id = 9000;
UPDATE jos_menu SET lft = lft - 2 WHERE lft > @r;
UPDATE jos_menu SET rgt = rgt - 2 WHERE rgt > @r;
