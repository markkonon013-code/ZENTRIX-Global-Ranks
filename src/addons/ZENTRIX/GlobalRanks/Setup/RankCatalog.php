<?php

namespace ZENTRIX\GlobalRanks\Setup;

class RankCatalog
{
    public static function seed($sm)
    {
        if (!$sm->tableExists('xf_zentrix_rank'))
        {
            return;
        }

        $db = \XF::db();

        // Add only missing built-in ranks. Existing/customized ranks are never overwritten.
        $departments = [
            'leadership' => ['Руководитель', 'Заместитель руководителя', 'Директор направления', 'Куратор отдела', 'Старший координатор', 'Координатор', 'Советник', 'Стажёр руководства'],
            'moderation' => ['Главный модератор', 'Заместитель главного модератора', 'Старший модератор', 'Модератор', 'Младший модератор', 'Специалист по жалобам', 'Контент-модератор', 'Стажёр модерации'],
            'support' => ['Руководитель поддержки', 'Старший специалист поддержки', 'Специалист поддержки III', 'Специалист поддержки II', 'Специалист поддержки I', 'Консультант', 'Оператор обращений', 'Стажёр поддержки'],
            'tech' => ['Технический директор', 'Архитектор системы', 'Ведущий разработчик', 'Разработчик', 'Инженер инфраструктуры', 'Инженер тестирования', 'Технический специалист', 'Стажёр разработки'],
            'community' => ['Директор сообщества', 'Менеджер сообщества', 'Старший куратор', 'Куратор сообщества', 'Организатор мероприятий', 'Редактор сообщества', 'Амбассадор', 'Участник команды'],
            'chat_control' => ['Руководитель контроля чатов', 'Старший инспектор чатов', 'Инспектор чатов', 'Специалист антиспама', 'Специалист по рейдам', 'Оператор фильтрации', 'Помощник контроля', 'Стажёр контроля'],
            'special' => ['Почётный участник', 'Легенда сообщества', 'Ветеран команды', 'Партнёр проекта', 'Представитель проекта', 'Эксперт ZENTRIX', 'Специальный консультант', 'Особый статус']
        ];

        $colors = ['#8B5CF6', '#7C3AED', '#6366F1', '#3B82F6', '#0EA5E9', '#14B8A6', '#64748B', '#94A3B8'];
        $order = 560;
        foreach ($departments as $department => $titles)
        {
            foreach ($titles as $index => $title)
            {
                $code = strtoupper($department) . '_' . str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT);

                $existingRankId = $db->fetchOne(
                    'SELECT rank_id FROM xf_zentrix_rank WHERE rank_code = ?',
                    $code
                );
                if ($existingRankId)
                {
                    continue;
                }

                $db->insert('xf_zentrix_rank', [
                    'title' => $title,
                    'rank_code' => $code,
                    'department' => $department,
                    'display_order' => $order--,
                    'css_class' => 'zentrix-rank-' . $department,
                    'description' => 'Стандартный ранг подразделения ' . $department . '.',
                    'color' => $colors[$index],
                    'banner_url' => '',
                    'is_active' => 1,
                    'created_date' => \XF::$time
                ]);
            }
        }
    }
}
