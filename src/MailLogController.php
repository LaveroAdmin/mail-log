<?php

namespace LaveroAdmin\Admin\MailLog;

use LaveroAdmin\Admin\Controllers\AdminController;
use LaveroAdmin\Admin\Grid;
use LaveroAdmin\Admin\Show;

class MailLogController extends AdminController
{
    protected function title()
    {
        return trans('lavero-admin-mail-log::mail-log.title');
    }

    protected function grid(): Grid
    {
        $grid = new Grid(new MailLogModel());
        $grid->model()->orderBy('id', 'desc');
        $grid->disableCreateButton();
        $grid->actions(fn ($a) => $a->disableEdit());

        $grid->column('id', __('admin.id'))->sortable();
        $grid->column('to', trans('lavero-admin-mail-log::mail-log.to'));
        $grid->column('subject', trans('lavero-admin-mail-log::mail-log.subject'));
        $grid->column('status', 'Status')->label(['sent' => 'success', 'failed' => 'danger']);
        $grid->column('created_at', trans('admin.created_at'))->sortable();

        $grid->filter(function (Grid\Filter $filter) {
            $filter->disableIdFilter();
            $filter->like('to', trans('lavero-admin-mail-log::mail-log.to'));
            $filter->like('subject', trans('lavero-admin-mail-log::mail-log.subject'));
        });

        return $grid;
    }

    protected function detail($id): Show
    {
        $show = new Show(MailLogModel::findOrFail($id));
        $show->field('id', __('admin.id'));
        $show->field('to', trans('lavero-admin-mail-log::mail-log.to'));
        $show->field('from', trans('lavero-admin-mail-log::mail-log.from'));
        $show->field('subject', trans('lavero-admin-mail-log::mail-log.subject'));
        $show->field('status');
        $show->field('created_at');
        $show->field('body', trans('lavero-admin-mail-log::mail-log.body'))->unescape()->as(function ($body) {
            $safeSrcdoc = e((string) $body);

            return '<iframe sandbox="" srcdoc="' . $safeSrcdoc . '" style="width:100%;min-height:480px;border:1px solid #dee2e6;border-radius:6px;background:#fff;" referrerpolicy="no-referrer"></iframe>';
        });

        return $show;
    }
}
