<?php

declare(strict_types=1);

namespace app\common\enum\user;

use app\common\enum\EnumTrait;

/**
 * 民族（user_identity.nation）
 *
 * 取值即证件上的中文族名，case 名沿用 GB/T 3304 的字母代码。
 * 民族不编码在身份证号里（GB 11643 只有地址码 / 出生日期码 / 顺序码 / 校验码），
 * 所以这一栏只能照证件正面录入，后台审核弹窗里也是从本枚举下发的 56 项里选。
 */
enum UserNationEnum: string
{
    use EnumTrait;

    case HA = '汉族';
    case MG = '蒙古族';
    case HU = '回族';
    case ZA = '藏族';
    case UG = '维吾尔族';
    case MH = '苗族';
    case YI = '彝族';
    case ZH = '壮族';
    case BY = '布依族';
    case CS = '朝鲜族';
    case MA = '满族';
    case DO = '侗族';
    case YA = '瑶族';
    case BA = '白族';
    case TJ = '土家族';
    case HN = '哈尼族';
    case KZ = '哈萨克族';
    case DA = '傣族';
    case LI = '黎族';
    case LS = '傈僳族';
    case VA = '佤族';
    case SH = '畲族';
    case GS = '高山族';
    case LH = '拉祜族';
    case SU = '水族';
    case DX = '东乡族';
    case NX = '纳西族';
    case JP = '景颇族';
    case KG = '柯尔克孜族';
    case TU = '土族';
    case DU = '达斡尔族';
    case ML = '仫佬族';
    case QI = '羌族';
    case BL = '布朗族';
    case SL = '撒拉族';
    case MN = '毛南族';
    case GL = '仡佬族';
    case XB = '锡伯族';
    case AC = '阿昌族';
    case PM = '普米族';
    case TA = '塔吉克族';
    case NU = '怒族';
    case UZ = '乌孜别克族';
    case RS = '俄罗斯族';
    case EW = '鄂温克族';
    case DE = '德昂族';
    case BN = '保安族';
    case YG = '裕固族';
    case GI = '京族';
    case TT = '塔塔尔族';
    case DR = '独龙族';
    case OR = '鄂伦春族';
    case HZ = '赫哲族';
    case MB = '门巴族';
    case LB = '珞巴族';
    case JN = '基诺族';

    /**
     * 族名描述（取值本身就是族名）
     *
     * @return string
     */
    public function desc(): string
    {
        return $this->value;
    }

    /**
     * 选项（[{value,label}]），与 status/sex 的 options 接口同形状
     *
     * @return array
     */
    public static function nameOptions(): array
    {
        return array_map(fn (self $case) => [
            'value' => $case->value,
            'label' => $case->desc(),
        ], self::cases());
    }
}
