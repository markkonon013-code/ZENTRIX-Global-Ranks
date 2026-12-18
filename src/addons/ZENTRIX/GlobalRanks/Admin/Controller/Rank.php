<?php

namespace ZENTRIX\GlobalRanks\Admin\Controller;

use XF\Mvc\ParameterBag;
use XF\Admin\Controller\AbstractController;

class Rank extends AbstractController
{
    public function actionIndex()
    {
        $ranks = \XF::db()->fetchAll("
            SELECT *
            FROM xf_zentrix_rank
            ORDER BY department ASC, display_order DESC, rank_id ASC
        ");

        return $this->view('XF:Empty', 'zentrix_globalranks_list', [
            'ranks' => $ranks
        ]);
    }

    public function actionAdd()
    {
        if ($this->isPost())
        {
            $this->assertPostOnly();
            $input = $this->filter([
                'title' => 'str',
                'rank_code' => 'str',
                'department' => 'str',
                'display_order' => 'uint',
                'css_class' => 'str'
            ]);

            $input = $this->validateRankInput($input);

            \XF::db()->insert('xf_zentrix_rank', [
                'title' => $input['title'],
                'rank_code' => $input['rank_code'],
                'department' => $input['department'],
                'display_order' => $input['display_order'],
                'css_class' => $input['css_class'],
                'is_active' => 1,
                'created_date' => \XF::$time
            ]);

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
                'is_active' => 1
            ],
            'mode' => 'add'
        ]);
    }

    public function actionEdit()
    {
        $rankId = $this->filter('rank_id', 'uint');
        $rank = \XF::db()->fetchRow(
            'SELECT * FROM xf_zentrix_rank WHERE rank_id = ?',
            $rankId
        );

        if (!$rank)
        {
            return $this->notFound();
        }

        if ($this->isPost())
        {
            $this->assertPostOnly();
            $input = $this->filter([
                'title' => 'str',
                'rank_code' => 'str',
                'department' => 'str',
                'display_order' => 'uint',
                'css_class' => 'str',
                'is_active' => 'uint'
            ]);

            $input = $this->validateRankInput($input);

            \XF::db()->update('xf_zentrix_rank', [
                'title' => $input['title'],
                'rank_code' => $input['rank_code'],
                'department' => $input['department'],
                'display_order' => $input['display_order'],
                'css_class' => $input['css_class'],
                'is_active' => $input['is_active'] ? 1 : 0
            ], 'rank_id = ' . \XF::db()->quote($rankId));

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

        \XF::db()->delete('xf_zentrix_rank_user', 'rank_id = ?', $rankId);
        \XF::db()->delete('xf_zentrix_rank', 'rank_id = ?', $rankId);

        return $this->redirect($this->buildLink('zentrix-ranks'));
    }

    protected function validateRankInput(array $input): array
    {
        $input['title'] = trim($input['title']);
        $input['rank_code'] = strtoupper(trim($input['rank_code']));
        $input['department'] = trim($input['department']);
        $input['css_class'] = trim($input['css_class']);

        if ($input['title'] === '')
        {
            throw new \XF\Mvc\Reply\Exception(
                $this->error('Укажи название ранга.')
            );
        }

        if (!preg_match('/^[A-Z0-9_-]{2,50}$/', $input['rank_code']))
        {
            throw new \XF\Mvc\Reply\Exception(
                $this->error('Код: от 2 до 50 символов, только латиница, цифры, дефис и подчёркивание.')
            );
        }

        if (strlen($input['css_class']) > 75)
        {
            throw new \XF\Mvc\Reply\Exception(
                $this->error('CSS-класс не должен превышать 75 символов.')
            );
        }

        return $input;
    }
}
