<?php

namespace ZENTRIX\GlobalRanks\Service;

use ZENTRIX\GlobalRanks\Entity\Rank;

class RankManager extends \XF\Service\AbstractService
{
    public function createRank(array $input)
    {
        $data = $this->normalizeInput($input);
        $this->assertUniqueCode($data['rank_code']);

        /** @var Rank $rank */
        $rank = \XF::em()->create('ZENTRIX\GlobalRanks:Rank');
        $rank->bulkSet($data);
        $rank->created_date = \XF::$time;
        $rank->save();

        return $rank;
    }

    public function updateRank(Rank $rank, array $input)
    {
        $data = $this->normalizeInput($input, true);
        $this->assertUniqueCode($data['rank_code'], $rank->rank_id);

        $rank->bulkSet($data);
        $rank->save();

        return $rank;
    }

    public function deleteRank(Rank $rank)
    {
        $db = \XF::db();
        $db->beginTransaction();

        try
        {
            $db->delete('xf_zentrix_rank_user', 'rank_id = ?', $rank->rank_id);
            $rank->delete();
            $db->commit();
        }
        catch (\Throwable $e)
        {
            $db->rollback();
            throw $e;
        }
    }

    protected function normalizeInput(array $input, $includeStatus = false)
    {
        $title = trim((string)($input['title'] ?? ''));
        $rankCode = strtoupper(trim((string)($input['rank_code'] ?? '')));
        $department = trim((string)($input['department'] ?? ''));
        $cssClass = trim((string)($input['css_class'] ?? ''));
        $displayOrder = (int)($input['display_order'] ?? 0);

        if ($title === '' || mb_strlen($title, 'UTF-8') > 100)
        {
            throw new \InvalidArgumentException('Название ранга обязательно и не должно превышать 100 символов.');
        }

        if (!preg_match('/^[A-Z0-9_-]{2,50}$/', $rankCode))
        {
            throw new \InvalidArgumentException('Код ранга должен содержать 2–50 символов: латиницу, цифры, дефис или подчёркивание.');
        }

        if (mb_strlen($department, 'UTF-8') > 50)
        {
            throw new \InvalidArgumentException('Название подразделения не должно превышать 50 символов.');
        }

        if ($cssClass !== '' && !preg_match('/^[a-zA-Z0-9_-]{1,75}$/', $cssClass))
        {
            throw new \InvalidArgumentException('CSS-класс может содержать только латиницу, цифры, дефис и подчёркивание (до 75 символов).');
        }

        if ($displayOrder < 0)
        {
            throw new \InvalidArgumentException('Приоритет не может быть отрицательным.');
        }

        $data = [
            'title' => $title,
            'rank_code' => $rankCode,
            'department' => $department,
            'display_order' => $displayOrder,
            'css_class' => $cssClass
        ];

        if ($includeStatus)
        {
            $data['is_active'] = !empty($input['is_active']) ? 1 : 0;
        }

        return $data;
    }

    protected function assertUniqueCode($rankCode, $ignoreRankId = 0)
    {
        $existing = \XF::repository('ZENTRIX\GlobalRanks:Rank')
            ->findRankByCode($rankCode)
            ->fetchOne();

        if ($existing && (int)$existing->rank_id !== (int)$ignoreRankId)
        {
            throw new \InvalidArgumentException('Ранг с таким кодом уже существует.');
        }
    }
}
