<?php

namespace ZENTRIX\GlobalRanks\XF\Pub\Controller;

use XF\Mvc\ParameterBag;
use XF\Mvc\Reply\View;

class Thread extends XFCP_Thread
{
    public function actionIndex(ParameterBag $params)
    {
        $reply = parent::actionIndex($params);

        if (!$reply instanceof View)
        {
            return $reply;
        }

        $posts = $reply->getParam('posts');
        if (!$posts)
        {
            return $reply;
        }

        $users = [];
        foreach ($posts AS $post)
        {
            $userId = (int)$post->user_id;
            if ($userId && $post->User)
            {
                $users[$userId] = $post->User;
            }
        }

        if (!$users)
        {
            return $reply;
        }

        $assignments = \XF::finder('ZENTRIX\\GlobalRanks:RankUser')
            ->where('user_id', array_keys($users))
            ->with('Rank')
            ->order('assigned_date', 'ASC')
            ->fetch();

        $assignmentsByUser = [];
        foreach ($assignments AS $assignment)
        {
            $assignmentsByUser[$assignment->user_id][] = $assignment;
        }

        $em = \XF::em();
        foreach ($users AS $userId => $user)
        {
            $user->hydrateRelation(
                'ZentrixRankAssignments',
                $em->getBasicCollection($assignmentsByUser[$userId] ?? [])
            );
        }

        return $reply;
    }
}
