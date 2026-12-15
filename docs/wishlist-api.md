# 願望清單 API

唯讀查詢願望清單，依購物車來源篩選。回傳 UTF-8 純文字（TSV），不是 JSON。一次回傳全部符合條件的書籍，不分頁。

## 呼叫方式

```http
GET https://doujin.artick.tw/api/wishlist?token=YOUR_TOKEN&type=all
```

| GET 參數 | 必填 | 說明 |
| --- | --- | --- |
| `token` | 是 | 與[書籍搜尋 API](book-search-api.md) 共用的 token，不需管理員登入或 Cookie |
| `type` | 是 | 只接受小寫 `cart`、`none`、`all`，沒有預設值 |

### 查詢範圍

| type | 回傳書籍 | 商店名稱欄 |
| --- | --- | --- |
| `cart` | 至少有一個有效購物車來源 | 列出所有有效店名 |
| `none` | 沒有任何有效購物車來源 | 空白 |
| `all` | 全部願望清單，包含上述兩組 | 有有效來源才列出店名 |

只查詢狀態為 `wishlist` 的書。有效來源須符合店鋪已啟用（`is_active = 1`）且來源狀態符合 SQL 條件 `availability_status != 'unavailable'`。查詢讀取資料庫現況，不會即時向店家查庫存。

例如，同一本書在甲店缺貨、乙店仍有有效來源，會出現在 `cart` 和 `all`，只列乙店。若乙店也缺貨，書就會出現在 `none` 和 `all`，與從未加入購物車的書相同。

## 成功回應

HTTP `200`，`Content-Type: text/plain; charset=UTF-8`。以下為 `type=all` 的虛構範例：

```tsv
書名	社團	作者	商店名稱
夏日手記	青空工房	青木	Melonbooks,駿河屋本館
星の旅	星空堂	小林	まんだらけ 名古屋
```

沒有有效來源的一行，以跳脫字元表示為 `月光通信\t月見社\t佐藤\t\n`。

- 第一行固定為欄名。沒有符合條件的書籍時，只回傳欄名。
- 每行以 LF（`\n`）結尾，四欄以 Tab（`\t`）分隔。欄位內容中的換行和 Tab 會轉成空格。
- 每個書籍 ID 一行，依書名升冪、同名時依 ID 降冪排列。不同 ID 的同名書不合併。
- 店名排序、去重後，以半形逗號 `,` 串接。沒有店名時，第四欄仍存在，該行以 `\t\n` 結尾。

**解析時先分行，再以 Tab 分欄。** 不要對整行使用 `trim()` 或 `strip()`，否則會丟失最後的空欄。只對第四欄拆分逗號；空字串應解讀為空清單。

## Python 範例

先在本機設定環境變數 `BOOK_API_TOKEN`。以下使用 Python 標準函式庫，查詢尚無有效購物車來源的書籍。

```python
import os
from urllib.parse import urlencode
from urllib.request import urlopen

params = urlencode({"token": os.environ["BOOK_API_TOKEN"], "type": "none"})
with urlopen("https://doujin.artick.tw/api/wishlist?" + params, timeout=20) as response:
    lines = response.read().decode("utf-8").splitlines()

for line in lines[1:]:
    title, circle, author, stores = line.split("\t")
    shops = stores.split(",") if stores else []
    print(title, circle, author, shops)
```

## 錯誤回應

錯誤內容為純文字，沒有 TSV 欄名。先檢查 HTTP 狀態碼，再解析書籍資料。

| HTTP | 回應內容 | 處理方式 |
| --- | --- | --- |
| 400 | `Expected type=cart, none or all` | 補上或修正 `type` |
| 401 | `Invalid token` | 確認 token 是否缺漏、錯誤或已更換 |
| 503 | `API not configured` | 請管理員確認伺服器的 token 設定 |

請使用 HTTPS。GET 網址可能留在瀏覽紀錄及伺服器日誌，請勿分享含有真實 token 的完整網址或將其提交到 Git。
