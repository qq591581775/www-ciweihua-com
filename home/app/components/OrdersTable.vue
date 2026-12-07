<script setup lang="ts">
import type { OrderItem } from '~/composables/useExchangeApi'
import { fmtPrice } from '~/utils/format'

const props = defineProps<{ orders: OrderItem[]; cancellable?: boolean }>()
const emit = defineEmits<{ cancel: [id: number] }>()

const STATUS_LABEL: Record<string, string> = {
  open: '挂单中',
  partial: '部分成交',
  filled: '已成交',
  canceled: '已撤单',
}

const sideLabel = (side: string) => (side === 'buy' ? '买入' : '卖出')
</script>

<template>
  <div class="data-table">
    <div class="data-head">
      <span>时间</span>
      <span>品种</span>
      <span>方向</span>
      <span class="num">委托价</span>
      <span class="num">数量</span>
      <span class="num">已成交</span>
      <span class="num wide-only">成交均价</span>
      <span class="num">状态</span>
      <span v-if="props.cancellable" class="num action-col">操作</span>
    </div>

    <div v-for="item in orders" :key="item.id" class="data-row">
      <span class="muted small">{{ item.time }}</span>
      <span>{{ item.symbol }}</span>
      <span :class="item.side === 'buy' ? 'up' : 'down'">{{ sideLabel(item.side) }}</span>
      <span class="num">{{ item.type === 'market' ? '市价' : fmtPrice(item.price) }}</span>
      <span class="num">{{ item.qty }}</span>
      <span class="num">{{ item.filledQty }}</span>
      <span class="num wide-only">{{ item.avgPrice ? fmtPrice(item.avgPrice) : '—' }}</span>
      <span class="num">
        <span class="status" :class="item.status">{{
          STATUS_LABEL[item.status] ?? item.status
        }}</span>
      </span>
      <span v-if="props.cancellable" class="num action-col">
        <button
          v-if="item.status === 'open' || item.status === 'partial'"
          type="button"
          class="link-btn"
          @click="emit('cancel', item.id)"
        >
          撤单
        </button>
        <span v-else class="muted">—</span>
      </span>
    </div>

    <p v-if="!orders.length" class="empty-row">暂无委托记录。</p>
  </div>
</template>
