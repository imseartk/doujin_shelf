# Book Search API

GET `/api/books/search?token=TOKEN&q=KEYWORD&page=1`

Configure `BOOK_SEARCH_TOKEN_SHA256` in the server environment with the lowercase
SHA-256 hash of a strong random token. An unset configuration disables the API.
This token is independent of administrator credentials. Rotate it by replacing
the configured hash. Never commit the token or include it in screenshots.

URL-encode all query values. HTTPS is required in production. Query-string tokens
can appear in browser history, proxy and access logs; restrict those logs and avoid
sharing complete request URLs. Responses use Cache-Control: no-store.

`q` is required (1-200 characters). Search matches substrings of title, circle,
circle reading, author, tags, works, or characters, like the book list. SQL LIKE
wildcards in input are treated literally. `page` defaults to 1. Results use title
ascending, then ID descending, with 30 records per page. Out-of-range pages clamp
to the last page. No matches returns an empty items array and total_pages=1.

Response: `q`, `page`, `per_page`, `total`, `total_pages`, `items`.
Each item contains `id`, `title`, `type`, `status`, `circle`, `circle_kana`,
`author`, `cover_url`. Cover URLs retain their stored format (possibly relative).
Private notes, orders, and storage locations are excluded.

Errors: 400 invalid input; 401 invalid/missing token; 503 API not configured.
No administrator login or cookies are required. This endpoint cannot write data.
