<script setup lang="ts">
import { site } from '~/data/site'

const faqs = [
  {
    question: '刺猬花交易所是真实的鲜花交易场所吗？',
    answer:
      '不是。本站是花材行情的模拟交易环境：报价由行情引擎按基准价与波动率生成，委托在系统内撮合，不涉及真实花卉交割与资金结算。',
  },
  {
    question: '行情多久更新一次？',
    answer:
      '价格每 5 秒推进一次，打开页面时会自动补齐间隔内的走势；K 线按 1 分钟、5 分钟、15 分钟、1 小时、1 天五个周期聚合。',
  },
  {
    question: '限价单和市价单有什么区别？',
    answer:
      '限价单按你填的价格挂在盘口，行情触及时成交；市价单立即按当前价成交，适合想马上进出场的情况。',
  },
  {
    question: '手续费怎么算？',
    answer: '按成交金额的 0.1% 收取，买入从可用资金里扣，卖出从成交回款里扣。',
  },
  {
    question: '体验金可以提现吗？',
    answer: '不可以。新账户的 10 万花币只是模拟资金，用于练习下单与验证判断，没有实际价值。',
  },
]

usePageSeo({
  title: `交易规则与说明｜${site.name}`,
  description:
    '刺猬花交易所的交易规则：7×24 小时模拟撮合、限价与市价委托、0.1% 手续费、行情推进机制与风险说明。',
  path: '/about/',
  keywords: ['交易规则', '模拟交易', '撮合规则', '手续费'],
  structuredData: [
    {
      '@type': 'FAQPage',
      mainEntity: faqs.map((item) => ({
        '@type': 'Question',
        name: item.question,
        acceptedAnswer: { '@type': 'Answer', text: item.answer },
      })),
    },
  ],
})
</script>

<template>
  <div class="narrow section container">
    <nav class="crumb" aria-label="面包屑">
      <NuxtLink to="/">行情大厅</NuxtLink>
      <span aria-hidden="true">/</span>
      <span>交易规则</span>
    </nav>

    <h1>交易规则</h1>
    <p class="muted">
      这里写清楚报价怎么来、委托怎么撮合、钱怎么算。看完再下单，比在盘口里试错便宜。
    </p>

    <article class="rule-block">
      <h2>一、交易时间</h2>
      <p>7×24 小时不间断。行情引擎每 5 秒推进一次，无人访问时也由计划任务继续推进，不会停盘。</p>
    </article>

    <article class="rule-block">
      <h2>二、报价机制</h2>
      <p>
        每个品种有一个基准价，价格在基准价的 0.55–2.2 倍区间内做带均值回归的随机游走，
        并根据当日高低点计算涨跌幅。跨日会重置当日统计。
      </p>
    </article>

    <article class="rule-block">
      <h2>三、委托与撮合</h2>
      <ul>
        <li>限价买入：委托价不低于最新价时成交，成交价取对用户更有利的一侧。</li>
        <li>限价卖出：委托价不高于最新价时成交。</li>
        <li>市价委托：立即按当前盘口价格成交。</li>
        <li>挂单在行情每次推进时重新检查，价格触及时自动成交。</li>
      </ul>
    </article>

    <article class="rule-block">
      <h2>四、费用与资金</h2>
      <p>手续费 0.1%，按成交金额收取。买入冻结「价格 × 数量 + 手续费」，撤单后立即解冻。</p>
      <p>新账户自动开立交易账户并赠送 100,000 花币，全部资金变动都会写入资金流水。</p>
    </article>

    <article class="rule-block">
      <h2>五、风险说明</h2>
      <p>
        本站为模拟交易，价格与成交均由系统生成，不构成任何投资建议，也不代表真实花材批发价。
        真实采购请以昆明斗南等批发市场的当日成交为准。
      </p>
    </article>

    <section class="rule-block">
      <h2>常见问题</h2>
      <dl class="faq">
        <template v-for="item in faqs" :key="item.question">
          <dt>{{ item.question }}</dt>
          <dd>{{ item.answer }}</dd>
        </template>
      </dl>
      <p class="muted small">
        还有问题可以发邮件到 <a :href="`mailto:${site.email}`">{{ site.email }}</a>。
      </p>
    </section>
  </div>
</template>
