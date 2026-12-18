<?php

namespace ZENTRIX\GlobalRanks\Entity;

use XF\Mvc\Entity\Structure;

class Rank extends \XF\Mvc\Entity\Entity
{
    public static function getStructure(Structure $structure)
    {
        $structure->table = 'xf_zentrix_rank';
        $structure->shortName = 'ZENTRIX\GlobalRanks:Rank';
        $structure->primaryKey = 'rank_id';

        $structure->columns = [
            'rank_id' => ['type' => self::UINT, 'autoIncrement' => true],
            'title' => ['type' => self::STR, 'maxLength' => 100],
            'rank_code' => ['type' => self::STR, 'maxLength' => 50],
            'department' => ['type' => self::STR, 'default' => '', 'maxLength' => 50],
            'display_order' => ['type' => self::UINT, 'default' => 0],
            'css_class' => ['type' => self::STR, 'default' => '', 'maxLength' => 75],
            'description' => ['type' => self::STR, 'default' => '', 'maxLength' => 500],
            'color' => ['type' => self::STR, 'default' => '#5B8CFF', 'maxLength' => 7],
            'banner_url' => ['type' => self::STR, 'default' => '', 'maxLength' => 500],
            'is_active' => ['type' => self::BOOL, 'default' => true],
            'created_date' => ['type' => self::UINT, 'default' => 0]
        ];

        $structure->getters = [];
        $structure->relations = [];

        return $structure;
    }
}
