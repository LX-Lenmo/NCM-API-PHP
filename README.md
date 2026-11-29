# XHAI NCM API

单文件纯 PHP 网易云音乐 API，支持多音源聚合搜索 + 自动解灰。零依赖（需 PHP ≥ 7.0，curl / openssl 扩展）。

## 特性

- 7 音源聚合搜索：网易 + 波点 + 酷我 + 酷狗 + QQ + 咪咕 + B站
- VIP 歌曲自动解灰：官方只给试听时，自动跨源找完整音频
- 结果缓存 10 分钟，音源失败自动跳过
- 零依赖：无 Composer、无框架、无 mbstring（自带 polyfill）
- 返回 JSON 中所有 `http://` 自动升级为 `https://`

---

## 目录

- [基础说明](#基础说明)
- [接口总览](#接口总览)
- [1. 聚合搜索](#1-聚合搜索)
- [2. 歌曲](#2-歌曲)
- [3. 歌单](#3-歌单)
- [4. 推荐与榜单](#4-推荐与榜单)
- [5. 评论](#5-评论)
- [6. 登录与用户](#6-登录与用户)
- [7. MV](#7-mv)
- [8. 播客与电台](#8-播客与电台)
- [9. 听歌识曲](#9-听歌识曲)
- [10. 调试与工具](#10-调试与工具)
- [返回数据结构](#返回数据结构)
- [音源说明](#音源说明)
- [前端对接示例](#前端对接示例)
- [常见问题](#常见问题)

---

## 基础说明

### 路由方式

所有接口支持 3 种访问方式：

| 方式 | 示例 |
|---|---|
| PATH_INFO | `/ncm-api.php/search?keywords=晴天` |
| `_p` 参数 | `/ncm-api.php?_p=/search&keywords=晴天` |
| `path` / `route` / `action` 参数 | `/ncm-api.php?action=search&keywords=晴天` |

> 第 2、3 种用于无法配置 nginx 伪静态的服务器。

### 通用参数

| 参数 | 说明 |
|---|---|
| `cookie` | 网易云登录 Cookie，含 `MUSIC_U=...`。所有接口可选携带 |

### 通用说明

- 请求自动带 `X-Real-IP` / `X-Forwarded-For` 伪装境内 IP
- 返回 JSON 中所有 `http://` 资源地址自动升级为 `https://`
- 响应头带 `Access-Control-Allow-Origin: *`

---

## 接口总览

| # | 接口 | 方法 | 分类 |
|---|---|---|---|
| 1 | `/search` | GET | 聚合搜索 |
| 2 | `/cloudsearch` | GET | 聚合/官方搜索 |
| 3 | `/search/suggest` | GET | 搜索建议 |
| 4 | `/search/hot` | GET | 热搜 |
| 5 | `/song/detail` | GET | 歌曲详情 |
| 6 | `/song/url/v1` | GET | 播放直链（解灰） |
| 7 | `/song/url` | GET | 同上（别名） |
| 8 | `/song/url/match` | GET | 解灰专用 |
| 9 | `/lyric` | GET | 歌词 |
| 10 | `/song/like` | GET | 红心 |
| 11 | `/playlist/detail` | GET | 歌单详情 |
| 12 | `/playlist/create` | GET | 创建歌单 |
| 13 | `/playlist/delete` | GET | 删除歌单 |
| 14 | `/playlist/tracks` | GET | 增删曲目 |
| 15 | `/playlist/subscribe` | GET | 收藏歌单 |
| 16 | `/personalized` | GET | 推荐歌单 |
| 17 | `/personalized/newsong` | GET | 新歌推荐 |
| 18 | `/top/song` | GET | 热歌榜 |
| 19 | `/toplist` | GET | 榜单列表 |
| 20 | `/banner` | GET | 轮播图 |
| 21 | `/comment/music` | GET | 歌曲评论 |
| 22 | `/comment/send` | GET | 发评论 |
| 23 | `/comment/floor` | GET | 评论楼层 |
| 24 | `/login/qr/key` | GET | 二维码 key |
| 25 | `/login/qr/create` | GET | 二维码 URL |
| 26 | `/login/qr/check` | GET | 扫码检查 |
| 27 | `/login/cellphone` | GET | 手机登录 |
| 28 | `/captcha/sent` | GET | 短信验证码 |
| 29 | `/login` | GET | 邮箱登录 |
| 30 | `/login/status` | GET | 登录状态 |
| 31 | `/user/playlist` | GET | 我的歌单 |
| 32 | `/mv/search` | GET | MV 搜索 |
| 33 | `/mv/detail` | GET | MV 详情 |
| 34 | `/mv/url` | GET | MV 地址 |
| 35 | `/dj/sublist` | GET | 订阅播客 |
| 36 | `/dj/detail` | GET | 播客详情 |
| 37 | `/dj/program` | GET | 节目列表 |
| 38 | `/audio/match` | POST | 听歌识曲 |
| 39 | `/audio/proxy` | GET | 音频代理 |
| 40 | `/debug/url` | GET | 解灰调试 |
| 41 | `/unblock/probe` | GET | 音源自检 |
| 42 | `/` | GET | 健康检查 |

---

## 1. 聚合搜索

### GET /search

7 音源聚合搜索：网易 + 波点 + 酷我 + 酷狗 + QQ + 咪咕 + B站，去重后统一返回。

**参数**

| 参数 | 类型 | 默认 | 说明 |
|---|---|---|---|
| `keywords` / `s` | string | 必填 | 搜索关键词 |
| `limit` | int | 30 | 数量（1-100） |

**排序规则**

1. 网易结果完全按官方返回顺序（官方算法即"原唱优先"），不做任何重排
2. 其他音源按 `波点 → 酷我 → 酷狗 → QQ → 咪咕 → B站` 顺序，各自保持平台原顺序
3. 去重：`歌名 + 歌手` 归一化相同则保留网易（网易没有时保留第一个命中的源）
4. 不跨源使用网易的变体/VIP 标签给其他音源排序

**返回**

```json
{
  "code": 200,
  "result": {
    "songs": [],
    "songCount": 30
  }
}
```

---

GET /cloudsearch

混合搜索：type=1 且第一页走聚合，其它走官方。

参数

参数 类型 默认 说明
keywords / s string 必填 搜索关键词
type int 1 1单曲 / 1000歌单 / 1004MV / 1009播客
limit int 30 数量（1-100）
offset int 0 偏移量

说明

· type=1 且 offset=0 → 走聚合（同 /search），playlists / mvs / djRadios 为空
· 其它情况 → 走官方 /api/search/get，失败再用 weapi cloudsearch/get/web

返回

```json
{
  "code": 200,
  "result": {
    "songs": [],
    "songCount": 0,
    "playlists": [],
    "mvs": [],
    "djRadios": []
  }
}
```

---

GET /search/suggest

搜索建议，走官方 /api/search/suggest/web。

参数 说明
keywords / s 关键词

---

GET /search/hot

热搜，走官方 /api/search/hot?type=1111。

无参数。

---

2. 歌曲

GET /song/detail

参数 说明
ids 歌曲 ID，逗号分隔：1,2,3

---

GET /song/url/v1

播放直链，VIP 和非 VIP 全部自动解灰。别名 /song/url。

参数

参数 类型 说明
id int 网易歌曲 ID（非网易源传 0）
level string 音质：standard / exhigh / lossless
br int 码率（可选，kbps）
name string 歌名（非网易源必传）
artist string 歌手（非网易源必传）
duration int 时长（秒，非网易源必传）
cookie string 登录 Cookie（可选）

解灰流程

1. 网易 ID > 0 → 先请求官方直链
2. 官方返回试听（30 秒）→ 检测 freeTrialInfo → 强制跳过官方走解灰
3. 解灰按 波点 → 酷我 → 酷狗 → QQ → 咪咕 → B站 顺序，并发 + 择优
4. 结果缓存 10 分钟

返回

```json
{
  "code": 200,
  "data": [{
    "id": 186016,
    "url": "https://xxx.mp3",
    "br": 320,
    "level": "exhigh",
    "freeTrialInfo": null,
    "source": "netease",
    "dur": 269,
    "tried": ["netease:trial", "bodian:ok"]
  }]
}
```

· url 为空字符串表示解灰失败
· source 为最终命中的音源

---

GET /song/url/match

解灰专用，参数同 /song/url/v1，只返回最终直链：

```json
{ "code": 200, "data": "https://xxx.mp3" }
```

---

GET /lyric

参数 说明
id 歌曲 ID

返回含原文歌词 lrc.lyric 和翻译 tlyric.lyric。

---

GET /song/like

参数 说明
id 歌曲 ID
like 1 红心 / 0 取消
cookie 必传，需含 MUSIC_U

---

3. 歌单

GET /playlist/detail

参数 说明
id 歌单 ID

---

GET /playlist/create

参数 说明
name 歌单名
cookie 必传

---

GET /playlist/delete

参数 说明
id / pid 歌单 ID
cookie 必传

---

GET /playlist/tracks

参数 说明
pid 歌单 ID
op add 添加 / del 删除
tracks / ids 歌曲 ID，逗号分隔
cookie 必传

---

GET /playlist/subscribe

参数 说明
id 歌单 ID
t 1 收藏 / 0 取消
cookie 必传

---

4. 推荐与榜单

GET /personalized

推荐歌单，失败自动用 toplist 兜底，缓存 10 分钟。

参数 默认 说明
limit 12 数量

---

GET /personalized/newsong

新歌推荐。

参数 默认
limit 12

---

GET /top/song

热歌榜（歌单 3778678），整表缓存 10 分钟。

参数 默认
limit 100

---

GET /toplist

全部榜单列表。

---

GET /banner

PC 端轮播图。

---

5. 评论

GET /comment/music

参数 默认 说明
id 必填 歌曲 ID
limit 20 数量
offset 0 偏移

返回含 hotComments（热门评论）+ comments（最新评论）+ total。

---

GET /comment/send

参数 说明
id 歌曲 ID
content 内容（最长 140 字）
parentCommentId 可选，回复某条评论时传
cookie 必传，需含 MUSIC_U

---

GET /comment/floor

评论楼层。

参数 默认 说明
id 必填 歌曲 ID
parentCommentId 必填 父评论 ID
limit 30 数量（1-100）
time -1 时间游标

---

6. 登录与用户

GET /login/qr/key

获取二维码登录 key。

```json
{ "code": 200, "data": { "code": 200, "unikey": "xxx" } }
```

---

GET /login/qr/create

参数 说明
key 上一步的 unikey

```json
{ "code": 200, "data": { "code": 200, "qrurl": "https://music.163.com/login?codekey=xxx" } }
```

---

GET /login/qr/check

参数 说明
key unikey

返回 code 说明

code 含义
800 等待扫码
801 已扫码待确认
802 已取消
803 登录成功，cookie 字段含完整登录态

```json
{ "code": 803, "cookie": "MUSIC_U=xxx; __csrf=yyy; ..." }
```

---

GET /login/cellphone

参数 说明
phone 手机号
password 密码（与 captcha 二选一）
captcha 短信验证码（与 password 二选一）

---

GET /captcha/sent

参数 说明
phone 手机号

---

GET /login

邮箱登录。

参数 说明
username 邮箱
password 密码

---

GET /login/status

参数 说明
cookie 必传

```json
{
  "data": {
    "code": 200,
    "account": { "id": 123, "userName": "xxx" },
    "profile": { "userId": 123, "nickname": "xxx", "avatarUrl": "..." }
  }
}
```

---

GET /user/playlist

参数 说明
uid 用户 ID
cookie 必传

---

7. MV

GET /mv/search

参数 默认
keywords 必填
limit 20

---

GET /mv/detail

参数 说明
mvid / id MV ID

---

GET /mv/url

参数 默认 说明
id / mvid 必填 MV ID
r 1080 分辨率

---

8. 播客与电台

GET /dj/sublist

订阅播客列表。

参数 默认 说明
limit 100 数量
offset 0 偏移
cookie 必传 

---

GET /dj/detail

参数 说明
rid / id 播客 ID

---

GET /dj/program

参数 默认 说明
rid / id 必填 播客 ID
limit 30 数量
offset 0 偏移

---

9. 听歌识曲

POST /audio/match

参数 说明
duration 音频时长（秒）
audioFP 音频指纹（shazam_v2 格式）

也支持 GET 传参。

---

10. 调试与工具

GET /debug/url

查看解灰详细过程。

参数 说明
id 网易歌曲 ID
name / artist / duration 同上
cookie 可选

```json
{
  "code": 200,
  "debug": {
    "curl": true,
    "ssl": true,
    "result": {
      "url": "https://...",
      "source": "bodian",
      "tried": ["netease:trial"]
    }
  }
}
```

---

GET /unblock/probe

各音源自检。

参数 默认 说明
name 晴天 测试歌名
artist 周杰伦 测试歌手

```json
{
  "code": 200,
  "sources": {
    "netease": "ok",
    "kuwo": "ok",
    "kugou": "ok",
    "qq": "ok",
    "migu": "ok",
    "bodian": "ok",
    "bili": "search-ok"
  }
}
```

---

GET /audio/proxy

二进制代理（语音评论等）。

参数 说明
url 音频 URL

---

GET /

健康检查。

```json
{ "code": 200, "msg": "XHAI NCM API", "ver": "1.1", "time": "..." }
```

---

返回数据结构

搜索歌曲统一结构

```json
{
  "id": 186016,
  "name": "晴天",
  "artists": [{ "id": 0, "name": "周杰伦" }],
  "album": { "id": 0, "name": "...", "picUrl": "..." },
  "duration": 269000,
  "fee": 1,
  "source": "netease",
  "sourceId": "186016",
  "media": "",
  "_artist": "周杰伦"
}
```

字段 说明
id 网易 ID（非网易源为 0）
name 歌名
artists[].name 歌手（多歌手用 / 拼接）
album.picUrl 封面（非网易为空）
duration 毫秒
fee 网易源为原值（1/8=VIP），非网易源恒为 0
source 音源标识
sourceId 各音源内部 ID（调试用）
media QQ 音乐专用 media_mid
_artist 歌手纯文本（便于展示）

source 取值

值 音源
netease 网易云音乐
bodian 波点音乐（酷我免费版，可看广告解锁 VIP）
kuwo 酷我音乐
kugou 酷狗音乐
qq QQ 音乐
migu 咪咕音乐
bili 哔哩哔哩音频

---

音源说明

解灰机制

播放时按以下顺序找完整音频：

```
波点音乐 → 酷我 → 酷狗 → QQ → 咪咕 → B站
```

· 波点音乐：走 xub_bodian_unlock() 看广告解锁 VIP，可取到酷我 VIP 完整音频
· 跨源兜底：某个源的 VIP 歌，可能在另一个源有非 VIP 链接
· 时长校验：xub_head_len() 粗估文件时长，30 秒试听会被丢弃
· 结果缓存：解析成功的直链缓存 10 分钟

音源状态缓存

10 分钟内失败过的音源会被跳过（可通过常量 XUB_STATE_SKIP 关闭）。

可调常量

```php
define('NCM_REAL_IP', '116.25.146.177');  // 伪装 IP
define('XUB_MIN_SCORE', 0.55);            // 解灰最低匹配分
define('XUB_ENABLE_GD', false);           // 是否启用 GDStudio 兜底
define('XUB_STATE_SKIP', false);          // 是否跳过失败音源
define('XUB_QQ_UIN', '0');                // QQ 音乐 uin
```

---

前端对接示例

完整播放流程

```javascript
// 1. 搜索
const res = await fetch('/ncm-api.php/search?keywords=' + encodeURIComponent('晴天'));
const { result } = await res.json();
const song = result.songs[0];

// 2. 播放（不论 source 是什么）
const params = new URLSearchParams({
  id: song.source === 'netease' ? song.id : 0,
  name: song.name,
  artist: song._artist,
  duration: Math.round(song.duration / 1000),
  level: 'exhigh'
});

const playRes = await fetch('/ncm-api.php/song/url/v1?' + params);
const { data } = await playRes.json();
const url = data[0].url;

if (url) {
  new Audio(url).play();
} else {
  console.error('解灰失败', data[0].tried);
}
```

二维码登录流程

```javascript
// 1. 获取 key
const { data: keyData } = await fetch('/ncm-api.php/login/qr/key').then(r => r.json());
const unikey = keyData.unikey;

// 2. 生成二维码
const { data: qrData } = await fetch('/ncm-api.php/login/qr/create?key=' + unikey).then(r => r.json());
// qrData.qrurl 渲染成二维码

// 3. 轮询检查
const timer = setInterval(async () => {
  const check = await fetch('/ncm-api.php/login/qr/check?key=' + unikey).then(r => r.json());
  if (check.code === 803) {
    clearInterval(timer);
    localStorage.setItem('ncm_cookie', check.cookie);
    console.log('登录成功');
  } else if (check.code === 800) {
    console.log('等待扫码');
  } else if (check.code === 801) {
    console.log('已扫码，待确认');
  } else if (check.code === 802) {
    console.log('已取消');
    clearInterval(timer);
  }
}, 3000);
```

带登录态请求

```javascript
const cookie = localStorage.getItem('ncm_cookie');
const res = await fetch('/ncm-api.php/song/like?id=186016&like=1&cookie=' + encodeURIComponent(cookie));
```

---

常见问题

搜索结果里非网易源为什么 id=0？

非网易源没有网易 ID，播放时靠 name + artist + duration 三个参数让解灰逻辑去各音源搜。这三个参数必须传，否则解灰失败。

VIP 歌曲能播吗？

能。不论搜索来源是什么音源，播放时都走 xub_resolve() 多源解灰：

· 网易 VIP → 官方只给试听 → 强制跳过官方 → 走其他源
· 其他源 VIP → 走波点解锁或其他源兜底

某个音源挂了怎么办？

调 /unblock/probe 看哪个源挂了。10 分钟内失败过的音源会被自动跳过（XUB_STATE_SKIP）。

解灰结果为 url 空字符串怎么排查？

调 /debug/url?id=xxx&name=xxx&artist=xxx，看返回的 tried 数组，会告诉你每一步失败原因：

tried 值 含义
netease:trial 官方只给试听
netease:fail 官方直链失败
kuwo:fail 酷我搜不到或拿不到直链
bodian:ok 波点命中
kuwo:skip 酷我 10 分钟内失败过被跳过

---

版本历史

v1.1

· 多音源聚合搜索
· 移除字体代理接口
· 修复 xub_kill 递归死循环

v1.0

· 基础接口

---

许可证

MIT

```
