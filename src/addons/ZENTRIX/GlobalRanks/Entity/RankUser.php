<?php

namespace ZENTRIX\GlobalRanks\Entity;

use XF\Mvc\Entity\Structure;

class RankUser extends \XF\Mvc\Entity\Entity
{
    public static function getStructure(Structure $structure)
    {
        $structure->table = 'xf_zentrix_rank_user';
        $structure->shortName = 'ZENTRIX\GlobalRanks:RankUser';
        $structure->primaryKey = ['user_id', 'rank_id'];

        $structure->columns = [
            'user_id' => ['type' => self::UINT, 'required' => true],
            'rank_id' => ['type' => self::UINT, 'required' => true],
            'assigned_by' => ['type' => self::UINT, 'default' => 0],
            'assigned_date' => ['type' => self::UINT, 'default' => 0]
        ];

        $structure->getters = [];
        $structure->relations = [
            'Rank' => [
                'entity' => 'ZENTRIX\GlobalRanks:Rank',
                'type' => self::TO_ONE,
                'conditions' => 'rank_id',
                'primary' => true
            ]
        ];

        return $structure;
    }
}
