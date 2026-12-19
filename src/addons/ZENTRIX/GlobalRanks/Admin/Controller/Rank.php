<?php

namespace ZENTRIX\GlobalRanks\Admin\Controller;

use XF\Admin\Controller\AbstractController;
use XF\Mvc\ParameterBag;
use ZENTRIX\GlobalRanks\Entity\Rank as RankEntity;

class Rank extends AbstractController
{
    protected function preDispatchController($action, ParameterBag $params)
    {
        $this->assertAdminPermission('zentrixGlobalRanks');
    }

    public function actionIndex()
    {
        $ranks = $this->repository('ZENTRIX\GlobalRanks:Rank')
            ->findRanksForList()
            ->fetch();

        return $this->view('XF:Empty', 'zentrix_globalranks_list', [
            'ranks' => $ranks
        ]);
    }

    public function actionLog()
    {
        $logs = \XF::db()->fetchAll(
            'SELECT * FROM xf_zentrix_rank_log ORDER BY log_date DESC, log_id DESC LIMIT 100'
        );

        return $this->view('XF:Empty', 'zentrix_globalranks_log', ['logs' => $logs]);
    }

    public function actionAssign()
    {
        $rankRepo = $this->repository('ZENTRIX\GlobalRanks:Rank');
        $activeRanks = $rankRepo->findActiveRanksForList()->fetch();
        $allRanks = $rankRepo->findRanksForList()->fetch();

        if ($this->isPost())
        {
            $this->assertPostOnly();
            $rankId = $this->filter('rank_id', 'uint');
            $userId = $this->filter('target_user_id', 'uint');
            $reason = $this->filter('reason', 'str');
            $rank = $rankRepo->findRankById($rankId)->fetchOne();

            if (!$rank)
            {
                return $this->notFound();
            }

            try
            {
                $this->service('ZENTRIX\GlobalRanks:RankManager')->assignRankToUser(
                    $userId,
                    $rank,
                    (int)\XF::visitor()->user_id,
                    $reason
                );
            }
            catch (\InvalidArgumentException $e)
            {
                return $this->error($e->getMessage());
            }

            return $this->redirect($this->buildLink('zentrix-ranks'));
        }

        return $this->view('XF:Empty', 'zentrix_globalranks_assign', [
            'activeRanks' => $activeRanks,
            'allRanks' => $allRanks
        ]);
    }

    public function actionUnassign()
    {
        $this->assertPostOnly();
        $rankId = $this->filter('rank_id', 'uint');
        $userId = $this->filter('target_user_id', 'uint');
        $reason = $this->filter('reason', 'str');
        $rank = $this->repository('ZENTRIX\GlobalRanks:Rank')
            ->findRankById($rankId)
            ->fetchOne();

        if (!$rank)
        {
            return $this->notFound();
        }

        try
        {
            $this->service('ZENTRIX\GlobalRanks:RankManager')->removeRankFromUser(
                $userId,
                $rank,
                (int)\XF::visitor()->user_id,
                $reason
            );
        }
        catch (\InvalidArgumentException $e)
        {
            return $this->error($e->getMessage());
        }

        return $this->redirect($this->buildLink('zentrix-ranks'));
    }

    public function actionAdd()
    {
        if ($this->isPost())
        {
            $this->assertPostOnly();
            $input = $this->filterRankInput(false);

            try
            {
                $this->service('ZENTRIX\GlobalRanks:RankManager')->createRank($input);
            }
            catch (\InvalidArgumentException $e)
            {
                return $this->error($e->getMessage());
            }

            return $this->redirect($this->buildLink('zentrix-ranks'));
        }

        return $this->view('XF:Empty', 'zentrix_globalranks_edit', [
            'rank' => [
                'rank_id' => 0,
                'title' => '',
                'rank_code' => '',
                'department' => '',
                'display_order' => 0,
                'css_class' => '',
                'description' => '',
                'color' => '#5B8CFF',
                'banner_url' => '',
                'is_active' => 1
            ],
            'mode' => 'add'
        ]);
    }

    public function actionEdit()
    {
        $rankId = $this->filter('rank_id', 'uint');
        /** @var RankEntity|null $rank */
        $rank = $this->repository('ZENTRIX\GlobalRanks:Rank')
            ->findRankById($rankId)
            ->fetchOne();

        if (!$rank)
        {
            return $this->notFound();
        }

        if ($this->isPost())
        {
            $this->assertPostOnly();
            $input = $this->filterRankInput(true);

            try
            {
                $this->service('ZENTRIX\GlobalRanks:RankManager')->updateRank($rank, $input);
            }
            catch (\InvalidArgumentException $e)
            {
                return $this->error($e->getMessage());
            }

            return $this->redirect($this->buildLink('zentrix-ranks'));
        }

        return $this->view('XF:Empty', 'zentrix_globalranks_edit', [
            'rank' => $rank,
            'mode' => 'edit'
        ]);
    }

    public function actionDelete()
    {
        $this->assertPostOnly();
        $rankId = $this->filter('rank_id', 'uint');
        $rank = $this->repository('ZENTRIX\GlobalRanks:Rank')
            ->findRankById($rankId)
            ->fetchOne();

        if (!$rank)
        {
            return $this->notFound();
        }

        $this->service('ZENTRIX\GlobalRanks:RankManager')->deleteRank($rank);

        return $this->redirect($this->buildLink('zentrix-ranks'));
    }

    protected function filterRankInput($includeStatus)
    {
        $input = $this->filter([
            'title' => 'str',
            'rank_code' => 'str',
            'department' => 'str',
            'display_order' => 'int',
            'css_class' => 'str',
            'description' => 'str',
            'color' => 'str',
            'banner_url' => 'str'
        ]);

        if ($includeStatus)
        {
            $input['is_active'] = $this->filter('is_active', 'uint');
        }

        return $input;
    }
}
