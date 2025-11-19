<?php
// +----------------------------------------------------------------------
// | CRMEB [ CRMEB赋能开发者，助力企业发展 ]
// +----------------------------------------------------------------------
// | Copyright (c) 2016～2023 https://www.crmeb.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed CRMEB并不是自由软件，未经许可不能去掉CRMEB相关版权
// +----------------------------------------------------------------------
// | Author: CRMEB Team <admin@crmeb.com>
// +----------------------------------------------------------------------

namespace app\admin\model\wechat;

use app\admin\model\wechat\StoreService as ServiceModel;
use app\wap\model\user\User;
use traits\ModelTrait;
use basic\ModelBasic;

/**
 * 客服管理 model
 * Class StoreServiceLog
 * @package app\admin\model\wechat
 */
class StoreServiceLog extends ModelBasic
{
    use ModelTrait;

    /**
     * @param int $uid
     * @param int $to_uid
     * @param int $mer_id
     * @return StoreServiceLog
     */
    public static function setWhere(int $uid, int $to_uid, int $mer_id)
    {
        $model = new self;
//        $where = "mer_id = " . $mer_id . " AND ((uid = " . $uid . " AND to_uid = " . $to_uid . ") OR (uid = " . $to_uid . " AND to_uid = " . $uid . "))";
        $where = function ($query) use ($mer_id, $uid, $to_uid) {
            $query->where('mer_id', $mer_id)
                ->where(function ($subQuery) use ($uid, $to_uid) {
                    $subQuery->where([
                        'uid' => $uid,
                        'to_uid' => $to_uid,
                    ])->whereOr([
                        'uid' => $to_uid,
                        'to_uid' => $uid
                    ]);
                });
        };
        $model = $model->where($where)->order("add_time desc");
        return $model;
    }

    /**
     * 显示资源列表
     * @param int $uid
     * @param int $to_uid
     * @param int $mer_id
     * @param int $page
     * @param int $limit
     * @return array
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function getChatList(int $uid, int $to_uid, int $mer_id, int $page, int $limit)
    {
        $data = self::setWhere($uid, $to_uid, $mer_id)->page($page, $limit)->select();
        $data = count($data) > 0 ? $data->toArray() : [];
        foreach ($data as $key => &$item) {
            $user = StoreService::field("nickname,avatar")->where('mer_id', $mer_id)->where(array("uid" => $item["uid"]))->find();
            if (!$user) $user = User::field("nickname,avatar")->where(array("uid" => $item["uid"]))->find();
            $item["nickname"] = $user["nickname"];
            $item["avatar"] = $user["avatar"];
            $item["add_time"] = date('Y-m-d H:i:s', $item["add_time"]);
        }
        $count = self::setWhere($uid, $to_uid, $mer_id)->count();
        return compact('data', 'count');
    }
}
