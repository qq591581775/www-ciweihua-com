<template>
    <el-dialog v-model="visible" title="实名认证审核" width="760px" destroy-on-close>
        <div v-loading="loading">
            <el-form label-width="100px">
                <el-form-item label="用户">{{ rec.username || '-' }}</el-form-item>
                <el-form-item label="真实姓名">{{ rec.name || '-' }}</el-form-item>
                <el-form-item label="证件号">{{ rec.id_card || '-' }}</el-form-item>
                <el-form-item label="证件照片">
                    <div class="flex gap-4 flex-wrap">
                        <div v-for="item in imageSlots" :key="item.label" class="text-center">
                            <el-image
                                v-if="item.url"
                                :src="item.url"
                                :preview-src-list="previewList"
                                :initial-index="previewIndex(item.url)"
                                fit="cover"
                                class="w-[150px] h-[96px] rounded border"
                            />
                            <div
                                v-else
                                class="w-[150px] h-[96px] rounded border flex items-center justify-center text-tx-secondary"
                            >
                                暂无
                            </div>
                            <div class="mt-1 text-xs text-tx-secondary">{{ item.label }}</div>
                        </div>
                    </div>
                </el-form-item>

                <el-form-item v-for="field in FILL_FIELDS" :key="field.key" :label="field.label">
                    <el-select
                        v-if="field.type === 'select'"
                        v-model="fills[field.key]"
                        class="identity-audit-control"
                        :filterable="field.key === 'nation'"
                        :clearable="field.key === 'nation'"
                        :loading="optionsLoading"
                        :placeholder="'选择' + field.label"
                    >
                        <el-option
                            v-for="item in selectOptions(field.key)"
                            :key="item.value"
                            :label="item.label"
                            :value="item.value"
                        />
                    </el-select>
                    <el-date-picker
                        v-else-if="field.type === 'date'"
                        v-model="fills[field.key]"
                        type="date"
                        value-format="YYYY-MM-DD"
                        class="identity-audit-control"
                        placeholder="选择生日"
                    />
                    <el-input
                        v-else
                        v-model="fills[field.key]"
                        :placeholder="'请输入' + field.label"
                        :maxlength="field.maxlength"
                        class="identity-audit-control"
                    />
                </el-form-item>

                <el-form-item label="证件省市区">
                    <el-cascader
                        v-model="regionPath"
                        :options="regionOptions"
                        :props="regionProps"
                        class="identity-audit-control"
                        placeholder="选择省 / 市 / 区县"
                        clearable
                        filterable
                    />
                </el-form-item>

                <el-form-item label="有效期限">
                    <el-date-picker
                        v-if="!periodLongterm"
                        v-model="periodRange"
                        type="daterange"
                        value-format="YYYY-MM-DD"
                        range-separator="至"
                        start-placeholder="起始日期"
                        end-placeholder="结束日期"
                        class="identity-audit-control"
                    />
                    <el-date-picker
                        v-else
                        v-model="periodStart"
                        type="date"
                        value-format="YYYY-MM-DD"
                        placeholder="起始日期"
                        class="identity-audit-control"
                    />
                    <el-checkbox v-model="periodLongterm" class="identity-audit-longterm">长期</el-checkbox>
                </el-form-item>

                <el-form-item label="审核结果">
                    <!-- 可判的结果只有「已认证 / 已驳回」两档，来自后端 UserIdentityStatusEnum；「待审核」不在此列 -->
                    <el-radio-group v-model="audit.status">
                        <el-radio v-for="item in verdictOptions" :key="item.value" :value="item.value">
                            {{ item.label }}
                        </el-radio>
                    </el-radio-group>
                </el-form-item>
                <el-form-item v-if="audit.status === REJECTED" label="驳回原因" required>
                    <el-input
                        v-model="audit.reject_reason"
                        type="textarea"
                        :rows="3"
                        :maxlength="255"
                        class="identity-audit-control"
                        placeholder="请填写驳回原因"
                    />
                </el-form-item>
            </el-form>
        </div>
        <template #footer>
            <el-button @click="visible = false">取消</el-button>
            <el-button type="primary" :loading="submitting" @click="submit">确定</el-button>
        </template>
    </el-dialog>
</template>
<script lang="ts" setup name="userIdentityAudit">
import {
    apiUserIdentityAudit,
    apiUserIdentityDetail,
    apiUserIdentityOptions,
    apiUserIdentityRegions
} from '@/api/user/identity'
import feedback from '@/utils/feedback'

// 驳回档位的取值与后端 UserIdentityStatusEnum::REJECTED 一致；只用来判断驳回原因要不要必填
const REJECTED = 2

// 弹窗里可编辑的栏位：默认值取详情返回的识别结果（性别/生日由证件号推导，识别不出即为空）
type FillField = { key: string; label: string; type: 'select' | 'date' | 'input'; maxlength?: number }
const FILL_FIELDS: FillField[] = [
    { key: 'sex', label: '性别', type: 'select' },
    { key: 'birthday', label: '生日', type: 'date' },
    { key: 'nation', label: '民族', type: 'select' },
    { key: 'address', label: '证件住址', type: 'input', maxlength: 255 },
    { key: 'issue_authority', label: '签发机关', type: 'input', maxlength: 64 }
]

// 区划字典是全国三级树，第一次打开弹窗取一次就复用（与后端证件号识别同一份数据）
let regionCache: any[] = []

// 三级联动控件一次写这三列，提交时逐列跟识别结果比对
const REGION_KEYS = ['province', 'city', 'district'] as const

const props = defineProps<{ show: boolean; id: number }>()
const emit = defineEmits(['update:show', 'success'])

const visible = computed({
    get: () => props.show,
    set: (val: boolean) => emit('update:show', val)
})

const loading = ref(false)
const submitting = ref(false)
const optionsLoading = ref(false)
const sexOptions = ref<any[]>([])
const nationOptions = ref<any[]>([])
const statusOptions = ref<any[]>([])
const regionOptions = ref<any[]>([])
const rec = reactive<Record<string, any>>({})
const fills = reactive<Record<string, any>>({})
// 打开弹窗时的识别结果，提交时用它判断哪几栏真的被改过；regionUnmapped/periodUnmapped 是「库里的值对不上控件」时不动手的安全位
const defaults = reactive<Record<string, any>>({ regionUnmapped: false, periodUnmapped: false })
const regionPath = ref<string[]>([])
const periodRange = ref<[string, string] | null>(null)
const periodStart = ref<string | null>(null)
const periodLongterm = ref(false)
const audit = reactive({ status: 1, reject_reason: '' })

// 节点 kind：prov 一级、city 二级、dist 三级。「省直辖县级行政区划」这类占位市的区县直接挂在省下（kind 仍是 dist，路径只有两级）
const regionProps = {
    checkStrictly: true,
    expandTrigger: 'hover',
    value: 'value',
    label: 'label',
    children: 'children'
} as const

// 可判的只有「已认证 / 已驳回」：待审核是提交后的初始态，不是审核员能判出来的结果
const verdictOptions = computed(() => statusOptions.value.filter((item) => 0 !== item.value))

const imageSlots = computed(() => [
    { label: '人脸照片', url: rec.face_image_desc || rec.face_image || '' },
    { label: '身份证正面', url: rec.front_image_desc || rec.front_image || '' },
    { label: '身份证反面', url: rec.back_image_desc || rec.back_image || '' }
])
const previewList = computed(() => imageSlots.value.map((item) => item.url).filter(Boolean))
const previewIndex = (url: string) => previewList.value.indexOf(url)

// 三个下拉的字典都来自后端枚举（user.identity/options），不在前端写死
const selectOptions = (key: string) => ('sex' === key ? sexOptions.value : nationOptions.value)

const getOptions = async () => {
    if (sexOptions.value.length && nationOptions.value.length && statusOptions.value.length) return
    optionsLoading.value = true
    try {
        const options = await apiUserIdentityOptions()
        sexOptions.value = options?.sex || []
        nationOptions.value = options?.nation || []
        statusOptions.value = options?.status || []
    } finally {
        optionsLoading.value = false
    }
}

const getRegions = async () => {
    if (!regionCache.length) {
        const res = await apiUserIdentityRegions()
        regionCache = res?.list || []
    }
    regionOptions.value = regionCache
}
// 性别是非空列（0 未知 / 1 男 / 2 女）；生日是日期列，没识别出来给 null，否则 el-date-picker 会去解析空串
const seed = (key: string) => {
    const raw = rec[key] ?? ''
    if ('sex' === key) return Number(raw || 0)
    if ('birthday' === key) return '' === String(raw).trim() ? null : String(raw)
    return String(raw)
}

const findRegionNode = (path: string[]) => {
    let nodes = regionOptions.value
    let node: any = null
    for (const name of path) {
        node = nodes.find((item: any) => item.value === name)
        if (!node) return null
        nodes = node.children || []
    }
    return node
}

// 级联路径 -> 省/市/区县三列；占位市那种两级路径是「市留空、区县照填」，跟后端证件号识别同口径
const deriveRegion = (path: string[]) => {
    const result = { province: '', city: '', district: '' }
    if (!path.length) return result
    result.province = path[0]
    const node = findRegionNode(path)
    if ('city' === node?.kind) {
        result.city = node.value
    } else if ('dist' === node?.kind) {
        if (path.length >= 3) result.city = path[1]
        result.district = node.value
    }
    return result
}

// 三列 -> 级联路径；库里存的地名在现行字典里查不到（老区划）时返回 null，这时不猜、这三栏也不提交
const resolveRegionPath = (province: string, city: string, district: string): string[] | null => {
    if (!province) return []
    const provNode: any = regionOptions.value.find((item: any) => item.value === province)
    if (!provNode) return null
    const children: any[] = provNode.children || []
    if (city) {
        const cityNode = children.find((item) => 'city' === item.kind && item.value === city)
        if (!cityNode) return null
        if (!district) return [province, city]
        return (cityNode.children || []).some((item: any) => item.value === district)
            ? [province, city, district]
            : null
    }
    if (district) {
        return children.some((item: any) => 'dist' === item.kind && item.value === district)
            ? [province, district]
            : null
    }
    return [province]
}

// 有效期限照卡面存：2011.05.01-2031.05.01 / 2011.05.01-长期 / 长期；控件用 YYYY-MM-DD，提交前换成点分
const toDots = (iso: string) => iso.replace(/-/g, '.')
const toIso = (dots: string) => dots.replace(/\./g, '-')

const parsePeriod = (raw: string) => {
    periodRange.value = null
    periodStart.value = null
    periodLongterm.value = false
    if (!raw) return
    const matched = /^(\d{4}\.\d{2}\.\d{2})-(\d{4}\.\d{2}\.\d{2}|长期)$/.exec(raw)
    if (matched) {
        if ('长期' === matched[2]) {
            periodLongterm.value = true
            periodStart.value = toIso(matched[1])
        } else {
            periodRange.value = [toIso(matched[1]), toIso(matched[2])]
        }
        return
    }
    if ('长期' === raw) {
        periodLongterm.value = true
    }
}

// 返回 null 表示这一栏还没填完，得拦下来
const buildPeriod = (): string | null => {
    if (periodLongterm.value) {
        return periodStart.value ? `${toDots(periodStart.value)}-长期` : '长期'
    }
    const [start, end] = periodRange.value || []
    if (!start && !end) {
        // 起始日还有值 = 刚从「长期」勾回来又没选区间，按没填完处理，不能当成清空提交
        return periodStart.value ? null : ''
    }
    if (!start || !end) return null
    return `${toDots(start)}-${toDots(end)}`
}

// 区间和「起始+长期」是两个控件，来回切时得把已选的起始日期带过去，否则审核员选过的值被吃掉
watch(periodLongterm, (longterm) => {
    if (longterm) {
        periodStart.value = periodRange.value?.[0] || periodStart.value
        periodRange.value = null
        return
    }
    // 取消「长期」：卡面本来就是整段区间的（多半是误点），直接还原；是「起始-长期」的，留着起始日当没填完的记号
    const matched = /^(\d{4}\.\d{2}\.\d{2})-(\d{4}\.\d{2}\.\d{2})$/.exec(String(defaults.valid_period))
    if (matched) {
        periodRange.value = [toIso(matched[1]), toIso(matched[2])]
        periodStart.value = null
    }
})

const load = async () => {
    loading.value = true
    audit.status = 1
    audit.reject_reason = ''
    try {
        const data = await apiUserIdentityDetail({ id: props.id })
        Object.keys(rec).forEach((key) => delete rec[key])
        Object.assign(rec, data || {})
        // 已认证的记录再开弹窗时，审核结果跟着当前状态走，不是一律给成「通过」
        audit.status = Number(rec.status) === 0 ? 1 : Number(rec.status)
        FILL_FIELDS.forEach((field) => {
            defaults[field.key] = seed(field.key)
            fills[field.key] = defaults[field.key]
        })

        await getRegions()
        defaults.province = String(rec.province ?? '')
        defaults.city = String(rec.city ?? '')
        defaults.district = String(rec.district ?? '')
        const path = resolveRegionPath(defaults.province, defaults.city, defaults.district)
        regionPath.value = path || []
        defaults.regionUnmapped = null === path

        defaults.valid_period = String(rec.valid_period ?? '')
        parsePeriod(defaults.valid_period)
        defaults.periodUnmapped =
            '' !== defaults.valid_period && !periodRange.value && !periodLongterm.value

        getOptions()
    } finally {
        loading.value = false
    }
}

watch(
    () => props.show,
    (val) => {
        if (val) load()
    }
)

const submit = async () => {
    if (audit.status === REJECTED && !audit.reject_reason.trim()) {
        feedback.msgError('请填写驳回原因')
        return
    }
    const period = defaults.periodUnmapped ? defaults.valid_period : buildPeriod()
    if (null === period) {
        feedback.msgError('请选择有效期限的起止日期，或勾选「长期」')
        return
    }

    const payload: Record<string, any> = {
        id: props.id,
        status: audit.status,
        reject_reason: audit.reject_reason
    }
    // 只提交改动过的栏位：没动的键不发给后端，避免把并发补录的值盖掉；清空就是发空串
    FILL_FIELDS.forEach((field) => {
        const value = fills[field.key]
        if (value === defaults[field.key]) return
        payload[field.key] = typeof value === 'number' ? value : String(value ?? '').trim()
    })

    if (!defaults.regionUnmapped) {
        const region = deriveRegion(regionPath.value)
        REGION_KEYS.forEach((key) => {
            if (region[key] !== defaults[key]) payload[key] = region[key]
        })
    }

    if (period !== defaults.valid_period) {
        payload.valid_period = period
    }

    submitting.value = true
    try {
        await apiUserIdentityAudit(payload)
        emit('update:show', false)
        emit('success')
    } finally {
        submitting.value = false
    }
}
</script>
<style scoped>
/* 弹窗里所有控件一律 360px，取的是区间控件自带 350px 的量级：两个日期段加「至」不挤，其它控件跟着一起对齐。
   必须写成 :deep()。日期与三级联动控件把 class 转交给组件内部节点（picker.vue 把 $attrs.class 塞给内层
   el-input，cascader.vue 塞给 el-tooltip 触发器里的 div），那个节点带的是组件自己的 data-v，不带本页的；
   写在普通选择器里会被编译成「.identity-audit-control[data-v-本页]」而匹配不上，生日就退回自带 220px、
   有效期限 350px、省市区直接按内容收缩。:deep() 把 data-v 挪到 .el-form 上，控件本身不再要求带属性。
   另外 .el-form 前缀也不能省：Element Plus 用 .el-date-editor.el-input{width:var(--el-date-editor-width)}
   给日期控件定宽，作用度是 (0,2,0)，与「一个类 + 一个属性」打平，谁生效取决于样式注入顺序；加一层
   .el-form 就是稳定胜出，宽度不再随导入顺序漂。
   另外必须压掉 flex-grow：有效期区间的根节点本身就是个 el-input__wrapper，Element Plus 给它 flex-grow:1，
   在 el-form-item__content 这个 flex 容器里会被拉到撑满剩余宽度（实测 526px），光定 width 拦不住。 */
.el-form :deep(.identity-audit-control) {
    width: 360px;
    flex-grow: 0;
}
.identity-audit-longterm {
    margin-left: 12px;
}
</style>
