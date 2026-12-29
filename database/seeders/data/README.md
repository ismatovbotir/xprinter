# Product template — fill in and send back

File: `products.csv` (separator `;`, opens in Excel and Google Sheets).
The 12 rows are the current demo products — fix, delete or add rows.

## Columns

| Column | Required | What to write |
|---|---|---|
| `model` | **yes** | Exact model number, e.g. `XP-Q890K` |
| `category` | **yes** | `receipt`, `label`, `mobile`, `wristband` — or a new name (e.g. `a4`, `scanner`), I will create it |
| `paper_width` | no | `58 mm`, `80 mm`, `2 inch (57 mm)`, `3 inch (80 mm)`, `4 inch (108 mm)` |
| `print_speed` | no | e.g. `250 mm/s` |
| `dpi` | no | `203` or `300` |
| `interface` | no | e.g. `USB`, `USB + Serial + LAN`, `USB + Ethernet`, `USB + Bluetooth` |
| `connectivity` | no | mobile only: `Bluetooth`, `Wi-Fi`, `Wired` |
| `autocutter` | no | receipt only: `yes` / `no` |
| `use_case` | no | Who buys it: `supermarket`, `cafe`, `Uzum sellers`… — used for descriptions |
| `notes` | no | Anything else: `bestseller`, `budget`, `new`, `discontinued`… |

Only `model` and `category` are needed. Empty spec cells I will fill from the
official Xprinter datasheets and mark them for you to check.

## How seeding works

- `products.json` is the **source the seeder reads**: model, category, specs, names and
  descriptions in uz/ru/en, OLX price range and a `verify` note for specs to double-check.
- `products.csv` is the same list in short form for editing in Excel. After changing it,
  ask Claude to regenerate the descriptions in `products.json`.
- Run: `php artisan db:seed --class=CatalogSeeder` — safe to re-run. Products are matched by
  model slug and updated; their specs are replaced with the JSON values. Products not in the
  file are left untouched (never deleted).
- Generic Chinese clones (XP-80, XP-80T/80A/80Q/80 Ultra, XP-58) are intentionally excluded.

---

# Master catalog — `xprintertech-catalog.json`

The full Xprinter range from the factory site **xprintertech.com** (scraped 2026-11-29):
154 models in 9 categories / 20 subcategories, with spec sheets, photos and YouTube videos.
This is **master data**: admin owns it, dealers pick models from it and set their own prices.

Each product: `model`, `title` (factory name, used as the EN name), `category` (primary
subcategory slug), `also_in` (other categories the factory lists it in), `source_url`,
`video_url`, `images` (factory CDN), `params` (normalized filter values: paper width, speed,
dpi, interface combos, connectivity, auto-cutter), `features` (EN bullet list) and `specs`
(the full spec table, EN).

- Seeder: `php artisan db:seed --class=XprinterCatalogSeeder` (runs after `CatalogSeeder`,
  which creates the parameters). Safe to re-run: products are matched by model, hand-written
  uz/ru texts are kept, placeholder photos are replaced by factory photos (downloaded once into
  `storage/app/public/products/xpt-*`). `SEED_DOWNLOAD_IMAGES=false` skips photo downloads.
- The 24 hand-written OLX products that the factory site doesn't list stay, moved into the
  matching subcategory by paper width.
- uz/ru names and descriptions are generated from the specs — review them in Admin → Mahsulotlar.
- Public feed for other platforms: `GET /api/v1/catalog.json` and `/api/v1/categories.json`
  (cached, ETag, CORS `*`, no dealer prices).

---

# Our own additions — `own-models.json`

Models that the factory site doesn't list, taken from factory leaflets. Same fields as the
master catalog, plus `texts` (hand-written uz/ru/en) and
`images` as files in `photos/`. Seeded by the same `XprinterCatalogSeeder`, as drafts.

## Texts — `product-texts.json`

Descriptions of 144 models in uz/ru/en, keyed by slug, loaded by `ProductTextSeeder` in place of the automatic sentence.
Every number comes from the model's spec sheet. Safe to re-run: texts edited in the admin panel are kept.
