<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Index\IndexType;
use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

/**
 * Creates the comments, their threads and the moderation settings.
 *
 * DBAL's built-in types only, never the bundle's own: a migration is a
 * snapshot, and must not change when a mapped type changes tomorrow. The
 * integration tests check that the result is the mapped schema on
 * PostgreSQL, MySQL and SQLite.
 */
final class Version20261127130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Comments: comments, threads and settings.';
    }

    public function up(Schema $schema): void
    {
        $comment = $schema->createTable('comment');
        $comment->addColumn('id', Types::GUID);
        $comment->addColumn('target_kind', Types::STRING, ['length' => 30]);
        $comment->addColumn('target_reference', Types::STRING, ['length' => 100]);
        $comment->addColumn('author_name', Types::STRING, ['length' => 60]);
        $comment->addColumn('body', Types::TEXT);
        $comment->addColumn('status', Types::STRING, ['length' => 20]);
        $comment->addColumn('reasons', Types::JSON);
        $comment->addColumn('posted_at', Types::DATETIME_IMMUTABLE);
        $comment->addColumn('moderated_at', Types::DATETIME_IMMUTABLE, ['notnull' => false]);
        $comment->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('id')->create());
        $comment->addIndex(['target_kind', 'target_reference', 'status'], 'idx_comment_target');
        $comment->addIndex(['status', 'posted_at'], 'idx_comment_status');

        $thread = $schema->createTable('comment_thread');
        $thread->addColumn('id', Types::GUID);
        $thread->addColumn('target_kind', Types::STRING, ['length' => 30]);
        $thread->addColumn('target_reference', Types::STRING, ['length' => 100]);
        $thread->addColumn('closed', Types::BOOLEAN);
        $thread->addColumn('updated_at', Types::DATETIME_IMMUTABLE);
        $thread->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('id')->create());
        $thread->addUniqueIndex(['target_kind', 'target_reference'], 'uniq_comment_thread_target');

        $settings = $schema->createTable('comment_settings');
        $settings->addColumn('settings_key', Types::STRING, ['length' => 30]);
        $settings->addColumn('moderation', Types::STRING, ['length' => 20]);
        $settings->addColumn('open_kinds', Types::JSON);
        $settings->addColumn('max_links', Types::INTEGER, ['notnull' => false]);
        $settings->addColumn('banned_words', Types::JSON);
        $settings->addColumn('updated_at', Types::DATETIME_IMMUTABLE, ['notnull' => false]);
        $settings->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('settings_key')->create());
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('comment_settings');
        $schema->dropTable('comment_thread');
        $schema->dropTable('comment');
    }
}
