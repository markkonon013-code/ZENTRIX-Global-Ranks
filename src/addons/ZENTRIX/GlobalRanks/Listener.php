<?php

namespace ZENTRIX\GlobalRanks;

use XF\Mvc\Entity\Entity;
use XF\Mvc\Entity\Manager;
use XF\Mvc\Entity\Structure;

class Listener
{
    public static function userEntityStructure(Manager $em, Structure &$structure)
    {
        $structure->relations['ZentrixRankAssignments'] = [
            'entity' => 'ZENTRIX\GlobalRanks:RankUser',
            'type' => Entity::TO_MANY,
            'conditions' => 'user_id',
            'order' => 'assigned_date'
        ];
    }
}
