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

    public function assignRankToUser($userId, Rank $rank, $performedBy, $reason = '')
    {
        $userId = (int)$userId;
        $performedBy = (int)$performedBy;
        $reason = trim((string)$reason);

        if ($userId <= 0 || !\XF::em()->find('XF:User', $userId))
        {
            throw new \InvalidArgumentException('Пользователь не найден.');
        }
        if (!$rank->is_active)
        {
            throw new \InvalidArgumentException('Нельзя назначить отключённый ранг.');
        }
        if (mb_strlen($reason, 'UTF-8') > 255)
        {
            throw new \InvalidArgumentException('Причина не должна превышать 255 символов.');
        }

        $db = \XF::db();
        $exists = $db->fetchOne(
            'SELECT user_id FROM xf_zentrix_rank_user WHERE user_id = ? AND rank_id = ?',
            [$userId, $rank->rank_id]
        );
        if ($exists)
        {
            throw new \InvalidArgumentException('Этот ранг уже назначен пользователю.');
        }

        $db->beginTransaction();
        try
        {
            $db->insert('xf_zentrix_rank_user', [
                'user_id' => $userId,
                'rank_id' => $rank->rank_id,
                'assigned_by' => $performedBy,
                'assigned_date' => \XF::$time
            ]);
            $this->writeLog($userId, $rank, 'assign', $performedBy, $reason);
            $db->commit();
        }
        catch (\Throwable $e)
        {
            $db->rollback();
            throw $e;
        }
    }

    public function removeRankFromUser($userId, Rank $rank, $performedBy, $reason = '')
    {
        $userId = (int)$userId;
        $performedBy = (int)$performedBy;
        $reason = trim((string)$reason);

        if ($userId <= 0 || mb_strlen($reason, 'UTF-8') > 255)
        {
            throw new \InvalidArgumentException('Проверьте ID пользователя и длину причины (до 255 символов).');
        }

        $db = \XF::db();
        $exists = $db->fetchOne(
            'SELECT user_id FROM xf_zentrix_rank_user WHERE user_id = ? AND rank_id = ?',
            [$userId, $rank->rank_id]
        );
        if (!$exists)
        {
            throw new \InvalidArgumentException('У пользователя нет этого ранга.');
        }

        $db->beginTransaction();
        try
        {
            $db->delete('xf_zentrix_rank_user', 'user_id = ? AND rank_id = ?', [$userId, $rank->rank_id]);
            $this->writeLog($userId, $rank, 'remove', $performedBy, $reason);
            $db->commit();
        }
        catch (\Throwable $e)
        {
            $db->rollback();
            throw $e;
        }
    }

    public function deleteRank(Rank $rank)
    {
        $db = \XF::db();
        $db->beginTransaction();
        try
        {
            $assignedUsers = $db->fetchAll(
                'SELECT user_id FROM xf_zentrix_rank_user WHERE rank_id = ?',
                $rank->rank_id
            );
            foreach ($assignedUsers as $assignment)
            {
                $this->writeLog(
                    (int)$assignment['user_id'],
                    $rank,
                    'rank_deleted',
                    (int)\XF::visitor()->user_id,
                    'Ранг удалён из ACP'
                );
            }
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

    protected function writeLog($userId, Rank $rank, $action, $performedBy, $reason)
    {
        \XF::db()->insert('xf_zentrix_rank_log', [
            'target_user_id' => (int)$userId,
            'rank_id' => (int)$rank->rank_id,
            'rank_title' => (string)$rank->title,
            'rank_code' => (string)$rank->rank_code,
            'action' => $action,
            'performed_by' => (int)$performedBy,
            'log_date' => \XF::$time,
            'reason' => $reason
        ]);
    }

    protected function normalizeInput(array $input, $includeStatus = false)
    {
        $title = trim((string)($input['title'] ?? ''));
        $rankCode = strtoupper(trim((string)($input['rank_code'] ?? '')));
        $department = trim((string)($input['department'] ?? ''));
        $cssClass = trim((string)($input['css_class'] ?? ''));
        $description = trim((string)($input['description'] ?? ''));
        $color = strtoupper(trim((string)($input['color'] ?? '#5B8CFF')));
        $bannerUrl = trim((string)($input['banner_url'] ?? ''));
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
        if (mb_strlen($description, 'UTF-8') > 500)
        {
            throw new \InvalidArgumentException('Описание не должно превышать 500 символов.');
        }
        if (!preg_match('/^#[0-9A-F]{6}$/', $color))
        {
            throw new \InvalidArgumentException('Цвет должен быть указан в HEX-формате, например #5B8CFF.');
        }
        if ($bannerUrl !== '')
        {
            $scheme = parse_url($bannerUrl, PHP_URL_SCHEME);
            if (!filter_var($bannerUrl, FILTER_VALIDATE_URL) || strtolower((string)$scheme) !== 'https')
            {
                throw new \InvalidArgumentException('Ссылка на баннер должна быть корректным HTTPS URL.');
            }
            if (mb_strlen($bannerUrl, 'UTF-8') > 500)
            {
                throw new \InvalidArgumentException('Ссылка на баннер не должна превышать 500 символов.');
            }
        }

        $data = [
            'title' => $title,
            'rank_code' => $rankCode,
            'department' => $department,
            'display_order' => $displayOrder,
            'css_class' => $cssClass,
            'description' => $description,
            'color' => $color,
            'banner_url' => $bannerUrl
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
