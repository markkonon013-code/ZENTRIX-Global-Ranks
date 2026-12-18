<?php

namespace ZENTRIX\GlobalRanks;

use XF\AddOn\AbstractSetup;
use XF\Db\Schema\Create;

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
            $table->addColumn('is_active', 'tinyint')->unsigned()->setDefault(1);
            $table->addColumn('created_date', 'int')->unsigned()->setDefault(0);
            $table->addPrimaryKey('rank_id');
            $table->addKey('rank_code', 'rank_code', true);
            $table->addKey('display_order', 'display_order');
        });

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

    public function upgrade(array $stepParams = [])
    {
        // Future schema upgrades are handled here.
    }

    public function uninstall(array $stepParams = [])
    {
        $sm = $this->schemaManager();
        $sm->dropTable('xf_zentrix_rank_user');
        $sm->dropTable('xf_zentrix_rank');
    }
}