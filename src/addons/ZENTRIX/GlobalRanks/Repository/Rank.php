<?php

namespace ZENTRIX\GlobalRanks\Repository;

use XF\Mvc\Entity\Finder;
use XF\Mvc\Entity\Repository;

class Rank extends Repository
{
    /**
     * @return Finder
     */
    public function findRanksForList()
    {
        return $this->finder('ZENTRIX\GlobalRanks:Rank')
            ->order('department', 'ASC')
            ->order('display_order', 'DESC')
            ->order('rank_id', 'ASC');
    }

    public function findRankById($rankId)
    {
        return $this->finder('ZENTRIX\GlobalRanks:Rank')
            ->where('rank_id', $rankId);
    }

    public function findRankByCode($rankCode)
    {
        return $this->finder('ZENTRIX\GlobalRanks:Rank')
            ->where('rank_code', $rankCode);
    }
}
