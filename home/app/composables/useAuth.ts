export type AuthUser = {
  nickname: string
  sn: string
  mobile?: string | null
  avatar?: string
}

const TOKEN_KEY = 'ciweihua_token'
const USER_KEY = 'ciweihua_user'

export const useAuth = () => {
  const config = useRuntimeConfig()
  const base = (config.public.apiBase as string) || '/api'

  const token = useState<string>('auth-token', () => '')
  const user = useState<AuthUser | null>('auth-user', () => null)

  const persist = (nextToken: string, nextUser: AuthUser | null) => {
    token.value = nextToken
    user.value = nextUser
    if (import.meta.client) {
      if (nextToken) {
        localStorage.setItem(TOKEN_KEY, nextToken)
        if (nextUser) localStorage.setItem(USER_KEY, JSON.stringify(nextUser))
      } else {
        localStorage.removeItem(TOKEN_KEY)
        localStorage.removeItem(USER_KEY)
      }
    }
  }

  const restore = () => {
    if (!import.meta.client || token.value) return
    const saved = localStorage.getItem(TOKEN_KEY)
    if (!saved) return
    const savedUser = localStorage.getItem(USER_KEY)
    token.value = saved
    try {
      user.value = savedUser ? (JSON.parse(savedUser) as AuthUser) : null
    } catch {
      user.value = null
    }
  }

  const login = async (account: string, password: string) => {
    const response = await $fetch<{
      code: number
      msg: string
      data: AuthUser & { token: string }
    }>(`${base}/user.account/account`, {
      method: 'POST',
      body: { account, password, terminal: 'web', scene: '1' },
    })

    if (response.code !== 0) throw new Error(response.msg || '登录失败')

    const { token: nextToken, ...profile } = response.data
    persist(nextToken, profile)

    return profile
  }

  const register = async (account: string, password: string) => {
    const response = await $fetch<{ code: number; msg: string }>(`${base}/user.account/register`, {
      method: 'POST',
      body: { account, password, password_confirm: password, terminal: 'web' },
    })

    if (response.code !== 0) throw new Error(response.msg || '注册失败')
  }

  const logout = async () => {
    if (token.value) {
      try {
        await $fetch(`${base}/user.account/logout`, {
          method: 'POST',
          headers: { token: token.value },
        })
      } catch {
        // 服务端令牌失效失败不阻塞本地退出
      }
    }
    persist('', null)
  }

  return {
    token,
    user,
    isLoggedIn: computed(() => Boolean(token.value)),
    restore,
    login,
    register,
    logout,
  }
}
