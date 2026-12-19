<?php

namespace ZENTRIX\GlobalRanks;

use XF\AddOn\AbstractSetup;
use XF\Db\Schema\Alter;
use XF\Db\Schema\Create;
use ZENTRIX\GlobalRanks\Setup\RankCatalog;

class Setup extends AbstractSetup
{
    public function install(array $stepParams = [])
    {
        $sm = $this->schemaManager();

        $sm->createTable('xf_zentrix_rank', function (Create $table)
        {
            $table->addColumn('rank_id', 'int')->unsigned()->autoIncrement();
            $table->addColumn('title', 'varchar', 100);
            $table->addColumn('rank_code', 'varchar', 50);
            $table->addColumn('department', 'varchar', 50)->setDefault('');
            $table->addColumn('display_order', 'int')->unsigned()->setDefault(0);
            $table->addColumn('css_class', 'varchar', 75)->setDefault('');
            $table->addColumn('description', 'varchar', 500)->setDefault('');
            $table->addColumn('color', 'varchar', 7)->setDefault('#5B8CFF');
            $table->addColumn('banner_url', 'varchar', 500)->setDefault('');
            $table->addColumn('is_active', 'tinyint')->unsigned()->setDefault(1);
            $table->addColumn('created_date', 'int')->unsigned()->setDefault(0);
            $table->addPrimaryKey('rank_id');
            $table->addKey('rank_code', 'rank_code', true);
            $table->addKey('display_order', 'display_order');
        });

        $this->createRankUserTable();
        $this->createRankLogTable();
        RankCatalog::seed($sm);
        $this->ensureAdminNavigation();
    }

    public function upgrade(array $stepParams = [])
    {
        $this->addRankDisplayColumns();
        $this->createRankUserTable();
        $this->createRankLogTable();
        RankCatalog::seed($this->schemaManager());
        $this->ensureAdminNavigation();
    }

    protected function ensureAdminNavigation()
    {
        $em = \XF::em();

        $navigation = $em->find('XF:AdminNavigation', 'zentrixGlobalRanks');

        if (!$navigation)
        {
            if (!$em->find('XF:AdminNavigation', 'tools'))
            {
                return;
            }

            $navigation = $em->create('XF:AdminNavigation');
            $navigation->bulkSet([
                'navigation_id' => 'zentrixGlobalRanks',
                'parent_navigation_id' => 'tools',
                'display_order' => 900,
                'link' => 'zentrix-ranks',
                'icon' => '',
                'debug_only' => 0,
                'development_only' => 0,
                'hide_no_children' => 0,
                'addon_id' => 'ZENTRIX/GlobalRanks'
            ]);
        }

        // Also repair existing navigation records created by earlier versions.
        $navigation->admin_permission_id = 'zentrixGlobalRanks';
        $navigation->addon_id = 'ZENTRIX/GlobalRanks';
        $navigation->save();
    }

    protected function createRankUserTable()
    {
        $sm = $this->schemaManager();
        if ($sm->tableExists('xf_zentrix_rank_user'))
        {
            return;
        }

        $sm->createTable('xf_zentrix_rank_user', function (Create $table)
        {
            $table->addColumn('user_id', 'int')->unsigned();
            $table->addColumn('rank_id', 'int')->unsigned();
            $table->addColumn('assigned_by', 'int')->unsigned()->setDefault(0);
            $table->addColumn('assigned_date', 'int')->unsigned()->setDefault(0);
            $table->addPrimaryKey(['user_id', 'rank_id']);
            $table->addKey('rank_id');
        });
    }

    protected function addRankDisplayColumns()
    {
        $sm = $this->schemaManager();
        if (!$sm->tableExists('xf_zentrix_rank'))
        {
            return;
        }

        $columns = [
            'description' => ['type' => 'varchar', 'length' => 500, 'default' => ''],
            'color' => ['type' => 'varchar', 'length' => 7, 'default' => '#5B8CFF'],
            'banner_url' => ['type' => 'varchar', 'length' => 500, 'default' => '']
        ];

        foreach ($columns as $name => $column)
        {
            if (!$sm->columnExists('xf_zentrix_rank', $name))
            {
                $sm->alterTable('xf_zentrix_rank', function (Alter $table) use ($name, $column)
                {
                    $table->addColumn($name, $column['type'], $column['length'])
                        ->setDefault($column['default']);
                });
            }
        }
    }

    protected function createRankLogTable()
    {
        $sm = $this->schemaManager();
        if ($sm->tableExists('xf_zentrix_rank_log'))
        {
            return;
        }

        $sm->createTable('xf_zentrix_rank_log', function (Create $table)
        {
            $table->addColumn('log_id', 'int')->unsigned()->autoIncrement();
            $table->addColumn('target_user_id', 'int')->unsigned()->setDefault(0);
            $table->addColumn('rank_id', 'int')->unsigned()->setDefault(0);
            $table->addColumn('rank_title', 'varchar', 100)->setDefault('');
            $table->addColumn('rank_code', 'varchar', 50)->setDefault('');
            $table->addColumn('action', 'varchar', 30);
            $table->addColumn('performed_by', 'int')->unsigned()->setDefault(0);
            $table->addColumn('log_date', 'int')->unsigned()->setDefault(0);
            $table->addColumn('reason', 'varchar', 255)->setDefault('');
            $table->addPrimaryKey('log_id');
            $table->addKey(['target_user_id', 'log_date']);
            $table->addKey(['rank_id', 'log_date']);
        });
    }

    public function uninstall(array $stepParams = [])
    {
        $sm = $this->schemaManager();
        $sm->dropTable('xf_zentrix_rank_log');
        $sm->dropTable('xf_zentrix_rank_user');
        $sm->dropTable('xf_zentrix_rank');
    }
}
