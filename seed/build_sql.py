"""Собирает sport.sql: убирает демо-товары OpenCart и заливает каталог «СпортЛиния» (цены в тенге)."""
from pathlib import Path
from catalog import CATEGORIES, PRODUCTS

PRODUCT_TABLES = ["oc_product", "oc_product_attribute", "oc_product_code", "oc_product_description", "oc_product_discount",
                  "oc_product_filter", "oc_product_image", "oc_product_option", "oc_product_option_value", "oc_product_related",
                  "oc_product_report", "oc_product_reward", "oc_product_subscription", "oc_product_to_category",
                  "oc_product_to_download", "oc_product_to_layout", "oc_product_to_store", "oc_product_viewed", "oc_review",
                  "oc_coupon_product", "oc_customer_wishlist", "oc_cart"]
CATEGORY_TABLES = ["oc_category", "oc_category_description", "oc_category_filter", "oc_category_path",
                   "oc_category_to_layout", "oc_category_to_store", "oc_coupon_category"]

def q(s: str) -> str:
    return "'" + s.replace("\\", "\\\\").replace("'", "\\'") + "'"

sql = ["SET NAMES utf8mb4;", "START TRANSACTION;"]
sql += [f"DELETE FROM {t};" for t in PRODUCT_TABLES + CATEGORY_TABLES]
sql.append("DELETE FROM oc_seo_url WHERE `key` IN ('product_id', 'category_id', 'manufacturer_id');")

for i, (name, _) in enumerate(CATEGORIES):
    cid = 101 + i
    sql += [
        f"INSERT INTO oc_category (category_id, image, parent_id, sort_order, status) VALUES ({cid}, '', 0, {i + 1}, 1);",
        f"INSERT INTO oc_category_description VALUES ({cid}, 1, {q(name)}, {q('<p>' + name + ' для тренировок и на каждый день.</p>')}, {q(name)}, '', '');",
        f"INSERT INTO oc_category_path VALUES ({cid}, {cid}, 0);",
        f"INSERT INTO oc_category_to_store VALUES ({cid}, 0);",
        f"INSERT INTO oc_category_to_layout VALUES ({cid}, 0, 0);",
    ]

for i, (cat, name, model, price, _, desc) in enumerate(PRODUCTS, start=1):
    pid = 100 + i
    sql += [
        "INSERT INTO oc_product (product_id, master_id, model, location, variant, override, quantity, stock_status_id, image, manufacturer_id,"
        " shipping, price, points, tax_class_id, date_available, weight, weight_class_id, length, width, height, length_class_id, subtract,"
        " minimum, rating, sort_order, status, date_added, date_modified) VALUES "
        f"({pid}, 0, {q(model)}, '', '', '', 100, 7, 'catalog/sport/p{i:02d}.jpg', 0, 1, {price}, 0, 0, CURDATE(), 0.5, 1, 0, 0, 0, 1, 1, 1, 0, {i}, 1, NOW(), NOW());",
        f"INSERT INTO oc_product_description VALUES ({pid}, 1, {q(name)}, {q('<p>' + desc + '</p>')}, '', {q(name)}, '', '');",
        f"INSERT INTO oc_product_to_category VALUES ({pid}, {101 + cat});",
        f"INSERT INTO oc_product_to_store VALUES ({pid}, 0);",
    ]

# витрина главной: 8 товаров, баннеры с демо-техникой выключены
featured = ",".join(f'"{100 + i}"' for i in (1, 9, 5, 13, 3, 10, 7, 14))
sql += [
    f"UPDATE oc_module SET setting = REPLACE(REPLACE(setting, SUBSTRING_INDEX(SUBSTRING_INDEX(setting, '\"product\":[', -1), ']', 1), '{featured.replace(chr(34), chr(92) + chr(34))}'), '\"limit\":\"4\"', '\"limit\":\"8\"') WHERE code = 'opencart.featured';",
    "UPDATE oc_module SET setting = REPLACE(setting, '\"status\":\"1\"', '\"status\":\"0\"') WHERE code = 'opencart.banner';",
    "INSERT INTO oc_currency (title, code, symbol_left, symbol_right, decimal_place, value, status, date_modified) "
    "SELECT 'Тенге', 'KZT', '', ' ₸', '0', 1.0, 1, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM oc_currency WHERE code = 'KZT');",
    "UPDATE oc_currency SET status = (code = 'KZT');",
    "UPDATE oc_setting SET value = 'KZT' WHERE `key` = 'config_currency';",
    "UPDATE oc_setting SET value = 'СпортЛиния' WHERE `key` IN ('config_name', 'config_meta_title');",
    "UPDATE oc_setting SET value = 'Учебный магазин спортивной одежды' WHERE `key` = 'config_meta_description';",
    "COMMIT;",
]
Path(__file__).with_name("sport.sql").write_text("\n".join(sql) + "\n", encoding="utf-8")
print("sport.sql:", len(sql), "строк")
